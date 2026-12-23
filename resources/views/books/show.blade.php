@extends('layouts.app')

@section('title', __('public.book_detail_title', ['title' => $book->title]))
@section('meta_description', \Illuminate\Support\Str::limit(strip_tags($book->description), 160))

@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/css/books.css') }}">
@endpush

@section('content')
    @php
        $isRtl = \App\Support\PublicLocalization::isRtl();
    @endphp
    <section class="books-hero">
        <div class="container">
            <h1 class="books-hero__title"><i class="bi bi-book-half me-2"></i> {{ __('public.book_detail_hero_title') }}</h1>
            <p class="books-hero__desc">{{ __('public.book_detail_hero_desc') }}</p>
        </div>
    </section>

    <div class="container book-detail">
        <div class="book-detail__grid">
            <div class="book-detail__cover">
                <img src="{{ $book->coverUrl() }}" alt="{{ $book->title }}">
            </div>

            <div class="book-detail__content">
                <div class="book-detail__meta">
                    @if ($book->category)
                        <span><i class="bi bi-tag-fill"></i> {{ \App\Support\PublicLocalization::categoryName($book->category->name) }}</span>
                    @endif
                    <span><i class="bi bi-eye"></i> {{ __('public.book_reads_count', ['count' => number_format($book->view_count)]) }}</span>
                    <span><i class="bi bi-download"></i> {{ __('public.book_downloads_count', ['count' => number_format($book->download_count)]) }}</span>
                </div>

                <h1 class="book-detail__title">{{ $book->title }}</h1>

                @if ($book->author)
                    <div class="book-detail__author"><i class="bi bi-person-circle me-1"></i> {{ __('public.book_by_author', ['author' => $book->author]) }}</div>
                @endif

                <div class="book-detail__desc">
                    {!! $book->description ?? '<p>' . e(__('public.book_no_description')) . '</p>' !!}
                </div>

                <div class="book-detail__actions">
                    <a href="{{ route('books.view', $book->slug) }}" target="_blank" class="book-detail__btn btn btn-dark">
                        <i class="bi bi-eye"></i> {{ __('public.book_read_online') }}
                    </a>
                    <a href="{{ route('books.download', $book->slug) }}" class="book-detail__btn btn btn-warning text-dark">
                        <i class="bi bi-download"></i> {{ __('public.book_download_pdf') }}
                    </a>
                    <a href="{{ route('books.index') }}" class="book-detail__btn btn btn-outline-secondary">
                        <i class="bi {{ $isRtl ? 'bi-arrow-right' : 'bi-arrow-left' }}"></i> {{ __('public.book_back_to_library') }}
                    </a>
                </div>

                <div class="book-detail__stats">
                    <span><i class="bi bi-file-earmark-pdf"></i> {{ __('public.book_pdf_format') }}</span>
                    <span><i class="bi bi-unlock"></i> {{ __('public.free_access') }}</span>
                    <span><i class="bi bi-clock"></i> {{ __('public.book_updated_on', ['date' => \App\Support\PublicLocalization::formatDate($book->updated_at, 'M d, Y')]) }}</span>
                </div>
            </div>
        </div>

        @if ($relatedBooks->count())
            <h2 class="book-detail__related-title">{{ __('public.book_related_title') }}</h2>
            <div class="books-grid">
                @foreach ($relatedBooks as $related)
                    <article class="book-card">
                        <a href="{{ route('books.show', $related->slug) }}" class="book-card__media">
                            <img src="{{ $related->coverUrl() }}" alt="{{ $related->title }}">
                            <span class="book-card__badge">PDF</span>
                        </a>
                        <div class="book-card__body">
                            @if ($related->category)
                                <div class="book-card__category">{{ \App\Support\PublicLocalization::categoryName($related->category->name) }}</div>
                            @endif
                            <h3 class="book-card__title">{{ $related->title }}</h3>
                            @if ($related->author)
                                <div class="book-card__author"><i class="bi bi-person-circle me-1"></i> {{ $related->author }}</div>
                            @endif
                            <div class="book-card__actions">
                                <a href="{{ route('books.show', $related->slug) }}" class="book-card__btn book-card__btn--primary">
                                    {{ __('public.book_view') }}
                                </a>
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>
        @endif
    </div>
@endsection
