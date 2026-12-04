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

// キャンセル済みステータス（既存コードと整合）
$cancelledStatus = 'キャンセル済み';

// 取引完了ステータス（想定運営収益集計用）
$completedStatus = '取引完了';

// リクエストパラメータの取得
$start_date_raw = $_GET['sales_start_date'] ?? '';
$end_date_raw   = $_GET['sales_end_date'] ?? '';

// 日付検証
$start_date = null;
$end_date   = null;

if ($start_date_raw !== '' || $end_date_raw !== '') {
    // 片方のみ指定されている場合はエラー
    if ($start_date_raw === '' || $end_date_raw === '') {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'error' => '開始日と終了日の両方を指定してください。'
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    // 日付形式の検証（YYYY-MM-DD）
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $start_date_raw) ||
        !preg_match('/^\d{4}-\d{2}-\d{2}$/', $end_date_raw)) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'error' => '日付形式が不正です。'
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $start_date = $start_date_raw;
    $end_date   = $end_date_raw;

    // 実在する日付か検証
    $start_parts = explode('-', $start_date_raw);
    $end_parts = explode('-', $end_date_raw);
    if (!checkdate((int)$start_parts[1], (int)$start_parts[2], (int)$start_parts[0]) ||
        !checkdate((int)$end_parts[1], (int)$end_parts[2], (int)$end_parts[0])) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'error' => '存在しない日付が指定されています。'
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    // 開始日が終了日より後の場合はエラー
    if ($start_date > $end_date) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'error' => '開始日は終了日より前の日付を指定してください。'
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }
}

// 期間設定
if ($start_date !== null && $end_date !== null) {
    // 指定期間：開始日から終了日（当日含む）まで
    $period_start = $start_date;
    $period_end   = $end_date . ' 23:59:59';

    // 前期間：指定期間と同じ日数の直前期間
    $startDateTime = new DateTime($start_date);
    $endDateTime   = new DateTime($end_date);
    $interval      = $startDateTime->diff($endDateTime);
    $inclusiveDays = $interval->days + 1; // 開始日と終了日の両方を含む日数

    $prevStartDateTime = clone $startDateTime;
    $prevStartDateTime->sub(new DateInterval("P{$inclusiveDays}D"));
    $prevEndDateTime   = clone $endDateTime;
    $prevEndDateTime->sub(new DateInterval("P{$inclusiveDays}D"));

    $prev_start = $prevStartDateTime->format('Y-m-d');
    $prev_end   = $prevEndDateTime->format('Y-m-d');
    $prev_period_start = $prev_start;
    $prev_period_end   = $prev_end . ' 23:59:59';

    $period_label_start = $start_date;
    $period_label_end   = $end_date;
} else {
    // 日付未指定：直近6か月（当月を含む）
    $period_start = date('Y-m-01', strtotime('-5 months'));
    $period_end   = date('Y-m-t 23:59:59');

    // 前期間：直近6か月より前の6か月
    $prev_start = date('Y-m-01', strtotime('-11 months'));
    $prev_end   = date('Y-m-t 23:59:59', strtotime('-6 months'));

    $period_label_start = $period_start;
    $period_label_end   = date('Y-m-t');

    $monthLabels = [];
    for ($i = 5; $i >= 0; $i--) {
        $monthLabels[] = date('Y-m', strtotime("-$i months"));
    }
}

