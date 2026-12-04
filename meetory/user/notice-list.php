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

// 検索・ページネーションパラメータ
$page_value = $_GET['page'] ?? '1';
$page = is_string($page_value) ? filter_var($page_value, FILTER_VALIDATE_INT) : false;
$page = $page !== false && $page !== null && $page > 0 ? $page : 1;
$per_page = 20;
$offset = ($page - 1) * $per_page;

// 現在時刻（公開判定用）
$now = date('Y-m-d H:i:s');

// お知らせ一覧を取得（公開中のみ）
$base_sql = '
FROM notices AS n
WHERE n.is_published = 1
  AND (n.published_at IS NULL OR n.published_at <= :now)
  AND (n.expires_at IS NULL OR n.expires_at > :now)
';

$params = [':now' => $now];

// 総件数取得
$count_sql = 'SELECT COUNT(*) ' . $base_sql;
$count_stmt = $pdo->prepare($count_sql);
$count_stmt->bindValue(':now', $now, PDO::PARAM_STR);
$count_stmt->execute();
$total_count = (int) $count_stmt->fetchColumn();

$total_pages = max(1, (int) ceil($total_count / $per_page));
$page = min($page, $total_pages);

// お知らせデータ取得
$data_sql = '
    SELECT
        n.notice_id,
        n.title,
        n.content,
        n.published_at,
        n.created_at
    ' . $base_sql . '
    ORDER BY n.created_at DESC, n.notice_id DESC
    LIMIT :limit OFFSET :offset';

$data_stmt = $pdo->prepare($data_sql);
$data_stmt->bindValue(':now', $now, PDO::PARAM_STR);
$data_stmt->bindValue(':limit', $per_page, PDO::PARAM_INT);
$data_stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$data_stmt->execute();
$notices = $data_stmt->fetchAll(PDO::FETCH_ASSOC);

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

// 本文抜粋
$excerpt_content = static function (?string $content, int $length = 120): string {
    if ($content === null || $content === '') {
        return '（本文なし）';
    }
    $text = strip_tags((string) $content);
    if (mb_strlen($text, 'UTF-8') > $length) {
        return mb_substr($text, 0, $length, 'UTF-8') . '…';
    }
    return $text;
};

// ページネーションリンク生成
$page_link = static function (int $target_page, array $params = []): string {
    $query = http_build_query(array_merge(['page' => $target_page], $params));
    return '?' . $query;
};

require '../../meetory-header.php';
?>

<link rel="stylesheet" href="../assets/css/notices.css?v=<?= filemtime(__DIR__ . '/../assets/css/notices.css') ?>">

<main class="main-container notices-page">
    <div class="notice-list-container">
        <h1 class="notice-list-title">お知らせ一覧</h1>

        <?php if (!empty($notices)): ?>
            <p class="notice-list-count"><?= number_format($total_count) ?>件のお知らせがあります。</p>

            <div class="notice-list-wrap">
                <?php foreach ($notices as $notice): ?>
                    <?php
                    $noticeId = (int) $notice['notice_id'];
                    $title = $escape($notice['title'] ?? '(タイトルなし)');
                    $publishedAt = $format_datetime($notice['published_at'] ?? null);
                    $excerpt = $escape($excerpt_content($notice['content'] ?? null));
                    $detailLink = 'notice-detail.php?notice_id=' . $noticeId;
                    ?>
                    <a href="<?= htmlspecialchars($detailLink, ENT_QUOTES, 'UTF-8') ?>" class="notice-list-item">
                        <div class="notice-list-item-header">
                            <h2 class="notice-list-item-title"><?= $title ?></h2>
                            <time class="notice-list-item-date"><?= $publishedAt ?></time>
                        </div>
                        <p class="notice-list-item-excerpt"><?= $excerpt ?></p>
                    </a>
                <?php endforeach; ?>
            </div>

            <?php if ($total_pages > 1): ?>
                <nav class="notice-list-pagination" aria-label="ページ送り">
                    <?php if ($page > 1): ?>
                        <a href="<?= $page_link($page - 1) ?>" class="notice-pagination-link notice-pagination-prev">前へ</a>
                    <?php endif; ?>
                    <span class="notice-pagination-current"><?= (int) $page ?> / <?= (int) $total_pages ?></span>
                    <?php if ($page < $total_pages): ?>
                        <a href="<?= $page_link($page + 1) ?>" class="notice-pagination-link notice-pagination-next">次へ</a>
                    <?php endif; ?>
                </nav>
            <?php endif; ?>

        <?php else: ?>
            <div class="notice-list-empty">
                <p>現在、公開中のお知らせはありません。</p>
            </div>
        <?php endif; ?>

        <p class="notice-list-back"><a href="/Meetory/meetory/index.php">ホームへ戻る</a></p>
    </div>
</main>

<?php require '../../meetory-footer.php'; ?>
