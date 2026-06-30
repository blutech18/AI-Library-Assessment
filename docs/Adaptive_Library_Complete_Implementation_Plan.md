# Adaptive Library — Complete Implementation Plan

**Project:** AI-Powered Library Management System / Adaptive Library  
**Baseline:** `Library_System_Exam_AC.pdf`  
**Target Stack:** Laravel 11 · PHP 8.2+ · MySQL 8 via Laragon · Laravel Sanctum · Blade + Alpine.js · Tailwind CSS optional · Laravel Storage · Database Queue · Groq AI via Guzzle · `smalot/pdfparser`  
**Groq Model Required by Exam:** `llama3-70b-8192`  
**Primary Goal:** Build a complete full-stack Laravel 11 library system that satisfies AC-01 to AC-76, plus the minimum required feature tests TC-01 to TC-08 and optional bonus tests/features TC-09 to TC-10, AI Recommender, and AI Risk Predictor.

---

## 1. Implementation Principles

This project must be implemented as a backend-driven Laravel application with a Blade + Alpine.js frontend. The implementation should follow these rules strictly:

1. **Laravel Sanctum is required** for token-based API authentication.
2. **Session authentication is required** for web routes.
3. **API authentication routes must use `/api/v1`**, specifically:
   - `POST /api/v1/register`
   - `POST /api/v1/login`
   - `POST /api/v1/logout`
4. **All protected API routes must return 401** when the request has no valid token.
5. **Blade + Alpine.js only** for the frontend. Do not use Vue, React, Breeze, or Jetstream scaffolding.
6. **All POST/PUT validation must use dedicated FormRequest classes.**
7. **All JSON responses must use API Resource classes.**
8. **All authorization must live in Laravel Policies.** No `$user->role` checks inside controllers.
9. **All Groq API calls must run inside queued jobs only.** Controllers must dispatch jobs/events but must never call Groq directly.
10. **Borrow and return operations must use `DB::transaction()`** and row locks where copy counts are mutated.
11. **Database queue driver is required.** Queue worker must be documented and runnable with `php artisan queue:work`.
12. **Daily scheduler is required** for overdue borrows, fine recalculation, reservation expiry, and optional risk scoring.
13. **`.env.example` must exist**, while real `.env` and API keys must never be committed.
14. **Seeders must create demo data** for 1 admin, 1 librarian, 3 members, 20 books, and 5 categories.
15. **Strict exam compliance takes priority over safer domain deviations.** For this plan:
    - Book list pagination uses **15 per page**.
    - Reservation expiry changes status to **`cancelled`**.
    - Book delete cascades related borrows and reservations as required by AC-14.
    - Groq model defaults to **`llama3-70b-8192`**.

---

## 2. Module Coverage Overview

| Module | AC Range | Priority | Implementation Status Target |
|---|---:|---|---|
| Authentication | AC-01 to AC-07 | Must Have | Complete web + API auth with Sanctum |
| Book Management CRUD | AC-08 to AC-18 | Must/Should | Complete CRUD, cover upload, categories, search/filter, copy rules |
| Member Management CRUD | AC-19 to AC-25 | Must/Should | Complete member lifecycle, code generation, expiry, fines, history |
| Borrow & Return Workflow | AC-26 to AC-34 | Must | Complete transactional issue/return with fine logic |
| Reservations | AC-35 to AC-39 | Must/Should | Reserve unavailable books, notify next, cancel/expire, prevent duplicates |
| Reviews & Ratings | AC-40 to AC-43 | Must | Eligibility-gated reviews and aggregate rating |
| AI #1 Auto Book Cataloger | AC-44 to AC-47 | Must/Should | Queued Groq cataloger with JSON validation |
| AI #2 PDF Book Catalog Ingestion | AC-48 to AC-52 | Must | PDF upload, parse, chunk, AI extract, preview, bulk insert |
| AI #3 Personalised Recommender | AC-53 to AC-54 | Bonus | 5 cached recommendations from existing catalog |
| AI #4 Overdue Risk Predictor | AC-55 to AC-56 | Bonus | Daily Low/Medium/High risk scores |
| Frontend | AC-57 to AC-66 | Must/Bonus | Blade + Alpine screens and interactivity |
| Technical Requirements | AC-67 to AC-76 | Must | FormRequests, Resources, Policies, Events, Queues, Scheduler, Seeders |
| Feature Tests | TC-01 to TC-10 | Must/Bonus | Minimum 8 required, 2 bonus recommended |

---

## 3. Target Architecture

```text
Browser / Client
  ├─ Blade pages + Alpine.js interactivity
  └─ API clients using Sanctum token

Laravel HTTP Layer
  ├─ Web Controllers
  ├─ API Controllers
  ├─ FormRequest validation
  ├─ API Resources
  └─ Policy authorization

Service Layer
  ├─ AuthService
  ├─ BookService
  ├─ MemberService
  ├─ BorrowService
  ├─ ReservationService
  ├─ ReviewService
  ├─ StockService
  ├─ GroqService
  ├─ PdfCatalogService
  ├─ RecommendationService
  └─ RiskScoringService

Domain Layer
  ├─ Eloquent Models
  ├─ Events
  ├─ Listeners
  ├─ Notifications
  └─ Queued Jobs

Infrastructure
  ├─ MySQL 8
  ├─ Laravel Storage public disk
  ├─ Database queue
  ├─ Scheduler
  ├─ Groq API via Guzzle / Laravel HTTP client
  └─ smalot/pdfparser
```

### Backend responsibilities

Controllers should only:

1. Receive request.
2. Call `$this->authorize(...)` or use `can` middleware.
3. Use FormRequest validation.
4. Call a service method.
5. Return a Blade view, redirect, or API Resource.

Controllers must not contain:

- direct role checks;
- direct Groq calls;
- borrow/fine/copy-count business logic;
- direct PDF parsing logic;
- direct scheduler/queue execution logic.

---

## 4. Database Schema Plan

### 4.1 `users`

**Purpose:** Authentication identity and role owner.

| Column | Type | Rules |
|---|---|---|
| `id` | big integer | Primary key |
| `name` | string | required |
| `email` | string | unique, required |
| `password` | string | bcrypt hashed |
| `role` | enum | `admin`, `librarian`, `member` |
| `email_verified_at` | timestamp nullable | optional |
| `remember_token` | string nullable | Laravel default |
| timestamps | timestamps | required |

**Relationships**

- `hasOne(Member::class)`
- `hasManyThrough(Borrow::class, Member::class)` if useful
- `hasManyThrough(Reservation::class, Member::class)` if useful
- `hasManyThrough(Review::class, Member::class)` if useful

**Indexes**

- unique `email`
- index `role`

---

### 4.2 `books`

**Purpose:** Main catalog record.

| Column | Type | Rules |
|---|---|---|
| `id` | big integer | Primary key |
| `title` | string | required, searchable |
| `author` | string | required, searchable |
| `isbn` | string nullable | unique when present, searchable |
| `genre` | string nullable | AI-fillable |
| `description` | text nullable | AI-fillable |
| `cover_image` | string nullable | public storage path |
| `total_copies` | unsigned integer | default 0 |
| `available_copies` | unsigned integer | default 0; never below 0 |
| `published_year` | unsigned small integer nullable | must not exceed current year |
| `ai_status` | enum | `none`, `processing`, `completed`, `failed` |
| timestamps | timestamps | required |

**Relationships**

- `belongsToMany(Category::class)` through `book_category`
- `hasMany(Borrow::class)`
- `hasMany(Reservation::class)`
- `hasMany(Review::class)`
- `hasMany(BookStock::class)`

**Indexes**

- `title`
- `author`
- `isbn` unique nullable
- `genre`
- `available_copies`

**Important exam rules**

