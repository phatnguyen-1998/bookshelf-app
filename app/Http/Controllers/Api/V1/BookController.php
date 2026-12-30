<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\IndexBookRequest;
use App\Http\Requests\Api\V1\StoreBookRequest;
use App\Http\Requests\Api\V1\UpdateBookRequest;
use App\Http\Resources\BookResource;
use App\Models\Book;

class BookController extends Controller
{
    public function index(IndexBookRequest $request)
    {
        $query = Book::with('genres')
            ->withAvg('reviews', 'rating')
            ->withCount('reviews');

        if ($request->filled('keyword')) {
            $keyword = $request->validated('keyword');
            $query->whereAny(['title', 'author'], 'like', "%{$keyword}%");
        }

        if ($request->filled('genre_id')) {
            $query->whereRelation('genres', 'genres.id', $request->validated('genre_id'));
        }

        $books = $query->latest()
            ->paginate($request->validated('per_page') ?? 20)
            ->withQueryString();

        return BookResource::collection($books);
    }

    public function store(StoreBookRequest $request)
    {
        $book = Book::create($request->validated());
        $book->genres()->sync($request->validated('genres'));

        return (new BookResource($this->loadDetails($book)))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Book $book)
    {
        return new BookResource($this->loadDetails($book));
    }

    public function update(UpdateBookRequest $request, Book $book)
    {
        $book->update($request->validated());
        $book->genres()->sync($request->validated('genres'));

        return new BookResource($this->loadDetails($book));
    }

    public function destroy(Book $book)
    {
        // レビュー・いいね・お気に入り・ジャンル紐付けは DB の cascadeOnDelete で削除される
        $book->delete();

        return response()->noContent();
    }

    private function loadDetails(Book $book): Book
    {
        return $book->load([
            'user',
            'genres',
            'reviews' => function ($query) {
                $query->oldest();
            },
            'reviews.user',
        ])
            ->loadAvg('reviews', 'rating')
            ->loadCount('reviews');
    }
}
