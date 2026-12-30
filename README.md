# BookShelf 書籍レビューアプリ

## 概要

書籍を登録し、レビューや評価を共有できるWebアプリケーションです。
読んだ本の感想を共有し、次に読む本を見つけやすくすることを目的としています。

ブラウザ向けの画面（Blade + セッション認証）と、外部アプリケーション向けの公開API（JSON）を実装しています。

### 実装した機能

| 機能       | 内容                                                                   | ログイン |
| ---------- | ---------------------------------------------------------------------- | -------- |
| 認証       | 会員登録・ログイン・ログアウト                                         | -        |
| 書籍       | 一覧・詳細                                                             | 不要     |
| 書籍       | 登録・編集・削除（編集・削除は登録者のみ）                             | 必要     |
| レビュー   | 投稿・編集・削除（編集・削除は投稿者のみ）                             | 必要     |
| いいね     | レビューへのいいね・解除                                               | 必要     |
| お気に入り | 書籍のお気に入り登録・解除、一覧                                       | 必要     |
| ジャンル   | 一覧・詳細・登録・編集・削除（書籍が登録されているジャンルは削除不可） | 必要     |
| ランキング | レビュー平均評価の上位10冊                                             | 不要     |
| 公開API    | 書籍の一覧・詳細・登録・更新・削除                                     | 不要     |

## 開発環境URL

| 用途             | URL                           |
| ---------------- | ----------------------------- |
| アプリケーション | http://localhost              |
| 公開API          | http://localhost/api/v1/books |
| phpMyAdmin       | http://localhost:8080         |

## 使用技術

| 分類           | 技術                                                             |
| -------------- | ---------------------------------------------------------------- |
| 言語           | PHP 8.5                                                          |
| フレームワーク | Laravel 10.x                                                     |
| 認証           | Laravel Fortify 1.36                                             |
| データベース   | MySQL 8.4                                                        |
| フロントエンド | Blade, Tailwind CSS 3.4, @tailwindcss/forms, Alpine.js 3, Vite 5 |
| 開発環境       | Docker, Docker Compose, Laravel Sail, phpMyAdmin                 |
| テスト・整形   | PHPUnit 10, Laravel Pint                                         |

## 環境構築手順

### 前提条件

- Docker Desktop（または Docker Engine と Docker Compose）と Git が使えること
- Windows の場合は、WSL2 のターミナルで実行すること
- ポート 80、3306、5173、8080 が空いていること

PHP、Composer、Node.js を手元にインストールする必要はありません。

### 1. リポジトリのクローン

```bash
git clone https://github.com/phatnguyen-1998/bookshelf-app.git
cd bookshelf-app
```

### 2. PHPパッケージのインストール

```bash
docker run --rm \
    -u "$(id -u):$(id -g)" \
    -v "$(pwd):/var/www/html" \
    -w /var/www/html \
    -e COMPOSER_CACHE_DIR=/tmp/composer_cache \
    laravelsail/php82-composer:latest \
    composer install
```

このコマンドは Sail を起動するための初回インストール用です。アプリケーションは PHP 8.5 のコンテナで動作します。

### 3. 環境変数ファイルの作成

```bash
cp .env.example .env
```

データベースの接続情報は Sail 用の値が設定済みのため、変更は不要です。

### 4. コンテナの起動

```bash
alias sail='[ -f sail ] && bash sail || bash vendor/bin/sail'
sail up -d
```

初回はイメージのビルドに数分かかります。
`alias` は現在のターミナルでのみ有効です。別のターミナルを開いた場合は、もう一度実行してください。

### 5. アプリケーションキーの生成

```bash
sail artisan key:generate
```

### 6. テーブルの作成と初期データの投入

初回起動時は MySQL の準備に30秒ほどかかります。`sail ps` で mysql が `healthy` になったことを確認してから実行してください。

```bash
sail artisan migrate --seed
```

初期データを入れ直す場合は、次のコマンドを実行します（既存のデータはすべて削除されます）。

```bash
sail artisan migrate:fresh --seed
```

### 7. フロントエンドのセットアップ

```bash
sail npm install
sail npm run dev
```

`sail npm run dev` は、画面を確認している間は起動したままにしてください。
常時起動しない場合は、代わりに `sail npm run build` を一度実行してください。

