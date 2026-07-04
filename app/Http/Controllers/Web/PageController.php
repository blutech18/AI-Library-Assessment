<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\Borrow;
use App\Models\Category;
use App\Models\Member;
use App\Services\BorrowService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class PageController extends Controller
{
    // Shared staff stats (admin + librarian) — AC-71
    private function staffStats(): array
    {
        $returnedBorrows = Borrow::where('status', 'returned')->whereNotNull('returned_at')->get();
        $totalReturnDays = $returnedBorrows->sum(function ($b) {
            return $b->returned_at->diffInDays($b->borrowed_at);
        });
        $avgReturnDays = $returnedBorrows->count() > 0 ? $totalReturnDays / $returnedBorrows->count() : 0;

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
                'title' => "Reviewed '" . ($rv->book->title ?? 'Untitled') . "' — " . $rv->rating . " stars",
                'user' => $rv->member->user->name ?? 'Member',
                'time' => $rv->created_at,
                'color' => 'bg-amber-500'
            ]);
        }

        $recentActivity = $activity->sortByDesc('time')->take(5)->values()->toArray();

        return [
            'total_books' => Book::count(),
            'active_borrows' => Borrow::whereIn('status', ['active', 'overdue'])->count(),
            'overdue_count' => Borrow::where('status', 'overdue')->count(),
            'members' => Member::count(),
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
            'overdue_alerts' => Borrow::with(['book', 'member.user'])->where('status', 'overdue')->latest()->limit(4)->get(),
            'borrow_health' => [
                'active' => Borrow::where('status', 'active')->count(),
                'due_soon' => Borrow::where('status', 'active')->where('due_date', '<=', now()->addHours(48))->count(),
                'overdue' => Borrow::where('status', 'overdue')->count(),
                'avg_return_time' => number_format($avgReturnDays, 1),
            ],
            'recent_activity' => $recentActivity,
        ];
    }

    // AC-07, AC-71 — Admin dashboard (adds admin-only staff overview)
    public function adminDashboard(): View
    {
        $stats = $this->staffStats();
        $stats['admins'] = \App\Models\User::where('role', \App\Models\User::ROLE_ADMIN)->count();
        $stats['librarians'] = \App\Models\User::where('role', \App\Models\User::ROLE_LIBRARIAN)->count();

        return view('dashboards.admin', compact('stats'));
    }

    // AC-07, AC-71 — Librarian dashboard (operational focus, no staff mgmt)
    public function librarianDashboard(): View
    {
        $stats = $this->staffStats();

        return view('dashboards.librarian', compact('stats'));
    }

    // System Stats / Analytics
    public function analytics(): View
    {
        $stats = $this->staffStats();
        $stats['admins'] = \App\Models\User::where('role', \App\Models\User::ROLE_ADMIN)->count();
        $stats['librarians'] = \App\Models\User::where('role', \App\Models\User::ROLE_LIBRARIAN)->count();

        return view('dashboards.analytics', compact('stats'));
    }

    // AC-07 — Member dashboard (personalised)
    public function memberDashboard(): View
    {
        $user = Auth::user();
        $member = $user->member;

        $activeBorrows = $member
            ? $member->borrows()->with('book')->whereIn('status', ['active', 'overdue'])->latest()->get()
            : collect();

        $reservations = $member
            ? \App\Models\Reservation::with('book')->where('member_id', $member->id)->latest()->limit(5)->get()
            : collect();

        $reviews = $member
            ? \App\Models\Review::with('book')->where('member_id', $member->id)->latest()->limit(5)->get()
            : collect();

        $stats = [
            'member_code' => $member ? $member->member_code : 'N/A',
            'active_borrows' => $activeBorrows->count(),
            'outstanding_fine' => $member ? $member->fine_total : 0.00,
            'active_reservations' => $member ? \App\Models\Reservation::where('member_id', $member->id)->where('status', 'pending')->count() : 0,
        ];

        return view('dashboards.member', compact('member', 'activeBorrows', 'reservations', 'reviews', 'stats'));
    }

    // AC-72
    public function catalog(Request $request): View
    {
        $query = Book::with('categories')
            ->search($request->query('search'))
            ->inCategory($request->query('category'))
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

        // Shelf: active/overdue borrows for the current member only
        $shelfBorrows = collect();
        $user = auth()->user();
        if ($user && !$user->isStaff() && $user->member) {
            $shelfBorrows = $user->member->borrows()
                ->with(['book.categories'])
                ->whereIn('status', [Borrow::STATUS_ACTIVE, Borrow::STATUS_OVERDUE])
                ->orderBy('due_date', 'asc')
                ->get();
        }

        return view('books.index', compact('books', 'categories', 'shelfBorrows'));
    }

    // AC-73
    public function bookShow(Book $book): View
    {
        $book->load(['categories', 'reviews.member.user', 'stocks']);

        return view('books.show', compact('book'));
    }

    public function bookForm(?Book $book = null): View
    {
        $categories = Category::orderBy('name')->get();

        return view('books.form', compact('book', 'categories'));
    }

    // AC-75
    public function stock(Book $book): View
    {
        $book->load('stocks');

        return view('stock.index', compact('book'));
    }

    // AC-77
    public function members(): View
    {
        $user = auth()->user();
        if ($user && $user->role === \App\Models\User::ROLE_ADMIN) {
            $membersList = Member::with('user')->withCount('activeBorrows')->latest()->get();
            
            $librarians = \App\Models\User::where('role', \App\Models\User::ROLE_LIBRARIAN)->get();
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

            $page = request()->get('page', 1);
            $perPage = 15;
            $paginated = new \Illuminate\Pagination\LengthAwarePaginator(
                $membersList->forPage($page, $perPage)->values(),
                $membersList->count(),
                $perPage,
                $page,
                ['path' => request()->url(), 'query' => request()->query()]
            );

            return view('members.index', ['members' => $paginated]);
        } else {
            $members = Member::with('user')->withCount('activeBorrows')->latest()->paginate(15);
            return view('members.index', compact('members'));
        }
    }

    // AC-78
    public function memberShow(Member $member): View
    {
        $member->load(['user', 'borrows.book'])->loadCount('activeBorrows');

        return view('members.show', compact('member'));
    }

    // AC-47
    public function borrows(): View
    {
        $borrows = Borrow::with(['book', 'member.user'])->latest()->paginate(15);
        $books = Book::where('available_copies', '>', 0)->orderBy('title')->get();
        $members = Member::with('user')->get();

        $counts = [
            'active' => Borrow::where('status', 'active')->count(),
            'overdue' => Borrow::where('status', 'overdue')->count(),
            'returned' => Borrow::where('status', 'returned')->count(),
        ];

        return view('borrows.index', compact('borrows', 'books', 'members', 'counts'));
    }

    // AC-76
    public function pdfImport(): View
    {
        return view('catalog.import');
    }

    // AC-80
    public function recommendations(): View
    {
        return view('recommendations.index');
    }

    public function booksManage(Request $request): View
    {
        $query = Book::with('categories')
            ->search($request->query('search'))
            ->inCategory($request->query('category'))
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

        return view('stock.global', compact('books', 'stats', 'recentActivity'));
    }

    public function reservations(): View
    {
        $query = \App\Models\Reservation::with(['book', 'member.user']);
        if (!auth()->user()->isStaff()) {
            $query->where('member_id', auth()->user()->member->id ?? 0);
        }
        $reservations = $query->latest()->paginate(15);
        return view('reservations.index', compact('reservations'));
    }

    public function approveReservation(\App\Models\Reservation $reservation)
    {
        if (!auth()->user()->isStaff()) {
            abort(403);
        }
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
            'status'     => \App\Models\Reservation::STATUS_FULFILLED,
            'expires_at' => now(),
        ]);

        // Notify staff
        $staff = \App\Models\User::whereIn('role', [\App\Models\User::ROLE_ADMIN, \App\Models\User::ROLE_LIBRARIAN])->get();
        foreach ($staff as $s) {
            $s->notify(new \App\Notifications\GenericNotification(
                "Borrow request for '" . ($reservation->book->title ?? 'Book') . "' by " . ($reservation->member->user->name ?? 'Member') . " was approved and issued.",
                $reservation->book->title ?? null,
                url('/reservations'),
                'reservation_approved',
            ));
        }

        return redirect()->back()->with('success', 'Reservation approved — book issued to member successfully.');
    }

    public function denyReservation(\App\Models\Reservation $reservation)
    {
        if (!auth()->user()->isStaff()) {
            abort(403);
        }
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
        $staff = \App\Models\User::whereIn('role', [\App\Models\User::ROLE_ADMIN, \App\Models\User::ROLE_LIBRARIAN])->get();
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

    public function reviews(): View
    {
        $query = \App\Models\Review::with(['book', 'member.user']);
        if (!auth()->user()->isStaff()) {
            $query->where('member_id', auth()->user()->member->id ?? 0);
        }
        $reviews = $query->latest()->paginate(15);
        return view('reviews.index', compact('reviews'));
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
                'title' => "Reviewed '" . ($rv->book->title ?? 'Untitled') . "' — " . $rv->rating . " stars",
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
        
        // Dynamic values for system health
        $groqApiKey = $user->groq_api_key ?? config('groq.api_key');
        $apiKeyStatus = !empty($groqApiKey) ? 'Configured' : 'Not Configured';
        $apiKeyMasked = !empty($groqApiKey) 
            ? '•••• •••• •••• ' . substr($groqApiKey, -4) 
            : 'Not Configured';
        
        $failedJobsCount = \Illuminate\Support\Facades\DB::table('failed_jobs')->count();
        
        // Available Groq models for staff to select
        $availableModels = [
            'llama-3.3-70b' => 'Llama 3.3 70B (Recommended)',
            'mixtral-8x7b-32768' => 'Mixtral 8x7B 32K (Faster)',
            'gemma2-9b-it' => 'Gemma 2 9B (Instruction-tuned)',
        ];
        
        $currentModel = $user->preferred_ai_model ?? config('groq.model');
        
        return view('dashboards.settings', compact('user', 'apiKeyStatus', 'apiKeyMasked', 'failedJobsCount', 'availableModels', 'currentModel'));
    }

    public function saveSettings(Request $request)
    {
        $user = Auth::user();
        $rules = [
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users,email,' . $user->id,
            'phone' => 'nullable|string|max:20',
            'department' => 'nullable|string|max:255',
        ];

        if ($user->isStaff()) {
            $rules['groq_api_key'] = 'nullable|string|max:255';
        }

        $validated = $request->validate($rules);

        $user->update($validated);

        return redirect()->back()->with('success', 'Profile updated successfully.');
    }

    public function saveAiModel(Request $request)
    {
        // Staff only (admin/librarian)
        if (!auth()->user()->isStaff()) {
            return redirect()->back()->with('error', 'Unauthorized.');
        }

        $validated = $request->validate([
            'ai_model' => 'required|string|in:llama-3.3-70b,mixtral-8x7b-32768,gemma2-9b-it',
        ]);

        // Store in user record
        auth()->user()->update(['preferred_ai_model' => $validated['ai_model']]);

        return redirect()->back()->with('success', 'AI model updated to ' . $validated['ai_model'] . '.');
    }

    public function reportBook(Request $request, Book $book)
    {
        $request->validate([
            'reason' => 'required|string|max:255',
            'details' => 'nullable|string|max:1000',
        ]);

        $report = \App\Models\BookReport::create([
            'book_id' => $book->id,
            'user_id' => auth()->id(),
            'reason' => $request->reason,
            'details' => $request->details,
        ]);

        // Send notification to staff
        $staff = \App\Models\User::whereIn('role', [\App\Models\User::ROLE_ADMIN, \App\Models\User::ROLE_LIBRARIAN])->get();
        foreach ($staff as $s) {
            $s->notify(new \App\Notifications\GenericNotification(
                "Book reported: '" . $book->title . "' was flagged for " . $request->reason,
                $book->title
            ));
        }

        return response()->json([
            'message' => 'Book reported successfully. Thank you!',
        ]);
    }
}
