<?php

// 管理者認証を共通化
require_once __DIR__ . '/includes/admin-auth.php';

$pdo = getPDO();

// 検索・絞り込みパラメータ
$keyword = $_GET['keyword'] ?? '';
$published_filter = $_GET['published'] ?? '';

$keyword = is_string($keyword) ? trim($keyword) : '';
$published_filter = is_string($published_filter) ? $published_filter : '';

// 公開状態フィルタのバリデーション
$valid_published_filters = ['all', 'published', 'unpublished'];
if ($published_filter !== '' && !in_array($published_filter, $valid_published_filters, true)) {
    $published_filter = '';
}

// ページ番号
$page_value = $_GET['page'] ?? '1';
$page = is_string($page_value) ? filter_var($page_value, FILTER_VALIDATE_INT) : false;
$page = $page !== false && $page !== null && $page > 0 ? $page : 1;
$per_page = 20;
$offset = ($page - 1) * $per_page;

// 基本SQL（お知らせ1件につき1行、作成者名をJOIN）
$base_sql = '
FROM notices AS n
INNER JOIN users AS creator
    ON n.created_by = creator.user_id
WHERE 1 = 1';

$conditions = [];
$params = [];

// キーワード検索（タイトル・本文）
if ($keyword !== '') {
    $like = '%' . $keyword . '%';
    $search_conditions = [
        'n.title LIKE :keyword_title',
        'n.content LIKE :keyword_content',
    ];
    $params[':keyword_title'] = $like;
    $params[':keyword_content'] = $like;
    if (ctype_digit($keyword)) {
        $search_conditions[] = 'n.notice_id = :keyword_id';
        $params[':keyword_id'] = (int) $keyword;
    }
    $conditions[] = '(' . implode(' OR ', $search_conditions) . ')';
}

// 公開状態による絞り込み
$now = date('Y-m-d H:i:s');
if ($published_filter === 'published') {
    $conditions[] = '(n.is_published = 1 AND (n.published_at IS NULL OR n.published_at <= :now) AND (n.expires_at IS NULL OR n.expires_at > :now))';
    $params[':now'] = $now;
} elseif ($published_filter === 'unpublished') {
    $conditions[] = '((n.is_published = 0) OR (n.published_at IS NOT NULL AND n.published_at > :now) OR (n.expires_at IS NOT NULL AND n.expires_at <= :now))';
    $params[':now'] = $now;
}

$where_sql = '';
if (count($conditions) > 0) {
    $where_sql = ' AND ' . implode(' AND ', $conditions);
}

