<?php

// 管理者認証を共通化
require_once __DIR__ . '/includes/admin-auth.php';

$pdo = getPDO();

// ページ番号
$page_value = $_GET['page'] ?? '1';
$page = is_string($page_value) ? filter_var($page_value, FILTER_VALIDATE_INT) : false;
$page = $page !== false && $page !== null && $page > 0 ? $page : 1;
$per_page = 20;
$offset = ($page - 1) * $per_page;

// 検索・絞り込みパラメータ
$keyword = $_GET['keyword'] ?? '';
$status_filter = $_GET['status'] ?? '';

$keyword = is_string($keyword) ? trim($keyword) : '';
$status_filter = is_string($status_filter) ? $status_filter : '';

// ステータスのバリデーション
$valid_statuses = ['購入済み', '発送済み', '取引完了', 'キャンセル済み'];
if ($status_filter !== '' && !in_array($status_filter, $valid_statuses, true)) {
    $status_filter = '';
}

// 基本SQL（1取引につき1行）
$base_sql = '
FROM buy AS b
INNER JOIN users AS buyer
    ON b.buyer_id = buyer.user_id
LEFT JOIN buy_items AS bi
    ON b.transaction_id = bi.transaction_id
LEFT JOIN goods AS g
    ON bi.goods_id = g.goods_id
LEFT JOIN users AS seller
    ON g.seller_id = seller.user_id
WHERE 1 = 1';

$conditions = [];
$params = [];

// キーワード検索（取引ID・購入者名・出品者名・商品名）
if ($keyword !== '') {
    $like = '%' . $keyword . '%';
    $search_conditions = [
        'buyer.user_name LIKE :keyword_buyer',
        'seller.user_name LIKE :keyword_seller',
        'g.goods_name LIKE :keyword_goods',
    ];
    $params[':keyword_buyer'] = $like;
    $params[':keyword_seller'] = $like;
    $params[':keyword_goods'] = $like;
    if (ctype_digit($keyword)) {
        $search_conditions[] = 'b.transaction_id = :keyword_id';
        $params[':keyword_id'] = (int) $keyword;
    }
    $conditions[] = '(' . implode(' OR ', $search_conditions) . ')';
}

// ステータスによる絞り込み
if ($status_filter !== '') {
    $conditions[] = 'b.transaction_status = :status';
    $params[':status'] = $status_filter;
}

$where_sql = '';
if (count($conditions) > 0) {
    $where_sql = ' AND ' . implode(' AND ', $conditions);
}