- Book list must paginate **15 per page**.
- Search by title, author, or ISBN.
- Filter by category and availability.
- `available_copies` decrements on borrow and increments on return.
- Borrowing is blocked when `available_copies = 0`.
- Delete must cascade related borrows and reservations as stated by AC-14.

---

### 4.3 `categories`

**Purpose:** Book taxonomy.

| Column | Type | Rules |
|---|---|---|
| `id` | big integer | Primary key |
| `name` | string | unique |
| `slug` | string | unique |
| timestamps | timestamps | required |

**Relationships**

- `belongsToMany(Book::class)` through `book_category`

---

### 4.4 `book_category`

**Purpose:** Many-to-many pivot between books and categories.

| Column | Type | Rules |
|---|---|---|
| `book_id` | foreign id | cascade on delete |
| `category_id` | foreign id | cascade on delete |

**Indexes**

- unique `book_id`, `category_id`

---

### 4.5 `members`

**Purpose:** Library membership profile linked to a user account.

| Column | Type | Rules |
|---|---|---|
| `id` | big integer | Primary key |
| `user_id` | foreign id | unique, cascade on delete |
| `member_code` | string | unique, generated as `LIB-#####` |
| `membership_expires_at` | date | required |
| `outstanding_fine` | decimal(8,2) | default 0.00 |
| `risk_level` | enum nullable | `Low`, `Medium`, `High`; bonus AI #4 |
| `risk_reason` | text nullable | bonus AI #4 |
| `risk_refreshed_at` | timestamp nullable | bonus AI #4 |
| timestamps | timestamps | required |

**Relationships**

- `belongsTo(User::class)`
- `hasMany(Borrow::class)`
- `hasMany(Reservation::class)`
- `hasMany(Review::class)`

**Rules**

- Member creation must create/link a `user` record.
- `member_code` must be unique and generated automatically.
- Expired members cannot borrow.
- Profile must show outstanding fine total.

---

### 4.6 `borrows`

**Purpose:** Borrow/return transaction log.

| Column | Type | Rules |
|---|---|---|
| `id` | big integer | Primary key |
| `member_id` | foreign id | cascade on delete |
| `book_id` | foreign id | cascade on delete |
| `borrowed_at` | datetime | required |
| `due_date` | datetime | `borrowed_at + 14 days` |
| `returned_at` | datetime nullable | set on return |
| `status` | enum | `active`, `returned`, `overdue` |
| `fine_amount` | decimal(8,2) | default 0.00 |
| timestamps | timestamps | required |

**Rules**

- Admin/librarian can issue books.
- Due date must be +14 days.
- Status must be `active` on issue.
- Issuing is blocked if member already has 3 active borrows.
- Issuing is blocked if outstanding fine is greater than $5.00.
- Issuing is blocked if membership is expired.
- Returning sets `returned_at` and `status=returned`.
- Fine is `$0.50` per overdue day, rounded up to nearest day.
- Borrow and return mutations must be inside `DB::transaction()`.

---

### 4.7 `reservations`

**Purpose:** Waiting queue for unavailable books.

| Column | Type | Rules |
|---|---|---|
| `id` | big integer | Primary key |
| `member_id` | foreign id | cascade on delete |
| `book_id` | foreign id | cascade on delete |
| `status` | enum | `pending`, `notified`, `fulfilled`, `cancelled` |
| `reserved_at` | datetime | required |
| `notified_at` | datetime nullable | set when next reservation is notified |
| `expires_at` | datetime nullable | `notified_at + 48 hours` |
| timestamps | timestamps | required |

**Exam-aligned rule**

When a reservation expires after 48 hours without fulfillment, set `status = cancelled`.

**Rules**

- Member can reserve only if `available_copies = 0`.
- Duplicate active reservation for the same member and book is blocked.
- Member can cancel own pending reservation.
- On book return, the first pending reservation is notified via database notification.

---

### 4.8 `reviews`

**Purpose:** Book ratings and comments.

| Column | Type | Rules |
|---|---|---|
| `id` | big integer | Primary key |
| `member_id` | foreign id | cascade on delete |
| `book_id` | foreign id | cascade on delete |
| `rating` | unsigned tiny integer | between 1 and 5 |
| `comment` | text nullable | optional |
| timestamps | timestamps | required |

**Indexes**

- unique `member_id`, `book_id`

**Rules**

- Member can review only books already borrowed and returned.
- Member cannot submit more than one review per book.
- Book detail must show average rating and total review count.

---

### 4.9 `book_stocks`

**Purpose:** Operational stock management and stock status UI.

| Column | Type | Rules |
|---|---|---|
| `id` | big integer | Primary key |
| `book_id` | foreign id | cascade on delete |
| `quantity` | unsigned integer | minimum 1 |
| `status` | enum | `upcoming`, `new`, `available`, `unavailable` |
| `expected_date` | date nullable | required for upcoming deliveries |
| `received_date` | date nullable | set when stock is received |
| `notes` | text nullable | optional |
| timestamps | timestamps | required |

**Rules**

- Stock receive flow increments `books.total_copies` and `books.available_copies`.
- Catalog and management screens display stock badges.
- Dashboard shows stock overview.

Although stock management is not numbered as a standalone section in the exam AC list, it is present in the supplied implementation blueprint and supports catalog availability, dashboard stock state, and book copy integrity.

---

### 4.10 `catalog_imports`

**Purpose:** Track PDF import sessions.

| Column | Type | Rules |
|---|---|---|
| `id` | big integer | Primary key |
| `uploaded_by` | foreign id to users | librarian/admin |
| `file_path` | string | stored PDF path |
| `status` | enum | `uploaded`, `parsing`, `extracting`, `ready_for_preview`, `imported`, `failed` |
| `total_chunks` | unsigned integer | default 0 |
| `processed_chunks` | unsigned integer | default 0 |
| `error_message` | text nullable | failure reason |
| timestamps | timestamps | required |

---

### 4.11 `catalog_import_items`

**Purpose:** Preview rows extracted from PDF before final import.

| Column | Type | Rules |
|---|---|---|
| `id` | big integer | Primary key |
| `catalog_import_id` | foreign id | cascade on delete |
| `title` | string | required |
| `author` | string | required |
| `isbn` | string nullable | duplicate detection |
| `description` | text nullable | AI extracted |
| `published_year` | unsigned small integer nullable | AI extracted |
| `genre` | string nullable | optional |
| `selected` | boolean | default true |
| `duplicate_reason` | string nullable | existing ISBN or in-batch duplicate |
| timestamps | timestamps | required |

---

### 4.12 `ai_job_logs`

**Purpose:** Audit/log AI prompts, outputs, failures, and malformed JSON handling.

| Column | Type | Rules |
|---|---|---|
| `id` | big integer | Primary key |
| `feature` | string | `auto_cataloger`, `pdf_ingestion`, `recommendation`, `risk_predictor` |
| `subject_type` | string nullable | polymorphic target |
| `subject_id` | unsigned big integer nullable | polymorphic target |
| `status` | enum | `queued`, `success`, `failed`, `skipped` |
| `request_summary` | text nullable | safe prompt summary |
| `response_excerpt` | text nullable | trimmed output |
| `error` | text nullable | exception or validation error |
| `duration_ms` | unsigned integer nullable | timing |
| timestamps | timestamps | required |

---

### 4.13 Laravel system tables

Generate these tables through Artisan commands:

- `personal_access_tokens` through Sanctum migration
- `jobs`
- `job_batches`
- `failed_jobs`
- `notifications`
- `cache` if using database cache
- `sessions` if using database sessions

---

## 5. Models and Relationships

### 5.1 `User`

**Traits**

- `HasApiTokens`
- `HasFactory`
- `Notifiable`

**Casts**

```php
'password' => 'hashed',
'email_verified_at' => 'datetime',
```

**Relationships**

```php
public function member(): HasOne
```

**Helpers**

Helpers may exist in the model, but controllers must not use role `if` checks. Policies should be responsible for authorization.

