<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\Genre;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GenreTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login_when_viewing_genres(): void
    {
        $response = $this->get(route('genres.index'));

        $response->assertRedirect('/login');
    }

    public function test_genre_list_shows_book_count(): void
    {
        $user = User::factory()->create();
        $genre = Genre::factory()->create(['name' => '小説']);
        $genre->books()->attach(Book::factory()->count(2)->create());

        $response = $this->actingAs($user)->get(route('genres.index'));

        $response->assertOk();
        $response->assertViewIs('genres.index');
        $response->assertSee('小説');
        $response->assertSee('2冊');
    }

    public function test_user_can_create_genre_and_duplicate_name_is_rejected(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('genres.store'), ['name' => 'ミステリー']);

        $response->assertRedirect(route('genres.index'));
        $response->assertSessionHas('success', 'ジャンルを作成しました。');
        $this->assertDatabaseHas('genres', ['name' => 'ミステリー']);

        $response = $this->actingAs($user)
            ->from(route('genres.create'))
            ->post(route('genres.store'), ['name' => 'ミステリー']);

        $response->assertRedirect(route('genres.create'));
        $response->assertSessionHasErrors(['name' => 'そのジャンル名は既に使用されています。']);
        $this->assertDatabaseCount('genres', 1);
    }

    public function test_user_can_update_genre_with_same_name(): void
    {
        $user = User::factory()->create();
        $genre = Genre::factory()->create(['name' => '小説']);

        $response = $this->actingAs($user)->put(route('genres.update', $genre), ['name' => '小説']);

        $response->assertSessionHasNoErrors();
        $response->assertRedirect(route('genres.index'));
        $response->assertSessionHas('success', 'ジャンルを更新しました。');
        $this->assertDatabaseHas('genres', ['id' => $genre->id, 'name' => '小説']);
    }

    public function test_genre_without_books_can_be_deleted(): void
    {
        $user = User::factory()->create();
        $genre = Genre::factory()->create();

        $response = $this->actingAs($user)->delete(route('genres.destroy', $genre));

        $response->assertRedirect(route('genres.index'));
        $response->assertSessionHas('success', 'ジャンルを削除しました。');
        $this->assertDatabaseMissing('genres', ['id' => $genre->id]);
    }

    public function test_genre_with_books_cannot_be_deleted(): void
    {
        $user = User::factory()->create();
        $genre = Genre::factory()->create();
        $genre->books()->attach(Book::factory()->create());

        $response = $this->actingAs($user)->delete(route('genres.destroy', $genre));

        $response->assertRedirect(route('genres.index'));
        $response->assertSessionHas('error', 'このジャンルには書籍が登録されているため削除できません。');
        $this->assertDatabaseHas('genres', ['id' => $genre->id]);
    }

    public function test_genre_detail_shows_only_its_books_ten_per_page(): void
    {
        $user = User::factory()->create();
        $genre = Genre::factory()->create();
        $genre->books()->attach(Book::factory()->count(11)->create());
        $otherGenre = Genre::factory()->create();
        $otherGenre->books()->attach(Book::factory()->create(['title' => '別ジャンルの本']));

        $response = $this->actingAs($user)->get(route('genres.show', $genre));

        $response->assertOk();
        $response->assertViewIs('genres.show');
        $response->assertViewHas('books', fn ($books) => $books->count() === 10 && $books->total() === 11);
        $response->assertDontSee('別ジャンルの本');
    }
}
