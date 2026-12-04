<?php

// セッションを開始
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

// ログインしているか確認
if (
    !isset($_SESSION['user_id']) ||
    filter_var($_SESSION['user_id'], FILTER_VALIDATE_INT) === false ||
    (int) $_SESSION['user_id'] <= 0
) {
    header('Location: login.php');
    exit;
}

// DB接続用の共通ファイルを読み込む
require_once '../../meetory-functions.php';

// ログイン中のユーザーIDを取得
$user_id = (int) $_SESSION['user_id'];

// DB接続
$pdo = getPDO();

// notice_id の取得・検証
$notice_id = filter_input(INPUT_GET, 'notice_id', FILTER_VALIDATE_INT);
if (
    $notice_id === false ||
    $notice_id === null ||
    $notice_id <= 0
) {
    header('HTTP/1.1 404 Not Found');
    exit('お知らせが見つかりません。');
}

// 現在時刻（公開判定用）
$now = date('Y-m-d H:i:s');

// 公開中のお知らせを1件取得
$sql = '
    SELECT
        n.notice_id,
        n.title,
        n.content,
        n.published_at,
        n.created_at,
        n.updated_at
    FROM notices AS n
    WHERE n.notice_id = :notice_id
      AND n.is_published = 1
      AND (n.published_at IS NULL OR n.published_at <= :now)
      AND (n.expires_at IS NULL OR n.expires_at > :now)
    LIMIT 1';

$stmt = $pdo->prepare($sql);
$stmt->bindValue(':notice_id', $notice_id, PDO::PARAM_INT);
$stmt->bindValue(':now', $now, PDO::PARAM_STR);
$stmt->execute();
$notice = $stmt->fetch(PDO::FETCH_ASSOC);

// お知らせが見つからない場合は404
if (!$notice) {
    header('HTTP/1.1 404 Not Found');
    exit('お知らせが見つかりません。');
}

// エスケープ関数
$escape = static function ($value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
};

// 日時フォーマット
$format_datetime = static function (?string $datetime): string {
    if ($datetime === null || $datetime === '') {
        return '―';
    }
    return date('Y/m/d H:i', strtotime($datetime));
};

require '../../meetory-header.php';
?>

<link rel="stylesheet" href="../assets/css/notices.css?v=<?= filemtime(__DIR__ . '/../assets/css/notices.css') ?>">

<main class="main-container notices-page">
    <div class="notice-detail-container">
        <a href="notice-list.php" class="notice-detail-back-link">お知らせ一覧へ戻る</a>

        <h2 class="notice-detail-heading">お知らせ詳細</h2>

        <div class="notice-detail-card">
            <div class="notice-detail-header-row">
                <h1 class="notice-detail-title"><?= $escape($notice['title']) ?></h1>

                <div class="notice-detail-meta">
                    <time class="notice-detail-date">
                        公開日時：<?= $escape($format_datetime($notice['published_at'])) ?>
                    </time>
                </div>
            </div>

            <div class="notice-detail-divider"></div>

            <div class="notice-detail-content">
                <?= nl2br($escape($notice['content'])) ?>
            </div>
        </div>
    </div>
</main>

<?php require '../../meetory-footer.php'; ?>