// 総件数取得
$count_sql = 'SELECT COUNT(*) ' . $base_sql . $where_sql;
$count_stmt = $pdo->prepare($count_sql);
foreach ($params as $name => $value) {
    $count_stmt->bindValue($name, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
}
$count_stmt->execute();
$total_count = (int) $count_stmt->fetchColumn();

$total_pages = max(1, (int) ceil($total_count / $per_page));
$page = min($page, $total_pages);

// お知らせ一覧取得
$data_sql = '
    SELECT
        n.notice_id,
        n.title,
        n.content,
        n.is_published,
        n.published_at,
        n.expires_at,
        n.created_at,
        n.updated_at,
        creator.user_name AS creator_name
    ' . $base_sql . $where_sql . '
    ORDER BY n.created_at DESC, n.notice_id DESC
    LIMIT :limit OFFSET :offset';

$data_stmt = $pdo->prepare($data_sql);
foreach ($params as $name => $value) {
    $data_stmt->bindValue($name, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
}
$data_stmt->bindValue(':limit', $per_page, PDO::PARAM_INT);
$data_stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$data_stmt->execute();
$notices = $data_stmt->fetchAll(PDO::FETCH_ASSOC);

// 公開状態ラベルを取得
function getPublishedStatusLabel($notice, $now): string {
    $isPublished = (int) $notice['is_published'] === 1;
    $publishedAt = $notice['published_at'];
    $expiresAt = $notice['expires_at'];

    if ($isPublished && ($publishedAt === null || $publishedAt <= $now) && ($expiresAt === null || $expiresAt > $now)) {
        return '公開中';
    }
    if ($isPublished && $publishedAt !== null && $publishedAt > $now) {
        return '公開予約';
    }
    if ($expiresAt !== null && $expiresAt <= $now) {
        return '掲載終了';
    }
    return '非公開（下書き）';
}

function getPublishedStatusClass($status): string {
    switch ($status) {
        case '公開中': return 'admin-notice-status-published';
        case '公開予約': return 'admin-notice-status-scheduled';
        case '掲載終了': return 'admin-notice-status-expired';
        case '非公開（下書き）': return 'admin-notice-status-draft';
        default: return 'admin-notice-status-unknown';
    }
}

// CSRFトークンを作成（共通パターンに合わせる）
if (
    !isset($_SESSION['csrf_token']) ||
    !is_string($_SESSION['csrf_token']) ||
    $_SESSION['csrf_token'] === ''
) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrf_token = $_SESSION['csrf_token'];

$escape = static function ($value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
};

// フラッシュメッセージ
$flash_message = '';
$flash_type = '';

if (isset($_SESSION['notice_flash_message'])) {
    $flash_message = $_SESSION['notice_flash_message'];
    $flash_type = $_SESSION['notice_flash_type'] ?? 'info';
    unset($_SESSION['notice_flash_message'], $_SESSION['notice_flash_type']);
}

$page_suffix = '';
$filter_params = [];
if ($keyword !== '') {
    $filter_params['keyword'] = $keyword;
}
if ($published_filter !== '') {
    $filter_params['published'] = $published_filter;
}
$filter_query = http_build_query(array_filter($filter_params));
$base_query = $filter_query !== '' ? '?' . $filter_query : '';

// Ajax レスポンス：検索結果フラグメントのみ出力
if (($_GET['ajax'] ?? '') === '1') {
    header('Content-Type: text/html; charset=utf-8');
    ?>
    <div id="notice-results">
    <?php if (!empty($notices)): ?>
        <p class="admin-notice-count"><?= number_format($total_count) ?>件</p>
        <div class="admin-notice-table-wrap">
            <table class="admin-notice-table">
                <thead>
                    <tr>
                        <th>お知らせID</th>
                        <th>タイトル</th>
                        <th>公開状態</th>
                        <th>公開開始日時</th>
                        <th>掲載終了日時</th>
                        <th>作成者</th>
                        <th>作成日時</th>
                        <th>更新日時</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($notices as $notice): ?>
                        <?php
                        $noticeId = (int) $notice['notice_id'];
                        $statusLabel = getPublishedStatusLabel($notice, $now);
                        $statusClass = getPublishedStatusClass($statusLabel);
                        $title = $notice['title'] !== null && $notice['title'] !== ''
                            ? $escape(mb_substr($notice['title'], 0, 60)) . (mb_strlen($notice['title']) > 60 ? '…' : '')
                            : '(タイトルなし)';
                        $publishedAt = $notice['published_at'] !== null
                            ? $escape(date('Y/m/d H:i', strtotime($notice['published_at'])))
                            : '―';
                        $expiresAt = $notice['expires_at'] !== null
                            ? $escape(date('Y/m/d H:i', strtotime($notice['expires_at'])))
                            : '―';
                        $createdAt = $escape(date('Y/m/d H:i', strtotime($notice['created_at'])));
                        $updatedAt = $escape(date('Y/m/d H:i', strtotime($notice['updated_at'])));
                        $detailLink = 'notice-edit.php?notice_id=' . $noticeId;
                        ?>
                        <tr class="admin-row-clickable" tabindex="0" data-href="<?= htmlspecialchars($detailLink, ENT_QUOTES, 'UTF-8') ?>">
                            <td><?= $noticeId ?></td>
                            <td><?= $title ?></td>
                            <td><span class="admin-notice-status-badge <?= $escape($statusClass) ?>"><?= $escape($statusLabel) ?></span></td>
                            <td><?= $publishedAt ?></td>
                            <td><?= $expiresAt ?></td>
                            <td><?= $escape($notice['creator_name']) ?></td>
                            <td><?= $createdAt ?></td>
                            <td><?= $updatedAt ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <?php if ($total_pages > 1): ?>
            <?php
            $page_link = function ($target_page) use ($base_query): string {
                $sep = $base_query === '' ? '?' : '&';
                return $base_query . $sep . 'page=' . (int) $target_page;
            };
            ?>
            <nav class="admin-notice-pagination" aria-label="ページ送り">
                <?php if ($page > 1): ?>
                    <a href="<?= $page_link($page - 1) ?>">前へ</a>
                <?php endif; ?>
                <span><?= (int) $page ?> / <?= (int) $total_pages ?></span>
                <?php if ($page < $total_pages): ?>
                    <a href="<?= $page_link($page + 1) ?>">次へ</a>
                <?php endif; ?>
            </nav>
        <?php endif; ?>

    <?php else: ?>
        <p class="admin-notice-empty">該当するお知らせはありません。</p>
    <?php endif; ?>
    </div>
    <?php
    exit;
}

require '../../meetory-header.php';
?>

<link rel="stylesheet" href="../assets/css/admin.css?v=<?= filemtime(__DIR__ . '/../assets/css/admin.css') ?>">
<style>
/* お知らせ管理一覧：レイアウト */
.main-container:has(> .admin-container) {
    max-width: none;
}

.main-container.admin-container {
    max-width: none;
    margin: 0 auto;
    padding: 24px 18px 110px;
}

.main-container.admin-container .admin-layout {
    max-width: none;
    margin: 0;
    gap: 22px;
}

.main-container.admin-container .admin-main-content {
    padding: 28px 32px;
    border: none;
    border-radius: 0;
    background-color: transparent;
    box-shadow: none;
    max-height: none;
    overflow-y: visible;
}

/* 狭い画面でのグリッド圧縮防止 */
.admin-main-content {
    min-width: 0;
}

/* お知らせ検索・絞り込みフォーム */
.admin-notice-filters {
    display: flex;
    flex-wrap: wrap;
    align-items: flex-end;
    gap: 14px 16px;
    margin: 0 0 22px;
    padding: 20px 24px;
    border: 1px solid #e2ebf5;
    border-radius: 16px;
    background-color: #ffffff;
    box-shadow: 0 6px 22px rgba(15, 41, 66, 0.05);
    box-sizing: border-box;
}

.admin-notice-filters label {
    display: flex;
    flex-direction: column;
    gap: 6px;
    font-size: 13px;
    font-weight: 700;
    color: #1e293b;
}

.admin-notice-filters input,
.admin-notice-filters select {
    height: 42px;
    padding: 0 14px;
    border: 1px solid #e2ebf5;
    border-radius: 8px;
    background-color: #f8fbff;
    font-size: 14px;
    font-family: inherit;
    color: #1e293b;
    box-sizing: border-box;
    outline: none;
    transition: border-color 0.15s, background-color 0.15s;
}

.admin-notice-filters input:focus,
.admin-notice-filters select:focus {
    border-color: #1976d2;
    background-color: #ffffff;
}

.admin-notice-filters select {
    min-width: 150px;
    cursor: pointer;
}

.admin-notice-filters input[type="search"] {
    min-width: 220px;
}

/* 条件をクリアボタン */
.admin-notice-reset-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    height: 42px;
    padding: 0 18px;
    border: 1px solid #1976d2;
    border-radius: 8px;
    background-color: #ffffff;
    color: #1976d2;
    font-size: 13px;
    font-weight: 700;
    font-family: inherit;
    cursor: pointer;
    box-sizing: border-box;
    transition: background-color 0.15s;
    text-decoration: none;
}

.admin-notice-reset-btn:hover {
    background-color: #eef6fd;
}

/* 件数表示 */
.admin-notice-count {
    margin: 0 0 14px;
    font-size: 13px;
    font-weight: 700;
    color: #64748b;
}

/* 0件メッセージ */
.admin-notice-empty {
    margin: 0;
    padding: 40px 20px;
    border: 1px solid #e2ebf5;
    border-radius: 16px;
    background-color: #ffffff;
    box-shadow: 0 6px 22px rgba(15, 41, 66, 0.05);
    text-align: center;
    font-size: 14px;
    color: #64748b;
}

/* テーブル外枠 */
#notice-results {
    width: 100%;
    max-width: 100%;
}

