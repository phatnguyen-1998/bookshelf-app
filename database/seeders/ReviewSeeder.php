<?php

namespace Database\Seeders;

use App\Models\Book;
use App\Models\User;
use Illuminate\Database\Seeder;

class ReviewSeeder extends Seeder
{
    public function run(): void
    {
        $reviewsByIsbn = [
            // 吾輩は猫である
            '9784101010014' => [
                ['email' => 'suzuki@example.com', 'rating' => 4, 'comment' => '猫の視点から人間を皮肉る語り口が新鮮でした。長編ですが少しずつ読み進められます。'],
                ['email' => 'tanaka@example.com', 'rating' => 3, 'comment' => '文体に慣れるまで時間がかかりましたが、苦沙弥先生たちの会話は今読んでも笑えます。'],
                ['email' => 'takahashi@example.com', 'rating' => 4, 'comment' => '明治の知識人の暮らしぶりが伝わってきて、時代背景を知る意味でも面白い作品です。'],
            ],
            // 人を動かす
            '9784422100524' => [
                ['email' => 'yamada@example.com', 'rating' => 5, 'comment' => '「議論に勝つ唯一の方法は議論を避けること」という言葉が特に心に残りました。'],
                ['email' => 'suzuki@example.com', 'rating' => 4, 'comment' => '相手の名前を覚えるといった基本的なことの大切さを改めて実感しました。'],
                ['email' => 'sato@example.com', 'rating' => 5, 'comment' => '職場の人間関係に悩んでいた時に読み、相手を褒めることを意識するようになりました。'],
                ['email' => 'takahashi@example.com', 'rating' => 4, 'comment' => '古い本ですが、紹介されている原則は今でもそのまま通用すると感じます。'],
            ],
            // リーダブルコード
            '9784873115658' => [
                ['email' => 'tanaka@example.com', 'rating' => 5, 'comment' => '変数名の付け方を見直すきっかけになりました。新人エンジニアにまず勧めたい一冊です。'],
                ['email' => 'sato@example.com', 'rating' => 5, 'comment' => '「コードは他人が最短時間で理解できるように書く」という考え方がわかりやすいです。'],
                ['email' => 'takahashi@example.com', 'rating' => 5, 'comment' => 'コメントに書くべきこと・書くべきでないことの区別がはっきりして、レビューが楽になりました。'],
            ],
            // 7つの習慣
            '9784863940246' => [
                ['email' => 'yamada@example.com', 'rating' => 4, 'comment' => '「緊急ではないが重要なこと」に時間を使うという考え方で、仕事の進め方が変わりました。'],
                ['email' => 'suzuki@example.com', 'rating' => 5, 'comment' => '何度も読み返したくなる内容です。読むたびに新しい気づきがあります。'],
                ['email' => 'tanaka@example.com', 'rating' => 4, 'comment' => '分量は多いですが、各章の要点がまとまっていて実践しやすいと感じました。'],
            ],
            // 坊っちゃん
            '9784101010021' => [
                ['email' => 'sato@example.com', 'rating' => 4, 'comment' => '主人公のまっすぐな性格が気持ちよく、テンポよく最後まで読めました。'],
                ['email' => 'takahashi@example.com', 'rating' => 3, 'comment' => '学生時代以来の再読です。赤シャツや山嵐など脇役の描き方が印象的でした。'],
            ],
            // サピエンス全史
            '9784309226712' => [
                ['email' => 'yamada@example.com', 'rating' => 5, 'comment' => '人類が「虚構」を信じる力で協力できたという視点に驚かされました。'],
                ['email' => 'tanaka@example.com', 'rating' => 4, 'comment' => '歴史の教科書とはまったく違う切り口で、農業革命の評価が特に興味深かったです。'],
                ['email' => 'sato@example.com', 'rating' => 5, 'comment' => '上下巻ありますが一気に読みました。お金や宗教についての考え方が変わります。'],
            ],
            // Clean Code
            '9784048930598' => [
                ['email' => 'suzuki@example.com', 'rating' => 5, 'comment' => '関数は小さく一つのことだけを行う、という原則を徹底する大切さがよくわかりました。'],
                ['email' => 'tanaka@example.com', 'rating' => 5, 'comment' => 'リファクタリングの具体例が豊富で、自分のコードを見直すきっかけになりました。'],
                ['email' => 'takahashi@example.com', 'rating' => 4, 'comment' => 'Java のコード例が中心ですが、考え方は他の言語でも十分に活かせます。'],
            ],
            // 嫌われる勇気
            '9784478025819' => [
                ['email' => 'yamada@example.com', 'rating' => 4, 'comment' => '「課題の分離」という考え方を知って、他人の評価を気にしすぎなくなりました。'],
                ['email' => 'suzuki@example.com', 'rating' => 5, 'comment' => '対話形式なので心理学の本なのにとても読みやすかったです。'],
                ['email' => 'sato@example.com', 'rating' => 4, 'comment' => '青年の反論が読者の疑問を代弁していて、納得しながら読み進められました。'],
                ['email' => 'takahashi@example.com', 'rating' => 4, 'comment' => 'すべてに賛成はできませんが、人間関係を見直すヒントがたくさんありました。'],
            ],
            // 火花
            '9784163902302' => [
                ['email' => 'yamada@example.com', 'rating' => 3, 'comment' => '芸人の世界の厳しさがリアルに描かれていて、先輩の神谷の生き方が印象に残りました。'],
                ['email' => 'sato@example.com', 'rating' => 4, 'comment' => '笑いに対する真剣さが伝わってきて、ラストは胸が熱くなりました。'],
            ],
            // FACTFULNESS
            '9784822289607' => [
                ['email' => 'yamada@example.com', 'rating' => 4, 'comment' => '冒頭のクイズでほとんど間違えてしまい、自分の思い込みの強さを思い知りました。'],
                ['email' => 'suzuki@example.com', 'rating' => 4, 'comment' => 'ニュースを見るときに数字の背景を考えるようになりました。'],
                ['email' => 'takahashi@example.com', 'rating' => 5, 'comment' => 'データで世界を見ることの大切さを、具体的なエピソードでわかりやすく教えてくれます。'],
            ],
            // コンテナ物語
            '9784822251468' => [
                ['email' => 'tanaka@example.com', 'rating' => 5, 'comment' => 'ただの箱が世界経済を変えたという話がとても面白く、物流の見方が変わりました。'],
                ['email' => 'sato@example.com', 'rating' => 4, 'comment' => '港湾労働者や規制との戦いなど、標準化までの苦労が詳しく書かれています。'],
            ],
        ];

        foreach ($reviewsByIsbn as $isbn => $reviews) {
            $book = Book::where('isbn', $isbn)->first();

            foreach ($reviews as $review) {
                $user = User::where('email', $review['email'])->first();

                $book->reviews()->create([
                    'user_id' => $user->id,
                    'rating' => $review['rating'],
                    'comment' => $review['comment'],
                ]);
            }
        }
    }
}
