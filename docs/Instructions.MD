# AI-Powered Library Management System
## Coding Exam Acceptance Criteria

**Prepared for:** Cristan Jade Jumawan | Essentiel Dev Exam |  
**Stack:** Laravel 11 + MySQL (Laragon) + Groq AI (Free Tier)

---

### Overview
The candidate must build a full-stack Laravel 11 application with a Blade + Alpine.js frontend. The system allows authenticated users (Admin, Librarian, Member) to manage a library including books, members, borrow/return workflows, reservations, and reviews through a complete set of CRUD operations. 

The AI layer uses the Groq API (free tier, model: `llama3-70b-8192`) to auto-catalog new books, ingest supplier PDF catalogs, and generate personalised book recommendations. All AI calls must be processed asynchronously via Laravel Queues and never executed synchronously inside a controller.

---

### System Architecture Requirements
* **Backend:** Laravel 11+ serving session-based web routes and JSON API endpoints
* **Database:** MySQL 8 via Laragon with migrations and seeders (SQLite acceptable for local dev)
* **Authentication:** Laravel Sanctum token-based for API, session for web routes
* **Frontend:** Blade templates + Alpine.js (no Vue/React); Tailwind CSS optional but encouraged
* **File Storage:** Laravel Storage local disk for cover images and PDF uploads
* **AI Integration:** Groq API (free tier, model: `llama3-70b-8192`) via Guzzle HTTP key stored in `.env`, never exposed to frontend
* **Queue Driver:** Database queue (run `php artisan queue:work` during development)
* **PDF Parsing:** `smalot/pdfparser` for PDF catalog ingestion feature

---

### 1. Authentication

| # | Acceptance Criteria | Priority | Evaluation Method |
| :--- | :--- | :--- | :--- |
| **AC-01** | User can register with name, email, and password | Must Have | `POST /api/v1/register` returns Sanctum token |
| **AC-02** | User can log in with email and password and receive a Sanctum token | Must Have | `POST /api/v1/login` - returns token |
| **AC-03** | User can log out and invalidate the current token | Must Have | `POST /api/v1/logout` token revoked |
| **AC-04** | All protected routes reject requests without a valid token with 401 | Must Have | Call protected route without token expect 401 |
| **AC-05** | Passwords are hashed using bcrypt never stored in plain text | Must Have | Inspect DB users table confirm hashed value |
| **AC-06** | Three roles exist: admin, librarian, member - stored on the users table | Must Have | Check `users.role` enum column in migration |
| **AC-07** | Role-based redirects after login - each role lands on its correct dashboard | Must Have | Login as each role confirm redirect destination |

---

### 2. Book Management (CRUD)

| # | Acceptance Criteria | Priority | Evaluation Method |
| :--- | :--- | :--- | :--- |
| **AC-08** | Admin or Librarian can create a book with title, author, ISBN, genre, description, cover image, total_copies, published_year | Must Have | `POST /books` 201 response; record in DB |
| **AC-09** | Cover image is uploaded and stored in the public storage disk; path saved to books table | Must Have | Check `storage/app/public/covers` + `books.cover_image` |
| **AC-10** | Librarian can attach one or more categories to a book (many-to-many) | Must Have | Check `book_category` pivot table after create/edit |
| **AC-11** | Admin or Librarian can retrieve a paginated list of books (15 per page) | Must Have | `GET /books` returns paginated array |
| **AC-12** | Any authenticated user can retrieve a single book by ID with its categories and avg rating | Must Have | `GET /books/{id}` returns full record |
| **AC-13** | Admin or Librarian can update any book field including replacing the cover image | Must Have | `PUT /books/{id}` 200 response |
| **AC-14** | Admin or Librarian can delete a book; all related borrows and reservations cascade-delete | Must Have | `DELETE /books/{id}` 204; cascade confirmed |
| **AC-15** | Book list is searchable by title, author, or ISBN | Must Have | `GET /books?search=laravel` filtered results |
| **AC-16** | Book list is filterable by category and by availability (`available_copies > 0`) | Should Have | `GET /books?category=sci-fi&available=1` |
| **AC-17** | `available_copies` auto-decrements on borrow and auto-increments on return | Must Have | Borrow then return; inspect `books.available_copies` |
| **AC-18** | A book cannot be issued when `available_copies = 0` | Must Have | Attempt borrow on zero-copy book expect 422 |

---

