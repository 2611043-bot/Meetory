<?php

// 管理者認証を共通化
require_once __DIR__ . '/includes/admin-auth.php';

$pdo = getPDO();

// 対応が必要な項目 - 件数取得
$pendingInquiries = 0;
$pendingReports = 0;
$shippingWaitingCount = 0;
$receiptWaitingCount = 0;
$pendingItems = [];

try {
    // 未対応のお問い合わせ件数
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM inquiries WHERE status = :status');
    $stmt->bindValue(':status', '未対応', PDO::PARAM_STR);
    $stmt->execute();
    $pendingInquiries = (int) $stmt->fetchColumn();

    // 未対応の通報件数
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM reports WHERE status = :status');
    $stmt->bindValue(':status', 'pending', PDO::PARAM_STR);
    $stmt->execute();
    $pendingReports = (int) $stmt->fetchColumn();

    // 発送待ち取引件数（購入済み）
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM buy WHERE transaction_status = :status');
    $stmt->bindValue(':status', '購入済み', PDO::PARAM_STR);
    $stmt->execute();
    $shippingWaitingCount = (int) $stmt->fetchColumn();

    // 受取確認待ち取引件数（発送済み）
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM buy WHERE transaction_status = :status');
    $stmt->bindValue(':status', '発送済み', PDO::PARAM_STR);
    $stmt->execute();
    $receiptWaitingCount = (int) $stmt->fetchColumn();

    // 最近の未対応一覧（最大10件）
    $stmt = $pdo->prepare("
        SELECT
            'report' AS item_type,
            '違反報告' AS item_label,
            r.report_id AS item_id,
            r.reason AS item_title,
            r.status AS item_status,
            r.created_at AS item_created_at
        FROM reports AS r
        WHERE r.status = :report_status

        UNION ALL

        SELECT
            'inquiry' AS item_type,
            'お問い合わせ' AS item_label,
            i.inquiry_id AS item_id,
            i.subject AS item_title,
            i.status AS item_status,
            i.created_at AS item_created_at
        FROM inquiries AS i
        WHERE i.status = :inquiry_status

        ORDER BY item_created_at DESC
        LIMIT 10
    ");
    $stmt->bindValue(':report_status', 'pending', PDO::PARAM_STR);
    $stmt->bindValue(':inquiry_status', '未対応', PDO::PARAM_STR);
    $stmt->execute();
    $pendingItems = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    error_log('admin dashboard pending items error: ' . $e->getMessage());
}

// 直近6か月（当月を含む）の月ラベルと数値を初期化
$monthLabels = [];
$userData = [];
$goodsData = [];

for ($i = 5; $i >= 0; $i--) {
    $monthLabels[] = date('Y-m', strtotime("-$i months"));
    $userData[] = 0;
    $goodsData[] = 0;
}

// 集計期間の開始日（5か月前の月初）
$startDate = date('Y-m-01', strtotime('-5 months'));

try {
    // ユーザー登録推移（直近6か月）
    $stmt = $pdo->prepare("
        SELECT DATE_FORMAT(created_at, '%Y-%m') AS month, COUNT(*) AS cnt
        FROM users
        WHERE created_at >= :start_date
        GROUP BY DATE_FORMAT(created_at, '%Y-%m')
        ORDER BY month ASC
    ");
    $stmt->bindValue(':start_date', $startDate, PDO::PARAM_STR);
    $stmt->execute();
    $userResults = $stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($userResults as $row) {
        $month = $row['month'];
        $index = array_search($month, $monthLabels, true);
        if ($index !== false) {
            $userData[$index] = (int) $row['cnt'];
        }
    }

    // 商品出品推移（直近6か月）
    $stmt = $pdo->prepare("
        SELECT DATE_FORMAT(listed_at, '%Y-%m') AS month, COUNT(*) AS cnt
        FROM goods
        WHERE listed_at >= :start_date
        GROUP BY DATE_FORMAT(listed_at, '%Y-%m')
        ORDER BY month ASC
    ");
    $stmt->bindValue(':start_date', $startDate, PDO::PARAM_STR);
    $stmt->execute();
    $goodsResults = $stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($goodsResults as $row) {
        $month = $row['month'];
        $index = array_search($month, $monthLabels, true);
        if ($index !== false) {
            $goodsData[$index] = (int) $row['cnt'];
        }
    }
} catch (Throwable $e) {
    error_log('admin dashboard chart error: ' . $e->getMessage());
}

// 最近の活動を取得
$activities = [];

// 1. ユーザー登録
try {
    $stmt = $pdo->prepare("
        SELECT u.created_at AS activity_time,
               'registration' AS activity_type,
               'ユーザー登録' AS activity_label,
               CONCAT('ユーザー「', u.user_name, '」が登録されました') AS activity_content,
               u.user_name AS activity_user
        FROM users AS u
        ORDER BY u.created_at DESC
        LIMIT 15
    ");
    $stmt->execute();
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $activities[] = $row;
    }
} catch (Throwable $e) {
    error_log('admin dashboard activity error (user registration): ' . $e->getMessage());
}

// 2. 商品出品
try {
    $stmt = $pdo->prepare("
        SELECT g.listed_at AS activity_time,
               'listing' AS activity_type,
               '商品出品' AS activity_label,
               CONCAT('商品「', g.goods_name, '」が出品されました') AS activity_content,
               u.user_name AS activity_user
        FROM goods AS g
        JOIN users AS u ON g.seller_id = u.user_id
        ORDER BY g.listed_at DESC
        LIMIT 15
    ");
    $stmt->execute();
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $activities[] = $row;
    }
} catch (Throwable $e) {
    error_log('admin dashboard activity error (goods listing): ' . $e->getMessage());
}

// 3. 購入・取引開始
try {
    $stmt = $pdo->prepare("
        SELECT b.purchased_at AS activity_time,
               'purchase' AS activity_type,
               '購入' AS activity_label,
               CONCAT('商品「', SUBSTRING_INDEX(GROUP_CONCAT(DISTINCT g.goods_name ORDER BY g.goods_name SEPARATOR '、'), ',', 50), '」を含む取引を購入しました') AS activity_content,
               bu.user_name AS activity_user
        FROM buy AS b
        JOIN buy_items AS bi ON bi.transaction_id = b.transaction_id
        JOIN goods AS g ON g.goods_id = bi.goods_id
        JOIN users AS bu ON b.buyer_id = bu.user_id
        GROUP BY b.transaction_id, b.purchased_at, bu.user_name
        ORDER BY b.purchased_at DESC
        LIMIT 15
    ");
    $stmt->execute();
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $activities[] = $row;
    }
} catch (Throwable $e) {
    error_log('admin dashboard activity error (purchase): ' . $e->getMessage());
}

// 4. 取引発送
try {
    $stmt = $pdo->prepare("
        SELECT d.shipped_at AS activity_time,
               'shipping' AS activity_type,
               '発送' AS activity_label,
               CONCAT('取引ID ', d.transaction_id, ' を発送しました') AS activity_content,
               GROUP_CONCAT(DISTINCT u.user_name ORDER BY u.user_name SEPARATOR '、') AS activity_user
        FROM deliveries AS d
        JOIN users AS u ON d.seller_id = u.user_id
        GROUP BY d.transaction_id, d.shipped_at
        ORDER BY d.shipped_at DESC
        LIMIT 15
    ");
    $stmt->execute();
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $activities[] = $row;
    }
} catch (Throwable $e) {
    error_log('admin dashboard activity error (shipping): ' . $e->getMessage());
}

// 5. 取引完了
try {
    $stmt = $pdo->prepare("
        SELECT b.completed_at AS activity_time,
               'completion' AS activity_type,
               '取引完了' AS activity_label,
               CONCAT('取引ID ', b.transaction_id, ' の取引が完了しました') AS activity_content,
               bu.user_name AS activity_user
        FROM buy AS b
        JOIN users AS bu ON b.buyer_id = bu.user_id
        WHERE b.transaction_status = '取引完了'
        ORDER BY b.completed_at DESC
        LIMIT 15
    ");
    $stmt->execute();
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $activities[] = $row;
    }
} catch (Throwable $e) {
    error_log('admin dashboard activity error (completion): ' . $e->getMessage());
}

// 6. アカウント制限の作成・解除
try {
    $stmt = $pdo->prepare("
        SELECT al.logged_at AS activity_time,
               CASE al.action
                   WHEN 'created' THEN 'restriction_created'
                   ELSE 'restriction_revoked'
               END AS activity_type,
               CASE al.action
                   WHEN 'created' THEN '制限設定'
                   ELSE '制限解除'
               END AS activity_label,
               CONCAT('ユーザー「', u.user_name, '」へ',
                      CASE al.action
                          WHEN 'created' THEN '制限を設定'
                          ELSE '制限を解除'
                      END,
                      '（', al.restriction_type, '）') AS activity_content,
               u.user_name AS activity_user
        FROM account_restriction_logs AS al
        JOIN users AS u ON al.user_id = u.user_id
        ORDER BY al.logged_at DESC
        LIMIT 15
    ");
    $stmt->execute();
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $activities[] = $row;
    }
} catch (Throwable $e) {
    error_log('admin dashboard activity error (restriction): ' . $e->getMessage());
}

// 日時を基準に新しい順に並べ替え（NULLの場合は0として扱う）
usort($activities, function ($a, $b) {
    $timeA = $a['activity_time'] ? strtotime($a['activity_time']) : 0;
    $timeB = $b['activity_time'] ? strtotime($b['activity_time']) : 0;
    return $timeB <=> $timeA;
});

    // 最新15件だけを取得
    $activities = array_slice($activities, 0, 15);

    // セキュリティ状況：直近24時間のログイン統計
    $loginStats = [
        'success_24h' => 0,
        'fail_24h' => 0,
    ];
    $recentFailures = [];

    try {
        // 直近24時間のログイン成功件数
        $stmt = $pdo->prepare('
            SELECT COUNT(*) FROM login_logs
            WHERE success = 1 AND attempted_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)
        ');
        $stmt->execute();
        $loginStats['success_24h'] = (int) $stmt->fetchColumn();

        // 直近24時間のログイン失敗件数
        $stmt = $pdo->prepare('
            SELECT COUNT(*) FROM login_logs
            WHERE success = 0 AND attempted_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)
        ');
        $stmt->execute();
        $loginStats['fail_24h'] = (int) $stmt->fetchColumn();

        // 最近のログイン失敗履歴（最大5件）
        $stmt = $pdo->prepare('
            SELECT user_name, attempted_at
            FROM login_logs
            WHERE success = 0
            ORDER BY attempted_at DESC
            LIMIT 5
        ');
        $stmt->execute();
        $recentFailures = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Throwable $e) {
        error_log('admin dashboard security stats error: ' . $e->getMessage());
    }

    require '../../meetory-header.php';
?>

<link rel="stylesheet" href="../assets/css/admin.css?v=<?= filemtime(__DIR__ . '/../assets/css/admin.css') ?>">
<style>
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

/* ユーザー登録推移グラフ直下の数値サマリー */
.main-container.admin-container .user-registration-summary-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
    gap: 14px;
    padding: 20px 24px;
    background-color: #f8fbff;
    border-top: 1px solid #e2ebf5;
    border-bottom: 1px solid #e2ebf5;
    margin: 0;
}

.main-container.admin-container .user-registration-summary-card {
    padding: 16px 18px;
    border: 1px solid #e2ebf5;
    border-radius: 12px;
    background-color: #ffffff;
    box-sizing: border-box;
    display: flex;
    flex-direction: column;
    gap: 4px;
    box-shadow: 0 2px 8px rgba(15, 41, 66, 0.03);
}

.main-container.admin-container .user-registration-summary-card-title {
    margin: 0;
    font-size: 11px;
    font-weight: 700;
    color: #64748b;
    text-transform: uppercase;
    letter-spacing: 0.05em;
}

.main-container.admin-container .user-registration-summary-card-value {
    margin: 0;
    font-size: 20px;
    font-weight: 800;
    color: #0f2942;
    line-height: 1.2;
    word-break: break-all;
}

.main-container.admin-container .user-registration-summary-card-value.placeholder {
    color: #cbd5e1;
    font-weight: 600;
}

.main-container.admin-container .user-registration-summary-card-amount {
    margin: 0;
    font-size: 16px;
    font-weight: 700;
    color: #1a3a5c;
}

.main-container.admin-container .user-registration-summary-card-amount.placeholder {
    color: #cbd5e1;
}

@media (max-width: 768px) {
    .main-container.admin-container .user-registration-summary-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
        padding: 14px 16px;
        gap: 12px;
    }

    .main-container.admin-container .user-registration-summary-card {
        padding: 14px 16px;
        gap: 3px;
    }

    .main-container.admin-container .user-registration-summary-card-value {
        font-size: 18px;
    }

    .main-container.admin-container .user-registration-summary-card-amount {
        font-size: 14px;
    }
}

/* 商品出品推移グラフ直下の数値サマリー */
.main-container.admin-container .goods-listing-summary-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
    gap: 14px;
    padding: 20px 24px;
    background-color: #f8fbff;
    border-top: 1px solid #e2ebf5;
    border-bottom: 1px solid #e2ebf5;
    margin: 0;
}

.main-container.admin-container .goods-listing-summary-card {
    padding: 16px 18px;
    border: 1px solid #e2ebf5;
    border-radius: 12px;
    background-color: #ffffff;
    box-sizing: border-box;
    display: flex;
    flex-direction: column;
    gap: 4px;
    box-shadow: 0 2px 8px rgba(15, 41, 66, 0.03);
}

.main-container.admin-container .goods-listing-summary-card-title {
    margin: 0;
    font-size: 11px;
    font-weight: 700;
    color: #64748b;
    text-transform: uppercase;
    letter-spacing: 0.05em;
}

.main-container.admin-container .goods-listing-summary-card-value {
    margin: 0;
    font-size: 20px;
    font-weight: 800;
    color: #0f2942;
    line-height: 1.2;
    word-break: break-all;
}

.main-container.admin-container .goods-listing-summary-card-value.placeholder {
    color: #cbd5e1;
    font-weight: 600;
}

.main-container.admin-container .goods-listing-summary-card-amount {
    margin: 0;
    font-size: 16px;
    font-weight: 700;
    color: #1a3a5c;
}

.main-container.admin-container .goods-listing-summary-card-amount.placeholder {
    color: #cbd5e1;
}

@media (max-width: 768px) {
    .main-container.admin-container .goods-listing-summary-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
        padding: 14px 16px;
        gap: 12px;
    }

    .main-container.admin-container .goods-listing-summary-card {
        padding: 14px 16px;
        gap: 3px;
    }

    .main-container.admin-container .goods-listing-summary-card-value {
        font-size: 18px;
    }

    .main-container.admin-container .goods-listing-summary-card-amount {
        font-size: 14px;
    }
}

