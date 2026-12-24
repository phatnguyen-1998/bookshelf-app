<?php

namespace Tests\Feature;

use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReviewLikeTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login_when_liking_review(): void
    {
        $review = Review::factory()->create();

        $response = $this->post(route('reviews.like', $review));

        $response->assertRedirect('/login');
        $this->assertDatabaseCount('review_likes', 0);
    }

    public function test_user_can_like_and_unlike_review(): void
    {
        $user = User::factory()->create();
        $review = Review::factory()->create();

        $response = $this->actingAs($user)
            ->from(route('books.show', $review->book_id))
            ->post(route('reviews.like', $review));

        $response->assertRedirect(route('books.show', $review->book_id));
        $this->assertDatabaseCount('review_likes', 1);
        $this->assertSame(1, $review->likedByUsers()->count());

        $this->actingAs($user)
            ->from(route('books.show', $review->book_id))
            ->post(route('reviews.like', $review));

        $this->assertDatabaseCount('review_likes', 0);
        $this->assertSame(0, $review->likedByUsers()->count());
    }

    public function test_user_can_like_own_review(): void
    {
        $user = User::factory()->create();
        $review = Review::factory()->create(['user_id' => $user->id]);

        $this->actingAs($user)
            ->from(route('books.show', $review->book_id))
            ->post(route('reviews.like', $review));

        $this->assertDatabaseHas('review_likes', [
            'user_id' => $user->id,
            'review_id' => $review->id,
        ]);
    }
}
