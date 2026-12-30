<?php

namespace Database\Seeders;

use App\Models\Book;
use App\Models\User;
use Illuminate\Database\Seeder;

class FavoriteSeeder extends Seeder
{
    public function run(): void
    {
        $favoriteIsbnsByEmail = [
            'yamada@example.com' => [
                '9784873115658', // リーダブルコード
                '9784309226712', // サピエンス全史
                '9784048930598', // Clean Code
                '9784822289607', // FACTFULNESS
            ],
            'suzuki@example.com' => [
                '9784422100524', // 人を動かす
                '9784863940246', // 7つの習慣
                '9784478025819', // 嫌われる勇気
            ],
            'tanaka@example.com' => [
                '9784101010014', // 吾輩は猫である
                '9784873115658', // リーダブルコード
                '9784309226712', // サピエンス全史
                '9784048930598', // Clean Code
                '9784822251468', // コンテナ物語
            ],
            'sato@example.com' => [
                '9784422100524', // 人を動かす
                '9784478025819', // 嫌われる勇気
                '9784163902302', // 火花
            ],
            'takahashi@example.com' => [
                '9784873115658', // リーダブルコード
                '9784863940246', // 7つの習慣
                '9784822289607', // FACTFULNESS
                '9784822251468', // コンテナ物語
            ],
        ];

        foreach ($favoriteIsbnsByEmail as $email => $isbns) {
            $user = User::where('email', $email)->first();

            $bookIds = Book::whereIn('isbn', $isbns)
                ->pluck('id');

            $user->favoriteBooks()->syncWithoutDetaching($bookIds);
        }
    }
}
