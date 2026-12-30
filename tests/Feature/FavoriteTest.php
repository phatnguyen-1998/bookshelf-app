<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FavoriteTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login_when_toggling_favorite(): void
    {
        $book = Book::factory()->create();

        $response = $this->post(route('favorites.toggle', $book));

        $response->assertRedirect('/login');
        $this->assertDatabaseCount('favorites', 0);
    }

    public function test_guest_is_redirected_to_login_when_viewing_favorites(): void
    {
        $response = $this->get(route('favorites.index'));

        $response->assertRedirect('/login');
    }

    public function test_user_can_add_remove_and_add_favorite_again(): void
    {
        $user = User::factory()->create();
        $book = Book::factory()->create();

        $response = $this->actingAs($user)
            ->from(route('books.show', $book))
            ->post(route('favorites.toggle', $book));

        $response->assertRedirect(route('books.show', $book));
        $response->assertSessionHas('success', 'お気に入りに追加しました。');
        $this->assertDatabaseCount('favorites', 1);

        $response = $this->actingAs($user)
            ->from(route('books.show', $book))
            ->post(route('favorites.toggle', $book));

        $response->assertSessionHas('success', 'お気に入りを解除しました。');
        $this->assertDatabaseCount('favorites', 0);

        $this->actingAs($user)
            ->from(route('books.show', $book))
            ->post(route('favorites.toggle', $book));

        $this->assertDatabaseHas('favorites', [
            'user_id' => $user->id,
            'book_id' => $book->id,
        ]);
        $this->assertDatabaseCount('favorites', 1);
    }

    public function test_favorites_page_shows_only_own_favorite_books(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $myBook = Book::factory()->create(['title' => '自分のお気に入り本']);
        $otherBook = Book::factory()->create(['title' => '他人のお気に入り本']);
        $user->favoriteBooks()->attach($myBook);
        $otherUser->favoriteBooks()->attach($otherBook);

        $response = $this->actingAs($user)->get(route('favorites.index'));

        $response->assertOk();
        $response->assertViewIs('favorites.index');
        $response->assertSee('自分のお気に入り本');
        $response->assertDontSee('他人のお気に入り本');
    }
}