.admin-notice-table-wrap {
    width: 100%;
    overflow-x: auto;
    border: 1px solid #e2ebf5;
    border-radius: 12px;
    background-color: #ffffff;
    box-shadow: 0 4px 14px rgba(15, 41, 66, 0.04);
    box-sizing: border-box;
}

.admin-notice-table {
    width: 100%;
    min-width: 900px;
    table-layout: fixed;
    border-collapse: collapse;
    background-color: #ffffff;
}

/* 列幅の配分 */
.admin-notice-table th:nth-child(1),
.admin-notice-table td:nth-child(1) { width: 70px; white-space: nowrap; } /* お知らせID */
.admin-notice-table th:nth-child(2),
.admin-notice-table td:nth-child(2) { width: auto; } /* タイトル */
.admin-notice-table th:nth-child(3),
.admin-notice-table td:nth-child(3) { width: 110px; white-space: nowrap; } /* 公開状態 */
.admin-notice-table th:nth-child(4),
.admin-notice-table td:nth-child(4) { width: 130px; white-space: nowrap; } /* 公開開始日時 */
.admin-notice-table th:nth-child(5),
.admin-notice-table td:nth-child(5) { width: 130px; white-space: nowrap; } /* 掲載終了日時 */
.admin-notice-table th:nth-child(6),
.admin-notice-table td:nth-child(6) { width: 120px; } /* 作成者 */
.admin-notice-table th:nth-child(7),
.admin-notice-table td:nth-child(7) { width: 130px; white-space: nowrap; } /* 作成日時 */
.admin-notice-table th:nth-child(8),
.admin-notice-table td:nth-child(8) { width: 130px; white-space: nowrap; } /* 更新日時 */

