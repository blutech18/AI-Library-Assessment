<?php
// Bootstrap Laravel
require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

echo "=== All Publishers ===" . PHP_EOL;
$all = \App\Models\Publisher::all();
foreach ($all as $p) {
    $bookCount = \App\Models\Book::where('publisher_id', $p->id)->count();
    echo "  ID={$p->id} | slug='{$p->slug}' | name='{$p->name}' | books={$bookCount}" . PHP_EOL;
}
echo "Total: " . $all->count() . PHP_EOL;

// Delete any with placeholder slugs/names
$placeholders = ['n-a', 'na', 'none', 'unknown', 'not-available', 'not-found', 'not-applicable'];
$namePlaceholders = ['n/a', 'N/A', 'NA', 'N.A.', 'na', 'none', 'unknown', 'not available', 'not found', 'not applicable'];

echo PHP_EOL . "=== Cleaning up ===" . PHP_EOL;
foreach ($all as $p) {
    $isSlugBad = in_array(strtolower($p->slug), $placeholders);
    $isNameBad = in_array(strtolower(trim($p->name)), array_map('strtolower', $namePlaceholders));
    if ($isSlugBad || $isNameBad) {
        $updated = \App\Models\Book::where('publisher_id', $p->id)->update(['publisher_id' => null]);
        echo "  Removing '{$p->name}' (slug={$p->slug}), unlinked {$updated} books" . PHP_EOL;
        $p->delete();
    }
}
echo "Done." . PHP_EOL;
