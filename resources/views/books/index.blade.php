@extends('layouts.app')

@section('title', __('public.books_title'))
@section('meta_description', __('public.books_meta_description'))
@section('body-class', 'books-page')

@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/css/books.css') }}?v={{ file_exists(public_path('assets/css/books.css')) ? filemtime(public_path('assets/css/books.css')) : time() }}">
@endpush

@section('content')
    <x-page-hero
        layout="centered"
        badgeIcon="bi bi-book-half"
        :badgeText="__('public.books_hero_badge')"
        :titlePrefix="__('public.books_hero_title_prefix')"
        :highlight="__('public.books_hero_title_highlight')"
        :subtitle="__('public.books_hero_desc')"
        :stats="[
            [
                'icon' => 'bi bi-collection-fill',
                'value' => number_format($books->total()),
                'label' => __('public.books_stat_available'),
            ],
            [
                'icon' => 'bi bi-download',
                'value' => __('public.books_stat_free_value'),
                'label' => __('public.books_download_read_free'),
            ],
        ]"
        :floatingIcons="['bi bi-book-half', 'bi bi-journal-richtext', 'bi bi-lightbulb', 'bi bi-bookmark-star', 'bi bi-stars']"
    />

    <section class="books-library-section gray">
        <div class="container">
            <form method="GET" action="{{ route('books.index') }}" class="books-toolbar" role="search">
                <div class="books-toolbar__search">
                    <i class="bi bi-search" aria-hidden="true"></i>
                    <input
                        type="search"
                        name="search"
                        value="{{ request('search') }}"
                        placeholder="{{ __('public.books_search_placeholder') }}"
                        aria-label="{{ __('public.books_search_aria') }}"
                    >
                </div>

                <div class="books-toolbar__filter">
                    <select name="category" aria-label="{{ __('public.books_filter_category_aria') }}" onchange="this.form.submit()">
                        <option value="">{{ __('public.all_categories') }}</option>
                        @foreach ($categories as $cat)
                            <option value="{{ $cat->id }}" {{ (string) request('category') === (string) $cat->id ? 'selected' : '' }}>
                                {{ \App\Support\PublicLocalization::categoryName($cat->name) }}
                            </option>
                        @endforeach
                    </select>
                    <i class="bi bi-chevron-down" aria-hidden="true"></i>
                </div>

                <button type="submit" class="books-toolbar__btn books-toolbar__btn--primary">
                    <i class="bi bi-funnel-fill" aria-hidden="true"></i> {{ __('public.filter') }}
                </button>

                @if (request('search') || request('category'))
                    <a href="{{ route('books.index') }}" class="books-toolbar__btn books-toolbar__btn--ghost">
                        <i class="bi bi-x-lg" aria-hidden="true"></i> {{ __('public.clear') }}
                    </a>
                @endif
            </form>

            @if ($books->count())
                <p class="books-results-meta">
                    {{ __('public.books_results_range', [
                        'from' => number_format($books->firstItem()),
                        'to' => number_format($books->lastItem()),
                        'total' => number_format($books->total()),
                    ]) }}
                </p>
            @endif

            <div class="books-grid">
                @forelse ($books as $book)
                    @include('books.partials.card', ['book' => $book])
                @empty
                    <div class="books-empty">
                        <span class="books-empty__icon" aria-hidden="true"><i class="bi bi-search"></i></span>
                        <h2 class="books-empty__title">{{ __('public.books_empty_title') }}</h2>
                        <p class="books-empty__desc">{{ __('public.books_empty_desc') }}</p>
                        @if (request('search') || request('category'))
                            <a href="{{ route('books.index') }}" class="books-toolbar__btn books-toolbar__btn--primary">
                                <i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i> {{ __('public.clear') }}
                            </a>
                        @endif
                    </div>
                @endforelse
            </div>

            @if ($books->hasPages())
                <nav class="books-pagination d-flex justify-content-center" aria-label="{{ __('public.books_pagination_label') }}">
                    {{ $books->links('pagination::bootstrap-5') }}
                </nav>
            @endif
        </div>
    </section>
@endsection