// 総件数取得（取引ID単位で集計）
$count_sql = 'SELECT COUNT(DISTINCT b.transaction_id) ' . $base_sql . $where_sql;
$count_stmt = $pdo->prepare($count_sql);
foreach ($params as $name => $value) {
    $count_stmt->bindValue($name, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
}
$count_stmt->execute();
$total_count = (int) $count_stmt->fetchColumn();

$total_pages = max(1, (int) ceil($total_count / $per_page));
$page = min($page, $total_pages);

// 取引一覧取得
$data_sql = '
    SELECT
        b.transaction_id,
        b.transaction_status,
        b.total_price,
        b.purchased_at,
        buyer.user_name AS buyer_name,
        GROUP_CONCAT(DISTINCT g.goods_name ORDER BY g.goods_name SEPARATOR ' . $pdo->quote(', ') . ') AS goods_names,
        GROUP_CONCAT(DISTINCT seller.user_name ORDER BY seller.user_name SEPARATOR ' . $pdo->quote(', ') . ') AS seller_names
    ' . $base_sql . $where_sql . '
    GROUP BY b.transaction_id
    ORDER BY b.purchased_at DESC, b.transaction_id DESC
    LIMIT :limit OFFSET :offset';

$data_stmt = $pdo->prepare($data_sql);
foreach ($params as $name => $value) {
    $data_stmt->bindValue($name, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
}
$data_stmt->bindValue(':limit', $per_page, PDO::PARAM_INT);
$data_stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$data_stmt->execute();
$transactions = $data_stmt->fetchAll(PDO::FETCH_ASSOC);

// CSRFトークンを作成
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
if ($status_filter !== '') {
    $filter_params['status'] = $status_filter;
}
$filter_query = http_build_query(array_filter($filter_params));
$base_query = $filter_query !== '' ? '?' . $filter_query : '';

// Ajax レスポンス：検索結果フラグメントのみ出力
if (($_GET['ajax'] ?? '') === '1') {
    header('Content-Type: text/html; charset=utf-8');
    ?>
    <div id="transaction-results">
    <?php if (!empty($transactions)): ?>
        <p class="admin-transaction-count"><?= number_format($total_count) ?>件</p>
        <div class="admin-transaction-table-wrap">
            <table class="admin-transaction-table">
                <thead>
                    <tr>
                        <th>取引ID</th>
                        <th>購入者名</th>
                        <th>商品名</th>
                        <th>出品者名</th>
                        <th>取引金額</th>
                        <th>取引ステータス</th>
                        <th>購入日時</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($transactions as $transaction): ?>
                        <tr class="admin-row-clickable" tabindex="0" data-href="transaction-detail.php?transaction_id=<?= (int) $transaction['transaction_id'] ?>">
                            <td><?= (int) $transaction['transaction_id'] ?></td>
                            <td><?= $escape($transaction['buyer_name']) ?></td>
                            <td><?= $escape($transaction['goods_names'] ?? '-') ?></td>
                            <td><?= $escape($transaction['seller_names'] ?? '-') ?></td>
                            <td><?= number_format((int) $transaction['total_price']) ?>円</td>
                            <td>
                                <?php
                                $status_class = 'admin-transaction-status-' . str_replace(' ', '-', mb_strtolower($transaction['transaction_status']));
                                ?>
                                <span class="admin-transaction-status <?= $status_class ?>">
                                    <?= $escape($transaction['transaction_status']) ?>
                                </span>
                            </td>
                            <td><?= $escape($transaction['purchased_at']) ?></td>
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
            <nav class="admin-transaction-pagination" aria-label="ページ送り">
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
        <p class="admin-transaction-empty">該当する取引はありません。</p>
    <?php endif; ?>
    </div>
    <?php
    exit;
}

require '../../meetory-header.php';
?>

<link rel="stylesheet" href="../assets/css/admin.css?v=<?= filemtime(__DIR__ . '/../assets/css/admin.css') ?>">
<style>
/* ダッシュボード準拠レイアウト（構造上書き） */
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

@media (max-width: 768px) {
    .main-container.admin-container {
        padding: 14px 10px 100px;
    }

    .main-container.admin-container .admin-main-content {
        padding: 20px 16px;
    }
}

/* 取引管理一覧：検索・絞り込みフォーム */
.admin-transaction-filters {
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

.admin-transaction-filters label {
    display: flex;
    flex-direction: column;
    gap: 6px;
    font-size: 13px;
    font-weight: 700;
    color: #1e293b;
}

.admin-transaction-filters input,
.admin-transaction-filters select {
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

.admin-transaction-filters input:focus,
.admin-transaction-filters select:focus {
    border-color: #1976d2;
    background-color: #ffffff;
}

.admin-transaction-filters select {
    min-width: 150px;
    cursor: pointer;
}

.admin-transaction-filters input[type="search"] {
    min-width: 220px;
}

/* 条件をクリアボタン */
.admin-transaction-reset-btn {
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
}

.admin-transaction-reset-btn:hover {
    background-color: #eef6fd;
}

/* 件数表示 */
.admin-transaction-count {
    margin: 0 0 14px;
    font-size: 13px;
    font-weight: 700;
    color: #64748b;
}

/* 0件メッセージ */
.admin-transaction-empty {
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
#transaction-results {
    width: 100%;
    max-width: 100%;
}

.admin-transaction-table-wrap {
    width: 100%;
    overflow-x: auto;
    border: 1px solid #e2ebf5;
    border-radius: 12px;
    background-color: #ffffff;
    box-shadow: 0 4px 14px rgba(15, 41, 66, 0.04);
    box-sizing: border-box;
}

.admin-transaction-table {
    width: 100%;
    min-width: 760px;
    table-layout: fixed;
    border-collapse: collapse;
    background-color: #ffffff;
}

/* 列幅の配分 */
.admin-transaction-table th:nth-child(1),
.admin-transaction-table td:nth-child(1) { width: 70px; white-space: nowrap; } /* 取引ID */
.admin-transaction-table th:nth-child(2),
.admin-transaction-table td:nth-child(2) { width: 120px; } /* 購入者名 */
.admin-transaction-table th:nth-child(3),
.admin-transaction-table td:nth-child(3) { width: auto; } /* 商品名 */
.admin-transaction-table th:nth-child(4),
.admin-transaction-table td:nth-child(4) { width: 120px; } /* 出品者名 */
.admin-transaction-table th:nth-child(5),
.admin-transaction-table td:nth-child(5) { width: 90px; } /* 取引金額 */
.admin-transaction-table th:nth-child(6),
.admin-transaction-table td:nth-child(6) { width: 100px; white-space: nowrap; } /* 取引ステータス */
.admin-transaction-table th:nth-child(7),
.admin-transaction-table td:nth-child(7) { width: 130px; white-space: nowrap; } /* 購入日時 */

.admin-transaction-table th {
    background-color: #f8fbff;
    border-bottom: 1px solid #e2ebf5;
    padding: 10px 6px;
    font-size: 11px;
    font-weight: 700;
    color: #64748b;
    text-align: left;
    white-space: nowrap;
}

.admin-transaction-table td {
    border-bottom: 1px solid #f1f5f9;
    padding: 10px 6px;
    font-size: 12px;
    color: #1e293b;
    vertical-align: middle;
    overflow-wrap: anywhere;
}

.admin-transaction-table tr:last-child td {
    border-bottom: none;
}

.admin-transaction-table tbody tr.admin-row-clickable {
    cursor: pointer;
}

.admin-transaction-table tbody tr.admin-row-clickable:hover td {
    background-color: #f1f7fe;
}

.admin-transaction-table tbody tr:hover td {
    background-color: #f8fbff;
}

/* 取引ステータスバッジ */
.admin-transaction-status {
    display: inline-flex;
    align-items: center;
    padding: 3px 8px;
    border-radius: 6px;
    font-size: 11px;
    font-weight: 700;
    white-space: nowrap;
}

.admin-transaction-status-purchased {
    background-color: #eef6fd;
    color: #1565c0;
}

.admin-transaction-status-shipped {
    background-color: #fff7ed;
    color: #b45309;
}

.admin-transaction-status-completed {
    background-color: #dcfce7;
    color: #15803d;
}

.admin-transaction-status-cancelled {
    background-color: #fef2f2;
    color: #dc2626;
}

/* ページネーション */
.admin-transaction-pagination {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 14px;
    margin-top: 24px;
}

.admin-transaction-pagination a {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    height: 38px;
    padding: 0 18px;
    border: 1px solid #1976d2;
    border-radius: 8px;
    background-color: #ffffff;
    color: #1976d2;
    font-size: 13px;
    font-weight: 700;
    text-decoration: none;
    transition: background-color 0.15s;
}

.admin-transaction-pagination a:hover {
    background-color: #eef6fd;
}

.admin-transaction-pagination span {
    font-size: 13px;
    font-weight: 700;
    color: #64748b;
}

/* レスポンシブ */
@media (max-width: 768px) {
    .admin-main-content {
        padding: 20px 16px;
    }

    .admin-transaction-filters {
        flex-direction: column;
        align-items: stretch;
        padding: 18px 16px;
    }

    .admin-transaction-filters input[type="search"],
    .admin-transaction-filters select {
        min-width: auto;
        width: 100%;
    }

    .admin-transaction-reset-btn {
        width: 100%;
        justify-content: center;
    }
}

@media (max-width: 520px) {
    .admin-main-content > .admin-page-title {
        font-size: 19px;
    }

    .admin-transaction-pagination a {
        flex: 1;
    }
}
</style>

<main class="main-container admin-container">
    <div class="admin-layout">
        <?php require __DIR__ . '/includes/admin-sidebar.php'; ?>
        <div class="admin-main-content">

    <h1 class="admin-page-title">取引管理</h1>

    <nav class="admin-breadcrumb">
        <a href="index.php">ホーム</a>
        <span class="admin-breadcrumb-separator">›</span>
        <span>取引管理</span>
    </nav>

    <form id="transaction-filter-form" class="admin-transaction-filters" method="get" action="transaction-list.php">
        <label>
            キーワード（取引ID・購入者・出品者・商品名）
            <input type="search" name="keyword" maxlength="100" value="<?= $escape($keyword) ?>">
        </label>
        <label>
            取引ステータス
            <select name="status">
                <option value="" <?= $status_filter === '' ? 'selected' : '' ?>>すべて</option>
                <option value="購入済み" <?= $status_filter === '購入済み' ? 'selected' : '' ?>>購入済み</option>
                <option value="発送済み" <?= $status_filter === '発送済み' ? 'selected' : '' ?>>発送済み</option>
                <option value="取引完了" <?= $status_filter === '取引完了' ? 'selected' : '' ?>>取引完了</option>
                <option value="キャンセル済み" <?= $status_filter === 'キャンセル済み' ? 'selected' : '' ?>>キャンセル済み</option>
            </select>
        </label>
        <button type="button" id="transaction-filter-reset" class="admin-transaction-reset-btn">条件をクリア</button>
    </form>

    <div id="transaction-results">
    <?php if (!empty($transactions)): ?>
        <p class="admin-transaction-count"><?= number_format($total_count) ?>件</p>
        <div class="admin-transaction-table-wrap">
            <table class="admin-transaction-table">
                <thead>
                    <tr>
                        <th>取引ID</th>
                        <th>購入者名</th>
                        <th>商品名</th>
                        <th>出品者名</th>
                        <th>取引金額</th>
                        <th>取引ステータス</th>
                        <th>購入日時</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($transactions as $transaction): ?>
                        <tr class="admin-row-clickable" tabindex="0" data-href="transaction-detail.php?transaction_id=<?= (int) $transaction['transaction_id'] ?>">
                            <td><?= (int) $transaction['transaction_id'] ?></td>
                            <td><?= $escape($transaction['buyer_name']) ?></td>
                            <td><?= $escape($transaction['goods_names'] ?? '-') ?></td>
                            <td><?= $escape($transaction['seller_names'] ?? '-') ?></td>
                            <td><?= number_format((int) $transaction['total_price']) ?>円</td>
                            <td>
                                <?php
                                $status_class = 'admin-transaction-status-' . str_replace(' ', '-', mb_strtolower($transaction['transaction_status']));
                                ?>
                                <span class="admin-transaction-status <?= $status_class ?>">
                                    <?= $escape($transaction['transaction_status']) ?>
                                </span>
                            </td>
                            <td><?= $escape($transaction['purchased_at']) ?></td>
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
            <nav class="admin-transaction-pagination" aria-label="ページ送り">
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
        <p class="admin-transaction-empty">該当する取引はありません。</p>
    <?php endif; ?>
    </div>

        </div>
    </div>
</main>

<?php require '../../meetory-footer.php'; ?>

<script>
(function () {
    'use strict';

    var form = document.getElementById('transaction-filter-form');
    var keywordInput = form.querySelector('input[name="keyword"]');
    var statusSelect = form.querySelector('select[name="status"]');
    var resetBtn = document.getElementById('transaction-filter-reset');
    var resultsContainer = document.getElementById('transaction-results');
    var timer = null;
    var controller = null;
    var submitting = false;

    if (!form || !keywordInput || !statusSelect || !resetBtn || !resultsContainer) {
        return;
    }

    // 検索条件からクエリ文字列を構築（ajax=1付き）
    function buildQueryString() {
        var params = new URLSearchParams();
        params.set('keyword', keywordInput.value);
        params.set('status', statusSelect.value);
        params.set('ajax', '1');
        return params.toString();
    }

    // 検索結果を取得して表示（1ページ目から）
    function fetchResults() {
        if (controller) {
            controller.abort();
        }
        controller = new AbortController();

        submitting = true;
        var url = 'transaction-list.php?' + buildQueryString();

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
            // URLを更新（ページ再読み込みなし）
            var cleanQuery = buildQueryString().replace('&ajax=1', '');
            history.pushState(null, '', 'transaction-list.php?' + cleanQuery);
            submitting = false;
        })
        .catch(function(err) {
            if (err.name !== 'AbortError') {
                console.error(err);
                resultsContainer.innerHTML = '<p class="admin-transaction-empty">検索結果の取得に失敗しました。</p>';
                submitting = false;
            }
        });
    }

    // ページネーションリンクのクリックを処理（イベント委譲）
    resultsContainer.addEventListener('click', function(event) {
        var link = event.target.closest('a');
        if (!link) return;
        var href = link.getAttribute('href');
        if (!href) return;

        // 取引詳細リンクは通常のページ遷移を許可
        if (href.indexOf('transaction-detail.php') !== -1) {
            return;
        }

        event.preventDefault();

        // URLからパラメータを抽出
        var url = new URL(href, window.location.origin);
        var keyword = url.searchParams.get('keyword') || '';
        var status = url.searchParams.get('status') || '';
        var page = url.searchParams.get('page') || '1';

        // フォームの値を更新
        keywordInput.value = keyword;
        statusSelect.value = status;

        if (controller) {
            controller.abort();
        }
        controller = new AbortController();

        submitting = true;
        var fetchUrl = 'transaction-list.php?keyword=' + encodeURIComponent(keyword) +
            '&status=' + encodeURIComponent(status) +
            '&page=' + encodeURIComponent(page) + '&ajax=1';

        fetch(fetchUrl, {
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
            history.pushState(null, '', href);
            submitting = false;
        })
        .catch(function(err) {
            if (err.name !== 'AbortError') {
                console.error(err);
                resultsContainer.innerHTML = '<p class="admin-transaction-empty">検索結果の取得に失敗しました。</p>';
                submitting = false;
            }
        });
    });

    // 行全体クリックで詳細画面へ遷移（イベント委譲、Ajax更新後も有効）
    resultsContainer.addEventListener('click', function(event) {
        var row = event.target.closest('tr.admin-row-clickable');
        if (!row) return;

        // 行内のリンクやボタンをクリックした場合はその要素の動作を優先
        var link = event.target.closest('a, button');
        if (link) return;

        // 中クリックやCtrl+クリックは通常のブラウザ動作を優先
        if (event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey) {
            return;
        }

        var href = row.getAttribute('data-href');
        if (href) {
            window.location.href = href;
        }
    });

    // 行へのキーボード操作（Enter/Spaceで遷移）
    resultsContainer.addEventListener('keydown', function(event) {
        if (event.key !== 'Enter' && event.key !== ' ') {
            return;
        }
        var row = event.target.closest('tr.admin-row-clickable');
        if (!row) return;

        event.preventDefault();
        var href = row.getAttribute('data-href');
        if (href) {
            window.location.href = href;
        }
    });

    // キーワード入力：500msデバウンス（入力中断後にのみ送信）
    keywordInput.addEventListener('input', function () {
        if (timer !== null) {
            clearTimeout(timer);
        }
        timer = setTimeout(function() {
            timer = null;
            fetchResults();
        }, 500);
    });

    // ステータス変更：即座に検索（実行待ちのキーワードタイマーを解除）
    statusSelect.addEventListener('change', function () {
        if (timer !== null) {
            clearTimeout(timer);
            timer = null;
        }
        fetchResults();
    });

    // 条件クリア：キーワードとステータスをリセットして検索
    resetBtn.addEventListener('click', function () {
        if (timer !== null) {
            clearTimeout(timer);
            timer = null;
        }
        keywordInput.value = '';
        statusSelect.selectedIndex = 0;
        fetchResults();
    });
})();
</script>
