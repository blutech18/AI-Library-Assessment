# Bleu Open Library

Bleu Open Library is a Laravel 11 library management system for admins, librarians, and members. It covers catalog management, members, borrowing, returns, reservations, fines, stock, reviews, chat support, audit logs, and optional AI-assisted cataloging.

The app uses Blade, Alpine.js, Laravel Sanctum, MySQL/MariaDB, database queues, and Groq AI.

## Quick Start

### Requirements

- PHP 8.2 or newer
- Composer 2
- MySQL 8 or MariaDB 10.4+
- PHP extensions: `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `curl`, `zip`
- Node.js and npm for bundled frontend assets
- Optional: a Groq API key for AI cataloging and AI helper features

### Install

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
```

Create a database, then update `.env`:

```env
DB_CONNECTION=mysql
DB_DATABASE=library_management
DB_USERNAME=root
DB_PASSWORD=
DB_COLLATION=utf8mb4_unicode_ci
QUEUE_CONNECTION=database
```

Run migrations and seed demo data:

```bash
php artisan migrate:fresh --seed
php artisan storage:link
npm run build
```

Start the app:

```bash
php artisan serve
```

Open:

```text
http://127.0.0.1:8000
```

Run the queue worker in a second terminal for AI jobs, notifications, imports, and background tasks:

```bash
php artisan queue:work
```

For active frontend development, use:

```bash
npm run dev
```

## Demo Accounts

All seeded demo accounts use this password:

```text
password
```

| Role | Email | Main Use |
| --- | --- | --- |
| Admin | `admin@library.test` | Full system control |
| Librarian | `librarian@library.test` | Daily library operations |
| Member | `alice@library.test` | Member borrowing and reservations |
| Member | `bob@library.test` | Member borrowing and reservations |
| Member | `carol@library.test` | Member borrowing and reservations |

## Roles

### Admin

Admins can manage the whole system:

- Staff and member accounts
- Catalog, books, stock, and imports
- Borrowing and return queues
- Transaction setup and fine rules
- AI/API settings and model selection
- System health cards
- Full audit logs and filtered audit export

### Librarian

Librarians focus on daily operations:

- Member accounts only
- Borrowing, returns, reservations, reports, and stock workflows
- Member chat support
- Member-centered audit logs

Librarians do not manage staff, API keys, AI models, transaction setup, or system health controls.

### Member

Members can:

- Browse the catalog
- Reserve books
- View borrow history, fines, payments, and appeals
- Write reviews
- Use AI/member helper shortcuts
- Chat with library staff

## Main Features

### Catalog And Stock

- Book CRUD for staff
- Stock history per book
- Global inventory view
- Bulk book delete with password confirmation
- Stock entry delete with password confirmation
- PDF import for catalog entries
- AI catalog metadata generation when available

### Members

- Member directory with active and expired/inactive tabs
- Risk profile indicators
- Membership renewal
- Fine ledger and payment history
- Member archive with staff password confirmation
- Admin-only Staff Directory

### Borrowing And Reservations

- Borrow queue
- Return queue
- Lost book handling
- Reservation requests and approvals
- Overdue appeals
- Borrow issue reports
- Fine calculation and adjustments

### Chat

- Members can contact staff through Library Chat
- Staff see Member Chats from the header and sidebar
- Unread chat indicators show in the UI

### Audit Logs

Audit Logs collect system history from real app tables.

Admins can see everything. Librarians can see member-centered history only:

- Members
- Borrowing
- Reservations
- Payments and fine adjustments
- Reviews
- Reports
- Chat

Audit Logs support:

- Search
- Date range
- Module/action filters
- Actor filters
- Member filters
- Timeline or actor grouping
- CSV export based on the current filters

## AI Features

AI features are optional. Add this to `.env` if you want to enable them:

```env
GROQ_API_KEY=gsk_your_key_here
GROQ_MODEL=llama-3.3-70b
```

Useful AI flows:

- Add a book with minimal metadata and let the queue fill missing catalog details.
- Upload a PDF catalog and preview extracted books before importing.
- Use member helper prompts for navigation and account guidance.

Admin controls the API key and model settings. Librarians do not see those controls.

## Scheduled Tasks

Run the daily maintenance command manually:

```bash
php artisan library:daily
```

Run the Laravel scheduler:

```bash
php artisan schedule:run
```

Daily maintenance handles items like overdue borrows, fine recalculation, reservation expiry, reminders, stock status updates, and risk scoring.

## Testing

Run all tests:

```bash
php artisan test
```

Run a focused test file:

```bash
php artisan test tests/Feature/AuditLogTest.php
```

Known local note: image upload tests require the PHP GD extension. If GD is missing, tests that create fake images will fail with:

```text
GD extension is not installed.
```

## API Overview

API routes are prefixed with:

```text
/api/v1
```

Common endpoints:

| Method | Endpoint | Purpose |
| --- | --- | --- |
| POST | `/register` | Register |
| POST | `/login` | Login |
| POST | `/logout` | Logout |
| GET/POST | `/books` | List or create books |
| GET/PUT/DELETE | `/books/{book}` | View, update, or delete a book |
| GET/POST | `/books/{book}/stocks` | Stock history and stock creation |
| PUT | `/stocks/{stock}/receive` | Mark stock as received |
| DELETE | `/stocks/{stock}` | Delete stock entry, password required |
| GET/POST | `/members` | List or create members |
| GET/PUT/DELETE | `/members/{member}` | View, update, or delete member, password required for delete |
| GET/POST | `/borrows` | Borrow workflows |
| PUT | `/borrows/{borrow}/return` | Return a borrowed book |
| POST/DELETE | `/reservations` | Reserve or cancel pending reservation |
| POST | `/reviews` | Submit a review |
| POST | `/catalog/upload` | Upload a catalog PDF |
| POST | `/catalog/confirm` | Confirm imported catalog rows |

## Security Notes

- Authorization is handled through Laravel policies and role middleware.
- Destructive delete/archive actions require password confirmation.
- Admin-only actions include staff management, transaction setup, system health, and AI/API settings.
- Audit log exports respect both filters and role visibility.
- AI keys should stay in `.env` or admin settings and should never be committed.
- Queue jobs handle AI/background work outside normal page requests.

## Troubleshooting

### Frontend Assets Not Loading

The app uses locally bundled Vite assets. If styles or Alpine interactions do not load, run:

```bash
npm install
npm run build
php artisan view:clear
```

### cURL Error 60 On Windows

Download a CA bundle:

```text
https://curl.se/ca/cacert.pem
```

Then set these in `php.ini`:

```ini
curl.cainfo="C:\path\to\cacert.pem"
openssl.cafile="C:\path\to\cacert.pem"
```

### MariaDB Collation Error

If MariaDB rejects `utf8mb4_0900_ai_ci`, use:

```env
DB_COLLATION=utf8mb4_unicode_ci
```

## Documentation

Additional project documentation lives in:

```text
docs/
```