/* 対応が必要な項目 - 統計カード */
.main-container.admin-container .pending-stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 16px;
    margin: 0 0 24px;
}

.main-container.admin-container .admin-stat-card {
    display: block;
    padding: 20px 18px;
    border: 1px solid #e2ebf5;
    border-radius: 12px;
    background-color: #ffffff;
    text-decoration: none;
    color: inherit;
    box-shadow: 0 2px 8px rgba(15, 41, 66, 0.03);
    transition: transform 0.1s, box-shadow 0.1s;
}

.main-container.admin-container .admin-stat-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 16px rgba(15, 41, 66, 0.08);
    border-color: #cbd5e1;
}

.main-container.admin-container .admin-stat-label {
    font-size: 12px;
    font-weight: 700;
    color: #64748b;
    margin: 0 0 8px;
    text-transform: uppercase;
    letter-spacing: 0.05em;
}

.main-container.admin-container .admin-stat-value {
    font-size: 28px;
    font-weight: 800;
    color: #0f2942;
    margin: 0;
    line-height: 1.2;
}

.main-container.admin-container .admin-stat-card-inquiry .admin-stat-value {
    color: #1a3a5c;
}

.main-container.admin-container .admin-stat-card-report .admin-stat-value {
    color: #b42318;
}

.main-container.admin-container .admin-stat-card-shipping .admin-stat-value {
    color: #1a3a5c;
}