.admin-notice-table th {
    background-color: #f8fbff;
    border-bottom: 1px solid #e2ebf5;
    padding: 10px 6px;
    font-size: 11px;
    font-weight: 700;
    color: #64748b;
    text-align: left;
    white-space: nowrap;
}

.admin-notice-table td {
    border-bottom: 1px solid #f1f5f9;
    padding: 10px 6px;
    font-size: 12px;
    color: #1e293b;
    vertical-align: middle;
    overflow-wrap: anywhere;
}

.admin-notice-table tr:last-child td {
    border-bottom: none;
}

.admin-notice-table tr:hover td {
    background-color: #f8fbff;
}

.admin-notice-table tbody tr.admin-row-clickable {
    cursor: pointer;
}

.admin-notice-table tbody tr.admin-row-clickable:hover td {
    background-color: #f1f7fe;
}

/* 公開状態バッジ */
.admin-notice-status-badge {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    font-size: 11px;
    font-weight: 700;
    padding: 2px 8px;
    border-radius: 4px;
    white-space: nowrap;
}

.admin-notice-status-published {
    background-color: #dcfce7;
    color: #166534;
}

.admin-notice-status-scheduled {
    background-color: #fef3c7;
    color: #92400e;
}

.admin-notice-status-expired {
    background-color: #fee2e2;
    color: #991b1b;
}

.admin-notice-status-draft {
    background-color: #e2e8f0;
    color: #475569;
}

/* ページネーション */
.admin-notice-pagination {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 14px;
    margin-top: 22px;
}

.admin-notice-pagination a {
    display: inline-flex;
    align-items: center;
    padding: 7px 16px;
    border: 1px solid #dce6f2;
    border-radius: 999px;
    background-color: #f8fbff;
    color: #1976d2;
    font-size: 12px;
    font-weight: 700;
    text-decoration: none;
    transition: background-color 0.15s, border-color 0.15s;
}

.admin-notice-pagination a:hover {
    background-color: #e8f3fe;
    border-color: #90caf9;
}

.admin-notice-pagination span {
    font-size: 13px;
    font-weight: 700;
    color: #475569;
}

/* フラッシュメッセージ */
.admin-notice-flash {
    margin: 0 0 20px;
    padding: 12px 16px;
    border-radius: 8px;
    font-size: 13px;
    font-weight: 700;
    transition: opacity 0.4s ease;
}

.admin-notice-flash-fade-out {
    opacity: 0;
}

