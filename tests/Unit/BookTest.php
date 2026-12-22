<?php

namespace Tests\Unit;

use App\Models\Book;
use App\Models\Genre;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookTest extends TestCase
{
    use RefreshDatabase;

    public function test_book_has_user_genres_reviews_and_favorited_by(): void
    {
        $owner = User::factory()->create();
        $book = Book::factory()->for($owner)->create();
        $genre = Genre::factory()->create();
        $review = Review::factory()->for($book)->create();
        $favoriteUser = User::factory()->create();

        $book->genres()->attach($genre);
        $book->favoritedBy()->attach($favoriteUser);

        $this->assertTrue($book->user->is($owner));
        $this->assertTrue($book->genres->contains($genre));
        $this->assertTrue($book->reviews->contains($review));
        $this->assertTrue($book->favoritedBy->contains($favoriteUser));
    }
}
