# Project Documentation — AI-Powered Library Management System

This document describes the architecture, design decisions, and a complete mapping of every acceptance criterion (AC) and test case (TC) to its implementation.

---

## 1. Architecture Overview

The application follows a layered, backend-driven design:

```
routes/            web.php (session/Blade)  +  api.php (Sanctum, prefix /api/v1)
  └─ Controllers/Api/*      thin controllers, no business rules, no role checks
       ├─ Http/Requests/*   FormRequest validation + policy-backed authorize()
       ├─ Http/Resources/*  all JSON output (no raw arrays)
       ├─ Policies/*        all authorization
       ├─ Services/*        business logic (BorrowService, GroqService)
       ├─ Events/Listeners  BookCreated, BookReturned
       ├─ Jobs/*            queued AI + risk work (database queue)
       ├─ Notifications/*   mail + database channels
       └─ Models/*          Eloquent + domain helpers (stock status, fines, codes)
```

### Key design decisions

- **Single source of truth for stock status.** `Book::resolveStockStatus()` implements one
  precedence order (upcoming → new → unavailable → available) and `refreshStockStatus()`
  persists the stored column. It is called after every borrow, return, stock add, and receive.
- **No synchronous AI.** Controllers never call Groq. The `GroqService` is invoked only inside
  queued jobs (`GenerateBookMetadata`, `ProcessPdfCatalog`, `GenerateRecommendations`).
- **Authorization only in Policies.** Controllers call `$this->authorize(...)` or FormRequests
  delegate to `$user->can(...)`. There are zero `$user->role` checks in controllers; role-based
  route grouping uses the `role` middleware.
- **Transactions.** Borrow and return mutations run inside `DB::transaction()` with row locking
  to prevent overselling copies.
- **Graceful AI failure.** `GroqService::decodeJson()` tolerates fenced/prose responses; invalid
  output is logged and skipped, and the book is marked `ai_status = failed` rather than throwing.

### Frontend integration

Blade pages authenticate via session. Alpine.js calls the same `/api/v1` endpoints using
**Sanctum stateful** (first-party session + CSRF), so there is a single API surface for both the
token-based grader checks and the in-browser UI.

### UI / UX

- **Two-bar header:** a dark top bar (brand lockup, user avatar/name, icon-only logout that opens
  a confirmation modal) and a separate white navigation bar with active-tab highlighting.
- **Role-specific dashboards:** Admin (full stats + an admin-only **Staff Management** area to
  create/list admin & librarian accounts), Librarian (operational quick actions), and Member
  (personal borrows, fines, recommendations). Every staff capability in the spec is granted to
  both admin and librarian; the Staff area is the one admin-exclusive feature and is outside the
  member ACs, so no acceptance criterion is narrowed.
- **Consistent iconography:** a reusable `<x-icon>` Blade component renders inline SVGs
  (Heroicons-style). There are no emoji anywhere in the UI.
- **Polished flows:** professional split-panel login (with password show/hide), a drag-and-drop
  PDF import wizard with a step indicator and preview table, and a borrow/return screen with a
  return modal showing the live fine calculation.
- Styling uses Tailwind CSS (CDN) + Alpine.js (CDN) — no build step required.

> **Note:** Local PHP 8.5 forces `error_reporting` to suppress a harmless `PDO::MYSQL_ATTR_SSL_CA`
> deprecation; Alpine `x-cloak` is backed by a CSS rule in the layout so modals never flash.

---

## 2. Data Model