---

### 5.2 `Book`

**Relationships**

```php
public function categories(): BelongsToMany
public function borrows(): HasMany
public function reservations(): HasMany
public function reviews(): HasMany
public function stocks(): HasMany
```

**Accessors**

- `cover_url`
- `avg_rating`
- `review_count`
- `is_available`
- `stock_status`

**Scopes**

- `scopeSearch($query, $term)`
- `scopeAvailable($query)`
- `scopeCategory($query, $categoryIdOrSlug)`

---

### 5.3 `Member`

**Relationships**

```php
public function user(): BelongsTo
public function borrows(): HasMany
public function reservations(): HasMany
public function reviews(): HasMany
```

**Accessors**

- `is_expired`
- `active_borrows_count`
- `fine_total`
- `can_borrow`

---

### 5.4 `Borrow`

**Relationships**

```php
public function member(): BelongsTo
public function book(): BelongsTo
```

**Accessors**

- `days_overdue`
- `projected_fine`
- `is_overdue`

---

### 5.5 `Reservation`

**Relationships**

```php
public function member(): BelongsTo
public function book(): BelongsTo
```

**Scopes**

- `pending`
- `notified`
- `activeReservation` where status in `pending`, `notified`

---

### 5.6 `Review`

**Relationships**

```php
public function member(): BelongsTo
public function book(): BelongsTo
```

---

### 5.7 `BookStock`

**Relationships**

```php
public function book(): BelongsTo
```

---

### 5.8 `CatalogImport` and `CatalogImportItem`

**Relationships**

```php
CatalogImport::belongsTo(User::class, 'uploaded_by')
CatalogImport::hasMany(CatalogImportItem::class)
CatalogImportItem::belongsTo(CatalogImport::class)
```

---

## 6. Authorization and Policies

### 6.1 Role Matrix

| Capability | Admin | Librarian | Member |
|---|---:|---:|---:|
| Register/login/logout | Yes | Yes | Yes |
| Manage user roles | Yes | No | No |
| Create books | Yes | Yes | No |
| Update books | Yes | Yes | No |
| Delete books | Yes | Yes | No |
| View paginated books | Yes | Yes | Yes |
| View single book | Yes | Yes | Yes |
| Manage categories | Yes | Yes | No |
| Manage stock | Yes | Yes | No |
| Register members | Yes | Yes | No |
| View member history | Yes | Yes | Own only if exposed |
| Issue books | Yes | Yes | No |
| Return books | Yes | Yes | No |
| View all borrows | Yes | Yes | No |
| Reserve unavailable books | Yes if member profile exists | Yes if member profile exists | Yes |
| Cancel reservation | Any | Any | Own pending only |
| Write review | No | No | Yes, if eligible |
| Trigger AI Auto-Fill | Yes | Yes | No |
| Run PDF import | Yes | Yes | No |
| View recommendations | No | No | Yes |
| View risk badge | Yes | Yes | No |

---

### 6.2 Required Policies

| Policy | Methods |
|---|---|
| `BookPolicy` | `viewAny`, `view`, `create`, `update`, `delete`, `autoFill` |
| `CategoryPolicy` | `viewAny`, `create`, `update`, `delete` |
| `BookStockPolicy` | `viewAny`, `create`, `update`, `receive`, `delete` |
| `MemberPolicy` | `viewAny`, `view`, `create`, `update`, `delete`, `viewBorrows` |
| `BorrowPolicy` | `viewAny`, `view`, `create`, `return` |
| `ReservationPolicy` | `viewAny`, `create`, `cancel` |
| `ReviewPolicy` | `create`, `update`, `delete` if needed |
| `CatalogImportPolicy` | `viewAny`, `create`, `confirm` |
| `RecommendationPolicy` | `viewOwn` |
| `RiskPolicy` | `viewAny`, `refresh` |

**Hard rule:** all authorization decisions must be in these policies. Controllers should use `$this->authorize(...)`, `Gate::authorize(...)`, or route `can` middleware.

---

## 7. Routes Plan

## 7.1 API routes: `routes/api.php`

All API routes use `/api/v1`.

### Public API auth routes

| Method | Route | Controller | AC |
|---|---|---|---|
| POST | `/api/v1/register` | `Api\V1\AuthController@register` | AC-01 |
| POST | `/api/v1/login` | `Api\V1\AuthController@login` | AC-02 |

### Protected API routes

Middleware: `auth:sanctum`

| Method | Route | Controller | AC |
|---|---|---|---|
| POST | `/api/v1/logout` | `Api\V1\AuthController@logout` | AC-03 |
| GET | `/api/v1/user` | `Api\V1\AuthController@user` | AC-04 |
| GET | `/api/v1/books` | `Api\V1\BookController@index` | AC-11, AC-15, AC-16 |
| POST | `/api/v1/books` | `Api\V1\BookController@store` | AC-08 to AC-10 |
| GET | `/api/v1/books/{book}` | `Api\V1\BookController@show` | AC-12, AC-43 |
| PUT/PATCH | `/api/v1/books/{book}` | `Api\V1\BookController@update` | AC-13 |
| DELETE | `/api/v1/books/{book}` | `Api\V1\BookController@destroy` | AC-14 |
| GET | `/api/v1/members/{member}/borrows` | `Api\V1\MemberBorrowController@index` | AC-22 |
| POST | `/api/v1/members` | `Api\V1\MemberController@store` | AC-19, AC-20 |
| PUT/PATCH | `/api/v1/members/{member}` | `Api\V1\MemberController@update` | AC-21 |
| DELETE | `/api/v1/members/{member}` | `Api\V1\MemberController@destroy` | AC-24 |
| POST | `/api/v1/borrows` | `Api\V1\BorrowController@store` | AC-26 to AC-28 |
| PUT/PATCH | `/api/v1/borrows/{borrow}/return` | `Api\V1\BorrowController@return` | AC-29, AC-30 |
| GET | `/api/v1/borrows` | `Api\V1\BorrowController@index` | AC-34 |
| GET | `/api/v1/borrows/{borrow}/fine-preview` | `Api\V1\BorrowFineController@show` | AC-31 |
| POST | `/api/v1/reservations` | `Api\V1\ReservationController@store` | AC-35, AC-39 |
| DELETE | `/api/v1/reservations/{reservation}` | `Api\V1\ReservationController@destroy` | AC-38 |
| POST | `/api/v1/reviews` | `Api\V1\ReviewController@store` | AC-40 to AC-42 |
| POST | `/api/v1/books/{book}/ai-fill` | `Api\V1\BookAiController@store` | AC-44 to AC-47, AC-61 |
| POST | `/api/v1/catalog-imports` | `Api\V1\CatalogImportController@store` | AC-48 |
| GET | `/api/v1/catalog-imports/{catalogImport}` | `Api\V1\CatalogImportController@show` | AC-51 |
| POST | `/api/v1/catalog-imports/{catalogImport}/confirm` | `Api\V1\CatalogImportController@confirm` | AC-51, AC-52 |
| GET | `/api/v1/recommendations` | `Api\V1\RecommendationController@index` | AC-53, AC-54 |

---

## 7.2 Web routes: `routes/web.php`

### Guest routes

| Method | Route | Controller | AC |
|---|---|---|---|
| GET | `/login` | `Auth\LoginController@create` | AC-57 |
| POST | `/login` | `Auth\LoginController@store` | AC-57, AC-07 |
| GET | `/register` | `Auth\RegisterController@create` | AC-01 |
| POST | `/register` | `Auth\RegisterController@store` | AC-01 |

### Authenticated web routes

Middleware: `auth`

