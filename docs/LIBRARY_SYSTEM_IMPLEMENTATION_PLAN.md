# AI-Powered Library Management System — Implementation Plan

**Project:** Adaptive Library (Existing Library System Upgrade)
**Stack:** Laravel 11 · PHP 8.2+ · MySQL 8 (Laragon) · Blade + Alpine.js · Laravel Sanctum · Laravel Policies · Database Queues · Groq AI (Guzzle) · Local Storage · `smalot/pdfparser`
**Document type:** Developer-ready implementation blueprint
**Prepared:** 2026-06-30
**Acceptance baseline:** `Library_System_Exam.pdf` (modules A–K, technical requirements, feature-test plan, grading criteria)

> **AUDIT RESULT — READ FIRST.** The connected project folder (`Adaptive Library`) was **empty at audit time** (0 files). There is no existing Laravel application, migrations, routes, controllers, models, tests, queue config, or AI logic to preserve. This plan therefore treats the system as **greenfield**: every module's current status is **Missing**, and the plan is a from-scratch build guide for a fresh Laravel 11 install targeting the connected folder. If a real codebase is later connected, re-run the Phase 0 audit and downgrade affected statuses from *Missing* to *Existing / Partial / Needs Refactor* accordingly.

---

## Table of Contents

1. [Executive Summary](#1-executive-summary)
2. [Current Codebase Findings](#2-current-codebase-findings)
3. [Acceptance Criteria Coverage Matrix](#3-acceptance-criteria-coverage-matrix)
4. [Proposed Target Architecture](#4-proposed-target-architecture)
5. [Database Implementation Plan](#5-database-implementation-plan)
6. [Model and Relationship Plan](#6-model-and-relationship-plan)
7. [Route Plan](#7-route-plan)
8. [Controller, Service, and FormRequest Plan](#8-controller-service-and-formrequest-plan)
9. [Role and Authorization Plan](#9-role-and-authorization-plan)
10. [Book Management Implementation Plan](#10-book-management-implementation-plan)
11. [Stock Management Implementation Plan](#11-stock-management-implementation-plan)
12. [Member Management Implementation Plan](#12-member-management-implementation-plan)
13. [Borrow and Return Workflow Plan](#13-borrow-and-return-workflow-plan)
14. [Reservation Workflow Plan](#14-reservation-workflow-plan)
15. [Reviews and Ratings Plan](#15-reviews-and-ratings-plan)
16. [AI Implementation Plan](#16-ai-implementation-plan)
17. [Frontend Design and UX Plan](#17-frontend-design-and-ux-plan)
18. [Testing Plan](#18-testing-plan)
19. [Seeder and Demo Data Plan](#19-seeder-and-demo-data-plan)
20. [Implementation Phases](#20-implementation-phases)
21. [File-by-File Implementation Map](#21-file-by-file-implementation-map)
22. [Artisan Commands and Setup Commands](#22-artisan-commands-and-setup-commands)
23. [Environment Variables](#23-environment-variables)
24. [QA Checklist](#24-qa-checklist)
25. [Risks and Mitigation](#25-risks-and-mitigation)
26. [Final Developer Handoff](#26-final-developer-handoff)

---

## 1. Executive Summary

### Goal
Deliver a complete **AI-Powered Library Management System** on Laravel 11 that satisfies every acceptance criterion in the exam specification: role-based authentication (admin/librarian/member) with session web auth and Sanctum API tokens; full book CRUD with covers, categories, search, filtering and copy-count integrity; a four-state stock system with scheduled overdue handling; member lifecycle with auto-generated codes and fines; a transactional borrow/return workflow with live fine calculation; reservations with notification and 48-hour expiry; eligibility-gated reviews; and four AI features powered by Groq through **queued jobs only** — Auto Book Cataloger, PDF Catalog Ingestion, Personalized Recommender (bonus), and Overdue Risk Predictor (bonus). The frontend is **Blade + Alpine.js only** (no Vue/React).

Because the target folder is empty, this is a build-from-zero engagement. The architecture is designed so that business logic lives in **services**, authorization in **Policies**, validation in **FormRequest** classes, JSON shaping in **API Resources**, and all AI/long-running work in **queued jobs** on the database driver — exactly as the spec's Technical Requirements (module J) demand.

### Highest-risk areas
1. **Groq AI reliability (malformed JSON).** Every AI feature depends on parsing model output. A strict JSON-extraction + schema-validation layer with graceful skip-and-log is mandatory; without it, a single bad response can poison cataloging or PDF imports. *Risk: High.*
2. **Concurrency on copy counts (borrow/return).** Two librarians issuing the last copy simultaneously can drive `available_copies` negative. Requires `DB::transaction` + `lockForUpdate` row locks. *Risk: High.*
3. **Queue worker / scheduler not running in the grader's environment.** AI metadata, reservation notifications, overdue marking, and fines all depend on a running worker and `schedule:work`/cron. Must be documented loudly and seeded with a synchronous fallback for demos. *Risk: High.*
4. **PDF ingestion edge cases.** 10 MB cap, non-PDF rejection, >3000-word chunking, duplicate-ISBN skip. Large catalogs multiply Groq calls and token usage. *Risk: Medium-High.*
5. **Authorization gaps.** Spec explicitly forbids role checks inside controllers; all gating must be in Policies and verified by policy tests. *Risk: Medium.*

### Recommended implementation sequence
Schema → Auth/roles/policies → Book & category CRUD → Stock → Members → Borrow/Return → Reservations → Reviews → AI service + Auto Cataloger → PDF ingestion → Frontend polish → Tests/QA → Docs/deploy. Stand up the **queue worker and scheduler in Phase 1** (not at the end) so every async feature is exercised continuously. Build the **GroqService + JSON-validation harness once** (Phase 9 start) and reuse it across all four AI features.

---

## 2. Current Codebase Findings

| Area | Observed state |
|------|----------------|
| Repository | Connected folder `Adaptive Library` contained **0 files** at audit. |
| Framework / Laravel version | None installed. Target: **Laravel 11.x**. |
| PHP version | Not present. Target: **PHP 8.2+** (Laravel 11 minimum). |
| Package dependencies | No `composer.json`. To add: `laravel/sanctum`, `smalot/pdfparser`, `guzzlehttp/guzzle` (ships with framework HTTP client), `laravel/tinker`. |
| Frontend setup | None. Target: Blade + Alpine.js (via CDN or Vite), Tailwind optional for utility styling. |
| Routes (`web.php`, `api.php`) | **Missing.** No route groups, middleware, or resource routes exist. |
| Authentication | **Missing.** No login/register/logout, no Sanctum, no `role` column. |
| Database (migrations/seeders/factories) | **Missing.** No migrations, no tables, no foreign keys, no pivots, no indexes. |
| Models & relationships | **Missing.** No `User`, `Book`, `Category`, `Member`, `Borrow`, `Reservation`, `Review`, `BookStock`. |
| Controllers & services | **Missing.** No controllers, no service layer, no FormRequests, no Resources. |
| Frontend views | **Missing.** No Blade layouts, dashboard, catalog, detail, member, stock, or AI pages. |
| Async infra (jobs/events/listeners/queue) | **Missing.** No jobs, events, listeners; queue driver unconfigured. |
| AI integration | **Missing.** No Groq service, no Guzzle/HTTP client usage, no queued AI jobs. |
| Tests | **Missing.** No feature/unit tests, no `RefreshDatabase` usage. |
| README / setup docs | **Missing.** No environment, queue, scheduler, Groq, or storage-link instructions. |

**Conclusion:** Net-new build. There is nothing to refactor or preserve; the priority is correct foundations (schema, policies, service layer, queue) before feature work.

---

## 3. Acceptance Criteria Coverage Matrix

Status legend: **Existing** · **Partial** · **Missing** · **Needs Refactor** · **Unknown**. All rows are **Missing** (greenfield). Priority: **Must / Should / Could**. AC IDs use the spec's module letters (A–K) with numbered sub-items.

| Module | AC IDs | Current Status | Current Files Found | Required Changes | Risk | Priority | Notes |
|--------|--------|----------------|---------------------|------------------|------|----------|-------|
| A. Auth & Roles | A1–A8 | Missing | none | Sanctum install; register/login/logout (web+API); `role` enum; bcrypt; role redirects; 401 on protected API | Med | Must | Foundation for all gating. |
| B. Book Management | B1–B14 | Missing | none | Book CRUD, cover upload to `public` disk, category pivot, pagination, search, filters, copy inc/dec, block issue at 0 | Med | Must | Core domain. |
| C. Stock Management | C1–C12 | Missing | none | `book_stocks` table, 4 states, expected/received dates, receive flow, badges, filters, history, widget, scheduler | Med | Must | Drives catalog badges. |
| D. Member Management | D1–D9 | Missing | none | Member↔User link, `LIB-#####` code, expiry, history, active borrows, fines, cascade | Med | Must | Gates borrowing. |
| E. Borrow/Return | E1–E13 | Missing | none | Issue/return, 14-day due, statuses, 3-borrow cap, $5 fine block, $0.50/day fine, live preview, DB transactions, scheduler | High | Must | Concurrency-critical. |
| F. Reservations | F1–F7 | Missing | none | Reserve unavailable, pending, notify next on return, DB notification, 48h expiry, cancel own, no duplicates | Med | Must | Depends on return flow. |
| G. Reviews | G1–G5 | Missing | none | Borrowed-and-returned eligibility, 1–5 rating, optional comment, one-per-member-per-book, avg + count | Low | Must | Straightforward. |
| H1. AI Auto Cataloger | H1.1–H1.7 | Missing | none | `BookCreated` event → queued job → Groq → genre/description/year/categories; JSON validate; processing badge | High | Must | No sync AI in controller. |
| H2. AI PDF Ingestion | H2.1–H2.10 | Missing | none | ≤10MB PDF upload, reject non-PDF, parse, chunk >3000 words, queued Groq, preview, deselect, bulk insert, skip dup ISBN | High | Must | Heaviest AI feature. |
| H3. AI Recommender | H3.1–H3.3 | Missing | none | 5 suggestions from catalog by borrow history, cached 24h/member | Med | Could | Bonus. |
| H4. AI Risk Predictor | H4.1–H4.3 | Missing | none | Low/Med/High badge, daily refresh, reason | Med | Could | Bonus. |
| I. Frontend | I1–I13 | Missing | none | Blade+Alpine dashboard, catalog grid, detail, forms, stock page, PDF flow, member pages, live fine, recs | Med | Must | No Vue/React. |
| J. Technical | J1–J13 | Missing | none | FormRequests, Resources, Policies, events, queued AI, scheduler, transactions, notifications, seeders, `.env.example` | High | Must | Cross-cutting. |
| K. Feature Tests | K1–K12 | Missing | none | 12 required tests + policy/AI/queue/scheduler/upload tests with `RefreshDatabase` | Med | Must | Grading-weighted. |

---

## 4. Proposed Target Architecture

### Backend architecture (layered)
```
HTTP (Blade controllers + API controllers)
   │  thin: resolve request, authorize via Policy, delegate to Service, return view/Resource
   ▼
Service layer  (App\Services\*)
   │  all business rules: copy-count math, fine calc, member code gen, stock state, AI orchestration
   ▼
Domain models + Eloquent (App\Models\*)  ── Events (BookCreated, BookReturned)
   │                                          └─► Listeners ─► dispatch Queued Jobs
   ▼
MySQL 8 (transactions, row locks, indexes)        Queue (database driver) ─► Jobs (Groq, PDF, notify)
```

### Web vs API routes
- **Web routes** (`routes/web.php`): session-authenticated Blade UI behind `auth` + role-aware Policies. Catalog, dashboard, book/stock/member management, borrow/return, reservations, reviews, AI pages, live-fine endpoint.
- **API routes** (`routes/api.php`): Sanctum token-authenticated JSON. `auth:sanctum` middleware; returns **401** without a valid token. Mirrors core resources via API Resource classes (`BookResource`, `BorrowResource`, etc.).

### Service layer
`AuthService`, `BookService`, `StockService`, `MemberService`, `BorrowService`, `ReservationService`, `ReviewService`, `GroqService`, `PdfCatalogService`, `RecommendationService`, `RiskScoringService`. Controllers never contain business rules or role checks.

### Policy layer
`BookPolicy`, `BookStockPolicy`, `MemberPolicy`, `BorrowPolicy`, `ReservationPolicy`, `ReviewPolicy`, `PdfImportPolicy`. Registered in `AuthServiceProvider`; enforced with `$this->authorize()` / `Gate` / `can` middleware.

### Event / Job / Listener architecture
- `BookCreated` → `GenerateBookMetadata` (queued job, Groq Auto Cataloger).
- `BookReturned` → `NotifyNextReservation` (queued listener/job → DB + mail notification).
- PDF flow: `ParsePdfCatalog` (parse + chunk) → fans out `ExtractBooksFromChunk` jobs (Groq) → results aggregated for preview.
- AI bonus: `RefreshRecommendations`, `RefreshOverdueRiskScores` (scheduled).

### Queue architecture
Database driver (`QUEUE_CONNECTION=database`); `jobs`, `job_batches`, `failed_jobs` tables via `php artisan queue:table`. Dedicated queues: `ai` (Groq), `default` (notifications). Retry/backoff and `failed()` handlers on every job.

### Scheduler architecture
`routes/console.php` (Laravel 11 scheduling) runs a single daily command `library:daily-maintenance` (or discrete commands) that: marks overdue borrows, recalculates fines, expires reservations >48h, marks overdue/upcoming stock, and (bonus) refreshes risk scores. Invoked by `schedule:work` in dev or system cron in prod.

### Notification architecture
Laravel Notifications with **database** and **mail** channels. `ReservationAvailableNotification`, `BorrowOverdueNotification`. `notifications` table via `php artisan make:notifications-table`.

### File storage architecture
Local `public` disk (`storage/app/public`) symlinked via `storage:link`. Book covers under `covers/`; uploaded supplier PDFs under `catalog-imports/` (temporary, pruned after import).

### AI integration architecture
`GroqService` wraps the Laravel HTTP client (Guzzle) → `https://api.groq.com/openai/v1/chat/completions`. API key from `.env` only. Centralized: prompt building, request, timeout/retry, response extraction, **strict JSON validation**, structured logging. **No controller ever calls Groq directly** — only queued jobs invoke `GroqService`.

### PDF parsing architecture
`PdfCatalogService` uses `smalot/pdfparser` to extract text, normalizes whitespace, splits into ≤3000-word chunks, and enqueues one Groq extraction job per chunk. Aggregated candidate rows are staged for a preview/confirm step before bulk insert.

---

## 5. Database Implementation Plan

All tables use `bigIncrements` PK, `timestamps`, InnoDB, `utf8mb4`. FKs use `cascadeOnDelete`/`nullOnDelete` as noted. Index every FK and every column used in WHERE/ORDER/search.

### `users`
- **Purpose:** authentication + role identity for all actors.
- **Key columns:** `name`, `email` (unique), `password` (bcrypt), `role` ENUM(`admin`,`librarian`,`member`) default `member`, `email_verified_at`, `remember_token`.
- **Relationships:** `hasOne(Member)`; `hasMany(Borrow)` via member; reviews via member.
- **Indexes:** unique(`email`), index(`role`).
- **Validation notes:** email RFC + unique; password min 8; role in allowed set (admins only may assign non-member roles).

### `books`
- **Purpose:** catalog item master.
- **Key columns:** `title`, `author`, `isbn` (unique, nullable until known), `genre` (nullable — AI fills), `description` (text, nullable — AI fills), `cover_image` (nullable path), `published_year` (smallint, nullable), `total_copies` (uint default 0), `available_copies` (uint default 0), `ai_status` ENUM(`none`,`processing`,`completed`,`failed`) default `none`.
- **Relationships:** `belongsToMany(Category)` via `book_category`; `hasMany(BookStock)`, `hasMany(Borrow)`, `hasMany(Reservation)`, `hasMany(Review)`.
- **Indexes:** unique(`isbn`), index(`title`), index(`author`), index(`genre`), composite index(`available_copies`).
- **Cascade:** deleting a book cascades to `book_category`, `book_stocks`, `reviews`; **restrict** delete when active borrows/reservations exist (guard in service).
- **Validation:** ISBN-10/13 format; year ≤ current; copies ≥ 0; `available_copies` ≤ `total_copies` (invariant enforced in service).

### `categories`
- **Purpose:** classification taxonomy.
- **Key columns:** `name` (unique), `slug` (unique).
- **Relationships:** `belongsToMany(Book)`.
- **Indexes:** unique(`name`), unique(`slug`).

### `book_category` (pivot)
- **Purpose:** many-to-many books↔categories.
- **Key columns:** `book_id` FK cascade, `category_id` FK cascade.
- **Indexes:** unique(`book_id`,`category_id`) to prevent duplicate links.

### `book_stocks`
- **Purpose:** track incoming/active stock deliveries and per-delivery state.
- **Key columns:** `book_id` FK cascade, `quantity` (uint), `status` ENUM(`upcoming`,`new`,`available`,`unavailable`) default `upcoming`, `expected_date` (date, nullable), `received_date` (date, nullable), `notes` (nullable).
- **Relationships:** `belongsTo(Book)`.
- **Indexes:** index(`book_id`), index(`status`), index(`expected_date`).
- **State rules:** `upcoming` (future expected, not received) → `new` (received within recency window) → `available` (counted in copies) ; `unavailable` when book has zero available copies and no pending stock.
- **Validation:** quantity ≥ 1; expected_date required when `upcoming`; received_date set on receive.

### `members`
- **Purpose:** library membership profile linked 1:1 to a user.
- **Key columns:** `user_id` FK cascade (unique), `member_code` (unique, `LIB-#####`), `membership_expires_at` (date), `outstanding_fine` (decimal(8,2) default 0).
- **Relationships:** `belongsTo(User)`; `hasMany(Borrow)`, `hasMany(Reservation)`, `hasMany(Review)`.
- **Indexes:** unique(`user_id`), unique(`member_code`), index(`membership_expires_at`).
- **Cascade:** delete member when user deleted; borrows `nullOnDelete` or restrict if active.
- **Validation:** expiry date future on create; code auto-generated, never user-supplied.

### `borrows`
- **Purpose:** issue/return transaction record.
- **Key columns:** `member_id` FK cascade, `book_id` FK cascade, `borrowed_at` (datetime), `due_date` (datetime = borrowed_at + 14d), `returned_at` (datetime, nullable), `status` ENUM(`active`,`returned`,`overdue`) default `active`, `fine_amount` (decimal(8,2) default 0).
- **Relationships:** `belongsTo(Member)`, `belongsTo(Book)`.
- **Indexes:** index(`member_id`), index(`book_id`), index(`status`), index(`due_date`).
- **Validation:** cannot create if book `available_copies` = 0; member active borrows < 3; member fine ≤ $5; member not expired. Mutations wrapped in `DB::transaction` with `lockForUpdate` on the book row.

### `reservations`
- **Purpose:** queue for unavailable books.
- **Key columns:** `member_id` FK cascade, `book_id` FK cascade, `status` ENUM(`pending`,`notified`,`fulfilled`,`cancelled`,`expired`) default `pending`, `reserved_at` (datetime), `notified_at` (datetime, nullable), `expires_at` (datetime, nullable — set to notified_at + 48h).
- **Relationships:** `belongsTo(Member)`, `belongsTo(Book)`.
- **Indexes:** index(`book_id`,`status`), unique(`member_id`,`book_id`, where status in pending/notified) — enforce no-duplicate in service (MySQL lacks partial unique; use app guard + composite index).
- **Validation:** only when book unavailable; no duplicate active reservation; member may cancel only own pending.

### `reviews`
- **Purpose:** member ratings/comments per book.
- **Key columns:** `member_id` FK cascade, `book_id` FK cascade, `rating` (uint 1–5), `comment` (text, nullable).
- **Relationships:** `belongsTo(Member)`, `belongsTo(Book)`.
- **Indexes:** unique(`member_id`,`book_id`) — one review per member per book; index(`book_id`).
- **Validation:** rating 1–5; member must have a `returned` borrow of that book.

### `notifications` (Laravel default)
- **Purpose:** database channel notifications (reservation available, overdue).
- **Key columns:** `id` (uuid), `type`, `notifiable_type`/`notifiable_id`, `data` (json), `read_at`.
- **Indexes:** index(`notifiable_type`,`notifiable_id`).

### `ai_job_logs` (optional, recommended)
- **Purpose:** observability for AI/Groq calls and graceful-failure auditing.
- **Key columns:** `feature` (`cataloger`/`pdf_ingest`/`recommender`/`risk`), `subject_type`/`subject_id` (nullable), `status` ENUM(`queued`,`success`,`failed`,`skipped`), `request_summary` (text), `response_excerpt` (text, nullable), `error` (text, nullable), `duration_ms` (uint, nullable).
- **Indexes:** index(`feature`,`status`), index(`subject_type`,`subject_id`).
- **Why:** satisfies "malformed response logged and skipped gracefully" with queryable history; helps grading/debugging.

### `jobs`, `job_batches`, `failed_jobs`
- Standard Laravel queue tables (database driver) created by `queue:table` / `queue:batches-table` / `queue:failed-table`.

---

## 6. Model and Relationship Plan

### User
- **Fillable:** `name`, `email`, `password`, `role`. **Hidden:** `password`, `remember_token`. **Casts:** `password`→hashed, `email_verified_at`→datetime.
- **Relationships:** `member(): hasOne(Member)`.
- **Helpers/scopes:** `isAdmin()`, `isLibrarian()`, `isMember()`; `scopeRole($q,$role)`.
- **Traits:** `HasApiTokens` (Sanctum), `Notifiable`.
- **Business rules:** role assignment restricted to admin; password always hashed via cast.

### Book
- **Fillable:** `title`, `author`, `isbn`, `genre`, `description`, `cover_image`, `published_year`, `total_copies`, `available_copies`, `ai_status`.
- **Relationships:** `categories()` (belongsToMany), `stocks()` (hasMany BookStock), `borrows()`, `reservations()`, `reviews()`.
- **Accessors:** `cover_url` (Storage URL or placeholder), `average_rating` (`reviews()->avg('rating')`), `review_count`, `stock_status` (derived: upcoming/new/available/unavailable), `is_available` (`available_copies > 0`).
- **Scopes:** `scopeSearch($q,$term)` (title/author/isbn LIKE), `scopeAvailable($q)`, `scopeInCategory($q,$id)`, `scopeStockStatus($q,$status)`.
- **Business rules:** invariant `available_copies <= total_copies`; decrement on issue, increment on return; AI fields nullable until cataloged.

### Category
- **Fillable:** `name`, `slug`. **Relationships:** `books()` (belongsToMany). **Boot:** auto-slug from name.

### BookStock
- **Fillable:** `book_id`, `quantity`, `status`, `expected_date`, `received_date`, `notes`.
- **Relationships:** `book()` (belongsTo). **Casts:** dates.
- **Scopes:** `scopePending`, `scopeUpcoming`, `scopeReceived`.
- **Business rules:** receiving increments book `total_copies` and `available_copies` by `quantity` (in transaction), sets `received_date`, status→`new`/`available`.

### Member
- **Fillable:** `user_id`, `member_code`, `membership_expires_at`, `outstanding_fine`.
- **Relationships:** `user()` (belongsTo), `borrows()`, `activeBorrows()` (`borrows()->where status active`), `reservations()`, `reviews()`.
- **Accessors:** `active_borrows_count`, `is_expired` (`membership_expires_at < now`), `can_borrow` (not expired, <3 active, fine ≤ $5).
- **Scopes:** `scopeExpired`, `scopeWithOutstandingFine`.
- **Business rules:** `member_code` generated `LIB-` + zero-padded sequence (e.g. `LIB-00042`); uniqueness guaranteed in a transaction.

### Borrow
- **Fillable:** `member_id`, `book_id`, `borrowed_at`, `due_date`, `returned_at`, `status`, `fine_amount`.
- **Relationships:** `member()`, `book()`. **Casts:** datetimes, `fine_amount` decimal.
- **Accessors:** `is_overdue` (`status active && due_date < now`), `projected_fine` (`max(0, daysOverdue) * 0.50`), `days_overdue`.
- **Scopes:** `scopeActive`, `scopeOverdue`, `scopeReturned`.
- **Business rules:** due_date = borrowed_at + 14 days; fine = $0.50/day past due; eligibility gates enforced in `BorrowService`.

### Reservation
- **Fillable:** `member_id`, `book_id`, `status`, `reserved_at`, `notified_at`, `expires_at`.
- **Relationships:** `member()`, `book()`. **Scopes:** `scopePending`, `scopeNotified`, `scopeActive` (pending|notified).
- **Business rules:** no duplicate active reservation per member+book; FIFO — earliest `pending` notified on return; `expires_at = notified_at + 48h`.

### Review
- **Fillable:** `member_id`, `book_id`, `rating`, `comment`.
- **Relationships:** `member()`, `book()`.
- **Business rules:** unique per member+book; member must have returned a borrow of the book (checked in `ReviewService`/policy).

---

## 7. Route Plan

### Public / auth routes (web)
| Method | URI | Name | Notes |
|--------|-----|------|-------|
| GET/POST | `/register` | `register` | guest only |
| GET/POST | `/login` | `login` | guest; role-based redirect after |
| POST | `/logout` | `logout` | auth |
| GET | `/` , `/catalog` | `catalog.index` | public catalog grid w/ search & filters |
| GET | `/books/{book}` | `books.show` | public detail (AI summary, rating, reviews, stock) |

### Protected web routes (`auth`)
| Group | Routes | Gate |
|-------|--------|------|
| Dashboard | `GET /dashboard` → role-aware widgets | `auth` |
| Books (manage) | `resource books` (create/store/edit/update/destroy) | `BookPolicy` (admin/librarian) |
| Categories | `resource categories` | `BookPolicy`/admin |
| Stock | `GET/POST /stock`, `POST /stock/{stock}/receive`, `GET /stock/history` | `BookStockPolicy` (librarian/admin) |
| Members | `resource members`, `GET /members/{member}/profile` | `MemberPolicy` |
| Borrow/Return | `POST /borrows` (issue), `POST /borrows/{borrow}/return`, `GET /borrows` | `BorrowPolicy` (librarian/admin) |
| Live fine | `GET /borrows/{borrow}/fine-preview` | `auth`, returns JSON for Alpine |
| Reservations | `POST /reservations`, `DELETE /reservations/{reservation}` | `ReservationPolicy` (member own) |
| Reviews | `POST /books/{book}/reviews` | `ReviewPolicy` (eligible member) |
| AI Auto-Fill | `POST /books/{book}/ai-fill` (dispatch job) | librarian/admin |
| PDF import | `GET /catalog-imports/create`, `POST /catalog-imports` (upload), `GET /catalog-imports/{import}/preview`, `POST /catalog-imports/{import}/confirm` | `PdfImportPolicy` (librarian) |
| Recommendations (bonus) | `GET /recommendations` | member |

### API routes (`auth:sanctum`, `routes/api.php`)
| Method | URI | Resource |
|--------|-----|----------|
| POST | `/api/register`, `/api/login` | returns Sanctum token |
| POST | `/api/logout` | revoke token |
| GET | `/api/user` | current user (401 without token) |
| GET/POST/PUT/DELETE | `/api/books` | `BookResource` / `BookCollection` |
| GET | `/api/books/{book}` | `BookResource` (with categories, rating, stock) |
| GET/POST | `/api/borrows`, `/api/borrows/{borrow}/return` | `BorrowResource` |
| POST/DELETE | `/api/reservations` | `ReservationResource` |
| POST | `/api/books/{book}/reviews` | `ReviewResource` |

**Route names** follow Laravel resource conventions (`books.index`, `books.store`, …). All API routes return JSON; unauthenticated requests return **401** (configured in `bootstrap/app.php` exception handling for the `api` group).

---

## 8. Controller, Service, and FormRequest Plan

General rule: **controllers are thin** — authorize, validate (via injected FormRequest), call a service, return a view or Resource. No business rules, no role `if` checks.

| Module | Controllers | Service responsibilities | FormRequests | Resources | Policies |
|--------|-------------|--------------------------|--------------|-----------|----------|
| Auth | `Auth\RegisterController`, `Auth\LoginController`, `Api\AuthController` | hash password, assign role, issue/revoke Sanctum token, role redirect target | `RegisterRequest`, `LoginRequest` | `UserResource` | — |
| Books | `BookController` (web), `Api\BookController` | create/update, cover upload, sync categories, search/filter/paginate, copy invariants | `StoreBookRequest`, `UpdateBookRequest` | `BookResource`, `BookCollection` | `BookPolicy` |
| Categories | `CategoryController` | CRUD, slug | `StoreCategoryRequest`, `UpdateCategoryRequest` | `CategoryResource` | `BookPolicy`/admin |
| Stock | `BookStockController` | create pending stock, receive (increment copies in txn), history, widget data | `StoreStockRequest`, `ReceiveStockRequest` | `BookStockResource` | `BookStockPolicy` |
| Members | `MemberController` | create member+user link, generate code, expiry, fine totals | `StoreMemberRequest`, `UpdateMemberRequest` | `MemberResource` | `MemberPolicy` |
| Borrow/Return | `BorrowController`, `Api\BorrowController` | issue (eligibility gates + txn + lock), return (fine calc + txn), live fine preview | `StoreBorrowRequest`, `ReturnBorrowRequest` | `BorrowResource` | `BorrowPolicy` |
| Reservations | `ReservationController` | reserve (guard unavailable + no dup), cancel own | `StoreReservationRequest` | `ReservationResource` | `ReservationPolicy` |
| Reviews | `ReviewController` | eligibility check, one-per-book, recompute aggregates | `StoreReviewRequest` | `ReviewResource` | `ReviewPolicy` |
| AI Cataloger | `BookController@aiFill` | dispatch `GenerateBookMetadata` job; set `ai_status=processing` | `AiFillRequest` | — | `BookPolicy` |
| PDF Ingestion | `CatalogImportController` | store PDF, dispatch parse job, build preview, bulk insert confirmed | `StoreCatalogImportRequest`, `ConfirmImportRequest` | `CatalogImportResource` | `PdfImportPolicy` |
| Recommendations | `RecommendationController` | return cached recs (bonus) | — | `BookResource` | member gate |

---

## 9. Role and Authorization Plan

### Roles
- **Admin** — full control: manage users/roles, books, categories, stock, members, borrows, reservations, reviews, AI features, view all dashboards.
- **Librarian** — operational: manage books/categories/stock, manage members, issue/return books, run PDF imports, trigger AI auto-fill, view risk badges. Cannot manage user roles.
- **Member** — self-service: browse catalog, view own profile/history, reserve unavailable books, cancel own reservations, review books they borrowed and returned, view personal recommendations. Cannot manage catalog or issue books.

### Policies needed
`BookPolicy`, `CategoryPolicy` (or fold into BookPolicy), `BookStockPolicy`, `MemberPolicy`, `BorrowPolicy`, `ReservationPolicy`, `ReviewPolicy`, `PdfImportPolicy`. Each defines `viewAny/view/create/update/delete` plus domain methods (`BorrowPolicy@issue/return`, `ReservationPolicy@cancel`, `ReviewPolicy@create`).

### Controller role checks to remove
In greenfield there are none yet — **the rule is preventative**: never write `if ($user->role === 'admin')` in a controller. Use `$this->authorize('create', Book::class)` and `Gate`/`can` middleware. Verified by policy tests (module K).

### Permission matrix
| Capability | Admin | Librarian | Member |
|------------|:-----:|:---------:|:------:|
| Manage user roles | ✅ | ❌ | ❌ |
| Create/edit/delete books | ✅ | ✅ | ❌ |
| Manage categories | ✅ | ✅ | ❌ |
| Manage stock / receive deliveries | ✅ | ✅ | ❌ |
| Create/manage members | ✅ | ✅ | ❌ |
| Issue / return books | ✅ | ✅ | ❌ |
| View all borrows | ✅ | ✅ | own only |
| Reserve unavailable book | ✅* | ✅* | ✅ |
| Cancel reservation | any | any | own |
| Write review | ❌ | ❌ | ✅ (eligible) |
| Trigger AI auto-fill | ✅ | ✅ | ❌ |
| Run PDF import | ✅ | ✅ | ❌ |
| View dashboard widgets | full | operational | personal |
| View recommendations | — | — | ✅ |

\*Admins/librarians reserve only if they also hold a member profile; reservation is fundamentally a member action.

---

## 10. Book Management Implementation Plan

**CRUD.** `BookController` resource; store/update delegate to `BookService`. Create accepts title+author minimum (AI fills the rest, see §16). Full create accepts all fields.

**Cover upload.** `cover_image` stored on `public` disk under `covers/` via `$request->file('cover_image')->store('covers','public')`; persist relative path; expose `cover_url` accessor (`Storage::disk('public')->url(...)`); placeholder when null. Validate mime `jpg,jpeg,png,webp`, max 2 MB.

**Category assignment.** Many-to-many; `categories()->sync($ids)` on store/update. AI may suggest categories (created if absent, then synced).

**Pagination / search / filtering.** `Book::query()->search($term)->inCategory($cat)->stockStatus($s)->paginate(12)`. Search matches title/author/ISBN (LIKE, indexed). Filters: category, availability, stock status.

**Available-copies logic.** Issuing decrements `available_copies` (never below 0); returning increments (never above `total_copies`); receiving stock increments both. Block issue when `available_copies = 0` (service throws domain exception → friendly UI message). All mutations transactional with row lock.

**Cascade delete.** Deleting a book cascades to pivot, stocks, reviews; **blocked** when active borrows/reservations exist (service guard returns validation error).

**UI pages.** Catalog grid (cards + stock badges), book detail (full info, AI summary, average rating, reviews, stock status, reserve/borrow CTAs), create/edit form (with **AI Auto-Fill** button).

---

## 11. Stock Management Implementation Plan

**`stock_status` logic (book-level, derived):**
- `upcoming` — book has pending stock with a future `expected_date` and `available_copies = 0`.
- `new` — stock received recently (within N days, e.g. 14) and available.
- `available` — `available_copies > 0`.
- `unavailable` — `available_copies = 0` and no pending stock.

**Stock deliveries.** `book_stocks` rows created as `upcoming` with `quantity` + `expected_date`. Multiple per book allowed (history).

**Receive flow.** `POST /stock/{stock}/receive` → `StockService::receive()` inside `DB::transaction`: set `received_date=today`, status→`new`, increment book `total_copies` and `available_copies` by `quantity`. Idempotent guard prevents double-receiving.

**Stock history.** `GET /stock/history` — paginated list of all deliveries with status, expected/received dates, quantity, book.

**Dashboard stock widget.** Counts by status (upcoming/new/available/unavailable), pending deliveries due this week, recently received.

**Scheduler for overdue stock.** Daily command flags `upcoming` entries whose `expected_date < today` and still unreceived (e.g. surface as "overdue delivery" badge / notify librarian). Part of `library:daily-maintenance`.

---

## 12. Member Management Implementation Plan

**Member creation.** `MemberController@store` creates a `User` (role=member) + linked `Member` in one `DB::transaction`. Existing users can be promoted to members.

**Member code generation.** `LIB-` + zero-padded incremental number (`LIB-00042`). Generated atomically inside the transaction (e.g. `LIB-` . str_pad(nextId,5,'0',LEFT)); uniqueness enforced by unique index with retry on collision.

**Membership expiry.** `membership_expires_at` (e.g. +1 year on create). `is_expired` accessor; expired members blocked from borrowing (gate in `BorrowService`).

**Fine totals.** `outstanding_fine` maintained as the sum of unpaid borrow fines; recalculated by scheduler and on return. Surfaced on member profile and used in the >$5 borrow block.

**Borrow history / active borrows.** Profile shows full history (paginated, eager-loaded book), active borrows with due dates, and fines. `activeBorrows()` relationship + `active_borrows_count` accessor power the 3-borrow cap.

**Cascade behavior.** Deleting a user cascades to its member; borrows/reservations handled per FK rules (restrict if active).

---

## 13. Borrow and Return Workflow Plan

**Issue flow (`BorrowService::issue`):** inside `DB::transaction`:
1. `lockForUpdate` the book row.
2. Gate checks: member not expired; `active_borrows_count < 3`; `outstanding_fine <= 5.00`; `available_copies > 0`. Any failure → domain exception (friendly message; no partial writes).
3. Create `Borrow` (`borrowed_at=now`, `due_date=now+14d`, `status=active`).
4. Decrement `available_copies`.

**Return flow (`BorrowService::return`):** inside `DB::transaction`:
1. Lock book row; mark borrow `returned_at=now`, status→`returned`.
2. Fine calc: `fine = max(0, days_overdue) * 0.50`; persist `fine_amount`; add to member `outstanding_fine`.
3. Increment `available_copies` (≤ total).
4. Fire `BookReturned` event → notify next pending reservation (§14).

**Fine calculation.** $0.50 per day overdue, counted from `due_date` to `returned_at` (or `now` for projections). Whole days, never negative.

**Live fine preview endpoint.** `GET /borrows/{borrow}/fine-preview` returns JSON `{days_overdue, fine}` computed server-side; Alpine `fetch`es it (debounced/on-load) and renders without page reload.

**Transaction handling.** Both issue and return are fully wrapped in `DB::transaction` with `lockForUpdate` to prevent negative/oversold copies under concurrency.

**Overdue scheduler.** Daily command sets active borrows past `due_date` to `overdue` and recalculates fines; updates member `outstanding_fine`.

**Reservation notification trigger.** On return, the freed copy triggers notification of the earliest pending reservation (FIFO).

**Paginated borrow list.** `GET /borrows` eager-loads `member` + `book`, paginated, filterable by status; used by librarian dashboard.

---

## 14. Reservation Workflow Plan

**Create reservation.** Allowed only when `available_copies = 0` (book unavailable). `ReservationService::reserve` guards: book unavailable, member has no existing active reservation for that book (no duplicates), member eligible. Status `pending`, `reserved_at=now`.

**Cancel reservation.** Member cancels **own** `pending` reservation only (`ReservationPolicy@cancel`); status→`cancelled`.

**Duplicate prevention.** App-level guard + composite index; a member cannot hold two active (pending/notified) reservations for the same book.

**Expiry scheduler.** Daily command expires `notified` reservations where `expires_at < now` (status→`expired`) and promotes the next pending reservation (notifies it, starting its own 48h window).

**Fulfill / notify on return.** When a book is returned and copies free up, the earliest `pending` reservation is set to `notified` (`notified_at=now`, `expires_at=now+48h`) and a **database + mail notification** is sent. If that member borrows within 48h → `fulfilled`; else expires and the next is notified.

---

## 15. Reviews and Ratings Plan

**Eligibility.** A member may review a book only if they have at least one `returned` borrow of that book (`ReviewPolicy@create` + `ReviewService` check). Enforced server-side regardless of UI.

**Rating validation.** Integer 1–5 (FormRequest rule `integer|between:1,5`). Comment optional (`nullable|string|max:2000`).

**One review per member per book.** Unique index `(member_id, book_id)`; attempting a second returns a validation error (or update-existing, per chosen UX — default: reject duplicate).

**Average rating & review count.** Book detail page shows `average_rating` (rounded to 1 decimal) and `review_count` via accessors; computed with `withAvg`/`withCount` for list efficiency.

---

## 16. AI Implementation Plan

### GroqService (shared foundation)
- Wraps Laravel HTTP client (Guzzle) → `POST {GROQ_BASE_URL}/chat/completions`, model from `GROQ_MODEL` (e.g. `llama-3.3-70b-versatile`), `Authorization: Bearer {GROQ_API_KEY}`.
- Single entry point `chatJson(string $systemPrompt, string $userPrompt, array $opts)`:
  1. Build messages; request JSON-oriented output (system prompt instructs "respond with valid JSON only").
  2. Timeout (e.g. 30s) + retry with backoff (2 tries) for transient/network/429.
  3. Extract JSON: strip code fences, locate first `{`/`[` to last `}`/`]`, `json_decode`.
  4. **Validate** against an expected schema (keys/types); on mismatch → throw `AiResponseException`.
  5. Log request summary + response excerpt + duration to `ai_job_logs`.
- **Never called from a controller** — only from queued jobs.

### Prompt templates
Stored in `App\Ai\Prompts` (or config). Each feature has a system prompt (role + strict JSON schema + "no prose") and a user prompt (data). Keep deterministic: low temperature.

### JSON validation
Central validator maps each feature to a required schema. Malformed/partial → log + skip gracefully (no exceptions bubble to user; job marks `ai_status=failed` / logs `skipped`).

### Error handling & retry
Jobs use `$tries=3`, `backoff=[10,30,60]`, and a `failed()` handler that records the failure and sets the subject's `ai_status=failed`. Rate-limit (429) → release with delay. All failures logged; **never** crash the request cycle.

### .env setup
`GROQ_API_KEY`, `GROQ_BASE_URL=https://api.groq.com/openai/v1`, `GROQ_MODEL`, `GROQ_TIMEOUT`. Keys only in `.env`; `.env.example` lists placeholders; real keys never committed.

---

### AI Feature 1 — Auto Book Cataloger
- **Trigger:** Book created with title+author (or "AI Auto-Fill" button) → fires `BookCreated` event → queued `GenerateBookMetadata` job. **No synchronous AI call in the controller.**
- **Input:** `title`, `author`.
- **Queued job:** `GenerateBookMetadata` (queue `ai`).
- **Prompt strategy:** "Given title & author, return JSON {genre, description, published_year, suggested_categories[]}."
- **Expected JSON:** `{"genre":string,"description":string,"published_year":int,"suggested_categories":[string]}`.
- **Validation:** types + ranges (year ≤ current); reject extra prose.
- **DB writes:** update book genre/description/published_year; create+sync suggested categories; set `ai_status=completed`.
- **UI state:** `ai_status=processing` shows a "Processing…" badge on the book until job completes (Alpine polls or page refresh).
- **Failure:** malformed → log to `ai_job_logs`, set `ai_status=failed`, leave fields untouched; librarian can retry.
- **Test strategy:** assert `BookCreated` dispatches `GenerateBookMetadata` (`Event::fake`); job populates fields given a faked Groq response (`Http::fake`); malformed response → fields unchanged + status failed.

### AI Feature 2 — PDF Catalog Ingestion
- **Trigger:** Librarian uploads supplier PDF (≤10 MB) at `/catalog-imports`.
- **Input:** PDF file; reject non-PDF (mime/extension) and >10 MB (FormRequest).
- **Parse:** `PdfCatalogService` uses `smalot/pdfparser` to extract text; normalize; **chunk text above 3000 words** into ≤3000-word chunks.
- **Queued jobs:** `ParsePdfCatalog` → fans out `ExtractBooksFromChunk` (queue `ai`) per chunk → each returns a JSON array of books.
- **Prompt strategy:** "From this catalog text, extract books as JSON array `[{title,author,isbn,genre,published_year}]`."
- **Expected JSON:** array of book objects; validate each row; drop invalid rows (log).
- **Preview:** aggregated candidate rows shown in a **preview table** before import; librarian can **deselect rows**.
- **DB writes:** on confirm, **bulk insert** selected books; **skip duplicate ISBNs without error** (check existing + within-batch dedupe).
- **UI state:** upload → "Parsing…" → "Extracting (n chunks)…" → preview table (checkboxes) → confirm → result summary (imported/skipped). Alpine drives the multi-step flow.
- **Failure:** unparseable PDF → friendly error; bad chunk → skip + log; partial success allowed.
- **Test strategy:** `Storage::fake` upload; reject `.txt` and 11 MB file; faked parser text → chunking count; `Http::fake` Groq → preview rows; confirm skips duplicate ISBN.

### AI Feature 3 — Personalized Recommender (bonus)
- **Trigger:** Member opens `/recommendations`.
- **Input:** member borrow history (titles/genres of returned books).
- **Queued job / cache:** `RefreshRecommendations` (scheduled or on-demand) calls Groq to pick **5 books from the existing catalog**; result **cached per member for 24h**.
- **Prompt strategy:** "Given this member's borrow history and this candidate catalog list, return JSON array of 5 book IDs to recommend." (Constrain to existing IDs to avoid hallucination.)
- **Expected JSON:** `{"recommended_book_ids":[int×5]}` — filter to valid catalog IDs.
- **DB writes:** none required (cache only); optional log.
- **UI state:** recommendations grid; "Refreshing…" while cache cold.
- **Failure:** fallback to popularity-based (most-borrowed) recommendations.
- **Test strategy:** `Http::fake`; assert 5 valid catalog IDs returned and cached 24h.

### AI Feature 4 — Overdue Risk Predictor (bonus)
- **Trigger:** Daily scheduler `RefreshOverdueRiskScores`; displayed on librarian member list.
- **Input:** member borrow/return punctuality history, current active borrows, fines.
- **Queued job:** scored per member; persist `risk_level` (Low/Med/High) + `risk_reason`.
- **Prompt strategy:** "Given member history features, return JSON {risk_level, reason}." (Or a deterministic heuristic with optional AI explanation.)
- **Expected JSON:** `{"risk_level":"Low|Medium|High","reason":string}`.
- **DB writes:** member `risk_level`, `risk_reason` columns (add via migration if bonus built).
- **UI state:** colored badge (green/amber/red) + tooltip reason on member list.
- **Failure:** default to `Low`/heuristic; log.
- **Test strategy:** scheduler updates badges; `Http::fake` response maps to badge.

---

## 17. Frontend Design and UX Plan

**Stack constraint:** Blade + Alpine.js only. No Vue/React. Tailwind (or hand-written CSS) for utility styling. Alpine for all interactivity (live fine, AI polling, PDF multi-step flow, filters, modals).

**Layout structure.** `layouts/app.blade.php`: top nav (brand, role-aware menu, user dropdown), left sidebar (Dashboard, Catalog, Stock, Members, Borrows, Reservations, Reviews, Imports, Recommendations), main content slot, flash/toast region, footer.

**Aesthetic.** Professional academic/library look. Palette: **navy** (`#1e293b` headings/nav), **blue** (`#2563eb` accents/links), **white** surfaces, **slate** (`#64748b` text/muted), subtle **green** (`#16a34a` success/available) and **red** (`#dc2626` overdue/unavailable). Card-based layout, readable typography, responsive desktop-first, no heavy gradients, no over-animation.

**Dashboard widgets.** Total books, active borrows, overdue count, top-genres chart (Chart.js or simple CSS bars), stock overview (counts by status), recent activity. Role-aware: members see personal stats.

**Catalog grid.** Responsive card grid; each card: cover, title, author, stock **badge**, average rating stars, view CTA. Filters bar: search box, category dropdown, availability toggle, stock-status filter (Alpine-driven, server round-trip or query params).

**Book detail page.** Cover, full metadata, **AI summary/description**, average rating + review count, reviews list, stock status badge, Reserve (if unavailable) / Borrow CTA, review form (if eligible).

**Forms.** Add/edit book form with validation error display (per-field), cover upload preview, category multi-select, and **AI Auto-Fill** button (dispatches job, shows processing state).

**Stock badges.** `upcoming` (slate/indigo "Upcoming"), `new` (blue "New"), `available` (green "Available"), `unavailable` (red "Unavailable").

**Loading / processing states.** Skeletons or spinners during fetches; AI "Processing…" badge; PDF "Parsing…/Extracting…" steps. Alpine `x-show`/`x-cloak` to avoid flicker.

**Empty states.** Friendly messages + CTA for empty catalog, no borrows, no reservations, no reviews, no recommendations.

**Validation error display.** Standard Laravel `@error` blocks; inline red text; preserve old input; summary toast on failure.

**PDF upload-preview-confirm flow.** Step 1 upload (drag/drop, client-side size/type hint). Step 2 progress (parsing/extracting). Step 3 preview table with row checkboxes (deselect), duplicate-ISBN rows flagged. Step 4 confirm → result summary (imported/skipped counts).

**Live fine calculation UX.** On borrow/return screens, Alpine `fetch`es `/borrows/{id}/fine-preview` and renders days-overdue + fine live, no reload; updates as date context changes.

---

## 18. Testing Plan

Framework: PHPUnit/Pest with `RefreshDatabase`. `Http::fake()` for Groq, `Storage::fake()` for uploads, `Queue::fake()`/`Event::fake()` for async, `Notification::fake()` for notifications.

### Minimum required feature tests (module K)
| # | Test | Asserts |
|---|------|---------|
| K1 | Guest cannot access dashboard | redirect/401 |
| K2 | Member cannot create book | 403 via policy |
| K3 | Librarian can issue book | borrow created, copies decremented |
| K4 | Issue fails if member has 3 active borrows | blocked, no write |
| K5 | Fine calculates correctly | $0.50/day overdue |
| K6 | Expired member cannot borrow | blocked |
| K7 | Returning book notifies next pending reservation | `Notification::assertSentTo` |
| K8 | Member can only review returned borrowed books | ineligible → 403 |
| K9 | Stock status becomes `upcoming` when pending stock + 0 available | derived status correct |
| K10 | Receiving stock increments total & available copies | counts increased |
| K11 | `BookCreated` dispatches `GenerateBookMetadata` | `Event`/`Queue::assertPushed` |
| K12 | PDF upload rejects non-PDF & oversized files | validation 422 |

### Additional recommended tests
- **Policy tests** for each policy method (admin/librarian/member matrix).
- **AI job tests** with mocked Groq (`Http::fake`): valid JSON populates fields; malformed JSON → skipped + logged, status `failed`.
- **Queue tests:** jobs pushed to correct queue; `BookReturned` listener queued.
- **Scheduler tests:** overdue borrows marked, fines recalculated, reservations expired, overdue stock flagged.
- **File upload tests:** cover image stored on fake disk; PDF stored/pruned.
- **PDF parser tests:** chunking splits >3000-word text; duplicate ISBN skipped on confirm.
- **DB transaction tests:** failed issue rolls back (no orphan borrow, copies unchanged); concurrency guard prevents negative copies.

---

## 19. Seeder and Demo Data Plan

`DatabaseSeeder` orchestrates, with factories for realism:
- **1 admin** (`admin@library.test` / known dev password).
- **1 librarian** (`librarian@library.test`).
- **3 members** (each with a `Member` profile + `LIB-#####` code, 1-year expiry).
- **5 categories** (Fiction, Non-Fiction, Science, History, Technology).
- **20 books** with cover placeholders, total/available copies, category links; a few with `ai_status=completed`, one `processing`.
- **Sample stock entries:** mix of `upcoming` (future expected), `new`, `available`; at least one overdue-expected for scheduler demo.
- **Sample borrows:** active, returned, and **overdue** records (back-dated `due_date`) to exercise fines.
- **Sample reservations:** pending + one notified (with `expires_at`).
- **Sample reviews:** several ratings/comments from members who returned books, so average ratings render.

Seeders must be idempotent-friendly (use `firstOrCreate` for fixed accounts). Never seed real Groq keys.

---

## 20. Implementation Phases

Each phase lists objective · affected files · tasks · AC covered · validation · risk.

### Phase 0 — Audit & safety backup
- **Objective:** confirm baseline, init git, branch.
- **Files:** repo root, `.gitignore`.
- **Tasks:** `composer create-project laravel/laravel`; `git init`; commit clean install; create `docs/`.
- **AC:** — · **Validation:** app boots (`php artisan serve`). · **Risk:** Low.

### Phase 1 — Schema & migrations
- **Objective:** all tables, FKs, indexes, queue/notification tables.
- **Files:** `database/migrations/*`, `config/queue.php`.
- **Tasks:** migrations for users(role), books, categories, book_category, book_stocks, members, borrows, reservations, reviews, ai_job_logs; `queue:table`, `notifications-table`; set `QUEUE_CONNECTION=database`; **stand up worker + scheduler now**.
- **AC:** schema backbone for A–J · **Validation:** `migrate:fresh` clean. · **Risk:** Med.

### Phase 2 — Auth, roles, policies
- **Objective:** web + Sanctum auth, roles, policy scaffolding.
- **Files:** `Auth\*Controller`, `Api\AuthController`, `RegisterRequest`,`LoginRequest`, policies, `AuthServiceProvider`, `bootstrap/app.php`.
- **Tasks:** register/login/logout; Sanctum token issue/revoke; role redirects; 401 on protected API; scaffold all policies.
- **AC:** A1–A8, J3–J4 · **Validation:** K1, K2, 401 test. · **Risk:** Med.

### Phase 3 — Book & category CRUD
- **Objective:** catalog core.
- **Files:** `BookController`, `CategoryController`, requests, `BookResource`, `BookPolicy`, Blade catalog/detail/form.
- **Tasks:** CRUD, cover upload, category sync, search/filter/paginate, copy invariants.
- **AC:** B1–B14 · **Validation:** CRUD + search tests. · **Risk:** Med.

### Phase 4 — Stock management
- **Objective:** 4-state stock + receive + history + widget + scheduler.
- **Files:** `BookStockController`, `StockService`, requests, Blade stock pages, console command.
- **Tasks:** stock CRUD, receive (txn increments copies), badges, filters, history, dashboard widget, overdue-stock scheduler.
- **AC:** C1–C12 · **Validation:** K9, K10. · **Risk:** Med.

### Phase 5 — Member management
- **Objective:** member lifecycle.
- **Files:** `MemberController`, `MemberService`, requests, `MemberResource`, Blade member pages.
- **Tasks:** create member+user, `LIB-#####` code, expiry, fines, history, active borrows.
- **AC:** D1–D9 · **Validation:** member code uniqueness, expiry tests. · **Risk:** Med.

### Phase 6 — Borrow/return logic
- **Objective:** transactional issue/return + fines + live preview.
- **Files:** `BorrowController`, `BorrowService`, requests, `BorrowResource`, `BorrowPolicy`, console command, Blade.
- **Tasks:** issue gates (3-cap, $5 fine, expiry, 0-copies), return + fine calc, live fine endpoint, overdue scheduler, transactions+locks.
- **AC:** E1–E13 · **Validation:** K3–K6. · **Risk:** High.

### Phase 7 — Reservations
- **Objective:** reserve/cancel/expire/notify.
- **Files:** `ReservationController`, `ReservationService`, `ReservationPolicy`, `BookReturned` listener, notification, scheduler.
- **Tasks:** reserve unavailable, no duplicates, cancel own, 48h expiry, notify next on return.
- **AC:** F1–F7 · **Validation:** K7. · **Risk:** Med.

### Phase 8 — Reviews & ratings
- **Objective:** eligibility-gated reviews + aggregates.
- **Files:** `ReviewController`, `ReviewService`, `ReviewPolicy`, request, Blade.
- **Tasks:** eligibility, 1–5 rating, one-per-book, avg + count on detail.
- **AC:** G1–G5 · **Validation:** K8. · **Risk:** Low.

### Phase 9 — AI service & queued jobs (Auto Cataloger)
- **Objective:** GroqService + JSON harness + Feature 1.
- **Files:** `GroqService`, prompts, `BookCreated` event + listener, `GenerateBookMetadata` job, `ai_job_logs`.
- **Tasks:** Groq client, validation, retry/log; event→job; populate metadata; processing badge.
- **AC:** H1.1–H1.7, J5–J6 · **Validation:** K11 + AI job tests. · **Risk:** High.

### Phase 10 — PDF ingestion (Feature 2)
- **Objective:** upload→parse→chunk→extract→preview→confirm.
- **Files:** `CatalogImportController`, `PdfCatalogService`, `ParsePdfCatalog` + `ExtractBooksFromChunk` jobs, requests, Blade flow.
- **Tasks:** ≤10MB/PDF-only validation, parse, >3000-word chunking, queued Groq, preview/deselect, bulk insert, skip dup ISBN.
- **AC:** H2.1–H2.10 · **Validation:** K12 + ingestion tests. · **Risk:** High.

### Phase 11 — Frontend polish (+ bonus AI)
- **Objective:** dashboard, badges, states, charts; optional recommender & risk predictor.
- **Files:** Blade views, Alpine components, `RecommendationController`, `RiskScoringService`, scheduled jobs.
- **Tasks:** widgets, charts, empty/loading states, live fine UX; bonus H3/H4.
- **AC:** I1–I13, H3, H4 · **Validation:** manual UX + bonus tests. · **Risk:** Med.

### Phase 12 — Tests & QA
- **Objective:** full required test suite + recommended.
- **Files:** `tests/Feature/*`, `tests/Unit/*`.
- **Tasks:** K1–K12 + policy/AI/queue/scheduler/upload/transaction tests; coverage review.
- **AC:** K1–K12 · **Validation:** green suite. · **Risk:** Med.

### Phase 13 — Documentation & deployment checklist
- **Objective:** README, `.env.example`, setup/queue/scheduler/Groq/storage docs, final handoff.
- **Files:** `README.md`, `.env.example`, this plan, PDF blueprint.
- **Tasks:** document all setup commands; QA checklist; risk register.
- **AC:** J12–J13 · **Validation:** fresh-clone setup works end-to-end. · **Risk:** Low.

---

## 21. File-by-File Implementation Map

Action: **C**reate / **U**pdate / **R**efactor. (All Create in greenfield.)

| File path | Action | Purpose | Related AC | Notes |
|-----------|:------:|---------|------------|-------|
| `composer.json` | C | deps: sanctum, pdfparser, guzzle | J | base |
| `database/migrations/*_add_role_to_users` | C | role enum | A6 | |
| `database/migrations/*_create_books_table` | C | catalog | B | indexes on title/author/isbn |
| `database/migrations/*_create_categories_table` | C | taxonomy | B12 | |
| `database/migrations/*_create_book_category_table` | C | pivot | B12 | unique pair |
| `database/migrations/*_create_book_stocks_table` | C | stock states | C | |
| `database/migrations/*_create_members_table` | C | membership | D | unique member_code |
| `database/migrations/*_create_borrows_table` | C | borrow/return | E | |
| `database/migrations/*_create_reservations_table` | C | reservations | F | |
| `database/migrations/*_create_reviews_table` | C | reviews | G | unique member+book |
| `database/migrations/*_create_ai_job_logs_table` | C | AI observability | H, J | optional |
| `app/Models/{User,Book,Category,BookStock,Member,Borrow,Reservation,Review}.php` | C | domain models | A–G | relations/scopes/accessors |
| `app/Policies/{Book,BookStock,Member,Borrow,Reservation,Review,PdfImport}Policy.php` | C | authorization | J3 | |
| `app/Services/{Auth,Book,Stock,Member,Borrow,Reservation,Review,Groq,PdfCatalog,Recommendation,RiskScoring}Service.php` | C | business logic | all | |
| `app/Http/Controllers/{Book,Category,BookStock,Member,Borrow,Reservation,Review,CatalogImport,Recommendation}Controller.php` | C | web endpoints | B–I | thin |
| `app/Http/Controllers/Auth/{Register,Login}Controller.php` | C | web auth | A | |
| `app/Http/Controllers/Api/{Auth,Book,Borrow}Controller.php` | C | JSON API | A,B,E | |
| `app/Http/Requests/*Request.php` | C | validation | J1 | one per POST/PUT |
| `app/Http/Resources/{Book,Member,Borrow,Reservation,Review,User,Category}Resource.php` | C | JSON shaping | J2 | |
| `app/Events/{BookCreated,BookReturned}.php` | C | domain events | J5 | |
| `app/Listeners/NotifyNextReservation.php` | C | reservation notify | F3 | queued |
| `app/Jobs/{GenerateBookMetadata,ParsePdfCatalog,ExtractBooksFromChunk,RefreshRecommendations,RefreshOverdueRiskScores}.php` | C | queued AI/work | H, J6 | queue `ai` |
| `app/Notifications/{ReservationAvailable,BorrowOverdue}Notification.php` | C | db+mail | J11 | |
| `app/Console/Commands/DailyMaintenanceCommand.php` | C | scheduler tasks | C12,E,F | |
| `routes/web.php` | C | web routes | B–I | |
| `routes/api.php` | C | sanctum API | A,B,E | 401 guard |
| `routes/console.php` | C | schedule registration | J7 | daily |
| `resources/views/layouts/app.blade.php` | C | shell | I | |
| `resources/views/{catalog,books,dashboard,stock,members,borrows,reservations,reviews,imports,recommendations}/*.blade.php` | C | UI | I | Alpine |
| `database/seeders/DatabaseSeeder.php` + factories | C | demo data | J10 | |
| `tests/Feature/*`, `tests/Unit/*` | C | test suite | K | RefreshDatabase |
| `.env.example` | C | env template | J12 | no real keys |
| `README.md` | C | setup docs | J | |

---

## 22. Artisan Commands and Setup Commands

```bash
# Install
composer create-project laravel/laravel adaptive-library   # (or composer install in existing)
composer require laravel/sanctum smalot/pdfparser
php artisan vendor:publish --provider="Laravel\Sanctum\SanctumServiceProvider"

# Environment
cp .env.example .env
php artisan key:generate

# Queue + notification tables (database driver)
php artisan queue:table
php artisan queue:batches-table
php artisan queue:failed-table
php artisan make:notifications-table

# Database
php artisan migrate:fresh --seed

# Storage symlink (covers + uploads)
php artisan storage:link

# Run app
php artisan serve

# Queue worker (REQUIRED for AI, notifications, PDF import)
php artisan queue:work --queue=ai,default --tries=3

# Scheduler (REQUIRED for overdue borrows, fines, reservation expiry, stock, risk)
php artisan schedule:work          # dev
# prod cron: * * * * * cd /path && php artisan schedule:run >> /dev/null 2>&1

# Tests
php artisan test
php artisan test --filter=BorrowTest
```

---

## 23. Environment Variables

`.env.example` must include (placeholders only — never commit real keys):

```env
APP_NAME="Adaptive Library"
APP_ENV=local
APP_KEY=
APP_DEBUG=true
APP_URL=http://localhost

# Database (MySQL 8 via Laragon)
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=adaptive_library
DB_USERNAME=root
DB_PASSWORD=

# Sanctum
SANCTUM_STATEFUL_DOMAINS=localhost,127.0.0.1
SESSION_DRIVER=database

# Queue (database driver REQUIRED)
QUEUE_CONNECTION=database

# Cache (recommendations 24h)
CACHE_STORE=database

# Filesystem
FILESYSTEM_DISK=public

# Mail (database + mail notifications)
MAIL_MAILER=log            # or smtp in prod
MAIL_FROM_ADDRESS="library@example.test"

# Groq AI (key ONLY here; never committed)
GROQ_API_KEY=your_groq_api_key_here
GROQ_BASE_URL=https://api.groq.com/openai/v1
GROQ_MODEL=llama-3.3-70b-versatile
GROQ_TIMEOUT=30
```

---

## 24. QA Checklist

**Authentication:** register/login/logout work; passwords bcrypt-hashed; Sanctum token returned on API login; protected API returns 401 without token; role-based redirect after login.

**Roles & policies:** member blocked from book CRUD; librarian can manage catalog/stock/members/borrows; admin can manage roles; **no role `if` checks in controllers** (grep clean); every policy method tested.

**Books:** create/list/view/update/delete; cover stored on public disk + visible; categories pivot sync; pagination; search by title/author/ISBN; filter by category/availability; cannot issue when 0 available.

**Stocks:** 4 states correct; pending entries with expected date; receive increments total & available; badges in catalog; stock filters; history page; dashboard widget; overdue-stock scheduler runs.

**Members:** member linked to user; unique `LIB-#####`; expiry set; borrow history + active borrows; outstanding fine total; expired cannot borrow.

**Borrow/return:** 14-day due date; active/returned/overdue statuses; 3-active-borrow block; >$5 fine block; fine $0.50/day; live fine without reload; transactions prevent oversell; overdue scheduler.

**Reservations:** reserve only when unavailable; no duplicates; cancel own pending; 48h expiry; next pending notified on return (db notification).

**Reviews:** only borrowed-and-returned; rating 1–5; one per member per book; average + count on detail.

**AI cataloger:** `BookCreated` dispatches job; no sync AI in controller; metadata populated; processing badge; malformed JSON logged + skipped.

**PDF ingestion:** ≤10MB + PDF-only; parse; chunk >3000 words; queued Groq; preview + deselect; bulk insert; duplicate ISBN skipped.

**Frontend:** Blade+Alpine only (no Vue/React); dashboard widgets; catalog grid + badges; detail page; forms with AI auto-fill; PDF flow; member pages; loading/empty/error states.

**Tests:** K1–K12 green; policy/AI/queue/scheduler/upload/transaction tests pass; `RefreshDatabase` used.

**Security:** no real keys committed; `.env` gitignored; file upload mime/size validated; FormRequest on every POST/PUT; authorization enforced server-side.

**Deployment readiness:** `.env.example` present; `migrate:fresh --seed` works; `storage:link` done; queue worker + scheduler documented/running; mail configured.

---

## 25. Risks and Mitigation

| Risk | Impact | Mitigation |
|------|--------|------------|
| Groq returns malformed/partial JSON | Cataloging/ingestion corrupts data or errors | Strict extract+schema-validate; on failure log to `ai_job_logs`, set `ai_status=failed`, skip gracefully — never write bad data |
| API rate limits (429) | Jobs fail under load | Queue with backoff/retry; release with delay on 429; chunk PDFs to limit calls |
| Synchronous AI call blocks request | Slow/ timed-out HTTP responses | **Hard rule:** Groq only inside queued jobs; lint/review controllers; tests assert dispatch not inline call |
| PDF parsing limitations (scanned/odd layout) | Empty/garbled extraction | Validate extracted text length; friendly error; skip empty chunks; (future) OCR fallback |
| Duplicate ISBN on import | Constraint violation / dupes | Pre-check existing + within-batch dedupe; **skip without error**; report skipped count |
| Race condition on borrow/return | Negative/oversold copies | `DB::transaction` + `lockForUpdate` on book row; invariant `available ≤ total` |
| Copy-count inconsistency | Catalog shows wrong availability | All mutations through `BookService`/`BorrowService`; never edit counts ad hoc; periodic reconcile command |
| Queue worker not running | AI/notifications/imports silently stall | Loud README + dashboard health note; optional sync-fallback for demos; alert if pending jobs age |
| Scheduler not running | Overdue/fines/expiry never update | Document cron clearly; surface "last run" timestamp; manual artisan command available |
| Policy gaps | Unauthorized actions | Policy on every action; policy tests for full role matrix; deny-by-default |
| File upload security | Malicious/oversized files | FormRequest mime+size validation; store outside webroot logic via disk; randomized filenames; prune temp PDFs |

---

## 26. Final Developer Handoff

**What to implement first.** Phases 0→2: clean Laravel 11 install, full schema/migrations, and auth+roles+policies with the **queue worker and scheduler already running**. This unblocks everything else and lets async features be tested from day one.

**What to test first.** The authorization spine (K1, K2 + 401) and the borrow concurrency/fine logic (K3–K6) — these are the highest-risk, highest-graded behaviors. Then K11 (event→job dispatch) to lock in the "no synchronous AI" contract before building AI depth.

**What not to touch unless necessary.** Once `GroqService` + the JSON-validation harness exist, do not duplicate AI plumbing per feature — reuse it. Do not edit copy counts outside the services. Do not add Vue/React, change the queue driver away from `database`, or move authorization into controllers.

**Expected final deliverables.** Working Laravel 11 app meeting A–K; passing test suite (K1–K12 + recommended); seeders; `.env.example`; README with setup/queue/scheduler/Groq/storage instructions; this implementation plan; the PDF technical blueprint.

**Acceptance criteria completion target.** 100% of Must-have modules (A–G, H1, H2, I, J, K). Bonus H3 (Recommender) and H4 (Risk Predictor) as Could-have stretch once core is green.

**Assumptions.** (1) Greenfield — empty target folder, no code to preserve. (2) Groq exposes an OpenAI-compatible chat-completions endpoint; exact model configurable via `.env`. (3) MySQL 8 via Laragon locally. (4) Fines are illustrative dev figures ($0.50/day, $5 cap, 14-day loan) taken from the spec. (5) Bonus AI columns (`risk_level`, `risk_reason`) added only if H4 is built.

**Blocked / missing dependencies.** The original `Library_System_Exam.pdf` was not present in the workspace; this plan was built from the full acceptance criteria embedded in the task brief. A live Groq API key is required to exercise AI features (placeholder in `.env.example`). No existing code, database, or fixtures were available to audit.

---

*End of implementation plan.*
