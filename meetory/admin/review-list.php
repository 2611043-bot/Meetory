<?php

// 管理者認証を共通化
require_once __DIR__ . '/includes/admin-auth.php';

$pdo = getPDO();

// 検索・絞り込みパラメータ
$keyword = $_GET['keyword'] ?? '';
$rating_filter = $_GET['rating'] ?? '';

$keyword = is_string($keyword) ? trim($keyword) : '';
$rating_filter = is_string($rating_filter) ? $rating_filter : '';

// 評価点のバリデーション
$valid_ratings = ['1', '2', '3', '4', '5'];
if ($rating_filter !== '' && !in_array($rating_filter, $valid_ratings, true)) {
    $rating_filter = '';
}

// ページ番号
$page_value = $_GET['page'] ?? '1';
$page = is_string($page_value) ? filter_var($page_value, FILTER_VALIDATE_INT) : false;
$page = $page !== false && $page !== null && $page > 0 ? $page : 1;
$per_page = 20;
$offset = ($page - 1) * $per_page;

// 基本SQL（レビュー1件につき1行）
$base_sql = '
FROM reviews AS r
INNER JOIN users AS reviewer
    ON r.reviewer_id = reviewer.user_id
INNER JOIN users AS reviewee
    ON r.reviewee_id = reviewee.user_id
INNER JOIN buy AS b
    ON r.transaction_id = b.transaction_id
WHERE 1 = 1';

$conditions = [];
$params = [];

// キーワード検索（レビュー本文、投稿者名、評価対象者名、取引ID）
if ($keyword !== '') {
    $like = '%' . $keyword . '%';
    $search_conditions = [
        'r.comment LIKE :keyword_comment',
        'reviewer.user_name LIKE :keyword_reviewer',
        'reviewee.user_name LIKE :keyword_reviewee',
    ];
    $params[':keyword_comment'] = $like;
    $params[':keyword_reviewer'] = $like;
    $params[':keyword_reviewee'] = $like;
    if (ctype_digit($keyword)) {
        $search_conditions[] = 'b.transaction_id = :keyword_id';
        $params[':keyword_id'] = (int) $keyword;
    }
    $conditions[] = '(' . implode(' OR ', $search_conditions) . ')';
}

// 評価点による絞り込み
if ($rating_filter !== '') {
    $conditions[] = 'r.rating = :rating';
    $params[':rating'] = (int) $rating_filter;
}

$where_sql = '';
if (count($conditions) > 0) {
    $where_sql = ' AND ' . implode(' AND ', $conditions);
}

