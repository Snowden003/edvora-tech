<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\Book;
use App\Models\Category;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BookApiController extends ApiController
{
    public function index(Request $request): JsonResponse
    {
        $categories = Category::query()
            ->whereHas('books', fn ($q) => $q->published())
            ->orderBy('name')
            ->get(['id', 'name', 'slug']);

        $books = Book::query()
            ->published()
            ->with('category')
            ->when($request->filled('search'), fn ($q) => $q->search((string) $request->input('search')))
            ->when($request->filled('category'), fn ($q) => $q->where('category_id', $request->input('category')))
            ->orderByDesc('created_at')
            ->paginate(min(max((int) $request->get('per_page', 12), 1), 50));

        return response()->json([
            'success' => true,
            'message' => 'OK',
            'data' => $books->getCollection()->map(fn (Book $b) => $this->payload($b))->values(),
            'links' => $books->linkCollection()->toArray(),
            'meta' => [
                'current_page' => $books->currentPage(),
                'last_page' => $books->lastPage(),
                'per_page' => $books->perPage(),
                'total' => $books->total(),
            ],
            'categories' => $categories,
        ]);
    }

    public function show(string $slug): JsonResponse
    {
        $book = Book::published()->with('category')->where('slug', $slug)->first();

        if (! $book) {
            return $this->fail('Book not found.', 404);
        }

        $related = Book::published()
            ->where('id', '!=', $book->id)
            ->where(fn ($q) => $q->where('category_id', $book->category_id)->orWhereNull('category_id'))
            ->limit(4)
            ->get()
            ->map(fn (Book $b) => $this->payload($b));

        return $this->ok([
            ...$this->payload($book),
            'related' => $related,
        ]);
    }

    private function payload(Book $book): array
    {
        return [
            'id' => $book->id,
            'title' => $book->title,
            'slug' => $book->slug,
            'description' => strip_tags((string) $book->description),
            'author' => $book->author,
            'cover_url' => $book->coverUrl(),
            'pdf_url' => $book->pdfUrl(),
            'download_url' => $book->pdfUrl(),
            'category' => $book->category ? [
                'id' => $book->category->id,
                'name' => $book->category->name,
                'slug' => $book->category->slug,
            ] : null,
            'view_count' => (int) $book->view_count,
            'download_count' => (int) $book->download_count,
        ];
    }
}