.admin-notice-flash-success {
    background-color: #dcfce7;
    color: #166534;
    border: 1px solid #bbf7d0;
}

.admin-notice-flash-error {
    background-color: #fee2e2;
    color: #991b1b;
    border: 1px solid #fecaca;
}

/* レスポンシブ */
@media (max-width: 768px) {
    .main-container.admin-container {
        padding: 14px 10px 100px;
    }

    .main-container.admin-container .admin-main-content {
        padding: 20px 16px;
    }

    .admin-notice-filters {
        flex-direction: column;
        align-items: stretch;
    }

    .admin-notice-filters label {
        width: 100%;
    }

    .admin-notice-filters input[type="search"],
    .admin-notice-filters select {
        min-width: 0;
        width: 100%;
    }

    .admin-notice-filters button[type="submit"],
    .admin-notice-reset-btn {
        width: 100%;
        justify-content: center;
    }
}
</style>

<main class="main-container admin-container">
    <div class="admin-layout">
        <?php require __DIR__ . '/includes/admin-sidebar.php'; ?>
        <div class="admin-main-content">

    <h1 class="admin-page-title">お知らせ管理</h1>

    <nav class="admin-breadcrumb">
        <a href="index.php">ホーム</a>
        <span class="admin-breadcrumb-separator">›</span>
        <span>お知らせ管理</span>
    </nav>

    <?php if ($flash_message !== ''): ?>
        <p id="admin-notice-flash" class="admin-notice-flash admin-notice-flash-<?= $escape($flash_type) ?>"><?= $escape($flash_message) ?></p>
    <?php endif; ?>

    <form id="notice-filter-form" class="admin-notice-filters" method="get" action="notice-list.php">
        <label>
            キーワード（タイトル・本文）
            <input type="search" name="keyword" maxlength="100" value="<?= $escape($keyword) ?>">
        </label>
        <label>
            公開状態
            <select name="published">
                <option value="">すべて</option>
                <option value="published" <?= $published_filter === 'published' ? 'selected' : '' ?>>公開中</option>
                <option value="unpublished" <?= $published_filter === 'unpublished' ? 'selected' : '' ?>>非公開</option>
            </select>
        </label>
        <a href="notice-list.php" class="admin-notice-reset-btn">条件をクリア</a>
    </form>

    <div id="notice-results">
    <?php if (!empty($notices)): ?>
        <p class="admin-notice-count"><?= number_format($total_count) ?>件</p>
        <div class="admin-notice-table-wrap">
            <table class="admin-notice-table">
                <thead>
                    <tr>
                        <th>お知らせID</th>
                        <th>タイトル</th>
                        <th>公開状態</th>
                        <th>公開開始日時</th>
                        <th>掲載終了日時</th>
                        <th>作成者</th>
                        <th>作成日時</th>
                        <th>更新日時</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($notices as $notice): ?>
                        <?php
                        $noticeId = (int) $notice['notice_id'];
                        $statusLabel = getPublishedStatusLabel($notice, $now);
                        $statusClass = getPublishedStatusClass($statusLabel);
                        $title = $notice['title'] !== null && $notice['title'] !== ''
                            ? $escape(mb_substr($notice['title'], 0, 60)) . (mb_strlen($notice['title']) > 60 ? '…' : '')
                            : '(タイトルなし)';
                        $publishedAt = $notice['published_at'] !== null
                            ? $escape(date('Y/m/d H:i', strtotime($notice['published_at'])))
                            : '―';
                        $expiresAt = $notice['expires_at'] !== null
                            ? $escape(date('Y/m/d H:i', strtotime($notice['expires_at'])))
                            : '―';
                        $createdAt = $escape(date('Y/m/d H:i', strtotime($notice['created_at'])));
                        $updatedAt = $escape(date('Y/m/d H:i', strtotime($notice['updated_at'])));
                        $detailLink = 'notice-edit.php?notice_id=' . $noticeId;
                        ?>
                        <tr class="admin-row-clickable" tabindex="0" data-href="<?= htmlspecialchars($detailLink, ENT_QUOTES, 'UTF-8') ?>">
                            <td><?= $noticeId ?></td>
                            <td><?= $title ?></td>
                            <td><span class="admin-notice-status-badge <?= $escape($statusClass) ?>"><?= $escape($statusLabel) ?></span></td>
                            <td><?= $publishedAt ?></td>
                            <td><?= $expiresAt ?></td>
                            <td><?= $escape($notice['creator_name']) ?></td>
                            <td><?= $createdAt ?></td>
                            <td><?= $updatedAt ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <?php if ($total_pages > 1): ?>
            <?php
            $page_link = function ($target_page) use ($base_query): string {
                $sep = $base_query === '' ? '?' : '&';
                return $base_query . $sep . 'page=' . (int) $target_page;
            };
            ?>
            <nav class="admin-notice-pagination" aria-label="ページ送り">
                <?php if ($page > 1): ?>
                    <a href="<?= $page_link($page - 1) ?>">前へ</a>
                <?php endif; ?>
                <span><?= (int) $page ?> / <?= (int) $total_pages ?></span>
                <?php if ($page < $total_pages): ?>
                    <a href="<?= $page_link($page + 1) ?>">次へ</a>
                <?php endif; ?>
            </nav>
        <?php endif; ?>

    <?php else: ?>
        <div class="admin-notice-empty">該当するお知らせはありません。</div>
    <?php endif; ?>
    </div>

        </div>
    </div>
