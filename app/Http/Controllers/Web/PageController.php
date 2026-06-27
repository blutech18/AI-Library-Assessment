<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\Borrow;
use App\Models\Category;
use App\Models\Member;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class PageController extends Controller
{
    // Shared staff stats (admin + librarian) — AC-71
    private function staffStats(): array
    {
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

    // AC-07 — Member dashboard (personalised)
    public function memberDashboard(): View
    {
        $member = Auth::user()->member;
        $member?->loadCount('activeBorrows');

        $activeBorrows = $member
            ? $member->borrows()->with('book')->whereIn('status', ['active', 'overdue'])->latest()->get()
            : collect();

        return view('dashboards.member', compact('member', 'activeBorrows'));
    }

    // AC-72
    public function catalog(Request $request): View
    {
        $books = Book::with('categories')
            ->search($request->query('search'))
            ->inCategory($request->query('category'))
            ->stockStatus($request->query('stock_status'))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $categories = Category::orderBy('name')->get();

        return view('books.index', compact('books', 'categories'));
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
        $members = Member::with('user')->withCount('activeBorrows')->latest()->paginate(15);

        return view('members.index', compact('members'));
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
}