.main-container.admin-container .admin-stat-card-receipt .admin-stat-value {
    color: #1a3a5c;
}

/* 対応が必要な項目 - 一覧テーブル */
.main-container.admin-container .admin-pending-subtitle {
    margin: 0 0 12px;
    font-size: 15px;
    font-weight: 800;
    color: #0f2942;
}

.main-container.admin-container .admin-pending-badge {
    display: inline-block;
    padding: 4px 10px;
    border-radius: 6px;
    font-size: 11px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.05em;
}

.main-container.admin-container .admin-pending-badge-report {
    background-color: #fef2f2;
    color: #b42318;
}

.main-container.admin-container .admin-pending-badge-inquiry {
    background-color: #eff6ff;
    color: #1a3a5c;
}

.main-container.admin-container .admin-pending-link {
    font-size: 12px;
    color: #1a3a5c;
    text-decoration: underline;
    text-decoration-color: #cbd5e1;
}

.main-container.admin-container .admin-pending-link:hover {
    text-decoration-color: #1a3a5c;
}

@media (max-width: 768px) {
    .main-container.admin-container .pending-stats-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 12px;
        margin: 0 0 16px;
    }

    .main-container.admin-container .admin-stat-card {
        padding: 16px 14px;
    }

    .main-container.admin-container .admin-stat-label {
        font-size: 11px;
        margin: 0 0 6px;
    }

    .main-container.admin-container .admin-stat-value {
        font-size: 24px;
    }
}
</style>

