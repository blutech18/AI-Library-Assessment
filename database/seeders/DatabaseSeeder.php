<?php

namespace Database\Seeders;

use App\Models\Book;
use App\Models\BookStock;
use App\Models\Category;
use App\Models\Member;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(RiskSettingSeeder::class);

        // ---------------------------------------------------------------
        // Users & roles (AC-06, AC-89)
        // ---------------------------------------------------------------
        $admin = User::create([
            'name' => 'Dr. Eleanor Vance',
            'email' => 'admin@library.test',
            'password' => Hash::make('password'),
            'role' => User::ROLE_ADMIN,
            'phone' => '+1 (555) 014-2099',
            'department' => 'Reference & Cataloging',
        ]);

        $librarian = User::create([
            'name' => 'Librarian Rivera',
            'email' => 'librarian@library.test',
            'password' => Hash::make('password'),
            'role' => User::ROLE_LIBRARIAN,
            'phone' => '+1 (555) 014-2098',
            'department' => 'Circulation Operations',
        ]);

        // 3 members, each linked to a user account (AC-32)
        $memberUsers = [
            ['name' => 'Alice Reader', 'email' => 'alice@library.test'],
            ['name' => 'Bob Borrower', 'email' => 'bob@library.test'],
            ['name' => 'Carol Member', 'email' => 'carol@library.test'],
        ];

        foreach ($memberUsers as $data) {
            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => Hash::make('password'),
                'role' => User::ROLE_MEMBER,
            ]);

            Member::create([
                'user_id' => $user->id,
                'membership_expires_at' => now()->addYear(),
                'fine_total' => 0,
            ]);
        }

        // ---------------------------------------------------------------
        // Categories (AC-89)
        // ---------------------------------------------------------------
        $categoryNames = ['Science Fiction', 'Fantasy', 'Technology', 'History', 'Romance'];
        $categories = collect($categoryNames)->map(
            fn ($name) => Category::create(['name' => $name])
        );

        // ---------------------------------------------------------------
        // 20 Books (AC-89)
        // ---------------------------------------------------------------
        $titles = [
            ['Dune', 'Frank Herbert', 'Science Fiction', 1965],
            ['Neuromancer', 'William Gibson', 'Science Fiction', 1984],
            ['The Hobbit', 'J.R.R. Tolkien', 'Fantasy', 1937],
            ['A Game of Thrones', 'George R.R. Martin', 'Fantasy', 1996],
            ['Clean Code', 'Robert C. Martin', 'Technology', 2008],
            ['The Pragmatic Programmer', 'Andrew Hunt', 'Technology', 1999],
            ['Sapiens', 'Yuval Noah Harari', 'History', 2011],
            ['Guns, Germs, and Steel', 'Jared Diamond', 'History', 1997],
            ['Pride and Prejudice', 'Jane Austen', 'Romance', 1813],
            ['The Notebook', 'Nicholas Sparks', 'Romance', 1996],
            ['Foundation', 'Isaac Asimov', 'Science Fiction', 1951],
            ['Snow Crash', 'Neal Stephenson', 'Science Fiction', 1992],
            ['The Name of the Wind', 'Patrick Rothfuss', 'Fantasy', 2007],
            ['Mistborn', 'Brandon Sanderson', 'Fantasy', 2006],
            ['Refactoring', 'Martin Fowler', 'Technology', 1999],
            ['Designing Data-Intensive Applications', 'Martin Kleppmann', 'Technology', 2017],
            ['1776', 'David McCullough', 'History', 2005],
            ['The Silk Roads', 'Peter Frankopan', 'History', 2015],
            ['Outlander', 'Diana Gabaldon', 'Romance', 1991],
            ['Me Before You', 'Jojo Moyes', 'Romance', 2012],
        ];

        $genreToCategory = [
            'Science Fiction' => 'Science Fiction',
            'Fantasy' => 'Fantasy',
            'Technology' => 'Technology',
            'History' => 'History',
            'Romance' => 'Romance',
        ];

        foreach ($titles as $i => [$title, $author, $genre, $year]) {
            $total = 3;
            $available = $total;

            $book = Book::create([
                'title' => $title,
                'author' => $author,
                'isbn' => '978' . str_pad((string) ($i + 1), 10, '0', STR_PAD_LEFT),
                'genre' => $genre,
                'description' => "A notable {$genre} title by {$author}.",
                'total_copies' => $total,
                'available_copies' => $available,
                'published_year' => $year,
                'ai_status' => 'completed',
            ]);

            $cat = $categories->firstWhere('name', $genreToCategory[$genre]);
            if ($cat) {
                $book->categories()->attach($cat->id);
            }

            $book->refreshStockStatus();
        }

        // ---------------------------------------------------------------
        // Sample stock entries (AC-20, AC-22, AC-23)
        // ---------------------------------------------------------------
        $first = Book::first();
        $second = Book::skip(1)->first();
        $third = Book::skip(2)->first();

        // Pending future delivery -> upcoming when copies hit 0
        if ($first) {
            BookStock::create([
                'book_id' => $first->id,
                'quantity' => 5,
                'expected_date' => now()->addDays(10),
                'status' => BookStock::STATUS_PENDING,
                'notes' => 'Restock order with supplier.',
            ]);
            $first->update(['available_copies' => 0]);
            $first->refreshStockStatus();
        }

        // Recently received -> new arrival
        if ($second) {
            BookStock::create([
                'book_id' => $second->id,
                'quantity' => 2,
                'received_date' => now()->subDays(3),
                'status' => BookStock::STATUS_RECEIVED,
                'notes' => 'Recently received shipment.',
            ]);
            $second->refreshStockStatus();
        }

        // All copies borrowed out, no pending -> unavailable
        if ($third) {
            $third->update(['available_copies' => 0]);
            $third->refreshStockStatus();
        }
    }
}
