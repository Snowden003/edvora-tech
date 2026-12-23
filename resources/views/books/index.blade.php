@extends('layouts.app')

@section('title', __('public.books_title'))
@section('meta_description', __('public.books_meta_description'))

@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/css/books.css') }}">
@endpush

@section('content')
    <section class="books-hero">
        <div class="container">
            <h1 class="books-hero__title"><i class="bi bi-book-half me-2"></i> {{ __('public.books_hero_title') }}</h1>
            <p class="books-hero__desc">{{ __('public.books_hero_desc') }}</p>
            <div class="books-hero__stats">
                <div class="books-hero__stat"><i class="bi bi-book"></i> <span>{{ __('public.books_available_count', ['count' => $books->total()]) }}</span></div>
                <div class="books-hero__stat"><i class="bi bi-download"></i> <span>{{ __('public.books_download_read_free') }}</span></div>
            </div>
        </div>
    </section>

    <div class="container">
        <form method="GET" action="{{ route('books.index') }}" class="books-toolbar">
            <div class="books-toolbar__search">
                <i class="bi bi-search"></i>
                <input type="text" name="search" value="{{ request('search') }}" placeholder="{{ __('public.books_search_placeholder') }}" aria-label="{{ __('public.books_search_aria') }}">
            </div>

            <div class="books-toolbar__filter">
                <select name="category" aria-label="{{ __('public.books_filter_category_aria') }}" onchange="this.form.submit()">
                    <option value="">{{ __('public.all_categories') }}</option>
                    @foreach ($categories as $cat)
                        <option value="{{ $cat->id }}" {{ request('category') == $cat->id ? 'selected' : '' }}>
                            {{ \App\Support\PublicLocalization::categoryName($cat->name) }}
                        </option>
                    @endforeach
                </select>
            </div>

            <button type="submit" class="books-toolbar__btn btn btn-dark">
                <i class="bi bi-funnel-fill"></i> {{ __('public.filter') }}
            </button>

            @if (request('search') || request('category'))
                <a href="{{ route('books.index') }}" class="books-toolbar__btn btn btn-outline-secondary">
                    <i class="bi bi-x-lg"></i> {{ __('public.clear') }}
                </a>
            @endif
        </form>

        @if ($books->count())
            <div class="books-grid">
                @foreach ($books as $book)
                    <article class="book-card">
                        <a href="{{ route('books.show', $book->slug) }}" class="book-card__media">
                            <img src="{{ $book->coverUrl() }}" alt="{{ $book->title }}">
                            <span class="book-card__badge">PDF</span>
                        </a>
                        <div class="book-card__body">
                            @if ($book->category)
                                <div class="book-card__category">{{ \App\Support\PublicLocalization::categoryName($book->category->name) }}</div>
                            @endif
                            <h3 class="book-card__title">{{ $book->title }}</h3>
                            @if ($book->author)
                                <div class="book-card__author"><i class="bi bi-person-circle me-1"></i> {{ $book->author }}</div>
                            @endif
                            <p class="book-card__desc">{!! \Illuminate\Support\Str::limit(strip_tags($book->description), 110) !!}</p>
                            <div class="book-card__actions">
                                <a href="{{ route('books.view', $book->slug) }}" target="_blank" class="book-card__btn book-card__btn--secondary">
                                    <i class="bi bi-eye"></i> {{ __('public.book_read') }}
                                </a>
                                <a href="{{ route('books.download', $book->slug) }}" class="book-card__btn book-card__btn--primary">
                                    <i class="bi bi-download"></i> {{ __('public.book_download') }}
                                </a>
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>

            <div class="d-flex justify-content-center pb-5">
                {{ $books->links() }}
            </div>
        @else
            <div class="books-empty">
                <i class="bi bi-search"></i>
                <h3>{{ __('public.books_empty_title') }}</h3>
                <p>{{ __('public.books_empty_desc') }}</p>
            </div>
        @endif
    </div>
@endsection