### 3. Book Stock Management
The system must track three stock states per book: **Upcoming** (copies on order, not yet available), **New** (copies recently added within the last 30 days), and **Unavailable** (all copies currently borrowed or reserved). A new `book_stocks` table records incoming stock deliveries. The catalog and dashboard must reflect these states visually.

| # | Acceptance Criteria | Priority | Evaluation Method |
| :--- | :--- | :--- | :--- |
| **AC-19** | `books` table has a stock status computed/stored field: `upcoming \| new \| available \| unavailable` | Must Have | Inspect `books` table `stock_status` column present |
| **AC-20** | A `book_stocks` table exists with: `id`, `book_id`, `quantity`, `expected_date`, `received_date`, `notes`, `status` (pending \| received) | Must Have | Inspect migration all columns present |
| **AC-21** | Admin or Librarian can log an upcoming stock entry for a book with `expected_date` and quantity | Must Have | `POST /books/{id}/stocks` 201; record in `book_stocks` |
| **AC-22** | A book is labelled **Upcoming** when it has a pending stock entry with a future `expected_date` and `available_copies = 0` | Must Have | Create pending stock; `GET /books/{id}` status=upcoming |
| **AC-23** | A book is labelled **New** when copies were added (`received_date`) within the last 30 days | Must Have | Set `received_date` to today; `GET /books/{id}` status=new |
| **AC-24** | A book is labelled **Unavailable** when `available_copies = 0` and no pending stock entry exists | Must Have | Borrow all copies; `GET /books/{id}` - status=unavailable |
| **AC-25** | A book is labelled **Available** when `available_copies > 0` and `stock_status` is not new | Must Have | Return a copy; `GET /books/{id}` status=available |
| **AC-26** | Admin or Librarian can mark a pending stock entry as received; `total_copies` and `available_copies` auto-increment by quantity | Must Have | `PUT /stocks/{id}/receive` - copies incremented in DB |
| **AC-27** | Book catalog grid shows a stock badge per card: Upcoming (blue), New (green), Unavailable (red), Available (gray) | Must Have | Load catalog all 4 badge states visible |
| **AC-28** | Book catalog is filterable by stock status: `upcoming \| new \| unavailable \| available` | Must Have | `GET /books?stock_status=upcoming` filtered results |
| **AC-29** | Stock history page per book shows all past and pending stock entries with dates and quantities | Should Have | `GET /books/{id}/stocks` returns all entries |
| **AC-30** | Dashboard shows a Stock Overview widget: count of upcoming titles, new arrivals this month, and unavailable titles | Must Have | Load dashboard stock widget shows all 3 counts |
| **AC-31** | When a pending stock entry's `expected_date` passes without being received, its status auto-updates to overdue via the daily scheduler | Should Have | Set `expected_date` to past; run scheduler status=overdue |

---

### 5. Member Management (CRUD)

| # | Acceptance Criteria | Priority | Evaluation Method |
| :--- | :--- | :--- | :--- |
| **AC-32** | Admin or Librarian can register a new member linked to a user account | Must Have | 201; member `POST /members` record created |
| **AC-33** | A unique `member_code` is auto-generated on creation (e.g. `LIB-00042`) | Must Have | Inspect `members.member_code` unique per row |
| **AC-34** | Admin or Librarian can set and update `membership_expires_at` date | Must Have | `PUT /members/{id}` date updated in DB |
| **AC-35** | Admin or Librarian can view a member's full borrow history and active borrows | Must Have | `GET /members/{id}/borrows` returns history |
| **AC-36** | A member with an expired membership cannot borrow books | Must Have | Set expiry to past; attempt borrow expect 422 |
| **AC-37** | Admin or Librarian can delete a member; associated borrows cascade-delete | Should Have | `DELETE /members/{id}` 204; cascade confirmed |
| **AC-38** | Member profile displays outstanding fine total | Must Have | `GET /members/{id}` includes `fine_total` field |

---

### 6. Borrow & Return Workflow

