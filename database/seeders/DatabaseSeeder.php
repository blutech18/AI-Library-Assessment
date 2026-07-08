<?php

namespace Database\Seeders;

use App\Models\Author;
use App\Models\Book;
use App\Models\BookStock;
use App\Models\Category;
use App\Models\Member;
use App\Models\Publisher;
use App\Models\Subject;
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

        $subjects = collect();
        foreach ($categoryNames as $name) {
            $subjects[$name] = Subject::create(['name' => $name]);
        }

        $subjectChildren = [
            'Technology' => ['Computer Science', 'Programming', 'Data Systems'],
            'History' => ['Social Sciences', 'World History'],
            'Fantasy' => ['Literature'],
            'Romance' => ['Literature and Culture'],
            'Science Fiction' => ['Speculative Studies'],
        ];

        foreach ($subjectChildren as $parentName => $children) {
            foreach ($children as $childName) {
                $subjects[$childName] = Subject::create([
                    'name' => $childName,
                    'parent_id' => $subjects[$parentName]->id,
                ]);
            }
        }

        // ---------------------------------------------------------------
        // 20 Books (AC-89)
        // ---------------------------------------------------------------
        // title, author, genre, year, publisher, call_number, shelf_section, shelf_row
        $titles = [
            ['Dune',                                  'Frank Herbert',       'Science Fiction', 1965, 'Chilton Books',      '813.54 HER', 'Fiction',    'F-A1'],
            ['Neuromancer',                           'William Gibson',      'Science Fiction', 1984, 'Ace Books',          '813.54 GIB', 'Fiction',    'F-A2'],
            ['The Hobbit',                            'J.R.R. Tolkien',      'Fantasy',         1937, 'Allen and Unwin',    '823.912 TOL','Fiction',    'F-B1'],
            ['A Game of Thrones',                     'George R.R. Martin',  'Fantasy',         1996, 'Bantam Books',       '813.54 MAR', 'Fiction',    'F-B2'],
            ['Clean Code',                            'Robert C. Martin',    'Technology',      2008, 'Prentice Hall',      '005.1 MAR',  'Technology', 'T-A1'],
            ['The Pragmatic Programmer',              'Andrew Hunt',         'Technology',      1999, 'Addison-Wesley',     '005.1 HUN',  'Technology', 'T-A2'],
            ['Sapiens',                               'Yuval Noah Harari',   'History',         2011, 'Harper',             '909 HAR',    'History',    'H-A1'],
            ['Guns, Germs, and Steel',                'Jared Diamond',       'History',         1997, 'W. W. Norton',       '303.4 DIA',  'History',    'H-A2'],
            ['Pride and Prejudice',                   'Jane Austen',         'Romance',         1813, 'T. Egerton',         '823.7 AUS',  'Fiction',    'F-C1'],
            ['The Notebook',                          'Nicholas Sparks',     'Romance',         1996, 'Warner Books',       '813.54 SPA', 'Fiction',    'F-C2'],
            ['Foundation',                            'Isaac Asimov',        'Science Fiction', 1951, 'Gnome Press',        '813.54 ASI', 'Fiction',    'F-A3'],
            ['Snow Crash',                            'Neal Stephenson',     'Science Fiction', 1992, 'Bantam Books',       '813.54 STE', 'Fiction',    'F-A4'],
            ['The Name of the Wind',                  'Patrick Rothfuss',    'Fantasy',         2007, 'DAW Books',          '813.6 ROT',  'Fiction',    'F-B3'],
            ['Mistborn',                              'Brandon Sanderson',   'Fantasy',         2006, 'Tor Books',          '813.6 SAN',  'Fiction',    'F-B4'],
            ['Refactoring',                           'Martin Fowler',       'Technology',      1999, 'Addison-Wesley',     '005.1 FOW',  'Technology', 'T-B1'],
            ['Designing Data-Intensive Applications', 'Martin Kleppmann',    'Technology',      2017, "O'Reilly Media",     '005.74 KLE', 'Technology', 'T-B2'],
            ['1776',                                  'David McCullough',    'History',         2005, 'Simon and Schuster', '973.3 MCC',  'History',    'H-B1'],
            ['The Silk Roads',                        'Peter Frankopan',     'History',         2015, 'Bloomsbury',         '950 FRA',    'History',    'H-B2'],
            ['Outlander',                             'Diana Gabaldon',      'Romance',         1991, 'Delacorte Press',    '813.54 GAB', 'Fiction',    'F-C3'],
            ['Me Before You',                         'Jojo Moyes',          'Romance',         2012, 'Penguin Books',      '823.92 MOY', 'Fiction',    'F-C4'],
        ];

        $genreToCategory = [
            'Science Fiction' => 'Science Fiction',
            'Fantasy'         => 'Fantasy',
            'Technology'      => 'Technology',
            'History'         => 'History',
            'Romance'         => 'Romance',
        ];

        foreach ($titles as $i => [$title, $authorName, $genre, $year, $publisherName, $callNumber, $shelfSection, $shelfRow]) {
            $total     = 3;
            $available = $total;

            $publisher = Publisher::findOrCreateByName($publisherName);

            $book = Book::create([
                'title'            => $title,
                'author'           => $authorName,
                'isbn'             => '978' . str_pad((string) ($i + 1), 10, '0', STR_PAD_LEFT),
                'genre'            => $genre,
                'description'      => "A notable {$genre} title by {$authorName}.",
                'total_copies'     => $total,
                'available_copies' => $available,
                'published_year'   => $year,
                'ai_status'        => 'completed',
                'publisher_id'     => $publisher->id,
                'call_number'      => $callNumber,
                'shelf_section'    => $shelfSection,
                'shelf_row'        => $shelfRow,
            ]);

            // Normalize author into the book_author pivot
            $author = Author::findOrCreateByName($authorName);
            $book->authors()->sync([$author->id]);

            $cat = $categories->firstWhere('name', $genreToCategory[$genre]);
            if ($cat) {
                $book->categories()->attach($cat->id);
            }

            $bookSubjects = [$subjects[$genre]->id];
            if ($genre === 'Technology') {
                $bookSubjects[] = $subjects['Computer Science']->id;
                $bookSubjects[] = str_contains($title, 'Data') ? $subjects['Data Systems']->id : $subjects['Programming']->id;
            } elseif ($genre === 'History') {
                $bookSubjects[] = $subjects['Social Sciences']->id;
            } elseif ($genre === 'Fantasy') {
                $bookSubjects[] = $subjects['Literature']->id;
            } elseif ($genre === 'Romance') {
                $bookSubjects[] = $subjects['Literature and Culture']->id;
            } elseif ($genre === 'Science Fiction') {
                $bookSubjects[] = $subjects['Speculative Studies']->id;
            }

            $book->subjects()->sync($bookSubjects);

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