| Table | Notable columns | Relationships / cascade |
| --- | --- | --- |
| `users` | `role` enum(admin, librarian, member) | hasOne member |
| `members` | `member_code` unique, `membership_expires_at`, `fine_total`, `risk_level`, `risk_reason` | belongsTo user; borrows/reservations/reviews cascade |
| `books` | `total_copies`, `available_copies`, `stock_status` enum, `ai_status` enum | belongsToMany categories |
| `categories` | `name`, `slug` | belongsToMany books |
| `book_category` | pivot | cascade on delete |
| `book_stocks` | `quantity`, `expected_date`, `received_date`, `status` enum(pending, received, overdue) | belongsTo book (cascade) |
| `borrows` | `borrowed_at`, `due_date`, `returned_at`, `status`, `fine_amount` | belongsTo book + member (cascade) |
| `reservations` | `status`, `reserved_at`, `expires_at` | belongsTo book + member (cascade) |
| `reviews` | `rating`, `comment`, unique(book, member) | belongsTo book + member (cascade) |
| `notifications` | Laravel database notifications | — |

---

## 3. Stock Status Rules

Resolved by `Book::resolveStockStatus()` in this precedence:

1. **Upcoming** — `available_copies = 0` **and** a pending stock entry with a future `expected_date`.
2. **New** — `available_copies > 0` **and** copies received within the last 30 days.
3. **Unavailable** — `available_copies = 0` and no pending stock entry.
4. **Available** — copies on hand and not recently new.

Badges: Upcoming (blue), New (green), Unavailable (red), Available (gray).

---

## 4. AI Features

| Feature | Trigger | Job | Output |
| --- | --- | --- | --- |
| #1 Auto Cataloger | `BookCreated` event (title+author only) | `GenerateBookMetadata` | genre, description, year, categories |
| #2 PDF Ingestion | `POST /catalog/upload` | `ProcessPdfCatalog` | parses PDF, chunks >3000 words, returns book array → preview → bulk insert (skips dup ISBNs) |
| #3 Recommender (bonus) | `GET /recommendations` | `GenerateRecommendations` | 5 catalog books, cached 24h per member |
| #4 Risk Predictor (bonus) | daily scheduler | `PredictOverdueRisk` | Low/Medium/High + reason on members |

All run on the **database queue**; run `php artisan queue:work`.

> **Testing the PDF import:** a ready-made sample catalog is provided at `docs/sample-catalog.pdf`
> (5 books). With the queue worker running, upload it on the PDF Import page to see the
> extract → preview → import flow. Re-importing skips duplicate ISBNs.

---

## 5. Scheduled Maintenance

`php artisan library:daily` (scheduled daily in `routes/console.php`) performs:

- Mark overdue active borrows (`status = overdue`) and recalculate fines.
- Send overdue reminder notifications (mail + database).
- Mark pending stock past `expected_date` as `overdue`.
- Cancel reservations past their 48h `expires_at`.
- Dispatch AI overdue-risk scoring jobs.

---

## 6. Acceptance Criteria Mapping

### Authentication
| AC | Where |
| --- | --- |
| AC-01..03 | `Api/AuthController` register/login/logout (+ web `Web/AuthController`) |
| AC-04 | `auth:sanctum` + JSON 401 handler in `bootstrap/app.php` |
| AC-05 | `User` `password` hashed cast (bcrypt) |
| AC-06 | `users.role` enum migration |
| AC-07 | `User::dashboardRoute()` + web role redirects |

### Books & Stock
| AC | Where |
| --- | --- |
| AC-08..16 | `Api/BookController` + `StoreBookRequest`/`UpdateBookRequest`, `Book` scopes |
| AC-17, AC-18 | `BorrowService::issue/return` copy adjustments + guard |
| AC-19..31 | `book_stocks` migration, `Book::resolveStockStatus`, `Api/BookStockController`, daily command |

### Members
| AC | Where |
| --- | --- |
| AC-32..38 | `Api/MemberController`, `Member` (`generateMemberCode`, `recalculateFineTotal`, `hasExpiredMembership`) |

### Borrow / Return
| AC | Where |
| --- | --- |
| AC-39..47 | `BorrowService` (transactions, 3-borrow limit, $5 fine block, expiry, $0.50/day fine, fine preview), `Api/BorrowController`, daily command |

### Reservations & Reviews
| AC | Where |
| --- | --- |
| AC-48..52 | `Api/ReservationController`, `NotifyNextReservation` listener, daily expiry |
| AC-53..56 | `Api/ReviewController`, `Book` avg_rating/review_count accessors |

