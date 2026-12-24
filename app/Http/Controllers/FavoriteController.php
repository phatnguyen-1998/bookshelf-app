<?php

namespace App\Http\Controllers;

use App\Models\Book;
use Illuminate\Http\Request;

class FavoriteController extends Controller
{
    public function index(Request $request)
    {
        $books = $request->user()
            ->favoriteBooks()
            ->latest('books.created_at')
            ->paginate(10);

        return view('favorites.index', compact('books'));
    }

    public function toggle(Request $request, Book $book)
    {
        $changes = $request->user()
            ->favoriteBooks()
            ->toggle($book);

        if ($changes['attached']) {
            return back()->with('success', 'お気に入りに追加しました。');
        }

        return back()->with('success', 'お気に入りを解除しました。');
    }
}