| Method | Route | Controller | AC |
|---|---|---|---|
| POST | `/logout` | `Auth\LoginController@destroy` | AC-03 |
| GET | `/dashboard` | `DashboardController@index` | AC-07, AC-58 |
| GET | `/books` | `BookController@index` | AC-11, AC-15, AC-16, AC-59 |
| GET | `/books/create` | `BookController@create` | AC-08 |
| POST | `/books` | `BookController@store` | AC-08 to AC-10 |
| GET | `/books/{book}` | `BookController@show` | AC-12, AC-43, AC-60 |
| GET | `/books/{book}/edit` | `BookController@edit` | AC-13 |
| PUT/PATCH | `/books/{book}` | `BookController@update` | AC-13 |
| DELETE | `/books/{book}` | `BookController@destroy` | AC-14 |
| POST | `/books/{book}/ai-fill` | `BookAiController@store` | AC-44 to AC-47, AC-61 |
| GET | `/members` | `MemberController@index` | AC-63 |
| GET | `/members/create` | `MemberController@create` | AC-19 |
| POST | `/members` | `MemberController@store` | AC-19, AC-20 |
| GET | `/members/{member}` | `MemberController@show` | AC-22, AC-25, AC-64 |
| GET | `/members/{member}/edit` | `MemberController@edit` | AC-21 |
| PUT/PATCH | `/members/{member}` | `MemberController@update` | AC-21 |
| DELETE | `/members/{member}` | `MemberController@destroy` | AC-24 |
| GET | `/borrows` | `BorrowController@index` | AC-34 |
| GET | `/borrows/create` | `BorrowController@create` | AC-26 |
| POST | `/borrows` | `BorrowController@store` | AC-26 to AC-28 |
| GET | `/borrows/{borrow}/return` | `BorrowController@returnForm` | AC-31, AC-65 |
| PUT/PATCH | `/borrows/{borrow}/return` | `BorrowController@return` | AC-29, AC-30 |
| GET | `/borrows/{borrow}/fine-preview` | `BorrowFineController@show` | AC-31, AC-65 |
| POST | `/reservations` | `ReservationController@store` | AC-35, AC-39 |
| DELETE | `/reservations/{reservation}` | `ReservationController@destroy` | AC-38 |
| POST | `/reviews` | `ReviewController@store` | AC-40 to AC-42 |
| GET | `/catalog-imports/create` | `CatalogImportController@create` | AC-62 |
| POST | `/catalog-imports` | `CatalogImportController@store` | AC-48 to AC-50, AC-62 |
| GET | `/catalog-imports/{catalogImport}/preview` | `CatalogImportController@preview` | AC-51, AC-62 |
| POST | `/catalog-imports/{catalogImport}/confirm` | `CatalogImportController@confirm` | AC-51, AC-52, AC-62 |
| GET | `/recommendations` | `RecommendationController@index` | AC-53, AC-54, AC-66 |

---

## 8. Services Plan

### 8.1 `AuthService`

**Responsibilities**

- Register user.
- Hash password through model cast or `Hash::make`.
- Issue Sanctum token on API register/login.
- Revoke current token on API logout.
- Return role-aware redirect destination for web login.

**Role redirect destinations**

| Role | Redirect |
|---|---|
| `admin` | `/dashboard` with admin widgets |
| `librarian` | `/dashboard` with librarian widgets |
| `member` | `/books` or `/dashboard` with member widgets |

---

### 8.2 `BookService`

**Responsibilities**

- Create, update, delete books.
- Store and replace cover images in `storage/app/public/covers`.
- Sync categories through pivot table.
- Paginate at 15 per page.
- Search by title, author, ISBN.
- Filter by category and availability.
- Enforce copy count invariants.
- Cascade delete related borrows/reservations as required.
- Set `ai_status=processing` when AI job is dispatched.

---

### 8.3 `MemberService`

**Responsibilities**

- Create user + member profile in one transaction.
- Generate unique `LIB-#####` code.
- Update membership expiry.
- Return member profile with full borrow history, active borrows, and fine total.
- Delete member with associated borrows cascade where required.

---

### 8.4 `BorrowService`

**Responsibilities**

- Issue book to member.
- Validate member is not expired.
- Validate member has fewer than 3 active borrows.
- Validate outstanding fine is not greater than $5.00.
- Validate book has available copies.
- Create borrow with due date +14 days.
- Decrement available copies.
- Return book.
- Calculate fine at $0.50/day overdue, rounded up.
- Increment available copies on return.
- Fire `BookReturned` event.
- Provide live fine preview.

**Issue transaction flow**

```text
DB::transaction
  ├─ lock book row for update
  ├─ validate member expiry
  ├─ validate active borrow count < 3
  ├─ validate outstanding fine <= 5.00
  ├─ validate available_copies > 0
  ├─ create borrow: borrowed_at=now, due_date=now+14 days, status=active
  └─ decrement books.available_copies
```

**Return transaction flow**

```text
DB::transaction
  ├─ lock book row for update
  ├─ calculate overdue days rounded up
  ├─ calculate fine = overdue_days * 0.50
  ├─ update borrow: returned_at=now, status=returned, fine_amount=fine
  ├─ update member outstanding_fine
  ├─ increment books.available_copies
  └─ fire BookReturned event
```

---

### 8.5 `ReservationService`

**Responsibilities**

- Create reservation only when `available_copies = 0`.
- Prevent duplicate active reservation for same member and book.
- Allow member to cancel own pending reservation.
- Notify first pending reservation when book is returned.
- Set notified reservation `expires_at = notified_at + 48 hours`.
- Expire unfulfilled reservations by setting status to `cancelled`.

---

### 8.6 `ReviewService`

**Responsibilities**

- Validate member has returned borrow for the book.
- Validate rating 1–5.
- Prevent duplicate reviews per member/book.
- Create review.
- Return aggregate rating and count through `BookResource` and book detail view.

---

### 8.7 `GroqService`

**Responsibilities**

- Centralize all Groq HTTP calls.
- Use `GROQ_API_KEY`, `GROQ_BASE_URL`, and `GROQ_MODEL=llama3-70b-8192`.
- Enforce JSON-only prompts.
- Strip markdown/code fences from model output.
- Decode JSON safely.
- Validate required keys and types.
- Log requests/results/failures to `ai_job_logs`.
- Throw controlled `AiResponseException` on malformed JSON.

**Important rule**

Only queued jobs may call `GroqService`.

---

### 8.8 `PdfCatalogService`

**Responsibilities**

- Validate and store PDF upload.
- Parse text using `smalot/pdfparser`.
- Reject empty/unparseable PDF with friendly error.
- Normalize extracted text.
- Chunk text if it exceeds 3000 words.
- Dispatch AI extraction jobs per chunk.
- Stage extracted rows into `catalog_import_items`.
- Mark duplicate ISBN rows.
- Confirm selected rows and bulk insert books.
- Skip duplicate ISBNs without error.

---

### 8.9 `RecommendationService` — Bonus

**Responsibilities**

- Use borrow history to recommend 5 existing catalog books.
- Cache recommendations per member for 24 hours.
- Fallback to popular/high-rated books if Groq fails.
- Return `BookResource::collection()`.

---

### 8.10 `RiskScoringService` — Bonus

**Responsibilities**

- Generate Low/Medium/High risk badge for return likelihood.
- Use member borrow history, overdue counts, outstanding fines, and active borrow state.
- Refresh daily through scheduler.
- Persist `risk_level`, `risk_reason`, `risk_refreshed_at`.
- Fallback to deterministic heuristic if Groq fails.

---

## 9. FormRequest Plan

Every POST/PUT endpoint must use a dedicated FormRequest.

