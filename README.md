# 問い合わせ自動分類デモ（PHP × Claude API）

既存のPHPのお問い合わせフォームに生成AIを組み込む例です。届いた問い合わせをAIが読み、次の4つを返します。

- カテゴリ（見積もり依頼、不具合・クレーム、使い方の質問、採用・営業、その他）
- 緊急度（high / normal / low）
- 1〜2文の要約
- 返信メールの下書き

結果はSQLiteに保存され、一覧で確認できます。

![動作画面](screenshot.png)

## 動かし方

```bash
composer install
ant auth login        # または export ANTHROPIC_API_KEY=...
php -S localhost:8000 -t public
```

ブラウザで http://localhost:8000 を開きます。

モデルは既定で `claude-opus-5-5` です。環境変数 `CLAUDE_MODEL` で変更できます（例：費用を抑えたい案件では `claude-haiku-5-5`）。

## 工夫した点（応募時のアピール材料）

- **構造化出力：** JSONスキーマで出力の形を固定しているので、AIの返答を壊れずにDBへ保存できる
- **カテゴリの制約：** カテゴリと緊急度を `enum` で縛り、想定外の値が入らない
- **安全な返信文：** 事実が分からない点は約束しないよう指示している
- **既存システムへの組み込みやすさ：** 分類処理は `src/InquiryClassifier.php` の1クラスに閉じており、Laravelや素のPHPにそのまま移せる

## 案件ごとに変えるところ

- `InquiryClassifier::CATEGORIES`（業種ごとのカテゴリ）
- `SYSTEM_PROMPT`（会社の口調や返信ルール）
- 保存先（SQLite → 既存のMySQLなど）
