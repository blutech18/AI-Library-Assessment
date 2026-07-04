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
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);
});

Route::post('/logout', [AuthController::class, 'logout'])->name('logout')->middleware('auth');

// Public catalog and detail views
Route::get('/catalog', [PageController::class, 'catalog'])->name('books.index');
Route::get('/books/{book}', [PageController::class, 'bookShow'])->name('books.show');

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
        Route::get('/activity', [PageController::class, 'activityLogs'])->name('system.activity');
    });

    // Authenticated catalog management and actions
    Route::get('/books', [PageController::class, 'booksManage'])->name('books.manage');
    Route::post('/books/{book}/report', [PageController::class, 'reportBook'])->name('books.report');

    // Recommendations are member-only.
    Route::get('/recommendations', [PageController::class, 'recommendations'])
        ->middleware('role:member')
        ->name('recommendations');

    // Settings (any authenticated user)
    Route::get('/settings', [PageController::class, 'settings'])->name('system.settings');
    Route::post('/settings', [PageController::class, 'saveSettings'])->name('system.settings.save');
    
    // AI Model selection (admin/librarian only)
    Route::post('/settings/ai-model', [PageController::class, 'saveAiModel'])->name('system.settings.ai-model');

    // Notifications mark as read (all + individual)
    Route::post('/notifications/read', function () {
        auth()->user()->unreadNotifications->markAsRead();
        return response()->json(['success' => true]);
    })->name('notifications.read');

    Route::post('/notifications/{id}/read', function (string $id) {
        $notif = auth()->user()->notifications()->find($id);
        if ($notif && !$notif->read_at) {
            $notif->markAsRead();
        }
        return response()->json(['success' => true]);
    })->name('notifications.read-one');

    // Reservations & Reviews (Both staff and members can view their lists, but approval is staff-only)
    Route::get('/reservations', [PageController::class, 'reservations'])->name('reservations.index');
    Route::post('/reservations/{reservation}/cancel', [PageController::class, 'cancelReservation'])->name('reservations.cancel');
    Route::get('/reviews', [PageController::class, 'reviews'])->name('reviews.index');

    // Staff-only management pages
    Route::middleware('role:admin,librarian')->group(function () {
        Route::get('/manage/books/create', [PageController::class, 'bookForm'])->name('books.create');
        Route::get('/manage/books/{book}/edit', [PageController::class, 'bookForm'])->name('books.edit');
        
        Route::get('/stock', [PageController::class, 'stockGlobal'])->name('stock.global');
        Route::get('/manage/books/{book}/stock', [PageController::class, 'stock'])->name('stock.index');
        
        Route::get('/members', [PageController::class, 'members'])->name('members.index');
        Route::get('/members/create', [PageController::class, 'memberCreate'])->name('members.create');
        Route::post('/members', [PageController::class, 'storeMember'])->name('members.store');
        Route::delete('/members/{member}', [PageController::class, 'destroyMember'])->name('members.destroy');
        Route::post('/members/accounts/{user}/role', [PageController::class, 'updateMemberRole'])
            ->middleware('role:admin')
            ->name('members.role.update');
        Route::get('/members/{member}', [PageController::class, 'memberShow'])->name('members.show');
        
        Route::get('/borrow', [PageController::class, 'borrows'])->name('borrows.index');
        Route::get('/pdf-import', [PageController::class, 'pdfImport'])->name('catalog.import');
        Route::get('/ai-cataloger', [PageController::class, 'analytics'])->name('manage.analytics');
        
        Route::post('/reservations/{reservation}/approve', [PageController::class, 'approveReservation'])->name('reservations.approve');
        Route::post('/reservations/{reservation}/deny', [PageController::class, 'denyReservation'])->name('reservations.deny');
    });

    // Demo actions (role simulation + manual notification triggers)
    Route::post('/demo/switch-role', function (\Illuminate\Http\Request $request) {
        $role = $request->input('role');
        if (auth()->user()->getRawOriginal('role') === 'admin' && in_array($role, ['admin', 'librarian', 'member'], true)) {
            if ($role === 'admin') {
                session()->forget('demo_role');
            } else {
                session(['demo_role' => $role]);
            }
            $targetRoute = match ($role) {
                'admin' => 'admin.dashboard',
                'librarian' => 'librarian.dashboard',
                'member' => 'member.dashboard',
            };
            return redirect()->route($targetRoute)->with('success', "Switched to " . ucfirst($role) . " demo session.");
        }
        return redirect()->back();
    })->name('demo.switch-role');

    Route::post('/demo/run-maintenance', function () {
        if (! auth()->user()->isStaff()) {
            abort(403);
        }
        try {
            \Illuminate\Support\Facades\Artisan::call('library:daily');
            return response()->json(['success' => true]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    })->name('demo.run-maintenance');
});