| Request Class | Used By | Key Rules |
|---|---|---|
| `RegisterRequest` | API/web register | name required, email unique, password min 8 |
| `LoginRequest` | API/web login | email required, password required |
| `StoreBookRequest` | create book | title, author required; image max; copies numeric; ISBN unique |
| `UpdateBookRequest` | update book | sometimes fields; ISBN unique except current; image max |
| `StoreCategoryRequest` | create category | name required unique |
| `UpdateCategoryRequest` | update category | name unique except current |
| `StoreMemberRequest` | create member | user info, membership expiry required |
| `UpdateMemberRequest` | update member | expiry date valid |
| `StoreBorrowRequest` | issue borrow | member_id exists, book_id exists |
| `ReturnBorrowRequest` | return book | optional return date, server validates borrow state |
| `StoreReservationRequest` | create reservation | book_id exists |
| `StoreReviewRequest` | create review | book_id exists, rating 1–5, comment optional |
| `StoreCatalogImportRequest` | upload PDF | file required, mimes:pdf, max:10240 KB |
| `ConfirmCatalogImportRequest` | confirm import | selected item IDs array |
| `BookAiFillRequest` | AI auto-fill | optional force boolean |

---

## 10. API Resource Plan

All JSON responses must use Resources.

| Resource | Includes |
|---|---|
| `UserResource` | id, name, email, role |
| `AuthTokenResource` | token, user |
| `BookResource` | id, title, author, ISBN, genre, description, cover_url, copies, categories, avg_rating, review_count, ai_status |
| `CategoryResource` | id, name, slug |
| `MemberResource` | id, user, member_code, expiry, fine_total, active_borrows_count, risk badge |
| `BorrowResource` | id, member, book, borrowed_at, due_date, returned_at, status, fine_amount |
| `ReservationResource` | id, member, book, status, reserved_at, notified_at, expires_at |
| `ReviewResource` | id, member, book, rating, comment, timestamps |
| `CatalogImportResource` | id, status, counts, items, summary |
| `CatalogImportItemResource` | extracted book row, selected state, duplicate flag |
| `RecommendationResource` | collection of `BookResource` |

---

## 11. Events, Listeners, Jobs, Notifications

### 11.1 Events

| Event | Trigger | Listener/Job |
|---|---|---|
| `BookCreated` | after book is created with title and author | dispatch `GenerateBookMetadata` |
| `BookReturned` | after borrow is returned | notify first pending reservation |

---

### 11.2 Jobs

| Job | Queue | Purpose |
|---|---|---|
| `GenerateBookMetadata` | `ai` | Groq fills genre, description, published year, categories |
| `ParsePdfCatalog` | `default` or `ai` | parse PDF and create chunks |
| `ExtractBooksFromChunk` | `ai` | Groq extracts JSON book rows from text chunk |
| `RefreshMemberRecommendations` | `ai` | bonus 5 recommendations |
| `RefreshOverdueRiskScores` | `ai` | bonus risk predictor |

**Job requirements**

- `$tries = 3`
- backoff values such as `[10, 30, 60]`
- failure handler updates logs/status
- no unhandled malformed JSON crash

---

### 11.3 Notifications

| Notification | Channels | Trigger |
|---|---|---|
| `ReservationAvailableNotification` | database + mail | first pending reservation after return |
| `BorrowOverdueNotification` | database + mail | daily scheduler for overdue reminders |

---

## 12. Scheduler Plan

Create command:

```bash
php artisan make:command LibraryDailyMaintenanceCommand
```

Register in `routes/console.php`:

```php
Schedule::command('library:daily-maintenance')->dailyAt('01:00');
```

### Daily command responsibilities

1. Mark active borrows past due date as `overdue`.
2. Recalculate projected fines for overdue borrows.
3. Send overdue reminder notifications.
4. Cancel reservations where `expires_at < now()` and status is `notified`.
5. Notify next pending reservation after cancellation when relevant.
6. Refresh AI risk scores if bonus AI #4 is implemented.
7. Optionally update dashboard health timestamp.

---

## 13. AI Feature Implementation

## 13.1 AI #1 — Auto Book Cataloger

**Acceptance criteria covered:** AC-44 to AC-47

### Flow

```text
Book created with title + author
  ↓
BookService stores book with ai_status=processing
  ↓
BookCreated event fires
  ↓
GenerateBookMetadata queued job is dispatched
  ↓
Job calls GroqService
  ↓
Groq returns JSON
  ↓
Response is validated
  ↓
Book genre, description, published_year, categories updated
  ↓
ai_status=completed
```

### Required JSON format

```json
{
  "genre": "string",
  "description": "string",
  "published_year": 2020,
  "suggested_categories": ["string"]
}
```

### Failure behavior

If Groq returns malformed JSON:

1. Do not crash request.
2. Do not write invalid fields.
3. Log to `ai_job_logs`.
4. Set `books.ai_status = failed`.
5. Allow librarian to retry.

### UI behavior

- Book card shows `Processing...` badge while `ai_status=processing`.
- Add/Edit form has AI Auto-Fill button.
- Button dispatches job and shows spinner/loading state.

---

## 13.2 AI #2 — PDF Book Catalog Ingestion

**Acceptance criteria covered:** AC-48 to AC-52

### Flow

```text
Librarian uploads PDF <= 10 MB
  ↓
StoreCatalogImportRequest validates mimes:pdf and size
  ↓
PDF stored in storage/app/public/catalog-imports or private temp disk
  ↓
ParsePdfCatalog job extracts text using smalot/pdfparser
  ↓
Text is chunked if > 3000 words
  ↓
ExtractBooksFromChunk jobs call Groq
  ↓
AI returns JSON array of books
  ↓
Rows saved to catalog_import_items
  ↓
Preview table shown
  ↓
Librarian deselects rows if needed
  ↓
Confirm selected rows
  ↓
Bulk insert books
  ↓
Duplicate ISBNs skipped without error
```

### Required AI JSON format

```json
[
  {
    "title": "string",
    "author": "string",
    "isbn": "string|null",
    "description": "string|null",
    "published_year": 2020
  }
]
```

### Validation

- Non-PDF rejected with 422.
- Files above 10 MB rejected with 422.
- Empty/unparseable PDF rejected with friendly validation error.
- Extracted rows missing title or author are skipped and logged.
- Duplicate ISBN rows are marked in preview and skipped on import.

---

## 13.3 AI #3 — Personalised Recommender — Bonus

**Acceptance criteria covered:** AC-53 to AC-54

### Flow

```text
Member opens /recommendations
  ↓
RecommendationService checks cache key recommendations:{member_id}
  ↓
If cache exists, return cached 5 books
  ↓
If cache missing, queued/on-demand job calls Groq
  ↓
Groq returns existing catalog book IDs
  ↓
IDs validated against database
  ↓
Cache result for 24 hours
```

### Required rule

Recommendations must come from the existing catalog only. Groq must not invent unavailable book records.

---

## 13.4 AI #4 — Overdue Risk Predictor — Bonus

**Acceptance criteria covered:** AC-55 to AC-56

### Flow

```text
Daily scheduler runs
  ↓
RefreshOverdueRiskScores job processes members
  ↓
RiskScoringService builds member borrowing summary
  ↓
Groq or heuristic returns Low / Medium / High + reason
  ↓
Member row updated
  ↓
Librarian member list displays risk badge
```

### Required display

Member list shows:

- member code;
- active borrows;
- fine total;
- risk badge if AI #4 is built.

---

## 14. Frontend Implementation Plan

### 14.1 Layout

Create:

```text
resources/views/layouts/app.blade.php
resources/views/components/nav.blade.php
resources/views/components/sidebar.blade.php
resources/views/components/flash.blade.php
resources/views/components/badge.blade.php
resources/views/components/form-error.blade.php
```

### 14.2 Required pages

