@php
    /** @var \App\Models\Book $book */
    $categoryLabel = $book->category
        ? \App\Support\PublicLocalization::categoryName($book->category->name)
        : null;
    $excerpt = trim(strip_tags((string) $book->description));
@endphp

<article class="book-card">
    <a href="{{ route('books.show', $book->slug) }}" class="book-card__media" tabindex="-1" aria-hidden="true">
        <img src="{{ $book->coverUrl() }}" alt="" width="400" height="600" loading="lazy" decoding="async">
        <span class="book-card__badge">PDF</span>
    </a>

    <div class="book-card__body">
        @if ($categoryLabel)
            <span class="book-card__category">{{ $categoryLabel }}</span>
        @endif

        <h3 class="book-card__title">
            <a href="{{ route('books.show', $book->slug) }}">{{ $book->title }}</a>
        </h3>

        @if ($book->author)
            <div class="book-card__author">
                <i class="bi bi-person-fill" aria-hidden="true"></i>
                <span>{{ $book->author }}</span>
            </div>
        @endif

        @if ($excerpt !== '')
            <p class="book-card__desc">{{ \Illuminate\Support\Str::limit($excerpt, 110) }}</p>
        @endif

        <div class="book-card__actions">
            <a href="{{ route('books.view', $book->slug) }}" target="_blank" rel="noopener" class="book-card__btn book-card__btn--ghost">
                <i class="bi bi-eye" aria-hidden="true"></i> {{ __('public.book_read') }}
            </a>
            <a href="{{ route('books.download', $book->slug) }}" class="book-card__btn book-card__btn--primary">
                <i class="bi bi-download" aria-hidden="true"></i> {{ __('public.book_download') }}
            </a>
        </div>
    </div>
</article>
