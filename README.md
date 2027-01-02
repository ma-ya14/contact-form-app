# COACHTECH お問い合わせフォーム（contact-form-app）

Laravel 10.x / Laravel Sail を用いて作成した、お問い合わせフォーム・管理画面・タグ管理・CSVエクスポート・公開APIを備えたWebアプリケーションです。

## 作成者
- 岸本 雅也

## 使用技術
- PHP 8.2
- Laravel 10.x
- MySQL 8.0
- Laravel Sail（Docker）
  ※仕様書の技術スタックに Nginx の記載あり／実装は Sail 標準構成（PHP内蔵サーバー）
- Vite / Tailwind CSS ^3.4.0 / Alpine.js
- Laravel Fortify（認証）
- phpMyAdmin
- PHPUnit（Feature / Unit テスト）
- Postman（API動作確認）
- Laravel Pint（コード整形）

### 基本要件
- **お問い合わせフォーム（入力・確認・送信・サンクス）**
  - `GET /`：入力画面（カテゴリ選択・タグ複数選択）
  - `POST /contacts/confirm`：バリデーションおよび確認画面表示
  - `POST /contacts`：お問い合わせ保存・タグ紐付け（`contact_tag`）、「修正」で入力保持のまま入力画面へ戻る
  - `GET /thanks`：サンクス画面表示
- **管理者認証（Laravel Fortify）**
  - `GET /register` / `POST /register`：管理者登録
  - `GET /login` / `POST /login`：ログイン（認証後 `/admin` へ遷移）
  - `POST /logout`：ログアウト
- **管理画面（要認証：`auth` ミドルウェア）**
  - `GET /admin`：お問い合わせ一覧（7件ごとページネーション）・検索・絞り込み（キーワード / 性別 / カテゴリ / 日付）・リセット
  - `GET /admin/contacts/{contact}`：お問い合わせ詳細表示（カテゴリ・タグ含む）
  - `DELETE /admin/contacts/{contact}`：お問い合わせ削除
- **タグ管理（要認証）**
  - `POST /admin/tags`：タグ追加（必須・50文字以内・ユニーク）
  - `GET /admin/tags/{tag}/edit`：タグ編集画面
  - `PUT /admin/tags/{tag}`：タグ更新
  - `DELETE /admin/tags/{tag}`：タグ削除

### 応用要件
- **CSVエクスポート**
  - `GET /contacts/export`：検索条件を引き継いで UTF-8（BOM付き）CSV をダウンロード

## APIエンドポイント一覧

認証不要の公開API（`/api/v1/contacts`）です。

| メソッド | パス | 概要 |
|---|---|---|
| `GET` | `/api/v1/contacts` | お問い合わせ一覧取得（検索・ページネーション対応） |
| `GET` | `/api/v1/contacts/{contact}` | お問い合わせ詳細取得（カテゴリ・タグ含む / 未存在時は404 JSON） |
| `POST` | `/api/v1/contacts` | お問い合わせ新規作成（201 / バリデーションエラー時は422） |
| `PUT` | `/api/v1/contacts/{contact}` | お問い合わせ更新（200 / 未存在時は404 / エラー時は422） |
| `DELETE` | `/api/v1/contacts/{contact}` | お問い合わせ削除（204 / 未存在時は404） |

## ER図

```mermaid
erDiagram
    users {
        bigint_unsigned id PK "NOT NULL"
        varchar_255 name "NOT NULL"
        varchar_255 email UK "NOT NULL"
        timestamp email_verified_at "NULL"
        varchar_255 password "NOT NULL"
        varchar_100 remember_token "NULL"
        timestamp created_at
        timestamp updated_at
    }

    categories {
        bigint_unsigned id PK "NOT NULL"
        varchar_255 content "NOT NULL"
        timestamp created_at
        timestamp updated_at
    }

    contacts {
        bigint_unsigned id PK "NOT NULL"
        bigint_unsigned category_id FK "NOT NULL / ON DELETE CASCADE"
        varchar_255 first_name "NOT NULL"
        varchar_255 last_name "NOT NULL"
        tinyint gender "NOT NULL (1:男性, 2:女性, 3:その他)"
        varchar_255 email "NOT NULL"
        varchar_11 tel "NOT NULL (10〜11桁, ハイフンなし)"
        varchar_255 address "NOT NULL"
        varchar_255 building "NULL"
        varchar_120 detail "NOT NULL"
        timestamp created_at
        timestamp updated_at
    }

    tags {
        bigint_unsigned id PK "NOT NULL"
        varchar_50 name UK "NOT NULL"
        timestamp created_at
        timestamp updated_at
    }

    contact_tag {
        bigint_unsigned id PK "NOT NULL"
        bigint_unsigned contact_id FK "NOT NULL / ON DELETE CASCADE"
        bigint_unsigned tag_id FK "NOT NULL / ON DELETE CASCADE"
        timestamp created_at
        timestamp updated_at
    }

    categories ||--o{ contacts : "1対多"
    contacts ||--o{ contact_tag : "多対多（中間テーブル）"
    tags ||--o{ contact_tag : "多対多（中間テーブル）"
```

> ※ `contact_tag` テーブルには複合ユニーク制約 `UNIQUE(contact_id, tag_id)` を設定しています。

## 環境構築手順（Laravel Sail）

1. リポジトリをクローンしてディレクトリへ移動
   ```bash
   git clone git@github.com:ma-ya14/contact-form-app.git
   cd contact-form-app
   ```

2. Composer パッケージをインストール（`vendor/` 作成）
   ```bash
   docker run --rm \
       -u "$(id -u):$(id -g)" \
       -v "$(pwd):/var/www/html" \
       -w /var/www/html \
       laravelsail/php82-composer:latest \
       composer install --ignore-platform-reqs
   ```

3. 環境変数ファイルを作成し、Sail 用の DB 設定に変更
   ```bash
   cp .env.example .env
   sed -i 's/DB_HOST=127.0.0.1/DB_HOST=mysql/' .env
   sed -i 's/DB_USERNAME=root/DB_USERNAME=sail/' .env
   sed -i 's/DB_PASSWORD=/DB_PASSWORD=password/' .env
   ```

4. Docker コンテナを起動
   ```bash
   ./vendor/bin/sail up -d
   ```

   > ※ 初回起動時は MySQL の初期化に数十秒かかる場合があります。`./vendor/bin/sail ps` で `mysql` が `(healthy)` になってから次の手順を実行してください。

5. アプリケーションキー生成・マイグレーション・シーディングを実行
   ```bash
   ./vendor/bin/sail artisan key:generate
   ./vendor/bin/sail artisan migrate --seed
   ```

6. フロントエンド（Vite）のビルド
   ```bash
   ./vendor/bin/sail npm install
   ./vendor/bin/sail npm run build
   ```

   > ※ 開発時にホットリロードを使う場合は `./vendor/bin/sail npm run dev` を実行してください。

7. ブラウザでアクセス
   - お問い合わせフォーム：`http://localhost/`
   - 管理者ログイン：`http://localhost/login`
   - 管理画面：`http://localhost/admin`
   - phpMyAdmin：`http://localhost:8080`

## テスト・動作確認アカウント情報

シーダー（`./vendor/bin/sail artisan migrate --seed`）を実行すると、以下の管理者アカウントが自動で作成されます。

- メールアドレス：`test@example.com`
- パスワード：`password`

## テスト実行方法

```bash
./vendor/bin/sail artisan test
```

- 実行結果：34 passed（117 assertions）

## コード整形（Laravel Pint）

```bash
./vendor/bin/sail bin pint
./vendor/bin/sail bin pint --test
```