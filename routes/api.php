<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BookController;
use App\Http\Controllers\Api\BookStockController;
use App\Http\Controllers\Api\BorrowController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\MemberController;
use App\Http\Controllers\Api\PdfImportController;
use App\Http\Controllers\Api\RecommendationController;
use App\Http\Controllers\Api\ReservationController;
use App\Http\Controllers\Api\ReviewController;
use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\Api\VisitController;
use Illuminate\Support\Facades\Route;

// Public auth endpoints (AC-01, AC-02)
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

// Protected endpoints (AC-04: 401 without token)
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);
    Route::put('/profile', [AuthController::class, 'updateProfile']);

    Route::get('/dashboard/stats', [DashboardController::class, 'stats']);

    // Books (AC-08..AC-16)
    Route::apiResource('books', BookController::class);

    // Book stock (AC-21, AC-26, AC-29)
    Route::get('books/{book}/stocks', [BookStockController::class, 'index']);
    Route::post('books/{book}/stocks', [BookStockController::class, 'store']);
    Route::put('stocks/{stock}/receive', [BookStockController::class, 'receive']);
    Route::delete('stocks/{stock}', [BookStockController::class, 'destroy']);

    // Members (AC-32..AC-38)
    Route::apiResource('members', MemberController::class)->except(['update']);
    Route::match(['put', 'patch'], 'members/{member}', [MemberController::class, 'update']);
    Route::post('members/{member}/renew', [MemberController::class, 'renew']);
    Route::get('members/{member}/borrows', [MemberController::class, 'borrows']);

    // Users (admin role management)
    Route::get('users', [UserController::class, 'index']);
    Route::get('users/{user}', [UserController::class, 'show']);
    Route::put('users/{user}/role', [UserController::class, 'changeRole']);

    // Borrows (AC-39..AC-47)
    Route::get('borrows', [BorrowController::class, 'index']);
    Route::post('borrows', [BorrowController::class, 'store']);
    Route::put('borrows/{borrow}/return', [BorrowController::class, 'return']);
    Route::get('borrows/{borrow}/fine-preview', [BorrowController::class, 'finePreview']);

    // Library Visits
    Route::get('visits', [VisitController::class, 'index']);
    Route::post('visits/check-in', [VisitController::class, 'checkIn']);
    Route::post('visits/check-out', [VisitController::class, 'checkOut']);

    // Reservations (AC-48..AC-52)
    Route::post('reservations', [ReservationController::class, 'store']);
    Route::delete('reservations/{reservation}', [ReservationController::class, 'destroy']);

    // Reviews (AC-53..AC-55)
    Route::post('reviews', [ReviewController::class, 'store']);
    Route::post('books/{book}/report', [\App\Http\Controllers\Web\PageController::class, 'reportBook']);

    // AI #2 - PDF import (AC-61..AC-65)
    Route::post('catalog/upload', [PdfImportController::class, 'upload']);
    Route::get('catalog/status/{importId}', [PdfImportController::class, 'status']);
    Route::post('catalog/confirm', [PdfImportController::class, 'confirm']);

    // CSV bulk import (preview + confirm)
    Route::post('csv/preview', [\App\Http\Controllers\Api\CsvImportController::class, 'preview']);
    Route::post('csv/confirm', [\App\Http\Controllers\Api\CsvImportController::class, 'confirm']);

    // AI #3 - recommendations (AC-66, AC-67, AC-80)
    Route::get('recommendations', [RecommendationController::class, 'index']);

    // AI Cataloger Dashboard Stats & Actions
    Route::get('catalog/ai-stats', [DashboardController::class, 'aiStats']);
    Route::post('books/{book}/ai-retry', [BookController::class, 'aiRetry']);
    Route::post('books/metadata-lookup', [BookController::class, 'metadataLookup']);
    Route::post('books/ai-generate', [BookController::class, 'aiGenerate']);
});
