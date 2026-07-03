# Acceptance Criteria Test Scenarios

This matrix turns the exam acceptance criteria into extra test scenarios worth adding beyond the current feature tests.

## Current Coverage Snapshot

The repository already has feature tests for the required baseline:

- Auth token lifecycle, protected API access, password hashing, role redirects, and web cache/back behavior.
- Required TC-01 to TC-10 through `GuestExtraFeaturesTest`.
- Book create authorization, AI metadata dispatch/retry/stats.
- Borrow issue/return rules, fine calculation, expired membership, and zero-copy issue blocking.
- Reservation queue behavior, duplicate blocking, incoming stock reservations, and staff approval rules.
- Review eligibility and rating validation.
- PDF upload validation and queue dispatch.
- Stock status and receiving stock.

## High-Value Scenarios To Add Next

### Authentication and Session

1. Logged-out user cannot revisit protected pages after logout via browser back.
   Expected: protected web pages redirect to `/login` and include no-store cache headers.

2. Logged-in user cannot submit the login or register POST endpoints again.
   Expected: request is redirected away from the guest area.

3. API logout only revokes the current token, not all tokens for the user.
   Expected: current token removed; a second token remains valid.

### Books and Catalog

4. Book list paginates exactly 15 records per page.
   Expected: `GET /api/v1/books` returns 15 items on page 1 when more than 15 exist.

5. Search matches title, author, and ISBN independently.
   Expected: each query returns the matching book and excludes unrelated records.

6. Category and availability filters can be combined.
   Expected: only available books in the requested category are returned.

7. Updating `total_copies` adjusts `available_copies` safely.
   Expected: increasing total adds availability; decreasing total never makes availability negative.

8. Deleting a book cascades borrows and reservations.
   Expected: related rows are removed after book deletion.

9. Cover image replacement stores the new file path.
   Expected: `cover_image` changes and the file exists on the public disk.

### Members

10. Member creation creates a linked user with the member role.
    Expected: `users` and `members` rows exist and are linked.

11. Member code is generated and unique.
    Expected: multiple created members receive distinct `LIB-#####` codes.

12. Member detail includes active borrows, borrow history, and fine total.
    Expected: `MemberResource` includes the relevant loaded data.

13. Deleting a member cascades their borrows.
    Expected: borrows for the member are removed.

### Borrow and Return

14. Borrow due date is exactly 14 days after issue.
    Expected: `due_date` equals `borrowed_at + 14 days`.

15. Member with outstanding fine over 5.00 cannot borrow.
    Expected: `POST /api/v1/borrows` returns 422 with the fine message.

16. Returning an already returned borrow is blocked.
    Expected: second return attempt returns 422 and copy count does not increment twice.

17. Return increments available copies exactly once.
    Expected: `available_copies` increases by 1 after a valid return.

18. Fine preview endpoint matches persisted fine calculation.
    Expected: preview for the same return date equals the fine saved on return.

19. Daily maintenance marks overdue active borrows.
    Expected: active borrow past due becomes overdue and fine total updates.

### Reservations

20. A member can cancel only their own pending reservation.
    Expected: owner can cancel; another member receives 403.

21. Cancelling a fulfilled reservation is blocked or handled consistently.
    Expected: fulfilled holds are not silently cancelled through the pending-cancel flow.

22. Reservation expiry command cancels expired pending or fulfilled reservations.
    Expected: `library:daily --no-ai` changes expired reservations to `cancelled`.

23. Return fulfills the oldest pending reservation first.
    Expected: earliest pending reservation is fulfilled; later reservations remain pending.

24. Staff approval does not decrement copies unless the app intentionally treats approval as a hold only.
    Expected: document and test the chosen stock accounting rule.

### Reviews

25. A member cannot submit a second review for the same book.
    Expected: second `POST /api/v1/reviews` returns 422.

26. A returned borrow for a different book does not allow review.
    Expected: review for an unreturned/unborrowed book returns 422.

27. Book detail includes average rating and review count after multiple reviews.
    Expected: average and count are correct.

### AI and Queues

28. Malformed AI metadata JSON is logged/skipped without crashing.
    Expected: job finishes gracefully and book stays in a safe failed/skipped state.

29. Controllers do not call Groq directly.
    Expected: static test/grep confirms no controller references `GroqService` except allowed dispatch boundaries.

30. PDF import confirmation skips duplicate ISBNs.
    Expected: selected rows import, duplicate ISBN rows are ignored without error.

31. PDF status endpoint returns not found for unknown import IDs.
    Expected: 404 JSON response.

32. Recommendations are cached per member for 24 hours.
    Expected: second call uses cached IDs and does not dispatch/generate again.

### Authorization and Technical Compliance

33. Member cannot access staff-only web pages.
    Expected: `/members`, `/borrow`, `/stock`, `/pdf-import` return 403 for member users.

34. Librarian cannot access admin-only staff management.
    Expected: `/admin/staff` returns 403 for librarian users.

35. Every mutating API endpoint uses a dedicated FormRequest.
    Expected: controller method signatures use request classes for POST/PUT/PATCH actions.

36. API list/detail responses use Resource classes where practical.
    Expected: no accidental raw model arrays from CRUD controllers.

37. Seeders provide required demo counts.
    Expected: after `migrate:fresh --seed`, there is 1 admin, 1 librarian, 3 members, 20 books, and 5 categories.

## Suggested First Batch

Add these first because they protect the most important workflows and are quick to automate:

1. Reservation expiry command cancels expired holds.
2. Return fulfills the oldest pending reservation first.
3. Member can cancel only their own pending reservation.
4. Returning an already returned borrow cannot increment copies twice.
5. Outstanding fine over 5.00 blocks borrowing.
6. Book pagination is exactly 15 per page.
7. Search matches title, author, and ISBN.
8. Member/librarian staff page authorization checks.