| Page | Route | Required Content |
|---|---|---|
| Login | `/login` | inline validation errors, role redirect on success |
| Dashboard | `/dashboard` | total books, active borrows, overdue count, top genres chart |
| Book catalog | `/books` | searchable/filterable/paginated grid, availability badge |
| Book detail | `/books/{book}` | full info, AI summary, avg rating, review list |
| Add/Edit Book | `/books/create`, `/books/{book}/edit` | book form, cover upload, category attach, AI Auto-Fill button |
| PDF Import | `/catalog-imports/create` | upload form → preview table → confirm import |
| Member list | `/members` | member code, active borrows, fine total, risk badge if built |
| Member profile | `/members/{member}` | borrow history, active borrows with due dates, fines |
| Borrow form | `/borrows/create` | member selection, book selection, eligibility messages |
| Return form | `/borrows/{borrow}/return` | live fine calculation via Alpine fetch |
| Recommendations | `/recommendations` | 5 AI suggested books with cover and rating |

---

### 14.3 Alpine.js features

| Feature | Alpine Responsibility |
|---|---|
| Login validation | display inline errors rendered by Laravel |
| Search/filter form | optional instant query update or form submit |
| Cover preview | preview selected image before upload |
| AI Auto-Fill | show spinner and processing state after dispatch |
| PDF import | multi-step progress: upload, extracting, preview, confirm |
| Preview table | row selection/deselection |
| Live fine | fetch `/borrows/{borrow}/fine-preview` and update fine without reload |
| Confirmation modals | delete book/member, cancel reservation, return book |

---

## 15. Controller and File Map

### 15.1 Controllers

```text
app/Http/Controllers/Auth/LoginController.php
app/Http/Controllers/Auth/RegisterController.php
app/Http/Controllers/DashboardController.php
app/Http/Controllers/BookController.php
app/Http/Controllers/BookAiController.php
app/Http/Controllers/CategoryController.php
app/Http/Controllers/BookStockController.php
app/Http/Controllers/MemberController.php
app/Http/Controllers/BorrowController.php
app/Http/Controllers/BorrowFineController.php
app/Http/Controllers/ReservationController.php
app/Http/Controllers/ReviewController.php
app/Http/Controllers/CatalogImportController.php
app/Http/Controllers/RecommendationController.php
app/Http/Controllers/Api/V1/AuthController.php
app/Http/Controllers/Api/V1/BookController.php
app/Http/Controllers/Api/V1/MemberController.php
app/Http/Controllers/Api/V1/BorrowController.php
app/Http/Controllers/Api/V1/ReservationController.php
app/Http/Controllers/Api/V1/ReviewController.php
app/Http/Controllers/Api/V1/CatalogImportController.php
app/Http/Controllers/Api/V1/RecommendationController.php
```

---

### 15.2 Services

```text
app/Services/AuthService.php
app/Services/BookService.php
app/Services/CategoryService.php
app/Services/StockService.php
app/Services/MemberService.php
app/Services/BorrowService.php
app/Services/ReservationService.php
app/Services/ReviewService.php
app/Services/GroqService.php
app/Services/PdfCatalogService.php
app/Services/RecommendationService.php
app/Services/RiskScoringService.php
```

---

### 15.3 Requests

```text
app/Http/Requests/RegisterRequest.php
app/Http/Requests/LoginRequest.php
app/Http/Requests/StoreBookRequest.php
app/Http/Requests/UpdateBookRequest.php
app/Http/Requests/StoreCategoryRequest.php
app/Http/Requests/UpdateCategoryRequest.php
app/Http/Requests/StoreStockRequest.php
app/Http/Requests/ReceiveStockRequest.php
app/Http/Requests/StoreMemberRequest.php
app/Http/Requests/UpdateMemberRequest.php
app/Http/Requests/StoreBorrowRequest.php
app/Http/Requests/ReturnBorrowRequest.php
app/Http/Requests/StoreReservationRequest.php
app/Http/Requests/StoreReviewRequest.php
app/Http/Requests/BookAiFillRequest.php
app/Http/Requests/StoreCatalogImportRequest.php
app/Http/Requests/ConfirmCatalogImportRequest.php
```

---

### 15.4 Resources

```text
app/Http/Resources/AuthTokenResource.php
app/Http/Resources/UserResource.php
app/Http/Resources/BookResource.php
app/Http/Resources/CategoryResource.php
app/Http/Resources/MemberResource.php
app/Http/Resources/BorrowResource.php
app/Http/Resources/ReservationResource.php
app/Http/Resources/ReviewResource.php
app/Http/Resources/CatalogImportResource.php
app/Http/Resources/CatalogImportItemResource.php
```

---

### 15.5 Jobs, Events, Notifications, Commands

```text
app/Events/BookCreated.php
app/Events/BookReturned.php
app/Jobs/GenerateBookMetadata.php
app/Jobs/ParsePdfCatalog.php
app/Jobs/ExtractBooksFromChunk.php
app/Jobs/RefreshMemberRecommendations.php
app/Jobs/RefreshOverdueRiskScores.php
app/Notifications/ReservationAvailableNotification.php
app/Notifications/BorrowOverdueNotification.php
app/Console/Commands/LibraryDailyMaintenanceCommand.php
```

---

## 16. Implementation Phases

### Phase 0 — Project Setup

**Objective:** Create Laravel 11 app foundation.

**Tasks**

```bash
composer create-project laravel/laravel adaptive-library
cd adaptive-library
composer require laravel/sanctum smalot/pdfparser
php artisan vendor:publish --provider="Laravel\Sanctum\SanctumServiceProvider"
```

**Deliverables**

- Laravel 11 app boots.
- Git initialized.
- `.env.example` prepared.

---

### Phase 1 — Environment, Queue, Storage, Scheduler Foundation

**Objective:** Set up required infrastructure early.

**Tasks**

```bash
php artisan queue:table
php artisan queue:batches-table
php artisan queue:failed-table
php artisan make:notifications-table
php artisan session:table
php artisan cache:table
php artisan storage:link
```

**Config**

```env
QUEUE_CONNECTION=database
FILESYSTEM_DISK=public
SESSION_DRIVER=database
CACHE_STORE=database
GROQ_MODEL=llama3-70b-8192
```

---

### Phase 2 — Database Migrations

**Objective:** Create all domain tables.

**Tasks**

- Add `role` to users.
- Create books.
- Create categories.
- Create book_category.
- Create members.
- Create borrows.
- Create reservations.
- Create reviews.
- Create book_stocks.
- Create catalog_imports.
- Create catalog_import_items.
- Create ai_job_logs.
- Run `php artisan migrate:fresh`.

---

### Phase 3 — Authentication and Roles

**Covers:** AC-01 to AC-07

**Tasks**

- Build API register/login/logout using Sanctum.
- Build web login/register/logout.
- Ensure API routes are `/api/v1/...`.
- Ensure password hashing.
- Add role enum.
- Add role-aware redirects.
- Ensure protected API route returns 401 without token.

**Validation**

- Register returns token.
- Login returns token.
- Logout revokes token.
- Password is hashed.
- Admin/librarian/member redirect correctly.

---

### Phase 4 — Policies and Authorization Spine

**Covers:** AC-69, TC-01, TC-02

**Tasks**

- Create all policies.
- Register policies.
- Apply `$this->authorize()` in controllers.
- Add tests for guest dashboard and member cannot create book.
- Grep controllers for `$user->role` and remove any role checks.

---

### Phase 5 — Book Management CRUD

**Covers:** AC-08 to AC-18

**Tasks**

- Implement Book model, service, controller, resources, requests.
- Implement cover upload to public storage disk.
- Implement category pivot attach/sync.
- Implement 15-per-page pagination.
- Implement search by title, author, ISBN.
- Implement filter by category and availability.
- Implement book detail with categories and avg rating.
- Implement delete cascade for borrows and reservations.
- Block issuing when available copies are 0.

---

### Phase 6 — Member Management

**Covers:** AC-19 to AC-25

**Tasks**

- Create member linked to user.
- Generate unique `LIB-#####` code.
- Update membership expiry.
- Show full borrow history and active borrows.
- Block expired members from borrowing.
- Show outstanding fine total.
- Implement member delete cascade behavior.

---

### Phase 7 — Borrow and Return Workflow

