<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\Review;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RankingTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_sees_books_ordered_by_average_rating_without_unreviewed_books(): void
    {
        $topBook = Book::factory()->create(['title' => '平均評価5の本']);
        $middleBook = Book::factory()->create(['title' => '平均評価3の本']);
        Book::factory()->create(['title' => 'レビューなしの本']);
        Review::factory()->count(2)->for($topBook)->create(['rating' => 5]);
        Review::factory()->for($middleBook)->create(['rating' => 3]);

        $response = $this->get(route('ranking.index'));

        $response->assertOk();
        $response->assertViewIs('ranking.index');
        $response->assertSeeInOrder(['平均評価5の本', '平均評価3の本']);
        $response->assertDontSee('レビューなしの本');
    }

    public function test_ranking_shows_only_top_ten_books(): void
    {
        $topBooks = Book::factory()->count(10)->create();
        foreach ($topBooks as $topBook) {
            Review::factory()->for($topBook)->create(['rating' => 5]);
        }
        $eleventhBook = Book::factory()->create(['title' => '11位の本']);
        Review::factory()->for($eleventhBook)->create(['rating' => 1]);

        $response = $this->get(route('ranking.index'));

        $response->assertViewHas('rankedBooks', fn ($rankedBooks) => $rankedBooks->count() === 10);
        $response->assertDontSee('11位の本');
    }

    public function test_tied_books_are_ordered_by_review_count_then_newest(): void
    {
        $manyReviewsBook = Book::factory()->create([
            'title' => 'レビュー2件の本',
            'created_at' => now()->subDays(3),
        ]);
        $newerBook = Book::factory()->create([
            'title' => '新しい本',
            'created_at' => now()->subDay(),
        ]);
        $olderBook = Book::factory()->create([
            'title' => '古い本',
            'created_at' => now()->subDays(2),
        ]);
        Review::factory()->count(2)->for($manyReviewsBook)->create(['rating' => 4]);
        Review::factory()->for($newerBook)->create(['rating' => 4]);
        Review::factory()->for($olderBook)->create(['rating' => 4]);

        $response = $this->get(route('ranking.index'));

        $response->assertSeeInOrder(['レビュー2件の本', '新しい本', '古い本']);
    }
}
