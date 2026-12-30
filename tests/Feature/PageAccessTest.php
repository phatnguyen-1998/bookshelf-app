<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\Review;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PageAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_view_public_pages(): void
    {
        $book = Book::factory()->create();

        $this->get('/')->assertOk();
        $this->get("/books/{$book->id}")->assertOk();
        $this->get('/ranking')->assertOk();
    }

    public function test_guest_is_redirected_to_login_from_protected_pages(): void
    {
        $this->get('/books/create')->assertRedirect('/login');
        $this->get('/favorites')->assertRedirect('/login');
        $this->get('/genres')->assertRedirect('/login');
    }

    public function test_missing_book_returns_404(): void
    {
        $this->get('/books/999')->assertNotFound();
    }

    public function test_guest_cannot_post_favorite_like_or_review(): void
    {
        $book = Book::factory()->create();
        $review = Review::factory()->create(['book_id' => $book->id]);

        $this->post("/books/{$book->id}/favorites")->assertRedirect('/login');
        $this->post("/reviews/{$review->id}/like")->assertRedirect('/login');
        $this->post("/books/{$book->id}/reviews", [
            'rating' => 5,
            'comment' => 'とても良い本でした。',
        ])->assertRedirect('/login');

        $this->assertDatabaseEmpty('favorites');
        $this->assertDatabaseEmpty('review_likes');
        $this->assertDatabaseCount('reviews', 1);
    }
}
