@php
/**
 * Reusable book cover partial.
 *
 * Variables:
 *  $cover_image  — string|null  — relative storage path, e.g. "covers/abc.jpg"
 *  $title        — string       — book title (used for alt text)
 *  $genre        — string|null  — book genre (used to pick a matching Unsplash photo)
 *  $imgClass     — string       — Tailwind classes applied to the <img> tag (default: 'h-full w-full object-contain p-0.5')
 *  $placeholderClass — string   — extra classes for the placeholder <div> wrapper (optional, merged with the default)
 */
$imgClass         ??= 'h-full w-full object-contain p-1';
$placeholderClass ??= 'h-full w-full';

// Genre → Unsplash photo (same set as recommendations page)
$genreCovers = [
    'Science Fiction'  => 'https://images.unsplash.com/photo-1451187580459-43490279c0fa?auto=format&fit=crop&w=400&q=80',
    'Sci-Fi'           => 'https://images.unsplash.com/photo-1451187580459-43490279c0fa?auto=format&fit=crop&w=400&q=80',
    'Fantasy'          => 'https://images.unsplash.com/photo-1518005020951-eccb494ad742?auto=format&fit=crop&w=400&q=80',
    'Technology'       => 'https://images.unsplash.com/photo-1517694712202-14dd9538aa97?auto=format&fit=crop&w=400&q=80',
    'Computer Science' => 'https://images.unsplash.com/photo-1511447333015-45b65e60f6d5?auto=format&fit=crop&w=400&q=80',
    'History'          => 'https://images.unsplash.com/photo-1464822759023-fed622ff2c3b?auto=format&fit=crop&w=400&q=80',
    'Romance'          => 'https://images.unsplash.com/photo-1518199266791-5375a83190b7?auto=format&fit=crop&w=400&q=80',
    'Mystery'          => 'https://images.unsplash.com/photo-1544716278-ca5e3f4abd8c?auto=format&fit=crop&w=400&q=80',
    'Thriller'         => 'https://images.unsplash.com/photo-1544716278-ca5e3f4abd8c?auto=format&fit=crop&w=400&q=80',
    'Biography'        => 'https://images.unsplash.com/photo-1474932430478-367dbb6832c1?auto=format&fit=crop&w=400&q=80',
    'Self-Help'        => 'https://images.unsplash.com/photo-1506905925346-21bda4d32df4?auto=format&fit=crop&w=400&q=80',
    'Philosophy'       => 'https://images.unsplash.com/photo-1507842217343-583bb7270b66?auto=format&fit=crop&w=400&q=80',
    'Psychology'       => 'https://images.unsplash.com/photo-1527856263669-12c3a0af2aa6?auto=format&fit=crop&w=400&q=80',
    'Business'         => 'https://images.unsplash.com/photo-1497366216548-37526070297c?auto=format&fit=crop&w=400&q=80',
    'Economics'        => 'https://images.unsplash.com/photo-1444653614773-995cb1ef9efa?auto=format&fit=crop&w=400&q=80',
    'Politics'         => 'https://images.unsplash.com/photo-1529107386315-e1a2ed48a620?auto=format&fit=crop&w=400&q=80',
    'Science'          => 'https://images.unsplash.com/photo-1532094349884-543559759b6f?auto=format&fit=crop&w=400&q=80',
    'Art'              => 'https://images.unsplash.com/photo-1513364776144-60967b0f800f?auto=format&fit=crop&w=400&q=80',
    'Music'            => 'https://images.unsplash.com/photo-1470225620780-dba8ba36b745?auto=format&fit=crop&w=400&q=80',
    'Travel'           => 'https://images.unsplash.com/photo-1476514525535-07fb3b4ae5f1?auto=format&fit=crop&w=400&q=80',
    'Dystopian'        => 'https://images.unsplash.com/photo-1635070041078-e363dbe005cb?auto=format&fit=crop&w=400&q=80',
    'Classic'          => 'https://images.unsplash.com/photo-1544947950-fa07a98d237f?auto=format&fit=crop&w=400&q=80',
    'Children'         => 'https://images.unsplash.com/photo-1503676260728-1c00da094a0b?auto=format&fit=crop&w=400&q=80',
    'Education'        => 'https://images.unsplash.com/photo-1503676260728-1c00da094a0b?auto=format&fit=crop&w=400&q=80',
    // fallback
    'default'          => 'https://images.unsplash.com/photo-1543002588-bfa74002ed7e?auto=format&fit=crop&w=400&q=80',
];

$normalizedGenre = trim($genre ?? '');
$placeholder = $genreCovers[$normalizedGenre] ?? $genreCovers['default'];
@endphp

@if(!empty($cover_image))
    <img src="{{ asset('storage/' . $cover_image) }}"
         alt="{{ $title ?? 'Book Cover' }}"
         class="{{ $imgClass }}"
         loading="lazy">
@else
    <img src="{{ $placeholder }}"
         alt="{{ $title ?? 'Book Cover' }}"
         class="{{ $imgClass }} opacity-80"
         loading="lazy">
@endif
