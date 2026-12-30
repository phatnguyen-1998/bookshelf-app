<?php

namespace Tests\Unit;

use App\Models\Book;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReviewTest extends TestCase
{
    use RefreshDatabase;

    public function test_review_has_user_book_and_liked_by_users(): void
    {
        $author = User::factory()->create();
        $book = Book::factory()->create();
        $review = Review::factory()
            ->for($author)
            ->for($book)
            ->create();
        $likeUser = User::factory()->create();

        $review->likedByUsers()->attach($likeUser);

        $this->assertTrue($review->user->is($author));
        $this->assertTrue($review->book->is($book));
        $this->assertTrue($review->likedByUsers->contains($likeUser));
    }
}