| # | Acceptance Criteria | Priority | Evaluation Method |
| :--- | :--- | :--- | :--- |
| **AC-39** | Admin or Librarian can issue a book to a member; sets `borrowed_at`, `due_date` (+14 days), status=active | Must Have | `POST /borrows` 201; borrow record created |
| **AC-40** | Issuing is blocked if the member already has 3 active borrows | Must Have | Member with 3 active borrows expect 422 |
| **AC-41** | Issuing is blocked if the member has an outstanding fine > $5.00 | Must Have | Member with fine > $5 - expect 422 with message |
| **AC-42** | Admin or Librarian can return a book; sets `returned_at` and status=returned | Must Have | `PUT /borrows/{id}/return` - 200 response |
| **AC-43** | Fine is calculated at $0.50 per day overdue (rounded up to nearest day) on return | Must Have | Return a book 5 days late fine $2.50 |
| **AC-44** | Fine amount is shown live on the return form using Alpine.js fetch (no page reload) | Must Have | Open return form; fine updates without reload |
| **AC-45** | A scheduled command runs daily marking overdue borrows as status=overdue | Must Have | Run `php artisan schedule:run` check status |
| **AC-46** | Borrow and return operations are wrapped in `DB::transaction()` | Must Have | Inspect `BorrowController` - transaction present |
| **AC-47** | Admin or Librarian can view all borrow records with member and book details | Must Have | `GET /borrows` paginated list with relations |

---

### 7. Reservations

| # | Acceptance Criteria | Priority | Evaluation Method |
| :--- | :--- | :--- | :--- |
| **AC-48** | A member can reserve a book that has `available_copies = 0` | Must Have | `POST /reservations` 201; status=pending |
| **AC-49** | When a book is returned, the first pending reservation is notified via DB notification | Must Have | Return book; check notifications table |
| **AC-50** | A reservation expires automatically after 48 hours if not fulfilled | Must Have | Set `expires_at` to past; run scheduler; check status=cancelled |
| **AC-51** | A member can cancel their own pending reservation | Must Have | `DELETE /reservations/{id}` - status=cancelled |
| **AC-52** | A member cannot create a duplicate reservation for the same book | Should Have | Second reservation on same book expect 422 |

---

### 8. Reviews & Ratings

| # | Acceptance Criteria | Priority | Evaluation Method |
| :--- | :--- | :--- | :--- |
| **AC-53** | A member can write a review only for a book they have already borrowed and returned | Must Have | `POST /reviews` 201 if returned borrow exists |
| **AC-54** | Review contains a rating (1-5) and an optional comment | Must Have | Rating outside 1-5 expect 422 validation error |
| **AC-55** | A member cannot submit more than one review per book | Must Have | Second review attempt expect 422 |
| **AC-56** | Book detail page shows average rating and total review count | Must Have | `GET /books/{id}` includes `avg_rating`, `review_count` |

---

### 9. AI Features

#### AI #1 Auto Book Cataloger (Required)
| # | Acceptance Criteria | Priority | Evaluation Method |
| :--- | :--- | :--- | :--- |
| **AC-57** | When a book is created with only title and author, a queued job calls Groq API to fill genre, description, published_year, and suggested categories | Must Have | Create book; check queue; verify fields populated |
| **AC-58** | The `GenerateBookMetadata` job is dispatched on the `BookCreated` event - never called synchronously in the controller | Must Have | Inspect `BookController` no direct AI call |
| **AC-59** | The AI response is validated as JSON before saving; malformed responses are logged and gracefully skipped | Must Have | Mock invalid AI response; confirm no exception |
| **AC-60** | The book card shows a 'Processing...' badge until the queued job completes | Should Have | Create book; refresh catalog badge visible |

#### AI #2 - PDF Book Catalog Ingestion (Required)
| # | Acceptance Criteria | Priority | Evaluation Method |
| :--- | :--- | :--- | :--- |
| **AC-61** | Librarian can upload a supplier PDF catalog (max 10 MB); non-PDF files are rejected | Must Have | Upload .txt file expect 422 validation error |
| **AC-62** | Extracted text is chunked if it exceeds 3000 words before sending to Groq API | Must Have | Upload large PDF; inspect job logic for chunking |
| **AC-63** | AI returns a JSON array of books: `[{title, author, isbn, description, published_year}]` | Must Have | Upload catalog PDF; inspect AI response structure |
| **AC-64** | A preview table is shown before import; librarian can deselect rows | Must Have | Upload PDF; deselect rows; confirm only selected imported |
| **AC-65** | Confirmed books are bulk-inserted; duplicate ISBNs are skipped without error | Must Have | Re-import same PDF no duplicate rows; no exception |

