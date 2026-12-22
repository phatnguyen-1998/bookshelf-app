<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\Genre;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookTest extends TestCase
{
    use RefreshDatabase;

    private function bookData(Genre $genre): array
    {
        return [
            'title' => 'テスト書籍',
            'author' => 'テスト著者',
            'isbn' => '9784000000001',
            'published_date' => '2024-01-15',
            'description' => 'テスト用の説明です。',
            'image_url' => 'https://example.com/test.jpg',
            'genres' => [$genre->id],
        ];
    }

    public function test_index_is_paginated_by_10_in_latest_order_with_genres(): void
    {
        Book::factory()->create([
            'title' => '一番古い書籍',
            'created_at' => now()->subDay(),
        ]);
        $newestBook = Book::factory()->create();
        Book::factory()->count(9)->create();
        $genre = Genre::factory()->create(['name' => 'テストジャンル']);
        $newestBook->genres()->attach($genre);

        $response = $this->get('/');

        $response->assertOk();
        $this->assertCount(10, $response->viewData('books'));
        $response->assertSee('テストジャンル');
        $response->assertDontSee('一番古い書籍');
        $this->get('/books?page=2')->assertSee('一番古い書籍');
    }

    public function test_show_displays_book_details_reviews_and_like_count(): void
    {
        $book = Book::factory()->create([
            'title' => 'テスト書籍',
            'author' => 'テスト著者',
            'isbn' => '9784000000001',
            'published_date' => '2024-01-15',
            'description' => 'テスト用の説明です。',
            'image_url' => 'https://example.com/test.jpg',
        ]);
        $genre = Genre::factory()->create(['name' => 'テストジャンル']);
        $book->genres()->attach($genre);
        $review = Review::factory()->create([
            'book_id' => $book->id,
            'comment' => 'とても良い本でした。',
        ]);
        $review->likedByUsers()->attach(User::factory()->create());

        $response = $this->get(route('books.show', $book));

        $response->assertOk();
        $response->assertSee('テスト書籍');
        $response->assertSee('テスト著者');
        $response->assertSee('9784000000001');
        $response->assertSee('2024-01-15');
        $response->assertSee('テスト用の説明です。');
        $response->assertSee('https://example.com/test.jpg');
        $response->assertSee('テストジャンル');
        $response->assertSee('とても良い本でした。');
        $response->assertSee('いいね (1)');
    }

    public function test_guest_is_redirected_to_login_from_create(): void
    {
        $this->get(route('books.create'))->assertRedirect('/login');
    }

    public function test_user_can_store_book_with_genres(): void
    {
        $user = User::factory()->create();
        $genre = Genre::factory()->create();

        $response = $this->actingAs($user)
            ->post(route('books.store'), $this->bookData($genre));

        $book = Book::where('isbn', '9784000000001')->first();
        $response->assertRedirect(route('books.show', $book));
        $response->assertSessionHas('success', '書籍を登録しました。');
        $this->assertDatabaseHas('books', [
            'isbn' => '9784000000001',
            'user_id' => $user->id,
        ]);
        $this->assertDatabaseHas('book_genre', [
            'book_id' => $book->id,
            'genre_id' => $genre->id,
        ]);
    }

    public function test_store_fails_when_required_fields_and_genres_are_missing(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('books.store'), []);

        $response->assertSessionHasErrors([
            'title' => 'タイトルを入力してください。',
            'author' => '著者名を入力してください。',
            'isbn' => 'ISBNを入力してください。',
            'published_date' => '出版日を入力してください。',
            'genres' => 'ジャンルを1つ以上選択してください。',
        ]);
        $this->assertDatabaseCount('books', 0);
    }

    public function test_store_fails_with_duplicate_isbn(): void
    {
        Book::factory()->create(['isbn' => '9784000000001']);
        $user = User::factory()->create();
        $genre = Genre::factory()->create();

        $response = $this->actingAs($user)
            ->post(route('books.store'), $this->bookData($genre));

        $response->assertSessionHasErrors(['isbn' => 'このISBNは既に登録されています。']);
        $this->assertDatabaseCount('books', 1);
    }

    public function test_store_fails_when_isbn_is_not_13_digits(): void
    {
        $user = User::factory()->create();
        $genre = Genre::factory()->create();
        $data = $this->bookData($genre);
        $data['isbn'] = '978400000000';

        $response = $this->actingAs($user)->post(route('books.store'), $data);

        $response->assertSessionHasErrors(['isbn' => 'ISBNは13桁の数字で入力してください。']);
        $this->assertDatabaseCount('books', 0);
    }

    public function test_owner_can_update_book_keeping_same_isbn(): void
    {
        $user = User::factory()->create();
        $book = Book::factory()->create([
            'user_id' => $user->id,
            'isbn' => '9784000000001',
        ]);
        $oldGenre = Genre::factory()->create();
        $book->genres()->attach($oldGenre);
        $newGenre = Genre::factory()->create();
        $data = $this->bookData($newGenre);
        $data['title'] = '更新後のタイトル';

        $response = $this->actingAs($user)
            ->put(route('books.update', $book), $data);

        $response->assertSessionHasNoErrors();
        $response->assertRedirect(route('books.show', $book));
        $response->assertSessionHas('success', '書籍を更新しました。');
        $this->assertDatabaseHas('books', [
            'id' => $book->id,
            'title' => '更新後のタイトル',
        ]);
        $this->assertDatabaseHas('book_genre', [
            'book_id' => $book->id,
            'genre_id' => $newGenre->id,
        ]);
        $this->assertDatabaseMissing('book_genre', [
            'book_id' => $book->id,
            'genre_id' => $oldGenre->id,
        ]);
    }

    public function test_other_user_cannot_edit_update_or_delete_book(): void
    {
        $book = Book::factory()->create();
        $otherUser = User::factory()->create();
        $genre = Genre::factory()->create();

        $this->actingAs($otherUser)
            ->get(route('books.edit', $book))
            ->assertForbidden();
        $this->actingAs($otherUser)
            ->put(route('books.update', $book), $this->bookData($genre))
            ->assertForbidden();
        $this->actingAs($otherUser)
            ->delete(route('books.destroy', $book))
            ->assertForbidden();

        $this->assertModelExists($book);
    }

    public function test_owner_can_delete_book_with_related_data(): void
    {
        $user = User::factory()->create();
        $book = Book::factory()->create(['user_id' => $user->id]);
        $book->genres()->attach(Genre::factory()->create());
        $review = Review::factory()->create(['book_id' => $book->id]);
        $review->likedByUsers()->attach($user);
        $book->favoritedBy()->attach($user);

        $response = $this->actingAs($user)
            ->delete(route('books.destroy', $book));

        $response->assertRedirect('/');
        $response->assertSessionHas('success', '書籍を削除しました。');
        $this->assertModelMissing($book);
        $this->assertDatabaseEmpty('reviews');
        $this->assertDatabaseEmpty('review_likes');
        $this->assertDatabaseEmpty('favorites');
        $this->assertDatabaseEmpty('book_genre');
    }
}