<main class="main-container admin-container">
    <div class="admin-layout">
        <?php require __DIR__ . '/includes/admin-sidebar.php'; ?>
        <div class="admin-main-content">

    <h1 class="admin-page-title"><?= isset($isSecurity) && $isSecurity ? 'セキュリティ状況' : 'ダッシュボード詳細' ?></h1>

    <div class="auto-update-controls">
        <button id="autoRefreshButton" class="auto-refresh-button">今すぐ更新</button>
        <span id="lastUpdated" class="last-updated"></span>
        <span id="autoRefreshStatus" class="auto-update-status"></span>
    </div>

    <nav class="admin-breadcrumb">
        <a href="index.php">ホーム</a>
        <span class="admin-breadcrumb-separator">›</span>
        <span>ダッシュボード詳細</span>
    </nav>

    <!-- ユーザー登録推移・商品出品推移（グラフグリッド） -->
    <div class="admin-widget-grid">
        <section class="admin-widget">
            <h2 class="admin-widget-title">ユーザー登録推移</h2>
            <div class="admin-chart-container" style="position: relative; height: 300px;">
                <canvas id="userRegistrationChart"></canvas>
            </div>

            <!-- 数値サマリー -->
            <div class="user-registration-summary-grid">
                <div class="user-registration-summary-card">
                    <h3 class="user-registration-summary-card-title">合計登録数</h3>
                    <p id="user-reg-summary-total" class="user-registration-summary-card-value placeholder">―人</p>
                </div>
                <div class="user-registration-summary-card">
                    <h3 class="user-registration-summary-card-title">月平均登録数</h3>
                    <p id="user-reg-summary-average" class="user-registration-summary-card-value placeholder">―人</p>
                </div>
                <div class="user-registration-summary-card">
                    <h3 class="user-registration-summary-card-title">最高登録月</h3>
                    <p id="user-reg-summary-max-month" class="user-registration-summary-card-value placeholder">―</p>
                    <p id="user-reg-summary-max-count" class="user-registration-summary-card-amount placeholder">0人</p>
                </div>
                <div class="user-registration-summary-card">
                    <h3 class="user-registration-summary-card-title">最低登録月</h3>
                    <p id="user-reg-summary-min-month" class="user-registration-summary-card-value placeholder">―</p>
                    <p id="user-reg-summary-min-count" class="user-registration-summary-card-amount placeholder">0人</p>
                </div>
                <div class="user-registration-summary-card">
                    <h3 class="user-registration-summary-card-title">対象月数</h3>
                    <p id="user-reg-summary-months" class="user-registration-summary-card-value placeholder">―か月</p>
                </div>
            </div>
        </section>

        <section class="admin-widget">
            <h2 class="admin-widget-title">商品出品推移</h2>
            <div class="admin-chart-container" style="position: relative; height: 300px;">
                <canvas id="goodsListingChart"></canvas>
            </div>

            <!-- 数値サマリー -->
            <div class="goods-listing-summary-grid">
                <div class="goods-listing-summary-card">
                    <h3 class="goods-listing-summary-card-title">合計出品数</h3>
                    <p id="goods-reg-summary-total" class="goods-listing-summary-card-value placeholder">―点</p>
                </div>
                <div class="goods-listing-summary-card">
                    <h3 class="goods-listing-summary-card-title">月平均出品数</h3>
                    <p id="goods-reg-summary-average" class="goods-listing-summary-card-value placeholder">―点</p>
                </div>
                <div class="goods-listing-summary-card">
                    <h3 class="goods-listing-summary-card-title">最高出品月</h3>
                    <p id="goods-reg-summary-max-month" class="goods-listing-summary-card-value placeholder">―</p>
                    <p id="goods-reg-summary-max-count" class="goods-listing-summary-card-amount placeholder">0点</p>
                </div>
                <div class="goods-listing-summary-card">
                    <h3 class="goods-listing-summary-card-title">最低出品月</h3>
                    <p id="goods-reg-summary-min-month" class="goods-listing-summary-card-value placeholder">―</p>
                    <p id="goods-reg-summary-min-count" class="goods-listing-summary-card-amount placeholder">0点</p>
                </div>
                <div class="goods-listing-summary-card">
                    <h3 class="goods-listing-summary-card-title">対象月数</h3>
                    <p id="goods-reg-summary-months" class="goods-listing-summary-card-value placeholder">―か月</p>
                </div>
            </div>
        </section>
    </div>