#### AI #3 Personalised Recommender (Bonus - +10 pts)
| # | Acceptance Criteria | Priority | Evaluation Method |
| :--- | :--- | :--- | :--- |
| **AC-66** | Member's recommendation page shows 5 AI-suggested books from the existing catalog based on borrow history | Could Have | `GET /recommendations` returns 5 books from DB |
| **AC-67** | Recommendations are cached per member for 24 hours using Laravel Cache | Could Have | Call twice; confirm second call uses cache |

#### AI #4 Overdue Risk Predictor (Bonus +10 pts)
| # | Acceptance Criteria | Priority | Evaluation Method |
| :--- | :--- | :--- | :--- |
| **AC-68** | Member list shows an AI-generated risk badge: Low / Medium / High for return likelihood | Could Have | Librarian member list badge visible per row |
| **AC-69** | Risk scores are refreshed daily via a scheduled command | Could Have | Run scheduler; inspect members table for updates |

---

### 10. Frontend Requirements (Blade + Alpine.js)

| # | Acceptance Criteria | Priority | Evaluation Method |
| :--- | :--- | :--- | :--- |
| **AC-70** | Login page renders with validation errors shown inline; role-aware redirect on success | Must Have | Login with wrong password error displayed inline |
| **AC-71** | Dashboard shows stats: total books, active borrows, overdue count, top genres chart, and Stock Overview widget (upcoming/new/unavailable counts) | Must Have | Load dashboard stock widget all stats visible |
| **AC-72** | Book catalog grid shows a stock badge per card: Upcoming (blue), New (green), Unavailable (red), Available (gray); filterable by stock status | Must Have | Load catalog filter by each stock status |
| **AC-73** | Book detail page shows full info, AI summary, average rating, reviews list, and current stock status | Must Have | Navigate to book all sections + stock status present |
| **AC-74** | Add/Edit Book form has an AI Auto-Fill button that dispatches the cataloger job | Must Have | Click Auto-Fill; loading spinner shown; fields update |
| **AC-75** | Stock Management page: add upcoming stock entry, mark as received, view stock history per book | Must Have | Add stock entry; mark received; history shown |
| **AC-76** | PDF Import page: upload form preview table confirm import | Must Have | Upload PDF; preview; confirm; books appear in catalog |
| **AC-77** | Member list shows member code, active borrows, fine total, risk badge (if AI #4 built) | Must Have | Load member list; all columns visible |
| **AC-78** | Member profile shows borrow history, active borrows with due dates, and fines | Must Have | Open member profile all sections present |
| **AC-79** | Borrow/Return form shows live fine calculation via Alpine.js fetch on due date change | Must Have | Change return date; fine updates without reload |
| **AC-80** | My Recommendations page (member-only) shows 5 AI-suggested books with cover and rating | Could Have | Login as member; navigate to `/recommendations` |

---

### 11. Technical Requirements

| # | Acceptance Criteria | Priority | Evaluation Method |
| :--- | :--- | :--- | :--- |
| **AC-81** | Every POST/PUT endpoint uses a dedicated FormRequest class for validation | Must Have | Inspect `app/Http/Requests` - one class per endpoint |
| **AC-82** | All JSON responses use API Resource classes no raw array returns | Must Have | Inspect controllers `Resource::collection()` used |
| **AC-83** | All authorization checks live in Laravel Policies zero role checks in controllers | Must Have | Inspect controllers no `$user->role` checks |
| **AC-84** | `BookCreated` and `BookReturned` events fire the correct listeners/jobs | Must Have | Inspect `EventServiceProvider` events registered |
| **AC-85** | All Groq API calls are dispatched as queued jobs (database queue driver) | Must Have | Inspect jobs no AI calls in controllers directly |
| **AC-86** | A daily scheduled command marks overdue borrows, recalculates fines, marks overdue stock entries, and optionally refreshes AI risk scores | Must Have | `php artisan schedule:run` all overdue records updated |
| **AC-87** | Borrow and return DB mutations are wrapped in `DB::transaction()` | Must Have | Inspect `BorrowService/Controller` transaction present |
| **AC-88** | Email + database notifications sent for: overdue reminder and reservation fulfilled | Must Have | Check notifications table + mail log after events |
| **AC-89** | Seeders provide: 1 admin, 1 librarian, 3 members, 20 books, 5 categories, sample stock entries | Must Have | `php artisan migrate:fresh --seed` confirm seeded data |
| **AC-90** | A `.env.example` is included - real `.env` and API keys are never committed to the repo | Must Have | Inspect repo root `.env` not tracked; `.env.example` present |

---

### 12. Feature Tests (Minimum 8 Required)

| # | Acceptance Criteria | Priority | Evaluation Method |
| :--- | :--- | :--- | :--- |
| **TC-01** | A guest cannot access the dashboard redirected to login | Must Have | `GET /dashboard` as guest expect 302 to `/login` |
| **TC-02** | A member cannot create a book - receives 403 Forbidden | Must Have | `POST /books` as member expect 403 |
| **TC-03** | A librarian can successfully issue a book to a member | Must Have | `POST /borrows as librarian` expect 201 |
| **TC-04** | Issuing fails if the member already has 3 active borrows | Must Have | 4th borrow attempt expect 422 with message |
| **TC-05** | Fine is calculated correctly at $0.50/day on return of an overdue book | Must Have | Return 5 days late assert `fine_amount = 2.50` |
| **TC-06** | A member with an expired membership cannot borrow books | Must Have | Set expiry to past; `POST /borrows` expect 422 |
| **TC-07** | Returning a book dispatches a notification to the next pending reservation | Must Have | Return book; assert notification dispatched |
| **TC-08** | A member can only review a book they have already borrowed and returned | Must Have | `POST /reviews` without returned borrow expect 422 |
| **TC-09** | A book's `stock_status` becomes 'upcoming' when a pending stock entry exists with `available_copies = 0` | Must Have | Create pending stock; assert `stock_status=upcoming` |
| **TC-10** | Marking a stock entry as received increments `total_copies` and `available_copies` by the correct quantity | Must Have | Receive 3 copies; assert copies incremented by 3 |
| **TC-11** | `BookCreated` event dispatches the `GenerateBookMetadata` queued job (Bonus) | Could Have | `Queue::fake();` create book; assert `Pushed(job)` |
| **TC-12** | PDF upload rejects non-PDF files and files larger than 10 MB (Bonus) | Could Have | Upload .txt and 11 MB file expect 422 both |

---

### 13. Grading Rubric

| Area | What is Assessed | Points |
| :--- | :--- | :--- |
| **Schema & Relationships** | Correct migrations, foreign keys, pivot tables, enums, `book_stocks` table | 10 |
| **CRUD & Validation** | All modules functional; FormRequests used; errors shown | 20 |
| **Stock Management** | Upcoming/New / Unavailable states correct; badges visible; scheduler updates overdue stock | 10 |
| **Borrow / Return Logic** | Fine calc, copy tracking, membership and borrow-limit guards | 15 |
| **Role-Based Access (Policies)** | Policies enforced; no role checks inside controllers | 10 |
| **AI Integration (x2 required)** | AI #1 + AI #2 working via queued jobs; graceful error handling | 20 |
| **Events, Queues & Scheduler** | Events registered; daily command; notifications fired | 10 |
| **Frontend Usability** | All pages present; stock badges; Alpine.js interactivity; live fine calc | 10 |
| **Feature Tests (8 required)** | Tests pass; meaningful assertions; uses `RefreshDatabase` | 15 |
| **TOTAL** | | **120** |
| **BONUS: AI #3 Recommender** | Correct prompt; cached results; UI complete | +10 |
| **BONUS: AI #4 Risk Predictor** | Risk badges shown; scheduled refresh; reason displayed | +10 |

---

### Exam Notes
* **Time limit:** 4 hours from the moment the exam is handed to the candidate.
* **Backend stack:** Laravel 11 (latest stable) + MySQL via Laragon.
* **Frontend:** Blade templates + Alpine.js candidate's choice of CSS framework (Tailwind recommended).
* **Authentication:** Laravel Sanctum required - do not use Breeze or Jetstream scaffolding.
* **AI provider:** Groq API (free tier), model: `llama3-70b-8192`. No subscription required.
* Register a free Groq API key at [console.groq.com](https://console.groq.com). Candidate must register their own account.
* `GROQ_API_KEY` must be stored in `.env` only - never hardcoded in source files.
* PDF ingestion must use `smalot/pdfparser` - plain text paste is not accepted.
* Candidate must submit: source code, `.env.example`, database migrations and seeders, and a README with full setup steps.
* Run `php artisan migrate:fresh --seed` to verify the submission produces a working demo.
* The reference implementation must not be shared with the candidate before the exam.
* Partial credit is awarded for incomplete but functional modules. A well-structured incomplete submission scores higher than a disorganised complete one.

**Prepared by:** Essentiel Dev Team