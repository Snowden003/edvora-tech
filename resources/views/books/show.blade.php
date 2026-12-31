@extends('layouts.app')

@section('title', __('public.book_detail_title', ['title' => $book->title]))
@section('meta_description', \Illuminate\Support\Str::limit(strip_tags((string) $book->description), 160))
@section('body-class', 'books-page')

@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/css/books.css') }}?v={{ file_exists(public_path('assets/css/books.css')) ? filemtime(public_path('assets/css/books.css')) : time() }}">
@endpush

@push('structured_data')
    @php
        $bookSchema = array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'Book',
            'name' => $book->title,
            'author' => $book->author ? ['@type' => 'Person', 'name' => $book->author] : null,
            'description' => \Illuminate\Support\Str::limit(strip_tags((string) $book->description), 300),
            'image' => $book->coverUrl(),
            'url' => route('books.show', $book->slug),
            'bookFormat' => 'https://schema.org/EBook',
            'isAccessibleForFree' => true,
            'genre' => $book->category?->name,
            'dateModified' => optional($book->updated_at)->toIso8601String(),
        ]);
    @endphp
    <script type="application/ld+json">{!! json_encode($bookSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}</script>
@endpush

@section('content')
    @php
        $isRtl = \App\Support\PublicLocalization::isRtl();
        $categoryLabel = $book->category
            ? \App\Support\PublicLocalization::categoryName($book->category->name)
            : null;
    @endphp

    <x-page-hero
        layout="centered"
        class="books-detail-hero"
        badgeIcon="bi bi-file-earmark-pdf-fill"
        :badgeText="__('public.book_detail_badge')"
        :titlePrefix="$book->title"
        :subtitle="__('public.book_detail_hero_desc')"
        :stats="[
            [
                'icon' => 'bi bi-eye-fill',
                'value' => number_format($book->view_count),
                'label' => __('public.book_reads_label'),
            ],
            [
                'icon' => 'bi bi-download',
                'value' => number_format($book->download_count),
                'label' => __('public.book_downloads_label'),
            ],
            [
                'icon' => 'bi bi-file-earmark-pdf-fill',
                'value' => 'PDF',
                'label' => __('public.free_access'),
            ],
        ]"
        :floatingIcons="['bi bi-book', 'bi bi-bookmark', 'bi bi-file-earmark-pdf', 'bi bi-lightbulb', 'bi bi-stars']"
    />

    <section class="book-detail-section gray">
        <div class="container">
            <nav class="books-breadcrumb" aria-label="{{ __('public.books_breadcrumb_label') }}">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item">
                        <a href="{{ route('books.index') }}">{{ __('public.nav_books') }}</a>
                    </li>
                    @if ($categoryLabel)
                        <li class="breadcrumb-item">
                            <a href="{{ route('books.index', ['category' => $book->category->id]) }}">{{ $categoryLabel }}</a>
                        </li>
                    @endif
                    <li class="breadcrumb-item active" aria-current="page">{{ $book->title }}</li>
                </ol>
            </nav>

            <div class="book-detail__grid">
                <div class="book-detail__cover">
                    <div class="book-detail__cover-frame">
                        <img src="{{ $book->coverUrl() }}" alt="{{ $book->title }}" width="400" height="600" decoding="async">
                    </div>
                </div>

                <div class="book-detail__content">
                    <div class="book-detail__chips">
                        @if ($categoryLabel)
                            <span class="book-detail__chip">
                                <i class="bi bi-tag-fill" aria-hidden="true"></i> {{ $categoryLabel }}
                            </span>
                        @endif
                        <span class="book-detail__chip book-detail__chip--solid">
                            <i class="bi bi-file-earmark-pdf-fill" aria-hidden="true"></i> PDF
                        </span>
                    </div>

                    @if ($book->author)
                        <div class="book-detail__author">
                            <i class="bi bi-person-circle" aria-hidden="true"></i>
                            <span>{{ __('public.book_by_author', ['author' => $book->author]) }}</span>
                        </div>
                    @endif

                    <div class="book-detail__desc">
                        {!! $book->description ?: '<p>' . e(__('public.book_no_description')) . '</p>' !!}
                    </div>

                    <div class="book-detail__actions">
                        <a href="{{ route('books.view', $book->slug) }}" target="_blank" rel="noopener" class="book-detail__btn book-detail__btn--primary">
                            <i class="bi bi-eye" aria-hidden="true"></i> {{ __('public.book_read_online') }}
                        </a>
                        <a href="{{ route('books.download', $book->slug) }}" class="book-detail__btn book-detail__btn--outline">
                            <i class="bi bi-download" aria-hidden="true"></i> {{ __('public.book_download_pdf') }}
                        </a>
                        <a href="{{ route('books.index') }}" class="book-detail__btn book-detail__btn--ghost">
                            <i class="bi {{ $isRtl ? 'bi-arrow-right' : 'bi-arrow-left' }}" aria-hidden="true"></i> {{ __('public.book_back_to_library') }}
                        </a>
                    </div>

                    <ul class="book-detail__stats">
                        <li>
                            <i class="bi bi-file-earmark-pdf" aria-hidden="true"></i>
                            {{ __('public.book_pdf_format') }}
                        </li>
                        <li>
                            <i class="bi bi-unlock" aria-hidden="true"></i>
                            {{ __('public.free_access') }}
                        </li>
                        <li>
                            <i class="bi bi-clock" aria-hidden="true"></i>
                            {{ __('public.book_updated_on', ['date' => \App\Support\PublicLocalization::formatDate($book->updated_at, 'M d, Y')]) }}
                        </li>
                    </ul>
                </div>
            </div>

            @if ($relatedBooks->count())
                <section class="book-detail__related" aria-labelledby="related-books-title">
                    <div class="book-detail__related-head">
                        <h2 id="related-books-title">{{ __('public.book_related_title') }}</h2>
                    </div>
                    <div class="books-grid">
                        @foreach ($relatedBooks as $related)
                            @include('books.partials.card', ['book' => $related])
                        @endforeach
                    </div>
                </section>
            @endif
        </div>
    </section>
@endsection