</main>

<?php require '../../meetory-footer.php'; ?>

<script>
(function () {
    'use strict';

    var form = document.getElementById('notice-filter-form');
    var keywordInput = form.querySelector('input[name="keyword"]');
    var publishedSelect = form.querySelector('select[name="published"]');
    var resultsContainer = document.getElementById('notice-results');
    var timer = null;
    var controller = null;

    if (!form || !resultsContainer) {
        return;
    }

    function buildQueryString() {
        var params = new URLSearchParams();
        if (keywordInput.value !== '') {
            params.append('keyword', keywordInput.value);
        }
        if (publishedSelect.value !== '') {
            params.append('published', publishedSelect.value);
        }
        params.append('ajax', '1');
        return params.toString();
    }

    function fetchResults() {
        if (controller) {
            controller.abort();
        }
        controller = new AbortController();

        var url = form.action + '?' + buildQueryString();

        fetch(url, {
            method: 'GET',
            signal: controller.signal,
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
        .then(function(response) {
            if (!response.ok) {
                throw new Error('ネットワークエラーが発生しました。');
            }
            return response.text();
        })
        .then(function(html) {
            resultsContainer.innerHTML = html;
        })
        .catch(function(err) {
            if (err.name !== 'AbortError') {
                console.error(err);
                resultsContainer.innerHTML = '<div class="admin-notice-empty">検索結果の取得に失敗しました。</div>';
            }
        });
    }

    function debounceFetch() {
        if (timer !== null) {
            clearTimeout(timer);
        }
        timer = setTimeout(function() {
            timer = null;
            fetchResults();
        }, 400);
    }

    form.addEventListener('input', function(event) {
        if (event.target.name === 'keyword') {
            debounceFetch();
        }
    });

    form.addEventListener('change', function(event) {
        if (event.target.tagName === 'SELECT') {
            debounceFetch();
        }
    });

    form.addEventListener('submit', function(event) {
        event.preventDefault();
        if (timer !== null) {
            clearTimeout(timer);
            timer = null;
        }
        if (controller) {
            controller.abort();
            controller = null;
        }
        fetchResults();
    });

    document.addEventListener('click', function (event) {
        var row = event.target.closest('tr.admin-row-clickable');
        if (!row) {
            return;
        }
        var href = row.getAttribute('data-href');
        if (href) {
            window.location.href = href;
        }
    });

    // 成功フラッシュメッセージ：3秒後にフェードアウトして非表示にする
    (function () {
        'use strict';
        var flash = document.getElementById('admin-notice-flash');
        if (!flash) {
            return;
        }
        if (flash.classList.contains('admin-notice-flash-success')) {
            setTimeout(function () {
                flash.classList.add('admin-notice-flash-fade-out');
                flash.addEventListener('transitionend', function () {
                    flash.style.display = 'none';
                }, { once: true });
            }, 3000);
        }
    })();
})();
</script>
