<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReviewTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login_when_posting_review(): void
    {
        $book = Book::factory()->create();

        $response = $this->post(route('reviews.store', $book), [
            'rating' => 5,
            'comment' => 'とても良い本でした。',
        ]);

        $response->assertRedirect('/login');
        $this->assertDatabaseCount('reviews', 0);
    }

    public function test_user_can_post_review_with_comment(): void
    {
        $user = User::factory()->create();
        $book = Book::factory()->create();

        $response = $this->actingAs($user)->post(route('reviews.store', $book), [
            'rating' => 4,
            'comment' => 'とても良い本でした。',
        ]);

        $response->assertRedirect(route('books.show', $book));
        $response->assertSessionHas('success', 'レビューを投稿しました。');
        $this->assertDatabaseHas('reviews', [
            'user_id' => $user->id,
            'book_id' => $book->id,
            'rating' => 4,
            'comment' => 'とても良い本でした。',
        ]);
        $this->get(route('books.show', $book))->assertSee('とても良い本でした。');
    }

    public function test_review_without_comment_is_not_saved(): void
    {
        $user = User::factory()->create();
        $book = Book::factory()->create();

        $response = $this->actingAs($user)
            ->from(route('books.show', $book))
            ->post(route('reviews.store', $book), [
                'rating' => 4,
                'comment' => '',
            ]);

        $response->assertRedirect(route('books.show', $book));
        $response->assertSessionHasErrors(['comment' => 'コメントは必須です。']);
        $this->assertDatabaseCount('reviews', 0);
    }

    public function test_rating_must_be_between_1_and_5(): void
    {
        $user = User::factory()->create();
        $book = Book::factory()->create();

        foreach ([null, 0, 6] as $rating) {
            $response = $this->actingAs($user)->post(route('reviews.store', $book), [
                'rating' => $rating,
                'comment' => 'とても良い本でした。',
            ]);

            $response->assertSessionHasErrors('rating');
        }

        $this->assertDatabaseCount('reviews', 0);
    }

    public function test_author_can_view_edit_page_with_current_values(): void
    {
        $review = Review::factory()->create(['comment' => '編集前のコメント']);

        $response = $this->actingAs($review->user)->get(route('reviews.edit', $review));

        $response->assertOk();
        $response->assertSee('編集前のコメント');
        $response->assertSee($review->book->title);
    }

    public function test_author_can_update_review_with_empty_comment(): void
    {
        $review = Review::factory()->create(['rating' => 2]);

        $response = $this->actingAs($review->user)->put(route('reviews.update', $review), [
            'rating' => 5,
            'comment' => '',
        ]);

        $response->assertRedirect(route('books.show', $review->book_id));
        $response->assertSessionHas('success', 'レビューを更新しました。');
        $this->assertDatabaseHas('reviews', [
            'id' => $review->id,
            'rating' => 5,
            'comment' => null,
        ]);
    }

    public function test_author_can_delete_review_and_its_likes_are_deleted(): void
    {
        $review = Review::factory()->create();
        $review->likedByUsers()->attach(User::factory()->create());

        $response = $this->actingAs($review->user)->delete(route('reviews.destroy', $review));

        $response->assertRedirect(route('books.show', $review->book_id));
        $response->assertSessionHas('success', 'レビューを削除しました。');
        $this->assertDatabaseMissing('reviews', ['id' => $review->id]);
        $this->assertDatabaseCount('review_likes', 0);
    }

    public function test_other_user_cannot_edit_update_or_delete_review(): void
    {
        $review = Review::factory()->create(['rating' => 2]);
        $otherUser = User::factory()->create();

        $this->actingAs($otherUser)
            ->get(route('reviews.edit', $review))
            ->assertForbidden();

        $this->actingAs($otherUser)
            ->put(route('reviews.update', $review), [
                'rating' => 5,
                'comment' => '書き換え',
            ])
            ->assertForbidden();

        $this->actingAs($otherUser)
            ->delete(route('reviews.destroy', $review))
            ->assertForbidden();

        $this->assertDatabaseHas('reviews', [
            'id' => $review->id,
            'rating' => 2,
        ]);
    }
}