**Covers:** AC-26 to AC-34, AC-17, AC-18, AC-73

**Tasks**

- Build issue flow with eligibility checks.
- Build return flow.
- Implement due date +14 days.
- Implement 3-active-borrow block.
- Implement outstanding fine > $5 block.
- Implement fine at $0.50/day overdue, rounded up.
- Implement live fine endpoint.
- Wrap issue/return in `DB::transaction()`.
- Use row lock on book record.
- Update available copies.
- Fire `BookReturned` event.

---

### Phase 8 — Reservations

**Covers:** AC-35 to AC-39, AC-36, AC-37, AC-38

**Tasks**

- Allow members to reserve books with `available_copies = 0`.
- Prevent duplicate reservations.
- Cancel own pending reservation.
- On return, notify first pending reservation via DB notification.
- Set `notified_at` and `expires_at`.
- Scheduler cancels unfulfilled notified reservations after 48 hours.

---

### Phase 9 — Reviews and Ratings

**Covers:** AC-40 to AC-43

**Tasks**

- Create reviews only for returned borrowed books.
- Validate rating 1–5.
- Optional comment.
- Enforce one review per member/book.
- Show average rating and review count on book detail.

---

### Phase 10 — AI Foundation and Auto Book Cataloger

**Covers:** AC-44 to AC-47, AC-70, AC-71

**Tasks**

- Build `GroqService`.
- Build JSON extraction/validation helper.
- Build `BookCreated` event.
- Build `GenerateBookMetadata` job.
- Dispatch job through event only.
- No direct AI calls in controllers.
- Log malformed JSON and skip gracefully.
- Show Processing badge.

---

### Phase 11 — PDF Book Catalog Ingestion

**Covers:** AC-48 to AC-52, AC-62

**Tasks**

- Build PDF upload page.
- Validate max 10 MB and PDF only.
- Parse with `smalot/pdfparser`.
- Chunk extracted text over 3000 words.
- Dispatch Groq extraction jobs.
- Save extracted rows to preview table.
- Allow deselection.
- Bulk insert selected rows.
- Skip duplicate ISBNs without error.

---

### Phase 12 — Dashboard and Frontend Completion

**Covers:** AC-57 to AC-65

**Tasks**

- Login page with inline errors.
- Dashboard stats: total books, active borrows, overdue count, top genres chart.
- Searchable/filterable book catalog grid with availability badge.
- Book detail page with AI summary, rating, reviews.
- Add/Edit Book form with AI Auto-Fill button.
- PDF Import upload-preview-confirm flow.
- Member list and profile.
- Borrow/Return live fine calculation.

---

### Phase 13 — Bonus AI Features

**Covers:** AC-53 to AC-56, AC-66

**Tasks**

- Build recommendations page with 5 AI-suggested existing books.
- Cache recommendations per member for 24 hours.
- Build daily risk predictor.
- Show Low/Medium/High badge on member list.

---

### Phase 14 — Technical Hardening

**Covers:** AC-67 to AC-76

**Tasks**

- Verify every POST/PUT has FormRequest.
- Verify every JSON response uses Resource.
- Verify Policies own authorization.
- Verify BookCreated and BookReturned events registered.
- Verify all Groq calls are queued.
- Verify daily scheduler works.
- Verify DB transactions in borrow/return.
- Verify email + database notifications.
- Build seeders.
- Finalize `.env.example`.

---

### Phase 15 — Testing and QA

**Covers:** TC-01 to TC-10

**Tasks**

- Write minimum 8 required feature tests.
- Add bonus tests for BookCreated queue and PDF rejection.
- Use `RefreshDatabase`.
- Use `Storage::fake()` for uploads.
- Use `Queue::fake()` for queued jobs.
- Use `Notification::fake()` for notifications.
- Use `Http::fake()` for Groq API.

---

## 17. Seeder Plan

`php artisan migrate:fresh --seed` must create:

| Data | Quantity |
|---|---:|
| Admin user | 1 |
| Librarian user | 1 |
| Member users | 3 |
| Member profiles | 3 |
| Books | 20 |
| Categories | 5 |
| Returned borrows | several |
| Active borrows | several |
| Overdue borrow | at least 1 |
| Pending reservation | at least 1 |
| Reviews | several |
| Stock records | upcoming, new, available, unavailable examples |

### Suggested demo credentials

```text
admin@library.test / password
librarian@library.test / password
member1@library.test / password
member2@library.test / password
member3@library.test / password
```

---

## 18. Testing Plan

### 18.1 Required feature tests

| Test ID | Test | Expected |
|---|---|---|
| TC-01 | Guest cannot access dashboard | 302 redirect to login |
| TC-02 | Member cannot create book | 403 forbidden |
| TC-03 | Librarian can issue book | 201 response; borrow created |
| TC-04 | Issuing fails if member already has 3 active borrows | 422 with message |
| TC-05 | Fine calculates correctly at $0.50/day | 5 days late = 2.50 |
| TC-06 | Expired member cannot borrow | 422 |
| TC-07 | Return dispatches notification to next pending reservation | notification dispatched |
| TC-08 | Member can review only returned borrowed book | invalid attempt gets 422 or 403 |

### 18.2 Bonus tests

| Test ID | Test | Expected |
|---|---|---|
| TC-09 | BookCreated dispatches GenerateBookMetadata queued job | `Queue::assertPushed` |
| TC-10 | PDF upload rejects non-PDF and >10 MB files | both return 422 |

### 18.3 Additional recommended tests

| Area | Test |
|---|---|
| Auth | register/login/logout token lifecycle |
| API | protected route returns 401 without token |
| Passwords | DB password is hashed |
| Books | cover stored, category pivot sync, search/filter, 15 pagination |
| Member | member code uniqueness, expiry update |
| Borrow | no borrow if zero copies, >$5 fine block, transaction rollback |
| Return | available copies increment, fine stored, BookReturned event fired |
| Reservation | no duplicate active reservation, expiry sets cancelled |
| Reviews | one review per member/book |
| AI | malformed JSON logged and skipped |
| PDF | duplicate ISBN skipped without exception |
| Scheduler | overdue borrows marked overdue |
| Notifications | database + mail log generated |
| Resources | no raw arrays in API controllers |
| Policies | no controller role checks |

---

## 19. QA Acceptance Checklist

### Authentication

- [ ] `POST /api/v1/register` returns Sanctum token.
- [ ] `POST /api/v1/login` returns Sanctum token.
- [ ] `POST /api/v1/logout` revokes token.
- [ ] Protected API route without token returns 401.
- [ ] Passwords are bcrypt hashed.
- [ ] Roles exist in users table.
- [ ] Login redirects by role.

### Books

- [ ] Admin/librarian can create book.
- [ ] Cover uploads to `storage/app/public/covers`.
- [ ] Categories attach through pivot.
- [ ] Book list paginates 15 per page.
- [ ] Book detail includes categories and average rating.
- [ ] Admin/librarian can update book fields and replace cover.
- [ ] Admin/librarian can delete book and cascade related borrows/reservations.
- [ ] Search works by title, author, ISBN.
- [ ] Filter by category and availability works.
- [ ] `available_copies` changes correctly on borrow/return.
- [ ] Book cannot be issued when available copies are zero.

### Members

- [ ] Admin/librarian can create linked member account.
- [ ] `member_code` generated uniquely.
- [ ] Membership expiry can be updated.
- [ ] Borrow history and active borrows are visible.
- [ ] Expired member cannot borrow.
- [ ] Fine total displays in profile.

### Borrow/Return

- [ ] Issue sets borrowed_at, due_date +14 days, status active.
- [ ] 3 active borrow limit works.
- [ ] Fine > $5 block works.
- [ ] Return sets returned_at and status returned.
- [ ] Fine is $0.50/day overdue, rounded up.
- [ ] Live fine updates through Alpine fetch without reload.
- [ ] Daily scheduler marks overdue borrows.
- [ ] Borrow/return uses DB transactions.
- [ ] Borrow records list shows member/book details.