try {
    // 総売上（キャンセル済み除外、total_price SUM）
    $stmt = $pdo->prepare("
        SELECT COALESCE(SUM(total_price), 0) AS total_amount
        FROM buy
        WHERE purchased_at >= :period_start
          AND purchased_at <= :period_end
          AND transaction_status != :cancelled_status
    ");
    $stmt->bindValue(':period_start', $period_start, PDO::PARAM_STR);
    $stmt->bindValue(':period_end',   $period_end,   PDO::PARAM_STR);
    $stmt->bindValue(':cancelled_status', $cancelledStatus, PDO::PARAM_STR);
    $stmt->execute();
    $total_sales = (int) $stmt->fetchColumn();

    // 売上対象取引件数（キャンセル済み除外）
    $stmt = $pdo->prepare("
        SELECT COUNT(*)
        FROM buy
        WHERE purchased_at >= :period_start
          AND purchased_at <= :period_end
          AND transaction_status != :cancelled_status
    ");
    $stmt->bindValue(':period_start', $period_start, PDO::PARAM_STR);
    $stmt->bindValue(':period_end',   $period_end,   PDO::PARAM_STR);
    $stmt->bindValue(':cancelled_status', $cancelledStatus, PDO::PARAM_STR);
    $stmt->execute();
    $transaction_count = (int) $stmt->fetchColumn();

    // 平均取引金額
    $average_amount = $transaction_count > 0
        ? (int) round($total_sales / $transaction_count)
        : 0;

    // キャンセル件数
    $stmt = $pdo->prepare("
        SELECT COUNT(*)
        FROM buy
        WHERE purchased_at >= :period_start
          AND purchased_at <= :period_end
          AND transaction_status = :cancelled_status
    ");
    $stmt->bindValue(':period_start', $period_start, PDO::PARAM_STR);
    $stmt->bindValue(':period_end',   $period_end,   PDO::PARAM_STR);
    $stmt->bindValue(':cancelled_status', $cancelledStatus, PDO::PARAM_STR);
    $stmt->execute();
    $cancel_count = (int) $stmt->fetchColumn();

    // キャンセル率（母数：期間内の購入取引総数＝キャンセル済み含む）
    $stmt = $pdo->prepare("
        SELECT COUNT(*)
        FROM buy
        WHERE purchased_at >= :period_start
          AND purchased_at <= :period_end
    ");
    $stmt->bindValue(':period_start', $period_start, PDO::PARAM_STR);
    $stmt->bindValue(':period_end',   $period_end,   PDO::PARAM_STR);
    $stmt->execute();
    $total_transactions = (int) $stmt->fetchColumn();

    $cancel_rate = $total_transactions > 0
        ? (int) round($cancel_count / $total_transactions * 100)
        : 0;

    // 月別売上推移（購入日時 basd、キャンセル済み除外、total_price SUM）
    $monthlySalesData = [];

    // 期間内の全月を先に用意（売上0円の月も含める）
    if ($start_date !== null && $end_date !== null) {
        $currentMonth = new DateTime($start_date . ' first day of this month');
        $endMonth     = new DateTime($end_date . ' first day of this month');
        while ($currentMonth <= $endMonth) {
            $monthlySalesData[] = [
                'month' => $currentMonth->format('Y-m'),
                'amount' => 0,
                'count' => 0
            ];
            $currentMonth->modify('first day of next month');
        }
    } else {
        foreach ($monthLabels as $month) {
            $monthlySalesData[] = ['month' => $month, 'amount' => 0, 'count' => 0];
        }
    }

    try {
        $stmt = $pdo->prepare("
            SELECT DATE_FORMAT(purchased_at, '%Y-%m') AS month,
                   COALESCE(SUM(total_price), 0) AS total_amount,
                   COUNT(*) AS txn_count
            FROM buy
            WHERE purchased_at >= :period_start
              AND purchased_at <= :period_end
              AND transaction_status != :cancelled_status
            GROUP BY DATE_FORMAT(purchased_at, '%Y-%m')
            ORDER BY month ASC
        ");
        $stmt->bindValue(':period_start', $period_start, PDO::PARAM_STR);
        $stmt->bindValue(':period_end',   $period_end,   PDO::PARAM_STR);
        $stmt->bindValue(':cancelled_status', $cancelledStatus, PDO::PARAM_STR);
        $stmt->execute();
        $monthlyResults = $stmt->fetchAll(PDO::FETCH_ASSOC);
        foreach ($monthlyResults as $row) {
            foreach ($monthlySalesData as &$msd) {
                if ($msd['month'] === $row['month']) {
                    $msd['amount'] = (int) $row['total_amount'];
                    $msd['count'] = (int) $row['txn_count'];
                    break;
                }
            }
        }
        unset($msd);
    } catch (Throwable $e) {
        error_log('admin sales-data monthly sales error: ' . $e->getMessage());
    }

    // 前期間比較：売上金額
    $prev_total_sales = 0;
    try {
        $stmt = $pdo->prepare("
            SELECT COALESCE(SUM(total_price), 0) AS total_amount
            FROM buy
            WHERE purchased_at >= :prev_start
              AND purchased_at <= :prev_end
              AND transaction_status != :cancelled_status
        ");
        $stmt->bindValue(':prev_start', $prev_start, PDO::PARAM_STR);
        $stmt->bindValue(':prev_end',   $prev_end,   PDO::PARAM_STR);
        $stmt->bindValue(':cancelled_status', $cancelledStatus, PDO::PARAM_STR);
        $stmt->execute();
        $prev_total_sales = (int) $stmt->fetchColumn();
    } catch (Throwable $e) {
        error_log('admin sales-data prev sales error: ' . $e->getMessage());
    }

    // 前期間比較：取引件数
    $prev_transaction_count = 0;
    try {
        $stmt = $pdo->prepare("
            SELECT COUNT(*)
            FROM buy
            WHERE purchased_at >= :prev_start
              AND purchased_at <= :prev_end
              AND transaction_status != :cancelled_status
        ");
        $stmt->bindValue(':prev_start', $prev_start, PDO::PARAM_STR);
        $stmt->bindValue(':prev_end',   $prev_end,   PDO::PARAM_STR);
        $stmt->bindValue(':cancelled_status', $cancelledStatus, PDO::PARAM_STR);
        $stmt->execute();
        $prev_transaction_count = (int) $stmt->fetchColumn();
    } catch (Throwable $e) {
        error_log('admin sales-data prev count error: ' . $e->getMessage());
    }

    // 想定運営収益（completed_at基準、取引完了のみ、total_priceの10%を各取引四捨五入して合計）
    $operating_revenue = 0;
    try {
        $stmt = $pdo->prepare("
            SELECT COALESCE(SUM(ROUND(total_price * 0.10)), 0) AS operating_revenue
            FROM buy
            WHERE completed_at >= :period_start
              AND completed_at <= :period_end
              AND transaction_status = :completed_status
        ");
        $stmt->bindValue(':period_start', $period_start, PDO::PARAM_STR);
        $stmt->bindValue(':period_end',   $period_end,   PDO::PARAM_STR);
        $stmt->bindValue(':completed_status', $completedStatus, PDO::PARAM_STR);
        $stmt->execute();
        $operating_revenue = (int) $stmt->fetchColumn();
    } catch (Throwable $e) {
        error_log('admin sales-data operating revenue error: ' . $e->getMessage());
    }

} catch (Throwable $e) {
    error_log('admin sales-data error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'データの取得に失敗しました。'
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

// 前期間比較の増減率計算
$sales_change_percent = $prev_total_sales > 0
    ? round(($total_sales - $prev_total_sales) / $prev_total_sales * 100, 1)
    : ($total_sales > 0 ? 100.0 : 0.0);

$count_change_percent = $prev_transaction_count > 0
    ? round(($transaction_count - $prev_transaction_count) / $prev_transaction_count * 100, 1)
    : ($transaction_count > 0 ? 100.0 : 0.0);

$response = [
    'success' => true,
    'period' => [
        'start' => $period_label_start,
        'end'   => $period_label_end
    ],
    'total_sales'        => $total_sales,
    'transaction_count'  => $transaction_count,
    'average_amount'     => $average_amount,
    'cancel_count'       => $cancel_count,
    'cancel_rate'        => $cancel_rate,
    'operating_revenue'  => $operating_revenue,
    'monthly_sales'      => $monthlySalesData,
    'comparison' => [
        'total_sales' => [
            'current' => $total_sales,
            'previous' => $prev_total_sales,
            'change_percent' => $sales_change_percent,
            'direction' => $total_sales > $prev_total_sales ? 'up' : ($total_sales < $prev_total_sales ? 'down' : 'flat')
        ],
        'transaction_count' => [
            'current' => $transaction_count,
            'previous' => $prev_transaction_count,
            'change_percent' => $count_change_percent,
            'direction' => $transaction_count > $prev_transaction_count ? 'up' : ($transaction_count < $prev_transaction_count ? 'down' : 'flat')
        ]
    ],
    'updated_at' => date('Y-m-d H:i:s')
];

echo json_encode($response, JSON_UNESCAPED_UNICODE);
exit;
