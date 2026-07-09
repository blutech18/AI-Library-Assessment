# AI-Powered Library Management System

A full-stack **Laravel 11** library management system with a **Blade + Alpine.js** frontend and **Groq AI** integration. Authenticated users (Admin, Librarian, Member) manage books, members, borrow/return workflows, reservations, reviews, and stock — with AI auto-cataloging, PDF catalog ingestion, personalised recommendations, and overdue-risk prediction.

---

## Tech Stack

| Layer | Technology |
| --- | --- |
| Backend | Laravel 11 (PHP 8.2+) |
| Auth | Laravel Sanctum (token for API, session for web) |
| Database | MySQL 8 / MariaDB 10.4 (XAMPP or Laragon); SQLite for tests |
| Frontend | Blade templates + Alpine.js + Tailwind CSS (CDN) |
| Queue | Database driver |
| AI | Groq API (free tier, `llama-3.3-70b`) via Guzzle |
| PDF parsing | `smalot/pdfparser` |

---

## Requirements

- PHP **8.2+** with extensions: `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `curl`, `zip`
- Composer 2.x
- MySQL/MariaDB (XAMPP or Laragon) — or SQLite for quick local runs
- A free Groq API key from <https://console.groq.com> (only needed to exercise AI features)
- A CA bundle for HTTPS (Windows): if cURL error 60 appears, download
  <https://curl.se/ca/cacert.pem> and set `curl.cainfo` and `openssl.cafile` in `php.ini` to it.

---

## Setup

```bash
# 1. Install dependencies
composer install

# 2. Environment
cp .env.example .env
php artisan key:generate

# 3. Configure the database in .env
#    DB_DATABASE=library_management   (create this schema first)
#    DB_USERNAME=root  DB_PASSWORD=
#    For MariaDB 10.4 keep: DB_COLLATION=utf8mb4_unicode_ci

# 4. Add your Groq key in .env (optional but required for AI features)
#    GROQ_API_KEY=gsk_xxx

# 5. Migrate + seed demo data
php artisan migrate:fresh --seed

# 6. Link storage for cover images / uploads
php artisan storage:link

# 7. Run the app (two terminals)
php artisan serve            # http://127.0.0.1:8000
php artisan queue:work       # processes AI jobs, notifications
```

> **MySQL collation note:** Laravel 11 defaults to `utf8mb4_0900_ai_ci` (MySQL 8). MariaDB 10.4 (XAMPP) does not support it — the provided `.env.example` sets `DB_COLLATION=utf8mb4_unicode_ci` to stay compatible with both.

---

## Demo Accounts

Created by the seeder (password for all: `password`):

| Role | Email |
| --- | --- |
| Admin | `admin@library.test` |
| Librarian | `librarian@library.test` |
| Member | `alice@library.test`, `bob@library.test`, `carol@library.test` |

Seed data also includes 20 books, 5 categories, and sample stock entries (one *upcoming*, one *new*, one *unavailable*).

---

## Trying the AI Features

With `php artisan queue:work` running:

- **Auto-cataloger:** add a book with only a title and author — a queued job fills genre, description, year, and categories.
- **PDF import:** go to **PDF Import** and upload the included sample at `docs/sample-catalog.pdf` (5 books). You'll get an extract → preview → import flow; re-importing skips duplicate ISBNs.
- **Recommendations / risk scores:** visit `/recommendations` as a member; risk badges refresh via the daily command.
- **Fine ledger:** member history separates payment entries and fine adjustments, and resolved appeals show `Already appealed` in borrow history.
- **Currency display:** the app uses the peso symbol for visible fine totals and overdue amounts throughout the main UI.

> AI requires a Groq key in `.env` (`GROQ_API_KEY`). On Windows, if HTTPS fails with cURL error 60, point `curl.cainfo` and `openssl.cafile` in `php.ini` to a `cacert.pem` from <https://curl.se/ca/cacert.pem>.

---

## Running the Scheduler

A single daily command handles overdue borrows, fine recalculation, overdue stock, reservation expiry, reminders, and AI risk scoring:

```bash
php artisan library:daily        # run once manually
php artisan schedule:run         # run due scheduled tasks
```

---

## Testing

Feature tests run against an in-memory SQLite database (configured in `phpunit.xml`):

```bash
php artisan test
```

Covers TC-01–TC-12: auth/role access, borrow limits, fine calculation, expired membership, reservation notifications, review gating, stock status, stock receiving, queued AI job dispatch, and PDF validation.

---

## API Overview (prefix `/api/v1`)

| Method | Endpoint | Purpose |
| --- | --- | --- |
| POST | `/register`, `/login`, `/logout` | Sanctum auth |
| GET/POST/PUT/DELETE | `/books`, `/books/{id}` | Book CRUD (search, filters, stock_status) |
| GET/POST | `/books/{id}/stocks`, PUT `/stocks/{id}/receive` | Stock management |
| GET/POST/PUT/DELETE | `/members`, `/members/{id}` | Member CRUD + borrow history |
| GET/POST/PUT | `/borrows`, `/borrows/{id}/return`, `/borrows/{id}/fine-preview` | Borrow / return / live fine |
| POST/DELETE | `/reservations` | Reserve / cancel |
| POST | `/reviews` | Reviews (gated on returned borrow) |
| POST/GET | `/catalog/upload`, `/catalog/status/{id}`, `/catalog/confirm` | AI #2 PDF import |
| GET | `/recommendations` | AI #3 recommendations |

Detailed architecture and the full acceptance-criteria mapping are documented in [`docs/PROJECT_DOCUMENTATION.md`](docs/PROJECT_DOCUMENTATION.md).

---

## Security Notes

- `GROQ_API_KEY` lives only in `.env` (gitignored); never hardcoded or exposed to the frontend.
- All AI calls run inside **queued jobs** — never synchronously in controllers.
- Authorization is enforced exclusively through **Laravel Policies**.
- Every write endpoint validates via a dedicated **FormRequest**; all JSON responses use **API Resource** classes.
- Borrow/return mutations are wrapped in `DB::transaction()`.