### 8. 動作確認

http://localhost を開き、書籍一覧が表示されれば完了です。
次の初期ユーザーでログインできます。パスワードはすべて `password` です。

| 名前     | メールアドレス        |
| -------- | --------------------- |
| 山田太郎 | yamada@example.com    |
| 鈴木花子 | suzuki@example.com    |
| 田中一郎 | tanaka@example.com    |
| 佐藤美咲 | sato@example.com      |
| 高橋健太 | takahashi@example.com |

### うまく動かない場合

- **ポートが使用中の場合**：`.env` に `APP_PORT`、`FORWARD_DB_PORT`、`VITE_PORT`、`FORWARD_PHPMYADMIN_PORT` のうち必要なものを追加し、空いているポート番号を指定してから `sail up -d` を実行してください。
- **Apple Silicon の Mac で `no matching manifest for linux/arm64/v8` と表示される場合**：`compose.yaml` の `mysql` サービスに `platform: 'linux/amd64'` を追加してください。

## テストとコード整形

```bash
# テストの実行
sail artisan test

# カバレッジの確認
sail artisan test --coverage

# コード整形の確認
sail bin pint --test
```

テストには専用のデータベース `testing` を使用するため、開発用のデータには影響しません。

## ER図

![BookShelf ER図](images/er-diagram.png)

- 次の組み合わせには複合ユニーク制約があります：`book_genre`（book_id, genre_id）、`favorites`（user_id, book_id）、`review_likes`（user_id, review_id）
- 書籍を削除すると、レビュー・いいね・お気に入り・ジャンルの紐付けも削除されます。

## APIエンドポイント一覧

認証は不要です。リクエストには `Accept: application/json` ヘッダーを付けてください。

| メソッド | パス                 | 概要                                           | 成功時 | エラー    |
| -------- | -------------------- | ---------------------------------------------- | ------ | --------- |
| GET      | /api/v1/books        | 書籍一覧を取得する                             | 200    | 422       |
| GET      | /api/v1/books/{book} | 書籍詳細を取得する（ジャンル・レビューを含む） | 200    | 404       |
| POST     | /api/v1/books        | 書籍を登録する                                 | 201    | 422       |
| PUT      | /api/v1/books/{book} | 書籍を更新する                                 | 200    | 404 / 422 |
| DELETE   | /api/v1/books/{book} | 書籍を削除する（レスポンスボディなし）         | 204    | 404       |

### 書籍一覧のクエリパラメータ

| パラメータ | 内容                                        |
| ---------- | ------------------------------------------- |
| keyword    | タイトル・著者の部分一致（255文字以内）     |
| genre_id   | ジャンルID                                  |
| page       | ページ番号（デフォルト1）                   |
| per_page   | 1ページあたりの件数（1〜100、デフォルト20） |

### 登録・更新のリクエスト項目

| 項目           | 必須 | 内容                        |
| -------------- | ---- | --------------------------- |
| user_id        | ○    | 登録者ID                    |
| title          | ○    | タイトル（255文字以内）     |
| author         | ○    | 著者名（255文字以内）       |
| isbn           | ○    | 13桁の数字（重複不可）      |
| published_date | ○    | 出版日                      |
| genres         | ○    | ジャンルIDの配列（1つ以上） |
| description    | -    | 説明                        |
| image_url      | -    | 画像URL（255文字以内）      |

### リクエスト例

```bash
# 一覧（1ページ5件）
curl -H "Accept: application/json" "http://localhost/api/v1/books?genre_id=1&per_page=5"

# 登録
curl -X POST "http://localhost/api/v1/books" \
    -H "Accept: application/json" \
    -H "Content-Type: application/json" \
    -d '{"user_id":1,"title":"テスト書籍","author":"テスト著者","isbn":"9784000000001","published_date":"2024-01-15","genres":[1]}'
```

## 補足

- Laravel Fortify は、1.37 以降が Laravel 11 以上を必要とするため、1.36 系に固定しています。1.36 系に対するセキュリティアドバイザリ2件は、`composer.json` の `audit.ignore` に登録しています。
- テストでは `withoutVite()` を使用しているため、フロントエンドをビルドしていなくても実行できます。

## 作成者

グエン　バット　ファット
