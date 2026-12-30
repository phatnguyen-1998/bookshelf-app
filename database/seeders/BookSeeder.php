<?php

namespace Database\Seeders;

use App\Models\Genre;
use App\Models\User;
use Illuminate\Database\Seeder;

class BookSeeder extends Seeder
{
    public function run(): void
    {
        $user = User::first();

        $books = [
            [
                'title' => '吾輩は猫である',
                'author' => '夏目漱石',
                'isbn' => '9784101010014',
                'published_date' => '1905-01-01',
                'description' => '中学教師の家に飼われる名前のない猫の目を通して、明治の知識人たちをユーモラスに描いた夏目漱石のデビュー作。',
                'genres' => ['小説'],
            ],
            [
                'title' => '人を動かす',
                'author' => 'D・カーネギー',
                'isbn' => '9784422100524',
                'published_date' => '1936-10-01',
                'description' => '人に好かれ、人を動かすための原則を豊富な実例とともに説いた、人間関係の古典的名著。',
                'genres' => ['ビジネス', '自己啓発'],
            ],
            [
                'title' => 'リーダブルコード',
                'author' => 'Dustin Boswell',
                'isbn' => '9784873115658',
                'published_date' => '2012-06-23',
                'description' => '名前の付け方やコメントの書き方など、他人が読みやすいコードを書くための実践的なテクニックをまとめた一冊。',
                'genres' => ['技術書'],
            ],
            [
                'title' => '7つの習慣',
                'author' => 'スティーブン・R・コヴィー',
                'isbn' => '9784863940246',
                'published_date' => '2013-08-30',
                'description' => '主体性や優先順位など、人生と仕事で成果を出すための7つの原則を体系的に解説した自己啓発書。',
                'genres' => ['ビジネス', '自己啓発'],
            ],
            [
                'title' => '坊っちゃん',
                'author' => '夏目漱石',
                'isbn' => '9784101010021',
                'published_date' => '1906-04-01',
                'description' => '無鉄砲な江戸っ子の青年が四国の中学校に赴任し、曲がったことを許さない性格で騒動を巻き起こす痛快な物語。',
                'genres' => ['小説'],
            ],
            [
                'title' => 'サピエンス全史',
                'author' => 'ユヴァル・ノア・ハラリ',
                'isbn' => '9784309226712',
                'published_date' => '2016-09-08',
                'description' => '認知革命・農業革命・科学革命を軸に、ホモ・サピエンスがどのように世界を支配するに至ったかを描く。',
                'genres' => ['歴史', '科学'],
            ],
            [
                'title' => 'Clean Code',
                'author' => 'Robert C. Martin',
                'isbn' => '9784048930598',
                'published_date' => '2017-12-18',
                'description' => '保守しやすいコードを書くための原則と実践を、具体的なコード例とリファクタリングを通して学べる定番書。',
                'genres' => ['技術書'],
            ],
            [
                'title' => '嫌われる勇気',
                'author' => '岸見一郎・古賀史健',
                'isbn' => '9784478025819',
                'published_date' => '2013-12-13',
                'description' => 'アドラー心理学の考え方を、哲人と青年の対話形式でわかりやすく解説したベストセラー。',
                'genres' => ['自己啓発'],
            ],
            [
                'title' => '火花',
                'author' => '又吉直樹',
                'isbn' => '9784163902302',
                'published_date' => '2015-03-11',
                'description' => '売れない若手芸人と、彼が師と仰ぐ先輩芸人との交流を通して、笑いと生き方を描いた芥川賞受賞作。',
                'genres' => ['小説'],
            ],
            [
                'title' => 'FACTFULNESS',
                'author' => 'ハンス・ロスリング',
                'isbn' => '9784822289607',
                'published_date' => '2019-01-11',
                'description' => '人が陥りがちな10の思い込みを取り上げ、データに基づいて世界を正しく見る習慣を身につけるための一冊。',
                'genres' => ['ビジネス', '科学'],
            ],
            [
                'title' => 'コンテナ物語',
                'author' => 'マルク・レビンソン',
                'isbn' => '9784822251468',
                'published_date' => '2007-01-18',
                'description' => '一つの鉄の箱が世界の物流と経済をどのように変えたのかを、豊富な資料をもとにたどるノンフィクション。',
                'genres' => ['ビジネス', '歴史'],
            ],
        ];

        foreach ($books as $index => $bookData) {
            $imageNumber = $index + 1;

            $book = $user->books()->firstOrCreate(
                ['isbn' => $bookData['isbn']],
                [
                    'title' => $bookData['title'],
                    'author' => $bookData['author'],
                    'published_date' => $bookData['published_date'],
                    'description' => $bookData['description'],
                    'image_url' => 'https://placehold.co/200x300/e2e8f0/475569?text='.$imageNumber,
                ]
            );

            $genreIds = Genre::whereIn('name', $bookData['genres'])
                ->pluck('id');

            $book->genres()->sync($genreIds);
        }
    }
}