### Reservations

- [ ] Member can reserve unavailable book.
- [ ] Return notifies first pending reservation through DB notification.
- [ ] Expired reservation becomes cancelled after 48 hours.
- [ ] Member can cancel own pending reservation.
- [ ] Duplicate reservation is blocked.

### Reviews

- [ ] Review allowed only after borrowed and returned.
- [ ] Rating validates 1–5.
- [ ] Optional comment is supported.
- [ ] Duplicate review blocked.
- [ ] Book detail shows average rating and review count.

### AI

- [ ] Book creation with title/author dispatches queued Groq job.
- [ ] Job is dispatched by `BookCreated` event, not called by controller.
- [ ] AI response is validated as JSON.
- [ ] Malformed AI response is logged and skipped gracefully.
- [ ] Book card shows Processing badge.
- [ ] PDF upload rejects non-PDF and >10 MB.
- [ ] PDF text over 3000 words is chunked.
- [ ] AI PDF response is JSON array of books.
- [ ] Preview table allows deselection.
- [ ] Confirm imports selected rows and skips duplicate ISBNs.
- [ ] Bonus recommendations return 5 cached books.
- [ ] Bonus risk score refreshes daily.

### Frontend

- [ ] Login page shows inline errors.
- [ ] Dashboard shows required stats.
- [ ] Catalog is searchable/filterable/paginated.
- [ ] Book detail has full info, AI summary, ratings, reviews.
- [ ] Add/Edit Book has AI Auto-Fill.
- [ ] PDF Import has upload → preview → confirm.
- [ ] Member list shows code, borrows, fine, risk badge if built.
- [ ] Member profile shows history, active borrows, fines.
- [ ] Borrow/Return form has live fine.
- [ ] Recommendations page shows 5 books if bonus built.

### Technical

- [ ] Every POST/PUT uses FormRequest.
- [ ] Every JSON response uses Resource.
- [ ] Authorization checks live in Policies.
- [ ] No role checks in controllers.
- [ ] BookCreated and BookReturned events are registered.
- [ ] All Groq calls are queued jobs.
- [ ] Daily command updates overdue/fines/risk.
- [ ] Borrow/return mutations use DB transactions.
- [ ] Email + database notifications are sent.
- [ ] Seeders provide required demo data.
- [ ] `.env.example` exists.
- [ ] Real `.env` and API keys are not committed.

---

## 20. Artisan Commands and Setup Commands

```bash
# Install dependencies
composer require laravel/sanctum smalot/pdfparser

# Publish Sanctum migration/config
php artisan vendor:publish --provider="Laravel\Sanctum\SanctumServiceProvider"

# Environment
cp .env.example .env
php artisan key:generate

# Queue, cache, session, notification tables
php artisan queue:table
php artisan queue:batches-table
php artisan queue:failed-table
php artisan cache:table
php artisan session:table
php artisan make:notifications-table

# Migrate and seed
php artisan migrate:fresh --seed

# Storage link
php artisan storage:link

# Run app
php artisan serve

# Run queue worker
php artisan queue:work --queue=ai,default --tries=3

# Run scheduler in development
php artisan schedule:work

# Run tests
php artisan test
```

---

## 21. Required `.env.example`

```env
APP_NAME="Adaptive Library"
APP_ENV=local
APP_KEY=
APP_DEBUG=true
APP_URL=http://localhost

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=adaptive_library
DB_USERNAME=root
DB_PASSWORD=

SESSION_DRIVER=database
QUEUE_CONNECTION=database
CACHE_STORE=database
FILESYSTEM_DISK=public

SANCTUM_STATEFUL_DOMAINS=localhost,127.0.0.1

MAIL_MAILER=log
MAIL_FROM_ADDRESS="library@example.test"
MAIL_FROM_NAME="Adaptive Library"

GROQ_API_KEY=your_groq_api_key_here
GROQ_BASE_URL=https://api.groq.com/openai/v1
GROQ_MODEL=llama3-70b-8192
GROQ_TIMEOUT=30
```

---

## 22. Risk Register

| Risk | Level | Mitigation |
|---|---|---|
| Groq malformed JSON | High | Strict JSON validation, log, skip, never write invalid data |
| Groq rate limits | Medium | Queues, backoff, retries, chunking |
| Controller calls AI directly | High | Architecture rule, test/grep controllers |
| Copy count race condition | High | `DB::transaction()` + `lockForUpdate()` |
| Queue worker not running | High | README warning, dashboard health check |
| Scheduler not running | High | README cron docs, manual command, last-run timestamp |
| PDF parsing fails for scanned PDFs | Medium | Friendly error; OCR is future enhancement only |
| Duplicate ISBN import | Medium | Pre-check + in-batch dedupe, skip without error |
| Authorization gaps | High | Policies only, policy tests, no controller role checks |
| File upload security | Medium | FormRequest MIME/size rules, randomized filenames |
| Pagination mismatch | Medium | Use 15 per page as exam states |
| Reservation status mismatch | Medium | Expiry sets `cancelled`, not `expired` |
| Model mismatch | Low/Medium | Default `.env.example` uses `llama3-70b-8192` |

---

## 23. AdaptiveHub Books Integration Readiness

This section is optional for the coding exam but important if the project will later connect to AdaptiveHub Books.

### Recommended integration fields

Add only after the core exam system passes:

```text
books.adaptivehub_book_id nullable
books.school_id nullable
books.subject_id nullable
books.grade_level_id nullable
books.school_year_id nullable
books.source_type enum: library_catalog, adaptivehub_book, supplier_pdf
```

### Reusable modules for AdaptiveHub

1. Catalog metadata.
2. Cover/category/search/filter UI.
3. PDF ingestion pipeline.
4. AI metadata enrichment.
5. Recommendation logic.

### Modules that need domain adaptation before AdaptiveHub use

1. Generic library members vs AdaptiveHub students/teachers.
2. Borrowing/fines vs LMS book assignment/access.
3. Reservations vs class/subject enrollment.
4. Librarian role vs school admin/teacher roles.

Do not connect the library system directly into AdaptiveHub production data until the role model, school-year scope, subject mapping, and book-content relationship are explicitly defined.

---

## 24. Completion Definition

The project is ready for acceptance when:

1. AC-01 to AC-76 are implemented or explicitly marked as bonus where applicable.
2. TC-01 to TC-08 pass with `RefreshDatabase`.
3. TC-09 and TC-10 pass if bonus tests are implemented.
4. `php artisan migrate:fresh --seed` produces the required demo dataset.
5. `php artisan queue:work --queue=ai,default --tries=3` processes AI and notifications.
6. `php artisan schedule:run` updates overdue borrows, fines, reservations, and risk scores if built.
7. No real API keys are committed.
8. README contains setup, queue, scheduler, Groq, storage, and test instructions.
9. Controllers are thin and policy-driven.
10. AI and long-running tasks are queued only.

---

## 25. Final Developer Handoff Notes

Build in this order:

```text
Project setup
  ↓
Schema + infrastructure
  ↓
Auth + roles + policies
  ↓
Books + categories
  ↓
Members
  ↓
Borrow/return
  ↓
Reservations
  ↓
Reviews
  ↓
AI Auto Cataloger
  ↓
PDF Ingestion
  ↓
Frontend polish
  ↓
Bonus AI recommender/risk predictor
  ↓
Tests + README + QA
```

Most important implementation checks before final submission:

- API route prefix must be `/api/v1`.
- Book pagination must be 15 per page.
- `GROQ_MODEL` must default to `llama3-70b-8192`.
- Reservation expiry must set `status=cancelled`.
- Book delete must cascade related borrows and reservations.
- No controller should directly call Groq.
- Borrow/return must use transactions.
- Feature tests must use `RefreshDatabase`.

