<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use Anthropic\Client;
use Demo\InquiryClassifier;

// 結果はSQLiteに保存して一覧表示する（デモなのでファイル1つで完結）
$db = new PDO('sqlite:' . __DIR__ . '/../data.sqlite');
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$db->exec('CREATE TABLE IF NOT EXISTS inquiries (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    created_at TEXT NOT NULL,
    body TEXT NOT NULL,
    category TEXT, urgency TEXT, summary TEXT, reply_draft TEXT
)');

$error = null;
$result = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $body = trim((string)($_POST['body'] ?? ''));
    if ($body === '' || mb_strlen($body) > 5000) {
        $error = '問い合わせ内容は1〜5000文字で入力してください。';
    } else {
        try {
            $classifier = new InquiryClassifier(new Client(), getenv('CLAUDE_MODEL') ?: 'claude-opus-5-5');
            $result = $classifier->classify($body);
            $stmt = $db->prepare('INSERT INTO inquiries (created_at, body, category, urgency, summary, reply_draft)
                VALUES (datetime("now", "localtime"), ?, ?, ?, ?, ?)');
            $stmt->execute([$body, $result['category'], $result['urgency'], $result['summary'], $result['reply_draft']]);
        } catch (Throwable $e) {
            $error = '処理に失敗しました：' . $e->getMessage();
        }
    }
}

$rows = $db->query('SELECT * FROM inquiries ORDER BY id DESC LIMIT 20')->fetchAll(PDO::FETCH_ASSOC);
$h = static fn (?string $s): string => htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="ja">
<head>
<meta charset="UTF-8">
<title>問い合わせ自動分類デモ</title>
<style>
body { font-family: sans-serif; max-width: 860px; margin: 2rem auto; padding: 0 1rem; color: #222; }
textarea { width: 100%; height: 140px; }
.card { border: 1px solid #ddd; border-radius: 6px; padding: 1rem; margin: 1rem 0; }
.high { color: #b00020; font-weight: bold; }
.error { color: #b00020; }
pre { white-space: pre-wrap; background: #f7f7f7; padding: .75rem; }
table { border-collapse: collapse; width: 100%; }
td, th { border-bottom: 1px solid #eee; padding: .4rem; text-align: left; vertical-align: top; }
</style>
</head>
<body>
<h1>問い合わせ自動分類デモ</h1>
<p>問い合わせを送ると、AIがカテゴリと緊急度を判定し、返信の下書きを作ります。</p>

<form method="post">
  <textarea name="body" placeholder="例：先週納品いただいたシステムでログインできなくなりました。明日の朝までに直したいです。"><?= $h($_POST['body'] ?? '') ?></textarea>
  <button type="submit">送信して分類する</button>
</form>

<?php if ($error): ?><p class="error"><?= $h($error) ?></p><?php endif; ?>

<?php if ($result): ?>
<div class="card">
  <p>カテゴリ：<strong><?= $h($result['category']) ?></strong>
     緊急度：<span class="<?= $h($result['urgency']) ?>"><?= $h($result['urgency']) ?></span></p>
  <p>要約：<?= $h($result['summary']) ?></p>
  <p>返信の下書き：</p>
  <pre><?= $h($result['reply_draft']) ?></pre>
</div>
<?php endif; ?>

<h2>最近の問い合わせ</h2>
<table>
  <tr><th>日時</th><th>カテゴリ</th><th>緊急度</th><th>要約</th></tr>
  <?php foreach ($rows as $r): ?>
  <tr>
    <td><?= $h($r['created_at']) ?></td>
    <td><?= $h($r['category']) ?></td>
    <td class="<?= $h($r['urgency']) ?>"><?= $h($r['urgency']) ?></td>
    <td><?= $h($r['summary']) ?></td>
  </tr>
  <?php endforeach; ?>
</table>
</body>
</html>
