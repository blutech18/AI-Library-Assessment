<?php

use App\Models\User;
use App\Models\Member;
use App\Models\Reservation;
use App\Models\Book;

define('LARAVEL_START', microtime(true));

// Register Composer autoloader
require __DIR__ . '/../vendor/autoload.php';

// Bootstrap Laravel
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

// Start session
session()->start();

$admin = User::where('role', 'admin')->first();
if (!$admin) {
    $admin = User::factory()->admin()->create();
}

$otherMember = Member::where('user_id', '!=', $admin->id)->first();
if (!$otherMember) {
    $otherUser = User::factory()->create(['role' => 'member']);
    $otherMember = Member::create(['user_id' => $otherUser->id, 'member_code' => 'MB-12345']);
}

$book = Book::first() ?? Book::factory()->create();

$reservation = Reservation::create([
    'book_id' => $book->id,
    'member_id' => $otherMember->id,
    'status' => Reservation::STATUS_PENDING,
]);

// Switch demo role to member simulating $otherMember
session(['demo_role' => 'member', 'demo_member_id' => $otherMember->id]);

// Force Auth for checks
auth()->login($admin);

$isStaff = $admin->isStaff();
$canDelete = $admin->can('delete', $reservation);

echo "isStaff: " . ($isStaff ? 'true' : 'false') . "\n";
echo "canDelete: " . ($canDelete ? 'true' : 'false') . "\n";

// Cleanup
$reservation->delete();