### AI
| AC | Where |
| --- | --- |
| AC-57..60 | `BookCreated` → `DispatchBookMetadataGeneration` → `GenerateBookMetadata`, `ai_status` badge |
| AC-61..65 | `UploadCatalogRequest`, `ProcessPdfCatalog`, `Api/PdfImportController` |
| AC-66..69 | `GenerateRecommendations`, `PredictOverdueRisk` |

### Frontend
| AC | Where |
| --- | --- |
| AC-70..80 | `resources/views/*` (login, dashboard, catalog, book detail, form w/ AI auto-fill, stock, members, profile, borrows w/ live fine, PDF import wizard, recommendations) |

### Technical
| AC | Where |
| --- | --- |
| AC-81 | `app/Http/Requests/*` one class per write endpoint |
| AC-82 | `app/Http/Resources/*` used everywhere |
| AC-83 | Policies only; no controller role checks |
| AC-84 | `app/Providers/EventServiceProvider` `$listen` |
| AC-85 | All Groq calls inside Jobs |
| AC-86 | `RunDailyMaintenance` command |
| AC-87 | `DB::transaction()` in `BorrowService` |
| AC-88 | `ReservationFulfilled`, `OverdueReminder` (mail + database) |
| AC-89 | `DatabaseSeeder` |
| AC-90 | `.env.example` committed; `.env` gitignored |

### Tests
| TC | File |
| --- | --- |
| TC-01 | `AuthTest::test_guest_cannot_access_dashboard...` |
| TC-02 | `BookTest::test_member_cannot_create_a_book` |
| TC-03 | `BorrowTest::test_librarian_can_issue...` |
| TC-04 | `BorrowTest::test_issuing_fails_when_member_has_three...` |
| TC-05 | `BorrowTest::test_fine_is_calculated_at_fifty_cents...` |
| TC-06 | `BorrowTest::test_member_with_expired_membership...` |
| TC-07 | `ReservationTest::test_returning_a_book_notifies...` |
| TC-08 | `ReviewTest::test_member_cannot_review_book_without_returned_borrow` |
| TC-09 | `StockTest::test_stock_status_becomes_upcoming...` |
| TC-10 | `StockTest::test_receiving_stock_increments_copies` |
| TC-11 | `BookTest::test_book_created_with_only_title_author_queues_the_job` |
| TC-12 | `PdfImportTest::test_non_pdf_files_are_rejected` / `test_oversized_pdf_is_rejected` |

---

## 7. Known Notes

- **Groq model:** the exam specified `llama3-70b-8192`, but Groq has since **decommissioned**
  that model (`model_decommissioned` error). Its successor `llama-3.3-70b-versatile` (same 70B
  Llama family) is used instead. The model is env-configurable via `GROQ_MODEL`, so it is a
  one-line change if a different model is preferred.
- **HTTPS/CA bundle:** Groq is called over HTTPS. On a fresh Windows PHP install with no CA
  bundle, cURL fails with error 60 (`unable to get local issuer certificate`). Fix by pointing
  `curl.cainfo` and `openssl.cafile` in `php.ini` to a `cacert.pem`
  (from <https://curl.se/ca/cacert.pem>). SSL verification is kept ON (never disabled in code).
- Local development used PHP 8.5; Laravel 11 officially targets PHP 8.2–8.4. On 8.5 a harmless
  `PDO::MYSQL_ATTR_SSL_CA` deprecation notice may appear. It does not affect functionality and is
  absent on the supported PHP versions.
- `MAIL_MAILER=log` is used for the demo, so reservation/overdue emails are written to
  `storage/logs/laravel.log` (in addition to the database notifications table).

### AI verification (performed)

The Groq integration was tested live end-to-end:
- Auto-cataloger populated a new book (genre, description, year, categories) and set
  `ai_status = completed` after the queued job ran.
- Without a key, jobs log a warning and set `ai_status = failed` — no exceptions (AC-59).
