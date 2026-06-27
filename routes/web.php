<?php

use App\Http\Controllers\Web\AuthController;
use App\Http\Controllers\Web\PageController;
use App\Http\Controllers\Web\StaffController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route('login'));

// Guest auth (AC-70)
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
});

Route::post('/logout', [AuthController::class, 'logout'])->name('logout')->middleware('auth');

Route::middleware('auth')->group(function () {
    // Role dashboards (AC-07). Route names match User::dashboardRoute().
    Route::get('/dashboard', fn () => redirect()->route(Auth::user()->dashboardRoute()))->name('dashboard');
    Route::get('/admin/dashboard', [PageController::class, 'adminDashboard'])
        ->middleware('role:admin')->name('admin.dashboard');
    Route::get('/librarian/dashboard', [PageController::class, 'librarianDashboard'])
        ->middleware('role:librarian')->name('librarian.dashboard');
    Route::get('/member/dashboard', [PageController::class, 'memberDashboard'])
        ->middleware('role:member')->name('member.dashboard');

    // Admin-only staff management (not available to librarians)
    Route::middleware('role:admin')->group(function () {
        Route::get('/admin/staff', [StaffController::class, 'index'])->name('admin.staff');
        Route::post('/admin/staff', [StaffController::class, 'store'])->name('admin.staff.store');
    });

    // Catalog & books (any authenticated user)
    Route::get('/books', [PageController::class, 'catalog'])->name('books.index');
    Route::get('/books/{book}', [PageController::class, 'bookShow'])->name('books.show');

    // Recommendations (members)
    Route::get('/recommendations', [PageController::class, 'recommendations'])
        ->middleware('role:member')->name('recommendations');

    // Staff-only management pages
    Route::middleware('role:admin,librarian')->group(function () {
        Route::get('/manage/books/create', [PageController::class, 'bookForm'])->name('books.create');
        Route::get('/manage/books/{book}/edit', [PageController::class, 'bookForm'])->name('books.edit');
        Route::get('/manage/books/{book}/stock', [PageController::class, 'stock'])->name('stock.index');
        Route::get('/manage/members', [PageController::class, 'members'])->name('members.index');
        Route::get('/manage/members/{member}', [PageController::class, 'memberShow'])->name('members.show');
        Route::get('/manage/borrows', [PageController::class, 'borrows'])->name('borrows.index');
        Route::get('/manage/import', [PageController::class, 'pdfImport'])->name('catalog.import');
    });
});
