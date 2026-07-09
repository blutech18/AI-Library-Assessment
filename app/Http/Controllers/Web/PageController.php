<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Book\ReportBookRequest;
use App\Http\Requests\Member\RenewMembershipRequest;
use App\Http\Requests\Member\StoreFineAdjustmentRequest;
use App\Http\Requests\Member\StoreFinePaymentRequest;
use App\Http\Requests\Member\StoreMemberRequest;
use App\Http\Requests\Reservation\ApproveReservationRequest;
use App\Http\Requests\Reservation\CancelReservationRequest;
use App\Http\Requests\Reservation\DenyReservationRequest;
use App\Http\Requests\Settings\SaveAiModelRequest;
use App\Http\Requests\Settings\SaveRiskSettingsRequest;
use App\Http\Requests\Settings\SaveSettingsRequest;
use App\Http\Requests\User\UpdateMemberRoleRequest;
use App\Http\Resources\ApiResponseResource;
use App\Models\Author;
use App\Models\Book;
use App\Models\Borrow;
use App\Models\BorrowAppeal;
use App\Models\BorrowIssueReport;
use App\Models\Category;
use App\Models\FineAdjustment;
use App\Models\Member;
use App\Models\Publisher;
use App\Models\RiskSetting;
use App\Models\Subject;
use App\Models\User;
use App\Models\Visit;
use App\Services\BorrowService;
use App\Services\GroqService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PageController extends Controller
{
    // Shared staff stats (admin + librarian) â€” AC-71
    private function staffStats(): array
    {
        $returnedBorrows = Borrow::where('status', 'returned')->whereNotNull('returned_at')->get();
        $totalReturnDays = $returnedBorrows->sum(function ($b) {
            return $b->returned_at->diffInDays($b->borrowed_at);
        });
        $avgReturnDays = $returnedBorrows->count() > 0 ? $totalReturnDays / $returnedBorrows->count() : 0;
        $membersWithFineData = Member::with(['borrows', 'finePayments', 'fineAdjustments'])->get();
        $assessedFineTotal = (float) Borrow::sum('fine_amount');
        $paidFineTotal = (float) \App\Models\FinePayment::sum('amount');
        $adjustmentNetTotal = $membersWithFineData->sum(fn (Member $member) => $member->fine_adjustment_total);
        $outstandingFineTotal = $membersWithFineData->sum(fn (Member $member) => $member->live_fine_total);
        $overdueFineTotal = Borrow::liveOverdue()
            ->get()
            ->sum(fn (Borrow $borrow) => $borrow->live_fine_amount);

        // Generate dynamic timeline activity logs
        $activity = collect();
        
        $borrows = Borrow::with(['book', 'member.user'])->latest()->limit(5)->get();
        foreach ($borrows as $b) {
            $activity->push([
                'type' => 'borrow',
                'title' => "Borrowed '" . ($b->book->title ?? 'Untitled') . "'",
                'user' => $b->member->user->name ?? 'Member',
                'time' => $b->created_at,
                'color' => 'bg-green-500'
            ]);
        }

        $reservations = \App\Models\Reservation::with(['book', 'member.user'])->latest()->limit(3)->get();
        foreach ($reservations as $r) {
            $activity->push([
                'type' => 'reservation',
                'title' => "Reserved '" . ($r->book->title ?? 'Untitled') . "'",
                'user' => $r->member->user->name ?? 'Member',
                'time' => $r->created_at,
                'color' => 'bg-blue-500'
            ]);
        }

        $reviews = \App\Models\Review::with(['book', 'member.user'])->latest()->limit(3)->get();
        foreach ($reviews as $rv) {
            $activity->push([
                'type' => 'review',
                'title' => "Reviewed '" . ($rv->book->title ?? 'Untitled') . "' â€” " . $rv->rating . " stars",
                'user' => $rv->member->user->name ?? 'Member',
                'time' => $rv->created_at,
                'color' => 'bg-amber-500'
            ]);
        }

        $recentActivity = $activity->sortByDesc('time')->take(5)->values()->toArray();

        return [
            'total_books' => Book::count(),
            'active_borrows' => Borrow::currentlyActive()->count(),
            'overdue_count' => Borrow::liveOverdue()->count(),
            'members' => Member::count(),
            'visits' => [
                'inside' => Visit::active()->count(),
                'today' => Visit::today()->count(),
            ],
            'top_genres' => Book::selectRaw('genre, COUNT(*) as count')
                ->whereNotNull('genre')->groupBy('genre')
                ->orderByDesc('count')->limit(5)->pluck('count', 'genre'),
            'stock' => [
                'upcoming' => Book::where('stock_status', Book::STATUS_UPCOMING)->count(),
                'new' => Book::where('stock_status', Book::STATUS_NEW)->count(),
                'unavailable' => Book::where('stock_status', Book::STATUS_UNAVAILABLE)->count(),
                'available' => Book::where('stock_status', Book::STATUS_AVAILABLE)->count(),
            ],
            'ai_queue' => [
                'processing' => Book::whereIn('ai_status', ['pending', 'processing'])->count(),
                'completed' => Book::where('ai_status', 'completed')->count(),
                'failed' => Book::where('ai_status', 'failed')->count(),
            ],
            'reservation_queue' => \App\Models\Reservation::with(['book', 'member.user'])->latest()->limit(4)->get(),
            'overdue_alerts' => Borrow::with(['book', 'member.user'])->liveOverdue()->latest()->limit(4)->get(),
            'fines' => [
                'assessed' => round($assessedFineTotal, 2),
                'paid' => round($paidFineTotal, 2),
                'adjustments' => round($adjustmentNetTotal, 2),
                'outstanding' => round($outstandingFineTotal, 2),
                'overdue' => round($overdueFineTotal, 2),
                'members_with_balance' => $membersWithFineData
                    ->filter(fn (Member $member) => $member->live_fine_total > 0)
                    ->count(),
            ],
            'borrow_health' => [
                'active' => Borrow::currentlyActive()->where('due_date', '>=', now())->count(),
                'due_soon' => Borrow::currentlyActive()->whereBetween('due_date', [now(), now()->addHours(48)])->count(),
                'overdue' => Borrow::liveOverdue()->count(),
                'avg_return_time' => number_format($avgReturnDays, 1),
            ],
            'recent_activity' => $recentActivity,
        ];
    }

    // AC-07, AC-71 â€” Admin dashboard (adds admin-only staff overview)
    public function adminDashboard(): View
    {
        $stats = $this->staffStats();
        $stats['admins'] = User::admins()->count();
        $stats['librarians'] = User::librarians()->count();

        return view('dashboards.admin', compact('stats'));
    }

    // AC-07, AC-71 â€” Librarian dashboard (operational focus, no staff mgmt)
    public function librarianDashboard(): View
    {
        $stats = $this->staffStats();

        return view('dashboards.librarian', compact('stats'));
    }

    // System Stats / Analytics
    public function analytics(): View
    {
        $stats = $this->staffStats();
        $stats['admins'] = User::admins()->count();
        $stats['librarians'] = User::librarians()->count();

        $books = Book::select('id', 'title', 'author')->orderBy('title')->get();

        return view('dashboards.analytics', compact('stats', 'books'));
    }

    // AC-07 â€” Member dashboard (personalised)
    public function memberDashboard(Request $request): View
    {
        $user = Auth::user();
        $member = $user->member ?? Member::firstOrCreate(
            ['user_id' => $user->id],
            ['membership_expires_at' => now()->addYear(), 'fine_total' => 0]
        );

        $query = Book::with('categories')
            ->search($request->query('search'))
            ->inCategory($request->query('category'))
            ->availableOnly($request->query('available'))
            ->stockStatus($request->query('stock_status'));

        $sort = $request->query('sort', 'latest');
        if ($sort === 'name') {
            $query->orderBy('books.title', 'asc');
        } else {
            $query->latest('books.created_at');
        }

        $books = $query->paginate(9)->withQueryString();
        $categories = Category::orderBy('name')->get();
        $outstandingFine = $member->live_fine_total;
        $activeBorrows = $member->activeBorrows()
            ->with('book')
            ->latest('borrowed_at')
            ->get();
        $activeBorrowsCount = $activeBorrows->count();

        $memberHeaderAlerts = [];

        if ($activeBorrowsCount > 0) {
            $currentBorrow = $activeBorrows->first();
            $memberHeaderAlerts[] = [
                'type' => 'borrowed',
                'eyebrow' => 'Currently Borrowed Book',
                'value' => $currentBorrow?->book?->title ?? 'Borrowed item',
                'details' => [
                    $activeBorrowsCount === 1 ? '1 currently borrowed book' : $activeBorrowsCount . ' currently borrowed books',
                    'Tap to open history',
                ],
                'title' => $currentBorrow?->book?->title ?? ($activeBorrowsCount === 1 ? '1 currently borrowed book' : $activeBorrowsCount . ' currently borrowed books'),
                'class' => 'border-slate-200 bg-slate-50 text-slate-700 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200',
                'icon' => 'book',
            ];
        }

        if ($outstandingFine > 0) {
            $memberHeaderAlerts[] = [
                'type' => 'fine',
                'eyebrow' => 'Total Fine',
                'value' => '₱' . number_format($outstandingFine, 2),
                'details' => [
                    'Outstanding fines',
                    'Unpaid balance',
                ],
                'title' => 'Unpaid fines',
                'class' => 'border-amber-400 bg-amber-200/95 text-amber-950 shadow-sm shadow-amber-500/10',
                'icon' => 'currency',
            ];
        }

        if (in_array($member->risk_level, ['medium', 'high'], true)) {
            $memberHeaderAlerts[] = [
                'type' => 'risk',
                'eyebrow' => 'Current Risk',
                'value' => $member->risk_level === 'high' ? 'High Risk' : 'Medium Risk',
                'details' => [
                    'Risk status',
                    'Borrowing limited',
                ],
                'title' => 'Limited borrowing privileges due to your risk status',
                'class' => $member->risk_level === 'high'
                    ? 'border-rose-300 bg-rose-50 text-rose-700 dark:border-rose-900/40 dark:bg-rose-950/30 dark:text-rose-300'
                    : 'border-amber-300 bg-amber-50 text-amber-900 dark:border-amber-900/40 dark:bg-amber-950/30 dark:text-amber-300',
                'icon' => 'warning',
            ];
        }

        return view('dashboards.member', compact('member', 'books', 'categories', 'memberHeaderAlerts'));
    }

    private function joinBannerParts(array $parts): string
    {
        $count = count($parts);

        if ($count === 1) {
            return $parts[0];
        }

        if ($count === 2) {
            return $parts[0] . ' and ' . $parts[1] . '.';
        }

        $last = array_pop($parts);

        return implode(', ', $parts) . ', and ' . $last . '.';
    }

    // AC-35: member-only borrow history page
    public function memberHistory(Request $request): View
    {
        $user = Auth::user();
        $member = $user?->member;

        abort_unless($member, 404);

        $member->load(['user', 'borrows.book', 'borrows.appeal.reviewedBy', 'borrows.issueReport.reviewedBy', 'borrows.member.fineAdjustments.borrowIssueReport', 'visits'])->loadCount('activeBorrows');

        $borrowStatus = (string) $request->query('status', 'all');
        $borrowStatuses = [
            'all' => 'All',
            'active' => 'Active',
            'returned' => 'Returned',
        ];

        $memberBorrows = $member->borrows
            ->sortByDesc('borrowed_at')
            ->filter(function (Borrow $borrow) use ($borrowStatus): bool {
                return match ($borrowStatus) {
                    'active' => $borrow->isActive(),
                    'returned' => $borrow->status === Borrow::STATUS_RETURNED,
                    default => true,
                };
            })
            ->values();

        $stats = [
            'active_borrows' => $member->active_borrows_count ?? $member->activeBorrows()->count(),
            'returned_borrows' => $member->borrows->where('status', Borrow::STATUS_RETURNED)->count(),
            'total_borrows' => $member->borrows->count(),
            'outstanding_fine' => $member->live_fine_total,
        ];

        return view('members.history', compact('member', 'memberBorrows', 'borrowStatus', 'borrowStatuses', 'stats'));
    }

    public function createBorrowAppeal(Borrow $borrow): View|RedirectResponse
    {
        $user = Auth::user();
        $member = $user?->member;

        abort_unless($member && $borrow->member_id === $member->id, 404);

        if ($borrow->issueReport) {
            return redirect()->route('member.history')->withErrors(['appeal' => 'This borrow already has a report on file.']);
        }

        if (! $borrow->wasReturnedLate() && ! $borrow->isLiveOverdue()) {
            return redirect()->route('member.history')->withErrors(['appeal' => 'This borrow does not need an overdue appeal.']);
        }

        $borrow->load(['book', 'appeal.reviewedBy']);

        return view('members.appeals.create', compact('borrow', 'member'));
    }

    public function createBorrowIssueReport(Borrow $borrow): View|RedirectResponse
    {
        $user = Auth::user();
        $member = $user?->member;

        abort_unless($member && $borrow->member_id === $member->id, 404);

        if ($borrow->status === Borrow::STATUS_RETURNED) {
            return redirect()->route('member.history')->withErrors(['issue_report' => 'Returned borrows should use the book report form instead.']);
        }

        if ($borrow->issueReport) {
            return redirect()->route('member.history')->with('status', 'An issue report has already been submitted for this borrow.');
        }

        $borrow->load(['book', 'issueReport.reviewedBy']);

        return view('members.issue-reports.create', compact('borrow', 'member'));
    }

    public function storeBorrowIssueReport(Request $request, Borrow $borrow): RedirectResponse
    {
        $user = Auth::user();
        $member = $user?->member;

        abort_unless($member && $borrow->member_id === $member->id, 404);

        if ($borrow->status === Borrow::STATUS_RETURNED) {
            return redirect()->route('member.history')->withErrors(['issue_report' => 'Returned borrows should use the book report form instead.']);
        }

        if ($borrow->issueReport) {
            return redirect()->route('member.history')->with('status', 'An issue report has already been submitted for this borrow.');
        }

        $validated = $request->validate([
            'issue_type' => ['required', Rule::in([BorrowIssueReport::ISSUE_LOST, BorrowIssueReport::ISSUE_DAMAGED])],
            'details' => ['required', 'string', 'min:20', 'max:2000'],
        ]);

        BorrowIssueReport::create([
            'borrow_id' => $borrow->id,
            'member_id' => $member->id,
            'issue_type' => $validated['issue_type'],
            'details' => $validated['details'],
            'status' => BorrowIssueReport::STATUS_PENDING,
        ]);

        return redirect()
            ->route('member.history')
            ->with('status', 'Your borrow issue report was submitted for staff review.');
    }

    public function storeBorrowAppeal(Request $request, Borrow $borrow): RedirectResponse
    {
        $user = Auth::user();
        $member = $user?->member;

        abort_unless($member && $borrow->member_id === $member->id, 404);

        if ($borrow->issueReport) {
            return redirect()->route('member.history')->withErrors(['appeal' => 'This borrow already has a report on file.']);
        }

        if (! $borrow->wasReturnedLate() && ! $borrow->isLiveOverdue()) {
            return redirect()->route('member.history')->withErrors(['appeal' => 'This borrow does not need an overdue appeal.']);
        }

        if ($borrow->appeal) {
            return redirect()->route('member.history')->with('status', 'An appeal has already been submitted for this borrow.');
        }

        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:20', 'max:2000'],
        ]);

        BorrowAppeal::create([
            'borrow_id' => $borrow->id,
            'member_id' => $member->id,
            'reason' => $validated['reason'],
            'status' => BorrowAppeal::STATUS_PENDING,
        ]);

        return redirect()
            ->route('member.history')
            ->with('status', 'Your overdue appeal was submitted for staff review.');
    }

    // AC-35 Ã¢â‚¬â€ member-only payment history page
    public function memberPayments(): View
    {
        $user = Auth::user();
        $member = $user?->member;

        abort_unless($member, 404);

        return $this->renderFineLedger($member, false);
    }

    public function memberLedger(Member $member): View
    {
        $this->authorize('view', $member);
        $this->authorize('update', $member);

        return $this->renderFineLedger($member, true);
    }

    private function renderFineLedger(Member $member, bool $canManage): View
    {
        $member->load(['user', 'finePayments.recordedBy', 'fineAdjustments.recordedBy', 'fineAdjustments.borrow.book', 'fineAdjustments.borrowIssueReport.borrow.book'])->loadCount('activeBorrows');

        $payments = $member->finePayments
            ->sortByDesc('paid_at')
            ->values();
        $adjustments = $member->fineAdjustments
            ->sortByDesc('adjusted_at')
            ->values();

        $stats = [
            'payment_count' => $payments->count(),
            'total_paid' => $member->fine_paid_total,
            'adjustment_count' => $adjustments->count(),
            'total_adjustments' => $member->fine_adjustment_total,
            'outstanding_fine' => $member->live_fine_total,
            'last_payment_at' => optional($payments->first())->paid_at,
            'last_adjustment_at' => optional($adjustments->first())->adjusted_at,
        ];

        return view('members.payments', compact('member', 'payments', 'adjustments', 'stats', 'canManage'));
    }

    public function appeals(Request $request): View
    {
        $status = (string) $request->query('status', 'pending');
        if (! in_array($status, ['pending', 'approved', 'rejected', 'all'], true)) {
            $status = 'pending';
        }

        $query = BorrowAppeal::with(['borrow.book', 'member.user', 'reviewedBy'])->latest();

        if ($status !== 'all') {
            $query->where('status', $status);
        }

        $appeals = $query->paginate(12)->withQueryString();

        $stats = [
            'pending' => BorrowAppeal::pending()->count(),
            'approved' => BorrowAppeal::approved()->count(),
            'rejected' => BorrowAppeal::where('status', BorrowAppeal::STATUS_REJECTED)->count(),
            'total' => BorrowAppeal::count(),
        ];

        return view('appeals.index', compact('appeals', 'status', 'stats'));
    }

    public function borrowIssueReports(Request $request): View
    {
        $status = (string) $request->query('status', 'pending');
        if (! in_array($status, ['pending', 'approved', 'rejected', 'all'], true)) {
            $status = 'pending';
        }

        $query = BorrowIssueReport::with(['borrow.book', 'member.user', 'reviewedBy'])->latest();

        if ($status !== 'all') {
            $query->where('status', $status);
        }

        $reports = $query->paginate(12)->withQueryString();

        $stats = [
            'pending' => BorrowIssueReport::pending()->count(),
            'approved' => BorrowIssueReport::approved()->count(),
            'rejected' => BorrowIssueReport::where('status', BorrowIssueReport::STATUS_REJECTED)->count(),
            'total' => BorrowIssueReport::count(),
        ];

        return view('borrow-issues.index', compact('reports', 'status', 'stats'));
    }

    public function reviewBorrowIssueReport(Request $request, BorrowIssueReport $report): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in([BorrowIssueReport::STATUS_APPROVED, BorrowIssueReport::STATUS_REJECTED])],
            'reviewed_notes' => ['nullable', 'string', 'max:2000'],
        ]);

        DB::transaction(function () use ($report, $validated) {
            $report->update([
                'status' => $validated['status'],
                'reviewed_notes' => $validated['reviewed_notes'] ?? null,
                'reviewed_by_user_id' => Auth::id(),
                'reviewed_at' => now(),
            ]);

            if ($validated['status'] === BorrowIssueReport::STATUS_APPROVED) {
                if ($report->issue_type === BorrowIssueReport::ISSUE_LOST && $report->borrow->status !== Borrow::STATUS_RETURNED) {
                    $report->borrow->update([
                        'status' => Borrow::STATUS_LOST,
                    ]);
                }

                $settings = app(\App\Services\LibrarySettings::class);
                $fee = $report->issue_type === BorrowIssueReport::ISSUE_LOST
                    ? $settings->lostItemFee()
                    : $settings->damagedItemFee();

                if ($fee > 0) {
                    $report->member->fineAdjustments()->create([
                        'borrow_id' => $report->borrow_id,
                        'borrow_issue_report_id' => $report->id,
                        'recorded_by_user_id' => Auth::id(),
                        'type' => FineAdjustment::TYPE_CHARGE,
                        'amount' => $fee,
                        'reason' => ucfirst($report->issue_type) . ' item fee',
                        'notes' => $validated['reviewed_notes'] ?? null,
                        'adjusted_at' => now(),
                    ]);
                }
            }
        });

        app(\App\Jobs\PredictOverdueRisk::class, ['memberId' => $report->member_id])->handle();

        return back()->with('status', 'Borrow issue report ' . $validated['status'] . '. Risk status will recalculate.');
    }

    public function storeFineAdjustment(StoreFineAdjustmentRequest $request, Member $member): RedirectResponse
    {
        $validated = $request->validated();
        $amount = round((float) $validated['amount'], 2);

        $updatedMember = DB::transaction(function () use ($member, $amount, $validated) {
            $updatedMember = Member::with('user')
                ->whereKey($member->id)
                ->lockForUpdate()
                ->firstOrFail();

            $outstanding = $updatedMember->live_fine_total;

            if ($validated['type'] === FineAdjustment::TYPE_WAIVE && $amount > $outstanding) {
                throw new \App\Exceptions\BusinessRuleException('Waiver cannot be greater than the outstanding fine balance.');
            }

            $adjustment = $updatedMember->fineAdjustments()->create([
                'recorded_by_user_id' => auth()->id(),
                'type' => $validated['type'],
                'amount' => $amount,
                'reason' => $validated['reason'],
                'notes' => $validated['notes'] ?? null,
                'adjusted_at' => now(),
            ]);

            $updatedMember->user->notify(new \App\Notifications\GenericNotification(
                'A fine ' . $adjustment->type . ' of ' . library_money($adjustment->amount) . ' was recorded for your account. Remaining balance: ' . library_money($updatedMember->fresh()->live_fine_total) . '.',
                null,
                url('/my-payments'),
                'fine_adjustment_recorded',
            ));

            return $updatedMember;
        });

        $label = $validated['type'] === FineAdjustment::TYPE_WAIVE ? 'waived' : 'adjusted';

        return redirect()
            ->route('members.show', $updatedMember)
            ->with('status', 'Recorded fine ' . $label . ' of ' . library_money($amount) . '. Remaining balance: ' . library_money($updatedMember->fresh()->live_fine_total) . '.');
    }

    public function reviewAppeal(Request $request, BorrowAppeal $appeal): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in([BorrowAppeal::STATUS_APPROVED, BorrowAppeal::STATUS_REJECTED])],
            'reviewed_notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $appeal->update([
            'status' => $validated['status'],
            'reviewed_notes' => $validated['reviewed_notes'] ?? null,
            'reviewed_by_user_id' => Auth::id(),
            'reviewed_at' => now(),
        ]);

        app(\App\Jobs\PredictOverdueRisk::class, ['memberId' => $appeal->member_id])->handle();

        return back()->with('status', 'Already appealed.');
    }

    // AC-72
    public function catalog(Request $request): View
    {
        $query = Book::with(['categories', 'subjects', 'authors'])
            ->search($request->query('search'))
            ->inCategory($request->query('category'))
            ->inSubject($request->query('subject'))
            ->byAuthor($request->query('author'))
            ->availableOnly($request->query('available'))
            ->stockStatus($request->query('stock_status'));

        $memberId = auth()->user() && auth()->user()->member ? auth()->user()->member->id : null;
        $sort = $request->query('sort', 'latest');

        if ($sort === 'name') {
            $query->orderBy('books.title', 'asc');
        } elseif ($sort === 'borrowed' && $memberId) {
            // Sort by the member's most recent borrow date; books never borrowed appear last
            $query->select('books.*')
                ->leftJoin('borrows', function ($join) use ($memberId) {
                    $join->on('books.id', '=', 'borrows.book_id')
                         ->where('borrows.member_id', '=', $memberId);
                })
                ->orderByRaw('ISNULL(MAX(borrows.borrowed_at)) ASC, MAX(borrows.borrowed_at) DESC')
                ->groupBy('books.id');
        } else {
            $query->latest('books.created_at');
        }

        $books = $query->paginate(10)
            ->withQueryString();

        $categories = Category::orderBy('name')->get();
        $subjects = Subject::roots()->with('children')->orderBy('name')->get();

        // Shelf: active/overdue borrows for the current member only
        $shelfBorrows = collect();
        $preferredTopRatedBooks = collect();
        $user = auth()->user();
        if ($user && $user->cannot('isStaff', User::class) && $user->member) {
            $shelfBorrows = $user->member->borrows()
                ->with(['book.categories', 'book.subjects'])
                ->currentlyActive()
                ->orderBy('due_date', 'asc')
                ->get();

            $preferredTopRatedBooks = $this->topRatedPreferredBooksForMember($user->member);
        }

        return view('books.index', compact('books', 'categories', 'subjects', 'shelfBorrows', 'preferredTopRatedBooks'));
    }

    private function preferredGenresForMember(Member $member)
    {
        $borrowGenres = $member->borrows()
            ->join('books', 'borrows.book_id', '=', 'books.id')
            ->whereNotNull('books.genre')
            ->pluck('books.genre');

        $reviewGenres = $member->reviews()
            ->join('books', 'reviews.book_id', '=', 'books.id')
            ->whereNotNull('books.genre')
            ->pluck('books.genre');

        return $borrowGenres
            ->merge($reviewGenres)
            ->map(fn ($genre) => trim((string) $genre))
            ->filter()
            ->countBy()
            ->sortDesc()
            ->keys()
            ->take(5)
            ->values();
    }

    private function topRatedPreferredBooksForMember(Member $member)
    {
        $preferredSubjectIds = $member->user
            ->subjectPreferences()
            ->pluck('subjects.id');

        if ($preferredSubjectIds->isNotEmpty()) {
            $knownBookIds = $member->borrows()
                ->pluck('book_id')
                ->merge($member->reviews()->pluck('book_id'))
                ->filter()
                ->unique()
                ->values();

            return Book::with(['categories', 'subjects'])
                ->withAvg('reviews', 'rating')
                ->withCount('reviews')
                ->whereHas('subjects', fn ($query) => $query->whereIn('subjects.id', $preferredSubjectIds))
                ->when($knownBookIds->isNotEmpty(), fn ($query) => $query->whereNotIn('id', $knownBookIds))
                ->get()
                ->filter(fn (Book $book) => (float) ($book->reviews_avg_rating ?? 0) >= 4)
                ->sortByDesc(fn (Book $book) => ((float) $book->reviews_avg_rating * 10) + min((int) $book->reviews_count * 2, 100))
                ->take(5)
                ->values();
        }

        $preferredGenres = $this->preferredGenresForMember($member);

        if ($preferredGenres->isEmpty()) {
            return collect();
        }

        $knownBookIds = $member->borrows()
            ->pluck('book_id')
            ->merge($member->reviews()->pluck('book_id'))
            ->filter()
            ->unique()
            ->values();

        return Book::with(['categories', 'subjects'])
            ->withAvg('reviews', 'rating')
            ->withCount('reviews')
            ->whereIn('genre', $preferredGenres)
            ->when($knownBookIds->isNotEmpty(), fn ($query) => $query->whereNotIn('id', $knownBookIds))
            ->get()
            ->filter(fn (Book $book) => (float) ($book->reviews_avg_rating ?? 0) >= 4)
            ->sortByDesc(fn (Book $book) => ((float) $book->reviews_avg_rating * 10) + min((int) $book->reviews_count * 2, 100))
            ->take(5)
            ->values();
    }

    // AC-73
    public function bookShow(Book $book): View
    {
        $book->load(['categories', 'subjects', 'authors', 'publisher', 'reviews.member.user', 'stocks']);

        $reviewEligible = false;

        if (auth()->check() && auth()->user()->isMember() && auth()->user()->member) {
            $member = auth()->user()->member;
            $hasActiveBorrow = $member->borrows()
                ->where('book_id', $book->id)
                ->whereIn('status', Borrow::outstandingStatuses())
                ->exists();

            $hasReturnedBorrow = $member->borrows()
                ->where('book_id', $book->id)
                ->where('status', Borrow::STATUS_RETURNED)
                ->exists();

            $reviewEligible = $hasReturnedBorrow && ! $hasActiveBorrow;
        }

        return view('books.show', compact('book', 'reviewEligible'));
    }

    public function bookForm(?Book $book = null): View
    {
        $subjects = Subject::roots()->with('children')->orderBy('name')->get();
        $authors = Author::orderBy('name')->get();
        $publishers = Publisher::orderBy('name')->get();
        $genreOptions = app(\App\Services\BookGenreService::class)->options();

        return view('books.form', compact('book', 'subjects', 'authors', 'publishers', 'genreOptions'));
    }

    public function authorIndex(Author $author): View
    {
        $books = Book::with(['categories', 'subjects', 'authors'])
            ->whereHas('authors', fn ($q) => $q->where('authors.id', $author->id))
            ->latest()
            ->paginate(12)
            ->withQueryString();

        return view('books.by-author', compact('author', 'books'));
    }

    public function publisherIndex(Publisher $publisher): View
    {
        $books = Book::with(['categories', 'subjects', 'authors', 'publisher'])
            ->where('publisher_id', $publisher->id)
            ->latest()
            ->paginate(12)
            ->withQueryString();

        return view('books.by-publisher', compact('publisher', 'books'));
    }

    // AC-75
    public function stock(Book $book): View
    {
        $book->load('stocks');

        return view('stock.index', compact('book'));
    }

    // AC-77
    public function members(Request $request): View
    {
        $user = auth()->user();
        $filters = [
            'search' => trim((string) $request->query('search', '')),
            'role' => (string) $request->query('role', 'all'),
            'risk' => (string) $request->query('risk', 'all'),
            'expiry' => (string) $request->query('expiry', 'all'),
        ];

        if ($user && $user->can('isAdmin', User::class)) {
            $membersList = Member::with(['user', 'borrows', 'finePayments', 'fineAdjustments'])->withCount('activeBorrows')->latest()->get();
            
            $librarians = User::librarians()->get();
            foreach ($librarians as $lib) {
                if (!$membersList->contains('user_id', $lib->id)) {
                    $newMember = new Member([
                        'user_id' => $lib->id,
                        'member_code' => 'STAFF',
                        'membership_expires_at' => null,
                        'fine_total' => 0.00,
                        'risk_level' => null,
                    ]);
                    $newMember->setRelation('user', $lib);
                    $newMember->active_borrows_count = 0;
                    $membersList->push($newMember);
                }
            }

            $membersList = $membersList->filter(function (Member $member) use ($filters) {
                $matchesSearch = $filters['search'] === ''
                    || str_contains(strtolower($member->user->name ?? ''), strtolower($filters['search']))
                    || str_contains(strtolower($member->user->email ?? ''), strtolower($filters['search']))
                    || str_contains(strtolower($member->member_code ?? ''), strtolower($filters['search']));

                $matchesRole = $filters['role'] === 'all'
                    || ($member->user && $member->user->hasRole($filters['role']));

                $matchesRisk = $filters['risk'] === 'all'
                    || (($member->risk_level ?? 'none') === $filters['risk']);

                $matchesExpiry = match ($filters['expiry']) {
                    'expired' => $member->hasExpiredMembership(),
                    'active' => $member->membership_expires_at !== null && ! $member->hasExpiredMembership(),
                    'none' => $member->membership_expires_at === null,
                    default => true,
                };

                return $matchesSearch && $matchesRole && $matchesRisk && $matchesExpiry;
            })->values();

            $page = request()->get('page', 1);
            $perPage = 15;
            $paginated = new \Illuminate\Pagination\LengthAwarePaginator(
                $membersList->forPage($page, $perPage)->values(),
                $membersList->count(),
                $perPage,
                $page,
                ['path' => request()->url(), 'query' => request()->query()]
            );

            return view('members.index', ['members' => $paginated, 'filters' => $filters]);
        } else {
            $members = Member::with(['user', 'borrows', 'finePayments', 'fineAdjustments'])
                ->withCount('activeBorrows')
                ->when($filters['search'] !== '', function ($query) use ($filters) {
                    $query->where(function ($memberQuery) use ($filters) {
                        $memberQuery->where('member_code', 'like', '%' . $filters['search'] . '%')
                            ->orWhereHas('user', function ($userQuery) use ($filters) {
                                $userQuery->where('name', 'like', '%' . $filters['search'] . '%')
                                    ->orWhere('email', 'like', '%' . $filters['search'] . '%');
                            });
                    });
                })
                ->when($filters['risk'] !== 'all', function ($query) use ($filters) {
                    if ($filters['risk'] === 'none') {
                        $query->whereNull('risk_level');
                    } else {
                        $query->where('risk_level', $filters['risk']);
                    }
                })
                ->when($filters['expiry'] !== 'all', function ($query) use ($filters) {
                    match ($filters['expiry']) {
                        'expired' => $query->whereDate('membership_expires_at', '<', now()->toDateString()),
                        'active' => $query->whereDate('membership_expires_at', '>=', now()->toDateString()),
                        'none' => $query->whereNull('membership_expires_at'),
                        default => $query,
                    };
                })
                ->latest()
                ->paginate(15)
                ->withQueryString();

            return view('members.index', compact('members', 'filters'));
        }
    }

    public function storeMember(StoreMemberRequest $request): RedirectResponse
    {
        DB::transaction(function () use ($request) {
            $user = User::create([
                'name' => $request->name,
                'email' => $request->email,
                'password' => $request->password,
                'role' => User::ROLE_MEMBER,
            ]);

            Member::create([
                'user_id' => $user->id,
                'membership_expires_at' => $request->membership_expires_at,
            ]);
        });

        return redirect()->route('members.index')->with('status', 'Member account created. The user can now sign in.');
    }

    public function renewMember(RenewMembershipRequest $request, Member $member): RedirectResponse
    {
        if ($member->user->role !== User::ROLE_MEMBER) {
            return back()->withErrors(['membership_expires_at' => 'Only member accounts can be renewed.']);
        }

        $years = (int) $request->validated()['years'];

        $renewedMember = DB::transaction(function () use ($member, $years) {
            $renewedMember = Member::with('user')
                ->whereKey($member->id)
                ->lockForUpdate()
                ->firstOrFail();

            $expiresAt = $renewedMember->renewMembership($years);

            $renewedMember->user->notify(new \App\Notifications\GenericNotification(
                'Your membership has been renewed until ' . $expiresAt->format('M j, Y') . '.',
                null,
                url('/dashboard'),
                'membership_renewed',
            ));

            return $renewedMember;
        });

        return redirect()
            ->route('members.show', $renewedMember)
            ->with('status', 'Membership renewed for ' . $years . ' year' . ($years === 1 ? '' : 's') . ' until ' . $renewedMember->membership_expires_at->format('M j, Y') . '.');
    }

    public function storeFinePayment(StoreFinePaymentRequest $request, Member $member): RedirectResponse
    {
        $validated = $request->validated();
        $amount = round((float) $validated['amount'], 2);

        $updatedMember = DB::transaction(function () use ($member, $amount, $validated) {
            $updatedMember = Member::with('user')
                ->whereKey($member->id)
                ->lockForUpdate()
                ->firstOrFail();

            $outstanding = $updatedMember->live_fine_total;

            if ($outstanding <= 0) {
                throw new \App\Exceptions\BusinessRuleException('This member has no outstanding fine balance.');
            }

            if ($amount > $outstanding) {
                throw new \App\Exceptions\BusinessRuleException('Payment cannot be greater than the outstanding fine balance.');
            }

            $payment = $updatedMember->finePayments()->create([
                'recorded_by_user_id' => auth()->id(),
                'amount' => $amount,
                'notes' => $validated['notes'] ?? null,
                'paid_at' => now(),
            ]);

            $updatedMember->user->notify(new \App\Notifications\GenericNotification(
                'A fine payment of $' . number_format($payment->amount, 2) . ' was recorded for your account. Remaining balance: $' . number_format($updatedMember->fresh()->live_fine_total, 2) . '.',
                null,
                url('/my-borrows'),
                'fine_payment_recorded',
            ));

            return $updatedMember;
        });

        return redirect()
            ->route('members.show', $updatedMember)
            ->with('status', 'Recorded fine payment of $' . number_format($amount, 2) . '. Remaining balance: $' . number_format($updatedMember->fresh()->live_fine_total, 2) . '.');
    }

    public function memberCreate(): View
    {
        return view('members.create');
    }

    public function destroyMember(\Illuminate\Http\Request $request, Member $member): RedirectResponse
    {
        $this->authorize('delete', $member);

        if (auth()->user()->cannot('deleteFromMembersPage', $member)) {
            return back()->withErrors(['member' => 'Only member accounts can be archived from this page.']);
        }

        $request->validate([
            'confirm_password' => ['required', 'string'],
        ]);

        if (! \Hash::check($request->confirm_password, auth()->user()->password)) {
            return back()->withErrors(['confirm_password' => 'The password you entered is incorrect. Account archiving failed.']);
        }

        DB::transaction(function () use ($member) {
            $member->user->update(['status' => 'archived']);
        });

        return redirect()->route('members.index')->with('status', 'Member account archived successfully. Historical borrow logs and records are preserved.');
    }

    public function restoreMember(Member $member): RedirectResponse
    {
        $this->authorize('delete', $member);

        if (auth()->user()->cannot('deleteFromMembersPage', $member)) {
            return back()->withErrors(['member' => 'Only member accounts can be restored from this page.']);
        }

        DB::transaction(function () use ($member) {
            $member->user->update(['status' => 'active']);
        });

        return redirect()->route('members.index')->with('status', 'Member account reactivated successfully.');
    }

    public function bulkDestroyBooks(Request $request): RedirectResponse
    {
        $request->validate([
            'confirm_password' => ['required', 'string'],
            'book_ids' => ['required', 'array'],
            'book_ids.*' => ['exists:books,id'],
        ]);

        if (! \Hash::check($request->confirm_password, auth()->user()->password)) {
            return back()->withErrors(['confirm_password' => 'The password you entered is incorrect. Book deletion failed.']);
        }

        DB::transaction(function () use ($request) {
            $books = Book::whereIn('id', $request->book_ids)->get();
            foreach ($books as $book) {
                if ($book->cover_image) {
                    \Illuminate\Support\Facades\Storage::disk('public')->delete($book->cover_image);
                }
                $book->delete(); // cascades deletes
            }
        });

        return back()->with('status', 'Selected books deleted successfully.');
    }

    public function updateMemberRole(UpdateMemberRoleRequest $request, User $user): RedirectResponse
    {
        if (auth()->user()->cannot('reassignFromMembersPage', $user)) {
            return back()->withErrors(['role' => 'Admin accounts cannot be reassigned from this page.']);
        }

        $validated = $request->validated();

        $user->update(['role' => $validated['role']]);

        $user->syncMemberProfileForRole($validated['role']);

        return back()->with('status', 'Account role updated to ' . ucfirst($validated['role']) . '.');
    }

    // AC-78
    public function memberShow(Request $request, Member $member): View
    {
        $member->load(['user', 'borrows.book', 'borrows.appeal.reviewedBy', 'borrows.issueReport.reviewedBy', 'visits'])->loadCount('activeBorrows');

        $borrowStatus = (string) $request->query('status', 'all');
        $borrowStatuses = [
            'all' => 'All',
            'active' => 'Active',
            'returned' => 'Returned',
        ];

        $memberBorrows = $member->borrows
            ->sortByDesc('borrowed_at')
            ->filter(function (Borrow $borrow) use ($borrowStatus): bool {
                return match ($borrowStatus) {
                    'active' => $borrow->isActive(),
                    'returned' => $borrow->status === Borrow::STATUS_RETURNED,
                    default => true,
                };
            })
            ->values();
        $latestBorrowReceipt = $member->borrows->sortByDesc('borrowed_at')->first();

        $memberVisits = $member->visits->sortByDesc('checked_in_at')->take(10)->values();
        $completedVisits = $member->visits->filter(fn (Visit $visit) => $visit->checked_out_at !== null);
        $visitStats = [
            'total' => $member->visits->count(),
            'active' => $member->visits->whereNull('checked_out_at')->count(),
            'this_month' => $member->visits->filter(fn (Visit $visit) => $visit->checked_in_at?->isSameMonth(now()))->count(),
            'average_minutes' => $completedVisits->isEmpty() ? 0 : (int) round($completedVisits->avg(fn (Visit $visit) => $visit->duration_minutes)),
            'last_visit' => $member->visits->sortByDesc('checked_in_at')->first(),
        ];

        return view('members.show', compact('member', 'memberBorrows', 'borrowStatus', 'borrowStatuses', 'latestBorrowReceipt', 'memberVisits', 'visitStats'));
    }

    public function visits(Request $request): View
    {
        $activeVisits = Visit::active()
            ->with('member.user')
            ->oldest('checked_in_at')
            ->get();

        $todayVisits = Visit::today()
            ->with('member.user')
            ->latest('checked_in_at')
            ->paginate(15)
            ->withQueryString();

        $todayAll = Visit::today()->get();
        $visitStats = [
            'inside' => $activeVisits->count(),
            'today' => $todayAll->count(),
            'average_minutes' => $todayAll->isEmpty() ? 0 : (int) round($todayAll->avg(fn (Visit $visit) => $visit->duration_minutes)),
            'forgotten' => $activeVisits->filter(fn (Visit $visit) => $visit->checked_in_at?->lt(now()->subHours(8)))->count(),
        ];

        return view('visits.index', compact('activeVisits', 'todayVisits', 'visitStats'));
    }

    public function visitKiosk(): View
    {
        return view('visits.kiosk');
    }

    // AC-47
    public function borrows(Request $request): View
    {
        $user = auth()->user();
        $isStaff = $user && $user->isStaff();
        $queue = $isStaff ? (string) $request->route('queue', 'borrow') : 'history';

        if (! in_array($queue, ['borrow', 'return', 'lost', 'history'], true)) {
            $queue = 'borrow';
        }

        if (!$isStaff) {
            $memberId = $user->member->id ?? 0;
            $borrows = Borrow::with(['book', 'issueReport', 'member.fineAdjustments.borrowIssueReport'])->where('member_id', $memberId)->latest()->paginate(15);
            $books = collect();
            $members = collect();

            $counts = [
                'total' => Borrow::where('member_id', $memberId)->count(),
                'active' => Borrow::where('member_id', $memberId)->currentlyActive()->where('due_date', '>=', now())->count(),
                'overdue' => Borrow::where('member_id', $memberId)->liveOverdue()->count(),
                'returned' => Borrow::where('member_id', $memberId)->where('status', 'returned')->count(),
                'cancelled' => \App\Models\Reservation::where('member_id', $memberId)
                    ->where('status', \App\Models\Reservation::STATUS_CANCELLED)
                    ->count(),
            ];
        } else {
            $borrowQuery = Borrow::with(['book', 'member.user', 'issueReport', 'member.fineAdjustments.borrowIssueReport']);

            if ($queue === 'return') {
                $borrowQuery->whereIn('status', Borrow::outstandingStatuses())
                    ->orderByRaw('CASE WHEN due_date < ? THEN 0 ELSE 1 END', [now()->toDateTimeString()])
                    ->orderBy('due_date');
            } elseif ($queue === 'lost') {
                $borrowQuery->where('status', Borrow::STATUS_LOST)
                    ->latest('updated_at');
            } else {
                $borrowQuery->latest();
            }

            $borrows = $borrowQuery->paginate(15);
            $books = Book::where('available_copies', '>', 0)->orderBy('title')->get();
            $members = Member::with('user')->withCount('activeBorrows')->get();

            $counts = [
                'total' => Borrow::count(),
                'active' => Borrow::currentlyActive()->where('due_date', '>=', now())->count(),
                'overdue' => Borrow::liveOverdue()->count(),
                'returned' => Borrow::where('status', 'returned')->count(),
                'cancelled' => \App\Models\Reservation::where('status', \App\Models\Reservation::STATUS_CANCELLED)->count(),
            ];
        }

        return view('borrows.index', compact('borrows', 'books', 'members', 'counts', 'queue'));
    }

    public function borrowSetup(): View
    {
        $settings = app(\App\Services\LibrarySettings::class);
        $riskSetting = RiskSetting::current();
        return view('borrows.setup', [
            'finePerDay' => $settings->finePerDay(),
            'lostItemFee' => $settings->lostItemFee(),
            'damagedItemFee' => $settings->damagedItemFee(),
            'defaultBorrowDuration' => $settings->defaultBorrowDuration(),
            'maxBooksPerMember' => $settings->maxBooksPerMember(),
            'gracePeriodDays' => $settings->gracePeriodDays(),
            'riskSetting' => $riskSetting,
        ]);
    }

    // AC-76
    public function pdfImport(): View
    {
        return view('catalog.import');
    }

    // AC-80
    public function recommendations(): View
    {
        $preferredTopRatedBooks = collect();
        $highestRatedBooks = collect();
        $user = auth()->user();

        if ($user && $user->member) {
            $preferredTopRatedBooks = $this->topRatedPreferredBooksForMember($user->member);
        }

        $highestRatedBooks = $this->highestRatedBooks($user?->member);

        return view('recommendations.index', compact('preferredTopRatedBooks', 'highestRatedBooks'));
    }

    /**
     * Highest-rated books across the entire catalog (ties to AC-79).
     */
    private function highestRatedBooks(?Member $member)
    {
        $knownBookIds = $member
            ? $member->borrows()->pluck('book_id')
                ->merge($member->reviews()->pluck('book_id'))
                ->filter()->unique()->values()
            : collect();

        return Book::with(['categories', 'subjects'])
            ->withAvg('reviews', 'rating')
            ->withCount('reviews')
            ->when($knownBookIds->isNotEmpty(), fn ($query) => $query->whereNotIn('id', $knownBookIds))
            ->get()
            ->filter(fn (Book $book) => (float) ($book->reviews_avg_rating ?? 0) >= 4)
            ->sortByDesc(fn (Book $book) => ((float) $book->reviews_avg_rating * 10) + min((int) $book->reviews_count * 2, 100))
            ->take(5)
            ->values();
    }

    public function booksManage(Request $request): View
    {
        $query = Book::with(['categories', 'subjects'])
            ->search($request->query('search'))
            ->inCategory($request->query('category'))
            ->inSubject($request->query('subject'))
            ->availableOnly($request->query('available'))
            ->stockStatus($request->query('stock_status'));

        if ($request->filled('ai_status')) {
            $query->where('ai_status', $request->query('ai_status'));
        }

        if ($request->filled('date_filter')) {
            $dateFilter = $request->query('date_filter');
            if ($dateFilter === 'this_year') {
                $query->where('published_year', now()->year);
            } elseif ($dateFilter === 'last_5_years') {
                $query->where('published_year', '>=', now()->subYears(5)->year);
            } elseif ($dateFilter === 'older') {
                $query->where('published_year', '<', now()->subYears(5)->year);
            } elseif ($dateFilter === 'added_this_month') {
                $query->whereMonth('created_at', now()->month)
                      ->whereYear('created_at', now()->year);
            }
        }

        $books = $query->latest()
            ->paginate(10)
            ->withQueryString();

        $categories = Category::orderBy('name')->get();

        return view('books.manage', compact('books', 'categories'));
    }

    public function stockGlobal(Request $request): View
    {
        $query = Book::with('stocks');

        if ($request->filled('search')) {
            $query->search($request->query('search'));
        }

        if ($request->filled('stock_status')) {
            $query->where('stock_status', $request->query('stock_status'));
        }

        if ($request->filled('action')) {
            $action = $request->query('action');
            if ($action === 'pending') {
                $query->whereHas('stocks', function ($q) {
                    $q->where('status', 'pending');
                });
            } elseif ($action === 'completed') {
                $query->whereDoesntHave('stocks', function ($q) {
                    $q->where('status', 'pending');
                });
            }
        }

        if ($request->filled('date_filter')) {
            $dateFilter = $request->query('date_filter');
            $query->whereHas('stocks', function ($q) use ($dateFilter) {
                if ($dateFilter === 'today') {
                    $q->where(function($sq) {
                        $sq->whereDate('expected_date', now()->toDateString())
                           ->orWhereDate('received_date', now()->toDateString());
                    });
                } elseif ($dateFilter === 'this_week') {
                    $q->where(function($sq) {
                        $sq->whereBetween('expected_date', [now()->startOfWeek()->toDateString(), now()->endOfWeek()->toDateString()])
                           ->orWhereBetween('received_date', [now()->startOfWeek()->toDateString(), now()->endOfWeek()->toDateString()]);
                    });
                } elseif ($dateFilter === 'this_month') {
                    $q->where(function($sq) {
                        $sq->whereBetween('expected_date', [now()->startOfMonth()->toDateString(), now()->endOfMonth()->toDateString()])
                           ->orWhereBetween('received_date', [now()->startOfMonth()->toDateString(), now()->endOfMonth()->toDateString()]);
                    });
                } elseif ($dateFilter === 'overdue') {
                    $q->where('status', 'pending')
                      ->whereDate('expected_date', '<', now()->toDateString());
                }
            });
        }

        $books = $query->latest()
            ->paginate(10)
            ->withQueryString();

        // Summary stats
        $stats = [
            'upcoming'   => \App\Models\BookStock::where('status', 'pending')->distinct('book_id')->count('book_id'),
            'new'        => Book::where('stock_status', 'new')->count(),
            'available'  => Book::where('stock_status', 'available')->count(),
            'unavailable'=> Book::where('stock_status', 'unavailable')->count(),
        ];

        // Recent stock activity (last 10 stock records with book)
        $recentActivity = \App\Models\BookStock::with('book')
            ->latest()
            ->take(10)
            ->get();

        $fineStats = $this->staffStats();
        $tab = $request->query('tab', 'books');

        return view('stock.global', compact('books', 'stats', 'recentActivity', 'fineStats', 'tab'));
    }

    public function reservations(Request $request): View
    {
        $filters = [
            'search' => trim((string) $request->query('search', '')),
            'status' => (string) $request->query('status', 'all'),
            'date_filter' => (string) $request->query('date_filter', 'all'),
            'sort' => (string) $request->query('sort', 'latest'),
        ];

        $allowedStatuses = [
            'all',
            \App\Models\Reservation::STATUS_PENDING,
            \App\Models\Reservation::STATUS_BORROWED,
            \App\Models\Reservation::STATUS_CANCELLED,
        ];

        if (! in_array($filters['status'], $allowedStatuses, true)) {
            $filters['status'] = 'all';
        }

        if (! in_array($filters['date_filter'], ['all', 'today', 'week', 'month', 'older'], true)) {
            $filters['date_filter'] = 'all';
        }

        if (! in_array($filters['sort'], ['latest', 'oldest'], true)) {
            $filters['sort'] = 'latest';
        }

        $baseQuery = \App\Models\Reservation::query();
        if (auth()->user()->cannot('viewAny', \App\Models\Reservation::class)) {
            $baseQuery->where('member_id', auth()->user()->member->id ?? 0);
        }

        $statusCounts = [
            'all' => (clone $baseQuery)->count(),
            \App\Models\Reservation::STATUS_PENDING => (clone $baseQuery)->where('status', \App\Models\Reservation::STATUS_PENDING)->count(),
            \App\Models\Reservation::STATUS_BORROWED => (clone $baseQuery)->where('status', \App\Models\Reservation::STATUS_BORROWED)->count(),
            \App\Models\Reservation::STATUS_CANCELLED => (clone $baseQuery)->where('status', \App\Models\Reservation::STATUS_CANCELLED)->count(),
        ];

        $query = (clone $baseQuery)->with(['book', 'member.user']);

        if ($filters['search'] !== '') {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->whereHas('book', function ($bookQuery) use ($search) {
                    $bookQuery->where('title', 'like', "%{$search}%")
                        ->orWhere('author', 'like', "%{$search}%")
                        ->orWhere('isbn', 'like', "%{$search}%");
                })
                    ->orWhereHas('member', function ($memberQuery) use ($search) {
                        $memberQuery->where('member_code', 'like', "%{$search}%")
                            ->orWhereHas('user', function ($userQuery) use ($search) {
                                $userQuery->where('name', 'like', "%{$search}%")
                                    ->orWhere('email', 'like', "%{$search}%");
                            });
                    });
            });
        }

        if ($filters['status'] !== 'all') {
            $query->where('status', $filters['status']);
        }

        match ($filters['date_filter']) {
            'today' => $query->whereDate('created_at', now()->toDateString()),
            'week' => $query->whereBetween('created_at', [now()->startOfWeek(), now()->endOfWeek()]),
            'month' => $query->whereBetween('created_at', [now()->startOfMonth(), now()->endOfMonth()]),
            'older' => $query->where('created_at', '<', now()->startOfMonth()),
            default => null,
        };

        $filters['sort'] === 'oldest' ? $query->oldest() : $query->latest();

        $reservations = $query->paginate(15)->withQueryString();
        return view('reservations.index', compact('reservations', 'filters', 'statusCounts'));
    }

    public function calendar(Request $request): View
    {
        $user = auth()->user();
        $isStaff = $user->isStaff();
        $month = now()->startOfMonth();
        $selectedDate = null;

        if ($request->filled('date')) {
            try {
                $selectedDate = \Illuminate\Support\Carbon::createFromFormat('Y-m-d', (string) $request->query('date'))->startOfDay();
                $month = $selectedDate->copy()->startOfMonth();
            } catch (\Throwable) {
                $selectedDate = null;
                $month = now()->startOfMonth();
            }
        } elseif ($request->filled('month')) {
            try {
                $month = \Illuminate\Support\Carbon::createFromFormat('Y-m', (string) $request->query('month'))->startOfMonth();
            } catch (\Throwable) {
                $month = now()->startOfMonth();
            }
        }

        $rangeStart = $month->copy()->startOfMonth()->startOfWeek();
        $rangeEnd = $month->copy()->endOfMonth()->endOfWeek();
        $memberId = $user->member->id ?? 0;
        $events = collect();

        $addEvent = function (string $date, string $title, string $subtitle, string $type, string $href, ?string $meta = null) use ($events) {
            $events->push([
                'date' => $date,
                'title' => $title,
                'subtitle' => $subtitle,
                'type' => $type,
                'href' => $href,
                'meta' => $meta,
            ]);
        };

        $borrowQuery = Borrow::with(['book', 'member.user']);
        if (! $isStaff) {
            $borrowQuery->where('member_id', $memberId);
        }

        (clone $borrowQuery)
            ->whereIn('status', Borrow::outstandingStatuses())
            ->whereNotNull('due_date')
            ->whereBetween('due_date', [$rangeStart, $rangeEnd])
            ->get()
            ->each(function (Borrow $borrow) use ($addEvent, $isStaff) {
                $isOverdue = $borrow->isLiveOverdue();
                $memberName = $isStaff ? ' - ' . ($borrow->member->user->name ?? 'Member') : '';
                $addEvent(
                    $borrow->due_date->toDateString(),
                    $isOverdue ? 'Overdue return' : 'Book due',
                    ($borrow->book->title ?? 'Untitled book') . $memberName,
                    $isOverdue ? 'overdue' : 'due',
                    $isStaff ? route('borrows.index') : route('member.history'),
                    $borrow->due_date->format('M j')
                );
            });

        (clone $borrowQuery)
            ->where('status', Borrow::STATUS_RETURNED)
            ->whereNotNull('returned_at')
            ->whereBetween('returned_at', [$rangeStart, $rangeEnd])
            ->get()
            ->each(function (Borrow $borrow) use ($addEvent, $isStaff) {
                $memberName = $isStaff ? ' - ' . ($borrow->member->user->name ?? 'Member') : '';
                $addEvent(
                    $borrow->returned_at->toDateString(),
                    'Book returned',
                    ($borrow->book->title ?? 'Untitled book') . $memberName,
                    'returned',
                    $isStaff ? route('borrows.index') : route('member.history'),
                    $borrow->returned_at->format('M j')
                );
            });

        $reservationQuery = \App\Models\Reservation::with(['book', 'member.user']);
        if (! $isStaff) {
            $reservationQuery->where('member_id', $memberId);
        }

        $reservationLabels = [
            \App\Models\Reservation::STATUS_PENDING => ['Pending hold', 'reservation_pending'],
            \App\Models\Reservation::STATUS_BORROWED => ['Reservation issued', 'reservation_borrowed'],
            \App\Models\Reservation::STATUS_CANCELLED => ['Hold cancelled', 'reservation_cancelled'],
        ];

        $reservationQuery
            ->whereBetween('created_at', [$rangeStart, $rangeEnd])
            ->get()
            ->each(function (\App\Models\Reservation $reservation) use ($addEvent, $reservationLabels, $isStaff) {
                [$label, $type] = $reservationLabels[$reservation->status] ?? ['Reservation update', 'reservation'];
                $memberName = $isStaff ? ' - ' . ($reservation->member->user->name ?? 'Member') : '';
                $addEvent(
                    $reservation->created_at->toDateString(),
                    $label,
                    ($reservation->book->title ?? 'Untitled book') . $memberName,
                    $type,
                    route('reservations.index'),
                    ucfirst($reservation->status)
                );
            });

        if ($isStaff) {
            \App\Models\BookStock::with('book')
                ->where('status', \App\Models\BookStock::STATUS_PENDING)
                ->whereNotNull('expected_date')
                ->whereBetween('expected_date', [$rangeStart->toDateString(), $rangeEnd->toDateString()])
                ->get()
                ->each(function (\App\Models\BookStock $stock) use ($addEvent) {
                    $addEvent(
                        $stock->expected_date->toDateString(),
                        'Stock expected',
                        ($stock->book->title ?? 'Untitled book') . ' - ' . $stock->quantity . ' copies',
                        'stock_expected',
                        route('stock.global'),
                        'Incoming'
                    );
                });

            \App\Models\BookStock::with('book')
                ->where('status', \App\Models\BookStock::STATUS_RECEIVED)
                ->whereNotNull('received_date')
                ->whereBetween('received_date', [$rangeStart->toDateString(), $rangeEnd->toDateString()])
                ->get()
                ->each(function (\App\Models\BookStock $stock) use ($addEvent) {
                    $addEvent(
                        $stock->received_date->toDateString(),
                        'Stock received',
                        ($stock->book->title ?? 'Untitled book') . ' - ' . $stock->quantity . ' copies',
                        'stock_received',
                        route('stock.global'),
                        'Received'
                    );
                });
        }

        \App\Models\Review::with(['book', 'member.user'])
            ->when(! $isStaff, fn ($query) => $query->where('member_id', $memberId))
            ->whereBetween('created_at', [$rangeStart, $rangeEnd])
            ->get()
            ->each(function (\App\Models\Review $review) use ($addEvent, $isStaff) {
                $memberName = $isStaff ? ' - ' . ($review->member->user->name ?? 'Member') : '';
                $addEvent(
                    $review->created_at->toDateString(),
                    'Review posted',
                    ($review->book->title ?? 'Untitled book') . $memberName,
                    'review',
                    route('reviews.index'),
                    $review->rating . '/5'
                );
            });

        $events = $events->sortBy([['date', 'asc'], ['title', 'asc']])->values();
        $eventsByDate = $events->groupBy('date');
        $calendarDays = [];
        $cursor = $rangeStart->copy();

        while ($cursor->lte($rangeEnd)) {
            $key = $cursor->toDateString();
            $calendarDays[] = [
                'date' => $cursor->copy(),
                'key' => $key,
                'inMonth' => $cursor->isSameMonth($month),
                'isToday' => $cursor->isToday(),
                'isSelected' => $selectedDate && $cursor->isSameDay($selectedDate),
                'events' => $eventsByDate->get($key, collect())->values(),
            ];
            $cursor->addDay();
        }

        $selectedEvents = $selectedDate
            ? $eventsByDate->get($selectedDate->toDateString(), collect())->values()
            : collect();

        $agendaEvents = $events
            ->filter(fn ($event) => \Illuminate\Support\Carbon::parse($event['date'])->gte(now()->startOfDay()))
            ->take(8)
            ->values();

        $summary = [
            'total' => $events->count(),
            'urgent' => $events->whereIn('type', ['overdue', 'due'])->count(),
            'holds' => $events->whereIn('type', ['reservation_pending', 'reservation_borrowed', 'reservation_cancelled'])->count(),
            'stock' => $events->whereIn('type', ['stock_expected', 'stock_received'])->count(),
        ];

        return view('calendar.index', compact('month', 'selectedDate', 'selectedEvents', 'calendarDays', 'events', 'agendaEvents', 'summary', 'isStaff'));
    }

    public function approveReservation(ApproveReservationRequest $request, \App\Models\Reservation $reservation)
    {
        if ($reservation->status !== \App\Models\Reservation::STATUS_PENDING) {
            return redirect()->back()->with('error', 'Reservation is not pending.');
        }
        if ($reservation->book->available_copies <= 0) {
            return redirect()->back()->with('error', 'A copy must be available before this reservation can be approved.');
        }

        try {
            $borrow = app(BorrowService::class)->issue(
                $reservation->member,
                $reservation->book
            );
        } catch (\App\Exceptions\BusinessRuleException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }

        // Mark the reservation as fulfilled now that a borrow has been created
        $reservation->update([
            'status'     => \App\Models\Reservation::STATUS_BORROWED,
            'expires_at' => now(),
        ]);

        // Notify staff
        $staff = User::staff()->get();
        foreach ($staff as $s) {
            $s->notify(new \App\Notifications\GenericNotification(
                "Borrow request for '" . ($reservation->book->title ?? 'Book') . "' by " . ($reservation->member->user->name ?? 'Member') . " was approved and issued.",
                $reservation->book->title ?? null,
                url('/reservations'),
                'reservation_approved',
            ));
        }

        return redirect()->back()->with('success', 'Reservation approved â€” book issued to member successfully.');
    }

    public function denyReservation(DenyReservationRequest $request, \App\Models\Reservation $reservation)
    {
        if ($reservation->status !== \App\Models\Reservation::STATUS_PENDING) {
            return redirect()->back()->with('error', 'Reservation is not pending.');
        }

        $reservation->update([
            'status' => \App\Models\Reservation::STATUS_CANCELLED,
        ]);

        $reservation->member->user->notify(
            new \App\Notifications\GenericNotification(
                "Your borrow request for '" . ($reservation->book->title ?? 'Book') . "' was cancelled/denied.",
                $reservation->book->title ?? null,
                url('/reservations'),
                'reservation_denied',
            )
        );

        // Notify staff
        $staff = User::staff()->get();
        foreach ($staff as $s) {
            $s->notify(new \App\Notifications\GenericNotification(
                "Borrow request for '" . ($reservation->book->title ?? 'Book') . "' by " . ($reservation->member->user->name ?? 'Member') . " was denied.",
                $reservation->book->title ?? null,
                url('/reservations'),
                'reservation_denied',
            ));
        }

        return redirect()->back()->with('success', 'Reservation denied successfully.');
    }

    public function cancelReservation(CancelReservationRequest $request, \App\Models\Reservation $reservation)
    {
        if ($reservation->status !== \App\Models\Reservation::STATUS_PENDING) {
            return redirect()->back()->with('error', 'Only pending reservations can be cancelled.');
        }

        $reservation->update([
            'status' => \App\Models\Reservation::STATUS_CANCELLED,
        ]);

        $reservation->member->user->notify(
            new \App\Notifications\GenericNotification(
                "Your borrow request for '" . ($reservation->book->title ?? 'Book') . "' was cancelled.",
                $reservation->book->title ?? null,
                url('/reservations'),
                'reservation_cancelled',
            )
        );

        $staff = User::staff()->get();
        foreach ($staff as $staffUser) {
            $staffUser->notify(new \App\Notifications\GenericNotification(
                "Borrow request for '" . ($reservation->book->title ?? 'Book') . "' by " . ($reservation->member->user->name ?? 'Member') . " was cancelled.",
                $reservation->book->title ?? null,
                url('/reservations'),
                'reservation_cancelled',
            ));
        }

        return redirect()->back()->with('success', 'Reservation cancelled successfully.');
    }

    public function reviews(Request $request): View
    {
        $filters = [
            'search' => trim((string) $request->query('search', '')),
            'rating' => (string) $request->query('rating', 'all'),
            'comment' => (string) $request->query('comment', 'all'),
            'date_filter' => (string) $request->query('date_filter', 'all'),
            'sort' => (string) $request->query('sort', 'latest'),
        ];

        if (! in_array($filters['rating'], ['all', '5', '4', '3', '2', '1'], true)) {
            $filters['rating'] = 'all';
        }

        if (! in_array($filters['comment'], ['all', 'written', 'rating_only'], true)) {
            $filters['comment'] = 'all';
        }

        if (! in_array($filters['date_filter'], ['all', 'today', 'week', 'month', 'older'], true)) {
            $filters['date_filter'] = 'all';
        }

        if (! in_array($filters['sort'], ['latest', 'oldest', 'highest', 'lowest'], true)) {
            $filters['sort'] = 'latest';
        }

        $baseQuery = \App\Models\Review::query();
        if (auth()->user()->cannot('viewAny', \App\Models\Review::class)) {
            $baseQuery->where('member_id', auth()->user()->member->id ?? 0);
        }

        $stats = [
            'total' => (clone $baseQuery)->count(),
            'average' => round((float) (clone $baseQuery)->avg('rating'), 1),
            'written' => (clone $baseQuery)
                ->whereNotNull('comment')
                ->where('comment', '!=', '')
                ->count(),
            'five_star' => (clone $baseQuery)->where('rating', 5)->count(),
        ];

        $ratingCounts = [];
        foreach ([5, 4, 3, 2, 1] as $rating) {
            $ratingCounts[$rating] = (clone $baseQuery)->where('rating', $rating)->count();
        }

        $query = (clone $baseQuery)->with(['book', 'member.user']);

        if ($filters['search'] !== '') {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->where('comment', 'like', "%{$search}%")
                    ->orWhereHas('book', function ($bookQuery) use ($search) {
                        $bookQuery->where('title', 'like', "%{$search}%")
                            ->orWhere('author', 'like', "%{$search}%")
                            ->orWhere('isbn', 'like', "%{$search}%");
                    })
                    ->orWhereHas('member.user', function ($userQuery) use ($search) {
                        $userQuery->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%");
                    });
            });
        }

        if ($filters['rating'] !== 'all') {
            $query->where('rating', (int) $filters['rating']);
        }

        if ($filters['comment'] === 'written') {
            $query->whereNotNull('comment')->where('comment', '!=', '');
        } elseif ($filters['comment'] === 'rating_only') {
            $query->where(function ($q) {
                $q->whereNull('comment')->orWhere('comment', '');
            });
        }

        match ($filters['date_filter']) {
            'today' => $query->whereDate('created_at', now()->toDateString()),
            'week' => $query->whereBetween('created_at', [now()->startOfWeek(), now()->endOfWeek()]),
            'month' => $query->whereBetween('created_at', [now()->startOfMonth(), now()->endOfMonth()]),
            'older' => $query->where('created_at', '<', now()->startOfMonth()),
            default => null,
        };

        match ($filters['sort']) {
            'oldest' => $query->oldest(),
            'highest' => $query->orderByDesc('rating')->latest(),
            'lowest' => $query->orderBy('rating')->latest(),
            default => $query->latest(),
        };

        $reviews = $query->paginate(15)->withQueryString();

        return view('reviews.index', compact('reviews', 'filters', 'stats', 'ratingCounts'));
    }

    public function reports(Request $request): View
    {
        $filters = [
            'search' => trim((string) $request->query('search', '')),
            'reason' => (string) $request->query('reason', 'all'),
            'date_filter' => (string) $request->query('date_filter', 'all'),
            'sort' => (string) $request->query('sort', 'latest'),
        ];

        if (! in_array($filters['reason'], ['all', 'Damaged', 'Incorrect Info', 'Missing Pages', 'Other'], true)) {
            $filters['reason'] = 'all';
        }

        if (! in_array($filters['date_filter'], ['all', 'today', 'week', 'month', 'older'], true)) {
            $filters['date_filter'] = 'all';
        }

        if (! in_array($filters['sort'], ['latest', 'oldest'], true)) {
            $filters['sort'] = 'latest';
        }

        $baseQuery = \App\Models\BookReport::query();

        $stats = [
            'total' => (clone $baseQuery)->count(),
            'this_month' => (clone $baseQuery)->whereBetween('created_at', [now()->startOfMonth(), now()->endOfMonth()])->count(),
            'with_details' => (clone $baseQuery)->whereNotNull('details')->where('details', '!=', '')->count(),
            'unique_books' => (clone $baseQuery)->distinct('book_id')->count('book_id'),
        ];

        $reasonCounts = [];
        foreach (['Damaged', 'Incorrect Info', 'Missing Pages', 'Other'] as $reason) {
            $reasonCounts[$reason] = (clone $baseQuery)->where('reason', $reason)->count();
        }

        $query = (clone $baseQuery)->with(['book', 'user']);

        if ($filters['search'] !== '') {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->where('reason', 'like', "%{$search}%")
                    ->orWhere('details', 'like', "%{$search}%")
                    ->orWhereHas('book', function ($bookQuery) use ($search) {
                        $bookQuery->where('title', 'like', "%{$search}%")
                            ->orWhere('author', 'like', "%{$search}%")
                            ->orWhere('isbn', 'like', "%{$search}%");
                    })
                    ->orWhereHas('user', function ($userQuery) use ($search) {
                        $userQuery->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%");
                    });
            });
        }

        if ($filters['reason'] !== 'all') {
            $query->where('reason', $filters['reason']);
        }

        match ($filters['date_filter']) {
            'today' => $query->whereDate('created_at', now()->toDateString()),
            'week' => $query->whereBetween('created_at', [now()->startOfWeek(), now()->endOfWeek()]),
            'month' => $query->whereBetween('created_at', [now()->startOfMonth(), now()->endOfMonth()]),
            'older' => $query->where('created_at', '<', now()->startOfMonth()),
            default => null,
        };

        match ($filters['sort']) {
            'oldest' => $query->oldest(),
            default => $query->latest(),
        };

        $reports = $query->paginate(15)->withQueryString();

        return view('reports.index', compact('reports', 'filters', 'stats', 'reasonCounts'));
    }

    public function activityLogs(): View
    {
        $activities = collect();

        // 1. Borrows
        $borrows = Borrow::with(['book', 'member.user'])->latest()->limit(30)->get();
        foreach ($borrows as $b) {
            $activities->push([
                'type' => 'borrow',
                'title' => $b->status === 'returned' 
                    ? "Returned '" . ($b->book->title ?? 'Untitled') . "'" 
                    : "Borrowed '" . ($b->book->title ?? 'Untitled') . "'",
                'user' => $b->member->user->name ?? 'Member',
                'user_role' => $b->member->user->role ?? 'member',
                'time' => $b->updated_at ?? $b->created_at,
                'color' => $b->status === 'returned' ? 'bg-slate-500' : 'bg-green-500',
                'status' => 'Success'
            ]);
        }

        // 2. Reservations
        $reservations = \App\Models\Reservation::with(['book', 'member.user', 'approver'])->latest()->limit(30)->get();
        foreach ($reservations as $r) {
            if ($r->status === 'fulfilled') {
                $activities->push([
                    'type' => 'reservation',
                    'title' => "Approved reservation for '" . ($r->book->title ?? 'Untitled') . "'",
                    'user' => $r->approver->name ?? 'Staff',
                    'user_role' => $r->approver->role ?? 'unknown',
                    'time' => $r->approved_at ?? $r->updated_at ?? $r->created_at,
                    'color' => 'bg-emerald-500',
                    'status' => 'Success'
                ]);
            } elseif ($r->status === 'cancelled') {
                $activities->push([
                    'type' => 'reservation',
                    'title' => "Denied/Cancelled reservation for '" . ($r->book->title ?? 'Untitled') . "'",
                    'user' => $r->approver->name ?? 'System',
                    'user_role' => $r->approver->role ?? 'system',
                    'time' => $r->approved_at ?? $r->updated_at ?? $r->created_at,
                    'color' => 'bg-rose-500',
                    'status' => 'Warning'
                ]);
            } else {
                $activities->push([
                    'type' => 'reservation',
                    'title' => "Reserved '" . ($r->book->title ?? 'Untitled') . "'",
                    'user' => $r->member->user->name ?? 'Member',
                    'user_role' => $r->member->user->role ?? 'member',
                    'time' => $r->updated_at ?? $r->created_at,
                    'color' => 'bg-blue-500',
                    'status' => 'Info'
                ]);
            }
        }

        // 3. Reviews
        $reviews = \App\Models\Review::with(['book', 'member.user'])->latest()->limit(30)->get();
        foreach ($reviews as $rv) {
            $activities->push([
                'type' => 'review',
                'title' => "Reviewed '" . ($rv->book->title ?? 'Untitled') . "' â€” " . $rv->rating . " stars",
                'user' => $rv->member->user->name ?? 'Member',
                'user_role' => $rv->member->user->role ?? 'member',
                'time' => $rv->created_at,
                'color' => 'bg-amber-500',
                'status' => 'Success'
            ]);
        }

        // 4. Book Stock
        $stocks = \App\Models\BookStock::with(['book'])->latest()->limit(30)->get();
        foreach ($stocks as $s) {
            $activities->push([
                'type' => 'stock',
                'title' => $s->status === 'received'
                    ? "Received " . $s->quantity . " copies of '" . ($s->book->title ?? 'Untitled') . "'"
                    : "Requested " . $s->quantity . " copies of '" . ($s->book->title ?? 'Untitled') . "'",
                'user' => 'Librarian',
                'user_role' => 'librarian',
                'time' => $s->updated_at ?? $s->created_at,
                'color' => 'bg-indigo-500',
                'status' => 'Success'
            ]);
        }

        // 5. Book Reports
        $reports = \App\Models\BookReport::with(['book', 'user'])->latest()->limit(30)->get();
        foreach ($reports as $rep) {
            $activities->push([
                'type' => 'report',
                'title' => "Reported '" . ($rep->book->title ?? 'Untitled') . "' for " . $rep->reason,
                'user' => $rep->user->name ?? 'User',
                'user_role' => $rep->user->role ?? 'member',
                'time' => $rep->created_at,
                'color' => 'bg-rose-500',
                'status' => 'Warning'
            ]);
        }

        // Sort by time desc
        $activities = $activities->sortByDesc('time')->values();

        return view('dashboards.activity', compact('activities'));
    }

    public function settings(): View
    {
        $user = Auth::user();
        $member = $user->member;
        
        $activeBorrows = $member
            ? $member->borrows()->with('book')->currentlyActive()->latest()->get()
            : collect();

        $reservations = $member
            ? \App\Models\Reservation::with('book')->where('member_id', $member->id)->latest()->limit(5)->get()
            : collect();

        $reviews = $member
            ? \App\Models\Review::with('book')->where('member_id', $member->id)->latest()->limit(5)->get()
            : collect();

        $memberStats = [
            'member_code' => $member ? $member->member_code : 'N/A',
            'membership_expires_at' => $member ? $member->membership_expires_at : null,
            'membership_expired' => $member ? $member->hasExpiredMembership() : false,
            'active_borrows' => $activeBorrows->count(),
            'outstanding_fine' => $member ? $member->live_fine_total : 0.00,
            'active_reservations' => $member ? \App\Models\Reservation::where('member_id', $member->id)->where('status', 'pending')->count() : 0,
        ];

        // Dynamic values for system health
        $groqApiKey = $user->groq_api_key;
        $apiKeyStatus = !empty($groqApiKey) ? 'Configured' : 'Not Configured';
        $apiKeyMasked = !empty($groqApiKey) 
            ? 'â€¢â€¢â€¢â€¢ â€¢â€¢â€¢â€¢ â€¢â€¢â€¢â€¢ ' . substr($groqApiKey, -4) 
            : 'Not Configured';
        
        $failedJobsCount = \Illuminate\Support\Facades\DB::table('failed_jobs')->count();
        
        // Available Groq models for staff to select
        $availableModels = [
            'llama-3.3-70b-versatile' => 'Llama 3.3 70B (Recommended)',
            'mixtral-8x7b-32768' => 'Mixtral 8x7B 32K (Faster)',
            'gemma2-9b-it' => 'Gemma 2 9B (Instruction-tuned)',
        ];
        
        $currentModel = $user->preferred_ai_model ?? config('groq.model');
        $finePerDay = app(\App\Services\LibrarySettings::class)->finePerDay();

        $hasSystemKey = \App\Models\User::whereNotNull('groq_api_key')
            ->where('groq_api_key', '!=', '')
            ->exists();

        $subjects = Subject::roots()->with('children')->orderBy('name')->get();
        $selectedSubjectIds = $user->isMember()
            ? $user->subjectPreferences()->pluck('subjects.id')->all()
            : [];

        return view('dashboards.settings', compact(
            'user',
            'apiKeyStatus',
            'apiKeyMasked',
            'failedJobsCount',
            'availableModels',
            'currentModel',
            'finePerDay',
            'hasSystemKey',
            'activeBorrows',
            'reservations',
            'reviews',
            'memberStats',
            'subjects',
            'selectedSubjectIds'
        ));
    }

    public function saveSettings(SaveSettingsRequest $request)
    {
        $user = Auth::user();
        $validated = $request->validated();

        $settings = [];
        if (array_key_exists('fine_per_day', $validated)) {
            $settings['fine_per_day'] = (float) $validated['fine_per_day'];
            unset($validated['fine_per_day']);
        }

        unset($validated['subject_ids']);

        $user->update($validated);

        if ($user->isMember()) {
            $user->subjectPreferences()->sync($request->input('subject_ids', []));
        }

        if ($user->can('manageSystemSettings', User::class) && array_key_exists('fine_per_day', $settings)) {
            app(\App\Services\LibrarySettings::class)->setFinePerDay($settings['fine_per_day']);
        }

        return redirect()->back()->with('success', 'Profile updated successfully.');
    }

    public function saveAiModel(SaveAiModelRequest $request)
    {
        $validated = $request->validated();

        // Store in user record
        auth()->user()->update(['preferred_ai_model' => $validated['ai_model']]);

        return redirect()->back()->with('success', 'AI model updated to ' . $validated['ai_model'] . '.');
    }

    public function saveTransactionSettings(\Illuminate\Http\Request $request)
    {
        $this->authorize('manageSystemSettings', User::class);
        $validated = $request->validate([
            'fine_per_day' => ['required', 'numeric', 'min:0', 'max:100'],
            'lost_item_fee' => ['required', 'numeric', 'min:0', 'max:1000'],
            'damaged_item_fee' => ['required', 'numeric', 'min:0', 'max:1000'],
            'default_borrow_duration' => ['required', 'integer', 'min:1', 'max:365'],
            'grace_period_days' => ['required', 'integer', 'min:0', 'max:365'],
        ]);

        $settings = app(\App\Services\LibrarySettings::class);
        $settings->setFinePerDay((float) $validated['fine_per_day']);
        $settings->setLostItemFee((float) $validated['lost_item_fee']);
        $settings->setDamagedItemFee((float) $validated['damaged_item_fee']);
        $settings->setDefaultBorrowDuration((int) $validated['default_borrow_duration']);
        $settings->setGracePeriodDays((int) $validated['grace_period_days']);

        return redirect()->back()->with('success', 'Transaction settings updated successfully.');
    }

    public function saveRiskSettings(SaveRiskSettingsRequest $request)
    {
        $validated = $request->validated();

        RiskSetting::current()->update($validated);

        if (array_key_exists('max_books_per_member', $validated)) {
            app(\App\Services\LibrarySettings::class)->setMaxBooksPerMember((int) $validated['max_books_per_member']);
        }

        return redirect()->back()->with('success', 'Risk settings updated successfully.');
    }

    public function reportBook(ReportBookRequest $request, Book $book)
    {
        $report = \App\Models\BookReport::create([
            'book_id' => $book->id,
            'user_id' => auth()->id(),
            'reason' => $request->reason,
            'details' => $request->details,
        ]);

        // Send notification to staff
        $staff = User::staff()->get();
        foreach ($staff as $s) {
            $s->notify(new \App\Notifications\GenericNotification(
                "Book reported: '" . $book->title . "' was flagged for " . $request->reason,
                $book->title,
                route('reports.index'),
                'book_reported'
            ));
        }

        return new ApiResponseResource([
            'message' => 'Book reported successfully. Thank you!',
        ]);
    }

    public function memberAiHelper(Request $request, GroqService $groq)
    {
        $validated = $request->validate([
            'message' => ['required', 'string', 'max:500'],
            'page' => ['nullable', 'string', 'max:120'],
        ]);

        $user = auth()->user();
        $member = $user->member;
        abort_unless($member, 404);

        $member->loadCount(['activeBorrows', 'reservations', 'reviews']);

        $routes = [
            'dashboard' => ['label' => 'Open Dashboard', 'url' => route('member.dashboard')],
            'transactions' => ['label' => 'View Transaction History', 'url' => route('member.history')],
            'reservations' => ['label' => 'View Reservation Requests', 'url' => route('reservations.index')],
            'reviews' => ['label' => 'View Reviews', 'url' => route('reviews.index')],
            'recommendations' => ['label' => 'See Recommendations', 'url' => route('recommendations')],
            'calendar' => ['label' => 'Open Calendar', 'url' => route('calendar.index')],
            'settings' => ['label' => 'Open Settings', 'url' => route('system.settings')],
        ];

        $systemPrompt = 'You are the member AI helper for an academic library web app. '
            . 'Answer briefly and practically. Help members understand borrowing, reservations, reviews, fines, due dates, recommendations, and where to go in the app. '
            . 'Never claim you completed an action. Suggest navigation only using these route keys: '
            . implode(', ', array_keys($routes)) . '. '
            . 'When the member asks where to find something, always include the best matching action button. '
            . 'Respond only as JSON: {"answer":"short helpful answer","actions":[{"label":"short button label","route":"route_key"}]}. '
            . 'Use at most two actions. If no navigation is useful, actions must be an empty array.';

        $userPrompt = json_encode([
            'member' => [
                'name' => $user->name,
                'member_code' => $member->member_code,
                'active_borrows' => $member->active_borrows_count,
                'reservations' => $member->reservations_count,
                'reviews' => $member->reviews_count,
                'outstanding_fine' => $member->live_fine_total,
            ],
            'current_page' => $validated['page'] ?? '',
            'question' => $validated['message'],
        ]);

        try {
            $raw = $groq->setUserContext($user)->chat($systemPrompt, $userPrompt, true);
            $decoded = json_decode((string) $raw, true);
        } catch (\Throwable) {
            $decoded = $this->fallbackMemberHelperResponse($validated['message'], $member);
        }

        $answer = trim((string) ($decoded['answer'] ?? 'I can help you find transactions, reservations, reviews, recommendations, and due dates.'));
        $answer = mb_substr($answer, 0, 700);

        $actions = collect($decoded['actions'] ?? [])
            ->take(2)
            ->map(function ($action) use ($routes) {
                $key = is_array($action) ? (string) ($action['route'] ?? '') : '';
                if (! isset($routes[$key])) {
                    return null;
                }

                return [
                    'label' => trim((string) ($action['label'] ?? $routes[$key]['label'])) ?: $routes[$key]['label'],
                    'url' => $routes[$key]['url'],
                ];
            })
            ->filter()
            ->values()
            ->all();

        return response()->json([
            'answer' => $answer,
            'actions' => $actions,
        ]);
    }

    private function fallbackMemberHelperResponse(string $message, Member $member): array
    {
        $message = strtolower($message);

        if (str_contains($message, 'member code') || str_contains($message, 'library card') || str_contains($message, 'card number')) {
            return [
                'answer' => 'Your member code is ' . $member->member_code . '.',
                'actions' => [['label' => 'Open Dashboard', 'route' => 'dashboard']],
            ];
        }

        if (str_contains($message, 'how many') && (str_contains($message, 'borrow') || str_contains($message, 'book'))) {
            return [
                'answer' => 'You currently have ' . ($member->active_borrows_count ?? $member->activeBorrows()->count()) . ' active borrowed book(s).',
                'actions' => [['label' => 'Open Transaction History', 'route' => 'transactions']],
            ];
        }

        if (str_contains($message, 'balance') || str_contains($message, 'fine') || str_contains($message, 'owe')) {
            return [
                'answer' => 'Your current outstanding fine balance is ' . library_money($member->live_fine_total) . '.',
                'actions' => [['label' => 'Open Transaction History', 'route' => 'transactions']],
            ];
        }

        if (str_contains($message, 'borrow') || str_contains($message, 'transaction') || str_contains($message, 'due') || str_contains($message, 'fine')) {
            return [
                'answer' => 'You can check borrowed books, return status, due dates, and fines in Transaction History.',
                'actions' => [['label' => 'Open Transaction History', 'route' => 'transactions']],
            ];
        }

        if (str_contains($message, 'reservation') || str_contains($message, 'reserve') || str_contains($message, 'hold')) {
            return [
                'answer' => 'Reservation Request shows your pending, borrowed, and cancelled reservation requests.',
                'actions' => [['label' => 'Open Reservation Request', 'route' => 'reservations']],
            ];
        }

        if (str_contains($message, 'review') || str_contains($message, 'rating')) {
            return [
                'answer' => 'Your Reviews keeps your book ratings and written notes in one place.',
                'actions' => [['label' => 'Open Reviews', 'route' => 'reviews']],
            ];
        }

        if (str_contains($message, 'recommend')) {
            return [
                'answer' => 'Recommendations can suggest books based on your borrowing and review activity.',
                'actions' => [['label' => 'Open Recommendations', 'route' => 'recommendations']],
            ];
        }

        return [
            'answer' => 'I can help you find your transactions, reservations, reviews, recommendations, calendar, and account settings.',
            'actions' => [
                ['label' => 'Open Dashboard', 'route' => 'dashboard'],
                ['label' => 'View Transactions', 'route' => 'transactions'],
            ],
        ];
    }
}