<!-- 最近の活動 -->
<section class="admin-widget">
    <h2 class="admin-widget-title">最近の活動</h2>
    <?php if (empty($activities)): ?>
        <p>最近の活動はありません。</p>
    <?php else: ?>
        <table class="admin-activity-table">
            <thead>
                <tr>
                    <th>日時</th>
                    <th>種類</th>
                    <th>内容</th>
                    <th>ユーザー</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($activities as $activity): ?>
                <tr>
                    <td><?= htmlspecialchars(date('Y/m/d H:i', strtotime($activity['activity_time'])), ENT_QUOTES, 'UTF-8') ?></td>
                    <td><span class="admin-activity-badge admin-activity-<?= htmlspecialchars($activity['activity_type'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($activity['activity_label'], ENT_QUOTES, 'UTF-8') ?></span></td>
                    <td><?= htmlspecialchars($activity['activity_content'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars($activity['activity_user'], ENT_QUOTES, 'UTF-8') ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</section>

    <!-- セキュリティ状況 -->
    <section class="admin-widget" id="security-status">
        <h2 class="admin-widget-title">セキュリティ状況</h2>
        <div style="display: flex; gap: 16px; margin: 0 0 16px; flex-wrap: wrap;">
            <div style="flex: 1; min-width: 150px; padding: 16px; border: 1px solid #e2ebf5; border-radius: 12px; background: #f8fbff;">
                <p style="margin: 0 0 6px; font-size: 12px; font-weight: 700; color: #64748b;">直近24時間 ログイン成功</p>
                <p style="margin: 0; font-size: 24px; font-weight: 800; color: #0f766e;" id="loginSuccess24h"><?= (int) $loginStats['success_24h'] ?>件</p>
            </div>
            <div style="flex: 1; min-width: 150px; padding: 16px; border: 1px solid #e2ebf5; border-radius: 12px; background: #f8fbff;">
                <p style="margin: 0 0 6px; font-size: 12px; font-weight: 700; color: #64748b;">直近24時間 ログイン失敗</p>
                <p style="margin: 0; font-size: 24px; font-weight: 800; color: #b42318;" id="loginFail24h"><?= (int) $loginStats['fail_24h'] ?>件</p>
            </div>
        </div>
        <h3 style="margin: 0 0 10px; font-size: 15px; font-weight: 800; color: #0f2942;">最近のログイン失敗履歴</h3>
        <?php if (empty($recentFailures)): ?>
            <p id="securityFailuresEmpty" style="padding: 24px 16px; text-align: center; color: #64748b; font-size: 14px; background: #f8fafc; border-radius: 12px;">ログイン失敗はありません。</p>
        <?php else: ?>
            <table id="securityFailuresTable" style="width: 100%; border-collapse: collapse; background: #ffffff; border: 1px solid #e2e8f0; border-radius: 12px; overflow: hidden;">
                <thead>
                    <tr style="background: #f8fafc;">
                        <th style="padding: 12px 16px; border-bottom: 1px solid #f1f5f9; font-size: 12px; font-weight: 700; color: #64748b; text-align: left;">日時</th>
                        <th style="padding: 12px 16px; border-bottom: 1px solid #f1f5f9; font-size: 12px; font-weight: 700; color: #64748b; text-align: left;">ユーザー名</th>
                    </tr>
                </thead>
                <tbody id="securityFailuresBody">
                    <?php foreach ($recentFailures as $failure): ?>
                    <tr style="border-bottom: 1px solid #f1f5f9;">
                        <td style="padding: 12px 16px; font-size: 13px; color: #334155;"><?= htmlspecialchars(date('Y/m/d H:i', strtotime($failure['attempted_at'])), ENT_QUOTES, 'UTF-8') ?></td>
                        <td style="padding: 12px 16px; font-size: 13px; color: #334155;"><?= htmlspecialchars($failure['user_name'], ENT_QUOTES, 'UTF-8') ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
        </section>

    <!-- 対応が必要な項目 -->
    <section class="admin-widget" id="pending-items-section">
        <h2 class="admin-widget-title">対応が必要な項目</h2>

        <!-- 統計カード -->
        <div class="admin-stats pending-stats-grid">
            <a href="/Meetory/meetory/reports/admin/inquiries.php" class="admin-stat-card admin-stat-card-inquiry">
                <div class="admin-stat-label">未対応のお問い合わせ</div>
                <div class="admin-stat-value" id="pendingInquiriesValue"><?= (int) $pendingInquiries ?>件</div>
            </a>
            <a href="/Meetory/meetory/reports/admin/index.php" class="admin-stat-card admin-stat-card-report">
                <div class="admin-stat-label">未対応の通報</div>
                <div class="admin-stat-value" id="pendingReportsValue"><?= (int) $pendingReports ?>件</div>
            </a>
            <a href="/Meetory/meetory/admin/transaction-list.php?status=購入済み" class="admin-stat-card admin-stat-card-shipping">
                <div class="admin-stat-label">発送待ち取引</div>
                <div class="admin-stat-value" id="pendingShippingValue"><?= (int) $shippingWaitingCount ?>件</div>
            </a>
            <a href="/Meetory/meetory/admin/transaction-list.php?status=発送済み" class="admin-stat-card admin-stat-card-receipt">
                <div class="admin-stat-label">受取確認待ち取引</div>
                <div class="admin-stat-value" id="pendingReceiptValue"><?= (int) $receiptWaitingCount ?>件</div>
            </a>
        </div>

        <!-- 最近の未対応一覧 -->
        <h3 class="admin-pending-subtitle">最近の未対応一覧</h3>
        <?php if (empty($pendingItems)): ?>
            <p id="pendingItemsEmpty" style="padding: 24px 16px; text-align: center; color: #64748b; font-size: 14px; background: #f8fafc; border-radius: 12px;">未対応のお問い合わせ・通報はありません。</p>
        <?php else: ?>
            <table id="pendingItemsTable" style="width: 100%; border-collapse: collapse; background: #ffffff; border: 1px solid #e2e8f0; border-radius: 12px; overflow: hidden;">
                <thead>
                    <tr style="background: #f8fafc;">
                        <th style="padding: 12px 16px; border-bottom: 1px solid #f1f5f9; font-size: 12px; font-weight: 700; color: #64748b; text-align: left;">種別</th>
                        <th style="padding: 12px 16px; border-bottom: 1px solid #f1f5f9; font-size: 12px; font-weight: 700; color: #64748b; text-align: left;">タイトル</th>
                        <th style="padding: 12px 16px; border-bottom: 1px solid #f1f5f9; font-size: 12px; font-weight: 700; color: #64748b; text-align: left;">受付日時</th>
                        <th style="padding: 12px 16px; border-bottom: 1px solid #f1f5f9; font-size: 12px; font-weight: 700; color: #64748b; text-align: left;">ステータス</th>
                        <th style="padding: 12px 16px; border-bottom: 1px solid #f1f5f9; font-size: 12px; font-weight: 700; color: #64748b; text-align: left;">詳細</th>
                    </tr>
                </thead>
                <tbody id="pendingItemsBody">
                    <?php foreach ($pendingItems as $item): ?>
                    <?php
                        $isReport = $item['item_type'] === 'report';
                        if ($isReport) {
                            $statusLabel = $item['item_status'];
                            $link = '/Meetory/meetory/reports/admin/detail.php?report_id=' . (int) $item['item_id'];
                        } else {
                            $statusLabel = $item['item_status'];
                            $link = '/Meetory/meetory/reports/admin/inquiry-detail.php?inquiry_id=' . (int) $item['item_id'];
                        }
                        $createdAt = htmlspecialchars(date('Y/m/d H:i', strtotime($item['item_created_at'])), ENT_QUOTES, 'UTF-8');
                        $statusHtml = htmlspecialchars($statusLabel, ENT_QUOTES, 'UTF-8');
                        $titleHtml = htmlspecialchars($item['item_title'] ?: '(内容なし)', ENT_QUOTES, 'UTF-8');
                        $typeLabel = htmlspecialchars($item['item_label'], ENT_QUOTES, 'UTF-8');
                    ?>
                    <tr style="border-bottom: 1px solid #f1f5f9;">
                        <td style="padding: 12px 16px; font-size: 13px; color: #334155;">
                            <span class="admin-pending-badge admin-pending-badge-<?= $isReport ? 'report' : 'inquiry' ?>"><?= $typeLabel ?></span>
                        </td>
                        <td style="padding: 12px 16px; font-size: 13px; color: #334155;"><?= $titleHtml ?></td>
                        <td style="padding: 12px 16px; font-size: 13px; color: #334155;"><?= $createdAt ?></td>
                        <td style="padding: 12px 16px; font-size: 13px; color: #334155;"><?= $statusHtml ?></td>
                        <td style="padding: 12px 16px; font-size: 13px; color: #334155;">
                            <a href="<?= htmlspecialchars($link, ENT_QUOTES, 'UTF-8') ?>" class="admin-pending-link">詳細</a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </section>

        </div>
    </div>
</main>

<?php require '../../meetory-footer.php'; ?>

<script
    src="https://cdn.jsdelivr.net/npm/chart.js@3.9.1/dist/chart.min.js"
    defer
></script>
<script>
    const userChartLabels = <?= json_encode($monthLabels, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    const userChartData = <?= json_encode($userData, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    const goodsChartLabels = <?= json_encode($monthLabels, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    const goodsChartData = <?= json_encode($goodsData, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
</script>
<script src="../assets/js/admin.js?v=<?= filemtime(__DIR__ . '/../assets/js/admin.js') ?>" defer></script>