// 総件数取得
$count_sql = 'SELECT COUNT(DISTINCT r.review_id) ' . $base_sql . $where_sql;
$count_stmt = $pdo->prepare($count_sql);
foreach ($params as $name => $value) {
    $count_stmt->bindValue($name, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
}
$count_stmt->execute();
$total_count = (int) $count_stmt->fetchColumn();

$total_pages = max(1, (int) ceil($total_count / $per_page));
$page = min($page, $total_pages);

// レビュー一覧取得
$data_sql = '
    SELECT
        r.review_id,
        r.rating,
        r.comment,
        r.created_at,
        reviewer.user_name AS reviewer_name,
        reviewee.user_name AS reviewee_name,
        b.transaction_id
    ' . $base_sql . $where_sql . '
    GROUP BY r.review_id
    ORDER BY r.created_at DESC, r.review_id DESC
    LIMIT :limit OFFSET :offset';

$data_stmt = $pdo->prepare($data_sql);
foreach ($params as $name => $value) {
    $data_stmt->bindValue($name, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
}
$data_stmt->bindValue(':limit', $per_page, PDO::PARAM_INT);
$data_stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$data_stmt->execute();
$reviews = $data_stmt->fetchAll(PDO::FETCH_ASSOC);

// 評価表示用
$rating_labels = [
    5 => 'すごくよかった',
    4 => '良かった',
    3 => '普通',
    2 => '悪かった',
    1 => 'とても悪かった'
];

$rating_faces = [
    5 => '😄',
    4 => '🙂',
    3 => '😐',
    2 => '🙁',
    1 => '😡'
];

$rating_colors = [
    5 => '#ec4899',
    4 => '#0ea5e9',
    3 => '#ca8a04',
    2 => '#f97316',
    1 => '#dc2626'
];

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

$page_suffix = '';
$filter_params = [];
if ($keyword !== '') {
    $filter_params['keyword'] = $keyword;
}
if ($rating_filter !== '') {
    $filter_params['rating'] = $rating_filter;
}
$filter_query = http_build_query(array_filter($filter_params));
$base_query = $filter_query !== '' ? '?' . $filter_query : '';

// Ajax レスポンス：検索結果フラグメントのみ出力
if (($_GET['ajax'] ?? '') === '1') {
    header('Content-Type: text/html; charset=utf-8');
    ?>
    <div id="review-results">
    <?php if (!empty($reviews)): ?>
        <p class="admin-review-count"><?= number_format($total_count) ?>件</p>
        <div class="admin-review-table-wrap">
            <table class="admin-review-table">
                <thead>
                    <tr>
                        <th>レビューID</th>
                        <th>投稿日時</th>
                        <th>投稿者名</th>
                        <th>評価対象者名</th>
                        <th>評価点</th>
                        <th>コメント</th>
                        <th>関連取引ID</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($reviews as $review): ?>
                        <?php
                        $rating = (int) $review['rating'];
                        $ratingLabel = $rating_labels[$rating] ?? '評価なし';
                        $ratingFace = $rating_faces[$rating] ?? '';
                        $ratingColor = $rating_colors[$rating] ?? '#333333';
                        $comment = $review['comment'] !== null && $review['comment'] !== ''
                            ? $escape(mb_substr($review['comment'], 0, 100)) . (mb_strlen($review['comment']) > 100 ? '…' : '')
                            : 'コメントなし';
                        $createdAt = $escape(date('Y/m/d H:i', strtotime($review['created_at'])));
                        $reviewId = (int) $review['review_id'];
                        $detailLink = 'review-detail.php?review_id=' . $reviewId;
                        ?>
                        <tr class="admin-row-clickable" tabindex="0" data-href="<?= htmlspecialchars($detailLink, ENT_QUOTES, 'UTF-8') ?>">
                            <td><?= $reviewId ?></td>
                            <td><?= $createdAt ?></td>
                            <td><?= $escape($review['reviewer_name']) ?></td>
                            <td><?= $escape($review['reviewee_name']) ?></td>
                            <td>
                                <span class="admin-review-rating" style="color: <?= $escape($ratingColor) ?>;">
                                    <?= $escape($ratingFace) ?> <?= $escape($ratingLabel) ?>
                                </span>
                            </td>
                            <td><?= $comment ?></td>
                            <td><?= (int) $review['transaction_id'] ?></td>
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
            <nav class="admin-review-pagination" aria-label="ページ送り">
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
        <p class="admin-review-empty">該当するレビューはありません。</p>
    <?php endif; ?>
    </div>
    <?php
    exit;
}

require '../../meetory-header.php';
?>

<link rel="stylesheet" href="../assets/css/admin.css?v=<?= filemtime(__DIR__ . '/../assets/css/admin.css') ?>">
<style>
/* レビュー管理一覧：レイアウト */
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

/* レビュー検索・絞り込みフォーム */
.admin-review-filters {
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

.admin-review-filters label {
    display: flex;
    flex-direction: column;
    gap: 6px;
    font-size: 13px;
    font-weight: 700;
    color: #1e293b;
}

.admin-review-filters input,
.admin-review-filters select {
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

.admin-review-filters input:focus,
.admin-review-filters select:focus {
    border-color: #1976d2;
    background-color: #ffffff;
}

.admin-review-filters select {
    min-width: 150px;
    cursor: pointer;
}

.admin-review-filters input[type="search"] {
    min-width: 220px;
}

/* 条件をクリアボタン */
.admin-review-reset-btn {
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

.admin-review-reset-btn:hover {
    background-color: #eef6fd;
}

/* 件数表示 */
.admin-review-count {
    margin: 0 0 14px;
    font-size: 13px;
    font-weight: 700;
    color: #64748b;
}

/* 0件メッセージ */
.admin-review-empty {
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
#review-results {
    width: 100%;
    max-width: 100%;
}

.admin-review-table-wrap {
    width: 100%;
    overflow-x: auto;
    border: 1px solid #e2ebf5;
    border-radius: 12px;
    background-color: #ffffff;
    box-shadow: 0 4px 14px rgba(15, 41, 66, 0.04);
    box-sizing: border-box;
}

.admin-review-table {
    width: 100%;
    min-width: 780px;
    table-layout: fixed;
    border-collapse: collapse;
    background-color: #ffffff;
}

/* 列幅の配分 */
.admin-review-table th:nth-child(1),
.admin-review-table td:nth-child(1) { width: 70px; white-space: nowrap; } /* レビューID */
.admin-review-table th:nth-child(2),
.admin-review-table td:nth-child(2) { width: 130px; white-space: nowrap; } /* 投稿日時 */
.admin-review-table th:nth-child(3),
.admin-review-table td:nth-child(3) { width: 120px; } /* 投稿者名 */
.admin-review-table th:nth-child(4),
.admin-review-table td:nth-child(4) { width: 120px; } /* 評価対象者名 */
.admin-review-table th:nth-child(5),
.admin-review-table td:nth-child(5) { width: 130px; } /* 評価点 */
.admin-review-table th:nth-child(6),
.admin-review-table td:nth-child(6) { width: auto; } /* コメント */
.admin-review-table th:nth-child(7),
.admin-review-table td:nth-child(7) { width: 80px; white-space: nowrap; } /* 関連取引ID */

.admin-review-table th {
    background-color: #f8fbff;
    border-bottom: 1px solid #e2ebf5;
    padding: 10px 6px;
    font-size: 11px;
    font-weight: 700;
    color: #64748b;
    text-align: left;
    white-space: nowrap;
}

.admin-review-table td {
    border-bottom: 1px solid #f1f5f9;
    padding: 10px 6px;
    font-size: 12px;
    color: #1e293b;
    vertical-align: middle;
    overflow-wrap: anywhere;
}

.admin-review-table tr:last-child td {
    border-bottom: none;
}

.admin-review-table tr:hover td {
    background-color: #f8fbff;
}

.admin-review-table tbody tr.admin-row-clickable {
    cursor: pointer;
}

.admin-review-table tbody tr.admin-row-clickable:hover td {
    background-color: #f1f7fe;
}

/* 評価点バッジ */
.admin-review-rating {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    font-size: 12px;
    font-weight: 700;
    white-space: nowrap;
}

/* ページネーション */
.admin-review-pagination {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 14px;
    margin-top: 22px;
}

.admin-review-pagination a {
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

.admin-review-pagination a:hover {
    background-color: #e8f3fe;
    border-color: #90caf9;
}

.admin-review-pagination span {
    font-size: 13px;
    font-weight: 700;
    color: #475569;
}

/* レスポンシブ */
@media (max-width: 768px) {
    .main-container.admin-container {
        padding: 14px 10px 100px;
    }

    .main-container.admin-container .admin-main-content {
        padding: 20px 16px;
    }

    .admin-review-filters {
        flex-direction: column;
        align-items: stretch;
    }

    .admin-review-filters label {
        width: 100%;
    }

    .admin-review-filters input[type="search"],
    .admin-review-filters select {
        min-width: 0;
        width: 100%;
    }

    .admin-review-filters button[type="submit"],
    .admin-review-reset-btn {
        width: 100%;
        justify-content: center;
    }
}
</style>

<main class="main-container admin-container">
    <div class="admin-layout">
        <?php require __DIR__ . '/includes/admin-sidebar.php'; ?>
        <div class="admin-main-content">

    <h1 class="admin-page-title">レビュー管理</h1>

    <nav class="admin-breadcrumb">
        <a href="index.php">ホーム</a>
        <span class="admin-breadcrumb-separator">›</span>
        <span>レビュー管理</span>
    </nav>

    <form id="review-filter-form" class="admin-review-filters" method="get" action="review-list.php">
        <label>
            キーワード（本文・投稿者・対象者・取引ID）
            <input type="search" name="keyword" maxlength="100" value="<?= $escape($keyword) ?>">
        </label>
        <label>
            評価点
            <select name="rating">
                <option value="">すべて</option>
                <?php for ($r = 5; $r >= 1; $r--): ?>
                    <option value="<?= $r ?>" <?= $rating_filter === (string) $r ? 'selected' : '' ?>>
                        <?= $escape($rating_labels[$r]) ?>
                    </option>
                <?php endfor; ?>
            </select>
        </label>
        <a href="review-list.php" class="admin-review-reset-btn">条件をクリア</a>
    </form>

    <div id="review-results">
    <?php if (!empty($reviews)): ?>
        <p class="admin-review-count"><?= number_format($total_count) ?>件</p>
        <div class="admin-review-table-wrap">
            <table class="admin-review-table">
                <thead>
                    <tr>
                        <th>レビューID</th>
                        <th>投稿日時</th>
                        <th>投稿者名</th>
                        <th>評価対象者名</th>
                        <th>評価点</th>
                        <th>コメント</th>
                        <th>関連取引ID</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($reviews as $review): ?>
                        <?php
                        $rating = (int) $review['rating'];
                        $ratingLabel = $rating_labels[$rating] ?? '評価なし';
                        $ratingFace = $rating_faces[$rating] ?? '';
                        $ratingColor = $rating_colors[$rating] ?? '#333333';
                        $comment = $review['comment'] !== null && $review['comment'] !== ''
                            ? $escape(mb_substr($review['comment'], 0, 100)) . (mb_strlen($review['comment']) > 100 ? '…' : '')
                            : 'コメントなし';
                        $createdAt = $escape(date('Y/m/d H:i', strtotime($review['created_at'])));
                        $reviewId = (int) $review['review_id'];
                        $detailLink = 'review-detail.php?review_id=' . $reviewId;
                        ?>
                        <tr class="admin-row-clickable" tabindex="0" data-href="<?= htmlspecialchars($detailLink, ENT_QUOTES, 'UTF-8') ?>">
                            <td><?= $reviewId ?></td>
                            <td><?= $createdAt ?></td>
                            <td><?= $escape($review['reviewer_name']) ?></td>
                            <td><?= $escape($review['reviewee_name']) ?></td>
                            <td>
                                <span class="admin-review-rating" style="color: <?= $escape($ratingColor) ?>;">
                                    <?= $escape($ratingFace) ?> <?= $escape($ratingLabel) ?>
                                </span>
                            </td>
                            <td><?= $comment ?></td>
                            <td><?= (int) $review['transaction_id'] ?></td>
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
            <nav class="admin-review-pagination" aria-label="ページ送り">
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
        <div class="admin-review-empty">該当するレビューはありません。</div>
    <?php endif; ?>
    </div>

        </div>
    </div>
</main>

<?php require '../../meetory-footer.php'; ?>

<script>
(function () {
    'use strict';

    var form = document.getElementById('review-filter-form');
    var keywordInput = form.querySelector('input[name="keyword"]');
    var ratingSelect = form.querySelector('select[name="rating"]');
    var resultsContainer = document.getElementById('review-results');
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
        if (ratingSelect.value !== '') {
            params.append('rating', ratingSelect.value);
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
                resultsContainer.innerHTML = '<div class="admin-review-empty">検索結果の取得に失敗しました。</div>';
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
})();
</script>
