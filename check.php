<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$book = App\Models\Book::where('title', 'like', '%Oldest Military Treatise%')->first();
echo "Title: " . $book->title . "\n";
echo "Author: " . $book->author . "\n";
echo "Genre: " . $book->genre . "\n";
echo "Desc: " . $book->description . "\n";
