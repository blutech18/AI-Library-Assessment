<?php

use App\Http\Controllers\OperationsController;
use App\Http\Controllers\Web\AuditLogController;
use App\Http\Controllers\Web\AuthController;
use App\Http\Controllers\Web\ChatController;
use App\Http\Controllers\Web\PageController;
use App\Http\Controllers\Web\StaffController;
use App\Http\Controllers\Web\SubjectOnboardingController;
use App\Http\Resources\ApiResponseResource;
use App\Http\Requests\Notification\MarkAllNotificationsReadRequest;
use App\Http\Requests\Notification\MarkNotificationReadRequest;
use App\Http\Requests\System\RunMaintenanceRequest;
use App\Http\Requests\User\SwitchDemoRoleRequest;
use App\Models\Member;
use App\Models\User;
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
Route::get('/authors/{author:slug}', [PageController::class, 'authorIndex'])->name('books.by-author');
Route::get('/publishers/{publisher:slug}', [PageController::class, 'publisherIndex'])->name('books.by-publisher');


Route::middleware('auth')->group(function () {
    // Role dashboards (AC-07). Route names match User::dashboardRoute().
    Route::get('/dashboard', fn () => redirect()->route(Auth::user()->dashboardRoute()))->name('dashboard');
    Route::get('/admin/dashboard', [PageController::class, 'adminDashboard'])
        ->middleware('role:admin')->name('admin.dashboard');
    Route::get('/librarian/dashboard', [PageController::class, 'librarianDashboard'])
        ->middleware('role:librarian')->name('librarian.dashboard');
    Route::get('/member/dashboard', [PageController::class, 'memberDashboard'])
        ->middleware('role:member')->name('member.dashboard');
    Route::post('/member/ai-helper', [PageController::class, 'memberAiHelper'])
        ->middleware('role:member')
        ->name('member.ai-helper');

    Route::middleware('role:member')->group(function () {
        Route::get('/onboarding/subjects', [SubjectOnboardingController::class, 'show'])->name('onboarding.subjects');
        Route::post('/onboarding/subjects', [SubjectOnboardingController::class, 'store'])->name('onboarding.subjects.store');
        Route::post('/onboarding/subjects/skip', [SubjectOnboardingController::class, 'skip'])->name('onboarding.subjects.skip');
    });

    // Admin-only staff management (not available to librarians)
    Route::middleware('role:admin')->group(function () {
        Route::get('/admin/staff', [StaffController::class, 'index'])->name('admin.staff');
        Route::post('/admin/staff', [StaffController::class, 'store'])->name('admin.staff.store');
    });

    Route::get('/activity', [AuditLogController::class, 'index'])
        ->middleware('role:admin,librarian')
        ->name('system.activity');
    Route::get('/activity/export', [AuditLogController::class, 'export'])
        ->middleware('role:admin,librarian')
        ->name('system.activity.export');

    // Authenticated catalog management and actions
    Route::get('/books', [PageController::class, 'booksManage'])
        ->middleware('role:admin,librarian')
        ->name('books.manage');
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

    // Transaction Setup (admin only)
    Route::post('/settings/transaction', [PageController::class, 'saveTransactionSettings'])
        ->middleware('role:admin')
        ->name('system.settings.transaction');

    // Risk Policy (admin/librarian only)
    Route::post('/settings/risk', [PageController::class, 'saveRiskSettings'])->name('system.settings.risk');

    // Notifications mark as read (all + individual)
    Route::post('/notifications/read', function (MarkAllNotificationsReadRequest $request) {
        auth()->user()->unreadNotifications->markAsRead();
        return new ApiResponseResource(['success' => true]);
    })->name('notifications.read');

    Route::post('/notifications/{id}/read', function (MarkNotificationReadRequest $request, string $id) {
        $notif = auth()->user()->notifications()->find($id);
        if ($notif && !$notif->read_at) {
            $notif->markAsRead();
        }
        return new ApiResponseResource(['success' => true]);
    })->name('notifications.read-one');

    // Reservations & Reviews (Both staff and members can view their lists, but approval is staff-only)
    Route::get('/calendar', [PageController::class, 'calendar'])->name('calendar.index');
    Route::get('/reservations', [PageController::class, 'reservations'])->name('reservations.index');
    Route::post('/reservations/{reservation}/cancel', [PageController::class, 'cancelReservation'])->name('reservations.cancel');
    Route::get('/reviews', [PageController::class, 'reviews'])->name('reviews.index');
    Route::get('/chat', [ChatController::class, 'index'])->name('chat.index');
    Route::post('/chat', [ChatController::class, 'store'])->name('chat.store');
    Route::get('/chat/{thread}', [ChatController::class, 'show'])->name('chat.show');
    Route::get('/chat/{thread}/status', [ChatController::class, 'status'])->name('chat.status');
    Route::post('/chat/{thread}/messages', [ChatController::class, 'storeMessage'])->name('chat.messages.store');
    Route::post('/chat/{thread}/close', [ChatController::class, 'close'])
        ->middleware('role:admin,librarian')
        ->name('chat.close');
    Route::get('/reports', [PageController::class, 'reports'])
        ->middleware('role:admin,librarian')
        ->name('reports.index');
    Route::get('/my-borrows', [PageController::class, 'memberHistory'])
        ->middleware('role:member')
        ->name('member.history');
    Route::get('/my-borrows/{borrow}/appeal', [PageController::class, 'createBorrowAppeal'])
        ->middleware('role:member')
        ->name('member.appeals.create');
    Route::post('/my-borrows/{borrow}/appeal', [PageController::class, 'storeBorrowAppeal'])
        ->middleware('role:member')
        ->name('member.appeals.store');
    Route::get('/my-borrows/{borrow}/issue-report', [PageController::class, 'createBorrowIssueReport'])
        ->middleware('role:member')
        ->name('member.issue-reports.create');
    Route::post('/my-borrows/{borrow}/issue-report', [PageController::class, 'storeBorrowIssueReport'])
        ->middleware('role:member')
        ->name('member.issue-reports.store');
    Route::get('/my-payments', [PageController::class, 'memberPayments'])
        ->middleware('role:member')
        ->name('member.payments.history');
    Route::get('/members/{member}/ledger', [PageController::class, 'memberLedger'])
        ->middleware('role:admin,librarian')
        ->name('members.ledger');
    Route::get('/borrow', [PageController::class, 'borrows'])
        ->defaults('queue', 'borrow')
        ->middleware('role:admin,librarian')
        ->name('borrows.index');
    Route::get('/borrow/queue', [PageController::class, 'borrows'])
        ->defaults('queue', 'borrow')
        ->middleware('role:admin,librarian')
        ->name('borrows.borrow');
    Route::get('/return/queue', [PageController::class, 'borrows'])
        ->defaults('queue', 'return')
        ->middleware('role:admin,librarian')
        ->name('borrows.return');
    Route::get('/lost-books', [PageController::class, 'borrows'])
        ->defaults('queue', 'lost')
        ->middleware('role:admin,librarian')
        ->name('borrows.lost');
    Route::get('/borrow/setup', [PageController::class, 'borrowSetup'])
        ->middleware('role:admin')
        ->name('borrows.setup');
    Route::get('/appeals', [PageController::class, 'appeals'])
        ->middleware('role:admin,librarian')
        ->name('appeals.index');
    Route::post('/appeals/{appeal}/review', [PageController::class, 'reviewAppeal'])
        ->middleware('role:admin,librarian')
        ->name('appeals.review');
    Route::get('/borrow-issues', [PageController::class, 'borrowIssueReports'])
        ->middleware('role:admin,librarian')
        ->name('borrow-issues.index');
    Route::post('/borrow-issues/{report}/review', [PageController::class, 'reviewBorrowIssueReport'])
        ->middleware('role:admin,librarian')
        ->name('borrow-issues.review');

    Route::middleware('role:admin,librarian')->group(function () {
        Route::get('/operations/import', [OperationsController::class, 'import'])->name('operations.import');
        Route::post('/operations/import-csv', [OperationsController::class, 'importCsv'])->name('operations.import-csv');
    });

    // Staff-only management pages
    Route::middleware('role:admin,librarian')->group(function () {
        Route::get('/manage/books/create', [PageController::class, 'bookForm'])->name('books.create');
        Route::get('/manage/books/{book}/edit', [PageController::class, 'bookForm'])->name('books.edit');
        Route::delete('/manage/books/bulk-delete', [PageController::class, 'bulkDestroyBooks'])->name('books.bulk-destroy');
        
        Route::get('/stock', [PageController::class, 'stockGlobal'])->name('stock.global');
        Route::get('/manage/books/{book}/stock', [PageController::class, 'stock'])->name('stock.index');
        
        Route::get('/members', [PageController::class, 'members'])->name('members.index');
        Route::get('/members/create', [PageController::class, 'memberCreate'])->name('members.create');
        Route::post('/members', [PageController::class, 'storeMember'])->name('members.store');
        Route::post('/members/{member}/renew', [PageController::class, 'renewMember'])->name('members.renew');
        Route::post('/members/{member}/payments', [PageController::class, 'storeFinePayment'])->name('members.payments.store');
        Route::post('/members/{member}/fine-adjustments', [PageController::class, 'storeFineAdjustment'])->name('members.fine-adjustments.store');
        Route::delete('/members/{member}', [PageController::class, 'destroyMember'])->name('members.destroy');
        Route::post('/members/{member}/restore', [PageController::class, 'restoreMember'])->name('members.restore');
        Route::post('/members/accounts/{user}/role', [PageController::class, 'updateMemberRole'])
            ->middleware('role:admin')
            ->name('members.role.update');
        Route::get('/members/{member}', [PageController::class, 'memberShow'])->name('members.show');
        Route::get('/visits', [PageController::class, 'visits'])->name('visits.index');
        Route::get('/visits/kiosk', [PageController::class, 'visitKiosk'])->name('visits.kiosk');
        
        Route::get('/pdf-import', [PageController::class, 'pdfImport'])->name('catalog.import');
        Route::get('/ai-cataloger', [PageController::class, 'analytics'])->name('manage.analytics');
        
        Route::post('/reservations/{reservation}/approve', [PageController::class, 'approveReservation'])->name('reservations.approve');
        Route::post('/reservations/{reservation}/deny', [PageController::class, 'denyReservation'])->name('reservations.deny');
    });

    // Demo actions (role simulation + manual notification triggers)
    Route::post('/demo/switch-role', function (SwitchDemoRoleRequest $request) {
        $role = $request->input('role');

        if ($role === User::ROLE_ADMIN) {
            session()->forget(['demo_role', 'demo_member_id']);
        } elseif ($role === User::ROLE_MEMBER) {
            session([
                'demo_role' => $role,
                'demo_member_id' => Member::inRandomOrder()->value('id'),
            ]);
        } else {
            session()->forget('demo_member_id');
            session(['demo_role' => $role]);
        }

        $targetRoute = match ($role) {
            User::ROLE_ADMIN => 'admin.dashboard',
            User::ROLE_LIBRARIAN => 'librarian.dashboard',
            User::ROLE_MEMBER => 'member.dashboard',
        };

        return redirect()->route($targetRoute)->with('success', "Switched to " . ucfirst($role) . " demo session.");
    })->name('demo.switch-role');

    Route::post('/demo/run-maintenance', function (RunMaintenanceRequest $request) {
        try {
            \Illuminate\Support\Facades\Artisan::call('library:daily');
            return new ApiResponseResource(['success' => true]);
        } catch (\Exception $e) {
            return (new ApiResponseResource(['success' => false, 'message' => $e->getMessage()]))
                ->response()
                ->setStatusCode(500);
        }
    })->name('demo.run-maintenance');
});
