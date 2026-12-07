<?php

// セッションを開始（admin-auth.php と整合させるため）
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

// JSONレスポンスを返す
header('Content-Type: application/json; charset=utf-8');

// 未ログインチェック
if (
    empty($_SESSION['user_id']) ||
    (int) $_SESSION['user_id'] <= 0
) {
    http_response_code(401);
    echo json_encode([
        'success' => false,
        'error' => 'ログインが必要です。'
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

// 管理者権限チェック
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    http_response_code(403);
    echo json_encode([
        'success' => false,
        'error' => '管理者権限が必要です。'
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

// 管理者認証を共通化
require_once __DIR__ . '/../includes/admin-auth.php';

$pdo = getPDO();

// 直近6か月（当月を含む）の月ラベルを生成（古い月から新しい月へ）
$monthLabels = [];
for ($i = 5; $i >= 0; $i--) {
    $monthLabels[] = date('Y-m', strtotime("-$i months"));
}

// 集計期間の開始日（5か月前の月初）
$startDate = date('Y-m-01', strtotime('-5 months'));

// すべて0で初期化（データがない月も0として表示）
$monthlyViewData = [];
foreach ($monthLabels as $month) {
    $monthlyViewData[] = ['month' => $month, 'count' => 0];
}

// 閲覧履歴レコード数
$totalViewCount = 0;
try {
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM browsing_history');
    $stmt->execute();
    $totalViewCount = (int) $stmt->fetchColumn();
} catch (Throwable $e) {
    error_log('browsing-analysis-api total count error: ' . $e->getMessage());
}

// 閲覧ユーザー数（ユニークユーザー数）
$uniqueUserCount = 0;
try {
    $stmt = $pdo->prepare('SELECT COUNT(DISTINCT user_id) FROM browsing_history');
    $stmt->execute();
    $uniqueUserCount = (int) $stmt->fetchColumn();
} catch (Throwable $e) {
    error_log('browsing-analysis-api unique user count error: ' . $e->getMessage());
}

// 日別・月別の閲覧履歴推移（直近6か月）
try {
    $stmt = $pdo->prepare("
        SELECT DATE_FORMAT(viewed_at, '%Y-%m') AS month, COUNT(*) AS cnt
        FROM browsing_history
        WHERE viewed_at >= :start_date
        GROUP BY DATE_FORMAT(viewed_at, '%Y-%m')
        ORDER BY month ASC
    ");
    $stmt->bindValue(':start_date', $startDate, PDO::PARAM_STR);
    $stmt->execute();
    $monthlyResults = $stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($monthlyResults as $row) {
        $month = $row['month'];
        $index = array_search($month, $monthLabels, true);
        if ($index !== false) {
            $monthlyViewData[$index]['count'] = (int) $row['cnt'];
        }
    }
} catch (Throwable $e) {
    error_log('browsing-analysis-api monthly view error: ' . $e->getMessage());
}

// 商品別閲覧ユーザー数ランキング TOP10
$productViewRankingData = [];
try {
    $stmt = $pdo->prepare("
        SELECT bh.goods_id, g.goods_name, COUNT(DISTINCT bh.user_id) AS view_user_count
        FROM browsing_history AS bh
        INNER JOIN goods AS g ON bh.goods_id = g.goods_id
        GROUP BY bh.goods_id, g.goods_name
        ORDER BY view_user_count DESC, bh.goods_id ASC
        LIMIT 10
    ");
    $stmt->execute();
    $productResults = $stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($productResults as $row) {
        $productViewRankingData[] = [
            'goods_id' => (int) $row['goods_id'],
            'goods_name' => $row['goods_name'] ?: '商品名取得不可',
            'view_user_count' => (int) $row['view_user_count']
        ];
    }
} catch (Throwable $e) {
    error_log('browsing-analysis-api product ranking error: ' . $e->getMessage());
}

// ユーザー別閲覧商品数ランキング TOP10
$userViewRankingData = [];
try {
    $stmt = $pdo->prepare("
        SELECT bh.user_id, u.user_name, COUNT(DISTINCT bh.goods_id) AS view_goods_count
        FROM browsing_history AS bh
        INNER JOIN users AS u ON bh.user_id = u.user_id
        GROUP BY bh.user_id, u.user_name
        ORDER BY view_goods_count DESC, bh.user_id ASC
        LIMIT 10
    ");
    $stmt->execute();
    $userResults = $stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($userResults as $row) {
        $userViewRankingData[] = [
            'user_id' => (int) $row['user_id'],
            'user_name' => $row['user_name'] ?: 'ユーザー名取得不可',
            'view_goods_count' => (int) $row['view_goods_count']
        ];
    }
} catch (Throwable $e) {
    error_log('browsing-analysis-api user ranking error: ' . $e->getMessage());
}

// 商品販売状態別の閲覧履歴集計
$salesStatusViewData = [];
try {
    $stmt = $pdo->prepare("
        SELECT
            SUM(CASE WHEN g.is_sold = 1 THEN 1 ELSE 0 END) AS sold_count,
            SUM(CASE WHEN g.is_sold = 0 AND g.is_active = 1 THEN 1 ELSE 0 END) AS active_count,
            SUM(CASE WHEN g.is_sold = 0 AND g.is_active = 0 THEN 1 ELSE 0 END) AS inactive_count
        FROM browsing_history AS bh
        INNER JOIN goods AS g ON bh.goods_id = g.goods_id
    ");
    $stmt->execute();
    $statusRow = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($statusRow) {
        $salesStatusViewData = [
            ['label' => '販売中', 'count' => (int) ($statusRow['active_count'] ?? 0)],
            ['label' => '売却済み', 'count' => (int) ($statusRow['sold_count'] ?? 0)],
            ['label' => '出品停止', 'count' => (int) ($statusRow['inactive_count'] ?? 0)]
        ];
    }
} catch (Throwable $e) {
    error_log('browsing-analysis-api sales status error: ' . $e->getMessage());
}

$response = [
    'success' => true,
    'totalViewCount' => $totalViewCount,
    'uniqueUserCount' => $uniqueUserCount,
    'monthLabels' => $monthLabels,
    'monthlyViewData' => $monthlyViewData,
    'productViewRankingData' => $productViewRankingData,
    'userViewRankingData' => $userViewRankingData,
    'salesStatusViewData' => $salesStatusViewData,
    'updated_at' => date('Y-m-d H:i:s')
];

echo json_encode($response, JSON_UNESCAPED_UNICODE);
exit;
