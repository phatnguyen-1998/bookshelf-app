<?php

namespace Database\Seeders;

use App\Models\Book;
use App\Models\User;
use Illuminate\Database\Seeder;

class ReviewLikeSeeder extends Seeder
{
    public function run(): void
    {
        // 書籍の ISBN とレビュー投稿者でレビューを特定する（いいねは投稿者以外）
        $reviewLikes = [
            ['isbn' => '9784101010014', 'reviewer' => 'suzuki@example.com', 'likers' => ['yamada@example.com', 'tanaka@example.com']],
            ['isbn' => '9784101010014', 'reviewer' => 'takahashi@example.com', 'likers' => ['sato@example.com']],
            ['isbn' => '9784422100524', 'reviewer' => 'yamada@example.com', 'likers' => ['suzuki@example.com', 'sato@example.com', 'takahashi@example.com']],
            ['isbn' => '9784422100524', 'reviewer' => 'sato@example.com', 'likers' => ['yamada@example.com', 'tanaka@example.com']],
            ['isbn' => '9784873115658', 'reviewer' => 'tanaka@example.com', 'likers' => ['yamada@example.com', 'suzuki@example.com', 'sato@example.com']],
            ['isbn' => '9784873115658', 'reviewer' => 'takahashi@example.com', 'likers' => ['tanaka@example.com']],
            ['isbn' => '9784863940246', 'reviewer' => 'suzuki@example.com', 'likers' => ['yamada@example.com', 'sato@example.com']],
            ['isbn' => '9784101010021', 'reviewer' => 'sato@example.com', 'likers' => ['takahashi@example.com']],
            ['isbn' => '9784309226712', 'reviewer' => 'yamada@example.com', 'likers' => ['tanaka@example.com', 'takahashi@example.com']],
            ['isbn' => '9784309226712', 'reviewer' => 'sato@example.com', 'likers' => ['suzuki@example.com']],
            ['isbn' => '9784048930598', 'reviewer' => 'suzuki@example.com', 'likers' => ['tanaka@example.com', 'sato@example.com', 'takahashi@example.com']],
            ['isbn' => '9784048930598', 'reviewer' => 'tanaka@example.com', 'likers' => ['yamada@example.com']],
            ['isbn' => '9784478025819', 'reviewer' => 'yamada@example.com', 'likers' => ['suzuki@example.com']],
            ['isbn' => '9784478025819', 'reviewer' => 'suzuki@example.com', 'likers' => ['yamada@example.com', 'sato@example.com', 'tanaka@example.com']],
            ['isbn' => '9784163902302', 'reviewer' => 'sato@example.com', 'likers' => ['yamada@example.com']],
            ['isbn' => '9784822289607', 'reviewer' => 'takahashi@example.com', 'likers' => ['yamada@example.com', 'suzuki@example.com']],
            ['isbn' => '9784822251468', 'reviewer' => 'tanaka@example.com', 'likers' => ['sato@example.com', 'takahashi@example.com']],
        ];

        foreach ($reviewLikes as $reviewLike) {
            $book = Book::where('isbn', $reviewLike['isbn'])->first();
            $reviewer = User::where('email', $reviewLike['reviewer'])->first();

            $review = $book->reviews()
                ->where('user_id', $reviewer->id)
                ->first();

            $likerIds = User::whereIn('email', $reviewLike['likers'])
                ->pluck('id');

            $review->likedByUsers()->syncWithoutDetaching($likerIds);
        }
    }
}
