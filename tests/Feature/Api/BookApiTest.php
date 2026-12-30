<?php

namespace Tests\Feature\Api;

use App\Models\Book;
use App\Models\Genre;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookApiTest extends TestCase
{
    use RefreshDatabase;

    private function bookData(User $user, Genre $genre): array
    {
        return [
            'user_id' => $user->id,
            'title' => 'テスト書籍',
            'author' => 'テスト著者',
            'isbn' => '9784000000001',
            'published_date' => '2024-01-15',
            'description' => 'テスト用の説明です。',
            'image_url' => 'https://example.com/test.jpg',
            'genres' => [$genre->id],
        ];
    }

    public function test_index_returns_books_with_genres_average_rating_and_reviews_count(): void
    {
        $book = Book::factory()->create();
        $book->genres()->attach(Genre::factory()->create());
        Review::factory()->create(['book_id' => $book->id, 'rating' => 4]);
        Review::factory()->create(['book_id' => $book->id, 'rating' => 5]);

        $response = $this->getJson('/api/v1/books');

        $response->assertOk();
        $response->assertJsonStructure([
            'data' => [
                '*' => [
                    'id',
                    'title',
                    'author',
                    'isbn',
                    'published_date',
                    'image_url',
                    'genres' => ['*' => ['id', 'name']],
                    'average_rating',
                    'reviews_count',
                ],
            ],
            'links',
            'meta',
        ]);
        $response->assertJsonPath('data.0.average_rating', 4.5);
        $response->assertJsonPath('data.0.reviews_count', 2);
        $response->assertJsonPath('meta.per_page', 20);
        $response->assertJsonMissingPath('data.0.description');
    }

    public function test_index_can_be_filtered_by_keyword_in_title_or_author(): void
    {
        Book::factory()->create(['title' => '吾輩は猫である', 'author' => '著者A']);
        Book::factory()->create(['title' => '別の書籍', 'author' => '猫田太郎']);
        Book::factory()->create(['title' => '対象外の書籍', 'author' => '著者B']);

        $response = $this->getJson('/api/v1/books?keyword=猫');

        $response->assertOk();
        $response->assertJsonCount(2, 'data');
        $response->assertJsonMissing(['title' => '対象外の書籍']);
    }

    public function test_index_can_be_filtered_by_genre_together_with_keyword(): void
    {
        $genre = Genre::factory()->create();
        $matchedBook = Book::factory()->create(['title' => '吾輩は猫である']);
        $matchedBook->genres()->attach($genre);
        $otherTitleBook = Book::factory()->create(['title' => '別の書籍', 'author' => '著者A']);
        $otherTitleBook->genres()->attach($genre);
        Book::factory()->create(['title' => 'ジャンルなしの猫']);

        $this->getJson("/api/v1/books?genre_id={$genre->id}")
            ->assertOk()
            ->assertJsonCount(2, 'data');
        $this->getJson("/api/v1/books?genre_id={$genre->id}&keyword=猫")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $matchedBook->id);
    }

    public function test_index_respects_per_page_and_rejects_over_100(): void
    {
        Book::factory()->count(3)->create();

        $this->getJson('/api/v1/books?per_page=2')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('meta.total', 3);
        $this->getJson('/api/v1/books?per_page=101')
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'per_page' => '1ページあたりの件数は1〜100で指定してください。',
            ]);
    }

    public function test_show_returns_book_with_reviews(): void
    {
        $book = Book::factory()->create(['description' => 'テスト用の説明です。']);
        $reviewer = User::factory()->create(['name' => '鈴木花子']);
        $review = Review::factory()->create([
            'book_id' => $book->id,
            'user_id' => $reviewer->id,
            'rating' => 5,
            'comment' => 'とても良い本でした。',
        ]);

        $response = $this->getJson("/api/v1/books/{$book->id}");

        $response->assertOk();
        $response->assertJsonPath('data.id', $book->id);
        $response->assertJsonPath('data.description', 'テスト用の説明です。');
        $response->assertJsonPath('data.user', [
            'id' => $book->user->id,
            'name' => $book->user->name,
        ]);
        $response->assertJsonPath('data.reviews', [
            [
                'id' => $review->id,
                'user_name' => '鈴木花子',
                'rating' => 5,
                'comment' => 'とても良い本でした。',
                'created_at' => $review->created_at->toIso8601String(),
            ],
        ]);
    }

    public function test_missing_book_returns_404_json(): void
    {
        $message = ['message' => '書籍が見つかりませんでした。'];

        $this->getJson('/api/v1/books/999')->assertNotFound()->assertExactJson($message);
        $this->putJson('/api/v1/books/999', [])->assertNotFound()->assertExactJson($message);
        $this->deleteJson('/api/v1/books/999')->assertNotFound()->assertExactJson($message);
    }

    public function test_store_creates_book_with_genres(): void
    {
        $user = User::factory()->create();
        $genre = Genre::factory()->create();

        $response = $this->postJson('/api/v1/books', $this->bookData($user, $genre));

        $response->assertCreated();
        $response->assertJsonPath('data.title', 'テスト書籍');
        $response->assertJsonPath('data.user.id', $user->id);
        $response->assertJsonPath('data.genres.0.id', $genre->id);
        $response->assertJsonPath('data.reviews', []);
        $this->assertDatabaseHas('books', [
            'isbn' => '9784000000001',
            'user_id' => $user->id,
        ]);
        $this->assertDatabaseHas('book_genre', [
            'book_id' => $response->json('data.id'),
            'genre_id' => $genre->id,
        ]);
    }

    public function test_store_returns_japanese_errors_for_invalid_values(): void
    {
        $response = $this->postJson('/api/v1/books', [
            'user_id' => 999,
            'isbn' => '123',
        ]);

        $response->assertUnprocessable();
        $response->assertJsonPath('message', 'タイトルを入力してください。');
        $response->assertJsonValidationErrors([
            'title' => 'タイトルを入力してください。',
            'author' => '著者名を入力してください。',
            'isbn' => 'ISBNは13桁の数字で入力してください。',
            'published_date' => '出版日を入力してください。',
            'genres' => 'ジャンルを1つ以上選択してください。',
            'user_id' => '指定された登録者は存在しません。',
        ]);
        $this->assertDatabaseCount('books', 0);
    }

    public function test_update_changes_book_keeping_same_isbn(): void
    {
        $user = User::factory()->create();
        $book = Book::factory()->create(['isbn' => '9784000000001']);
        $book->genres()->attach(Genre::factory()->create());
        $newGenre = Genre::factory()->create();
        $data = $this->bookData($user, $newGenre);
        $data['title'] = '更新後のタイトル';

        $response = $this->putJson("/api/v1/books/{$book->id}", $data);

        $response->assertOk();
        $response->assertJsonPath('data.title', '更新後のタイトル');
        $response->assertJsonCount(1, 'data.genres');
        $response->assertJsonPath('data.genres.0.id', $newGenre->id);
        $this->assertDatabaseHas('books', [
            'id' => $book->id,
            'title' => '更新後のタイトル',
        ]);
    }

    public function test_destroy_deletes_book_with_related_data(): void
    {
        $user = User::factory()->create();
        $book = Book::factory()->create();
        $book->genres()->attach(Genre::factory()->create());
        $review = Review::factory()->create(['book_id' => $book->id]);
        $review->likedByUsers()->attach($user);
        $book->favoritedBy()->attach($user);

        $response = $this->deleteJson("/api/v1/books/{$book->id}");

        $response->assertNoContent();
        $this->assertModelMissing($book);
        $this->assertDatabaseEmpty('reviews');
        $this->assertDatabaseEmpty('review_likes');
        $this->assertDatabaseEmpty('favorites');
        $this->assertDatabaseEmpty('book_genre');
    }
}
