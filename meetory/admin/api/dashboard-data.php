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

$response = [
    'success' => false,
    'stats' => [
        'total_users' => 0,
        'total_goods' => 0,
        'total_transactions' => 0,
        'completed_transactions' => 0
    ],
    'prev_stats' => [
        'total_users' => 0,
        'total_goods' => 0,
        'total_transactions' => 0,
        'completed_transactions' => 0
    ],
    'charts' => [
        'user_registrations' => [],
        'goods_listings' => []
    ],
    'activities' => [],
    'updated_at' => date('Y-m-d H:i:s')
];

try {
    // 統計情報取得（index.php から移植）
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM users');
    $stmt->execute();
    $response['stats']['total_users'] = (int) $stmt->fetchColumn();

    $stmt = $pdo->prepare('SELECT COUNT(*) FROM goods');
    $stmt->execute();
    $response['stats']['total_goods'] = (int) $stmt->fetchColumn();

    $stmt = $pdo->prepare('SELECT COUNT(*) FROM buy');
    $stmt->execute();
    $response['stats']['total_transactions'] = (int) $stmt->fetchColumn();

    $stmt = $pdo->prepare('SELECT COUNT(*) FROM buy WHERE transaction_status = :status');
    $stmt->bindValue(':status', '取引完了', PDO::PARAM_STR);
    $stmt->execute();
    $response['stats']['completed_transactions'] = (int) $stmt->fetchColumn();

    // 前月末までの累計値（統計カード前月比用）
    $last_month_end = date('Y-m-t 23:59:59', strtotime('last day of last month'));
    try {
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM users WHERE created_at <= :end');
        $stmt->bindValue(':end', $last_month_end, PDO::PARAM_STR);
        $stmt->execute();
        $response['prev_stats']['total_users'] = (int) $stmt->fetchColumn();

        $stmt = $pdo->prepare('SELECT COUNT(*) FROM goods WHERE listed_at <= :end');
        $stmt->bindValue(':end', $last_month_end, PDO::PARAM_STR);
        $stmt->execute();
        $response['prev_stats']['total_goods'] = (int) $stmt->fetchColumn();

        $stmt = $pdo->prepare('SELECT COUNT(*) FROM buy WHERE purchased_at <= :end');
        $stmt->bindValue(':end', $last_month_end, PDO::PARAM_STR);
        $stmt->execute();
        $response['prev_stats']['total_transactions'] = (int) $stmt->fetchColumn();

        $stmt = $pdo->prepare('SELECT COUNT(*) FROM buy WHERE transaction_status = :status AND completed_at <= :end');
        $stmt->bindValue(':status', '取引完了', PDO::PARAM_STR);
        $stmt->bindValue(':end', $last_month_end, PDO::PARAM_STR);
        $stmt->execute();
        $response['prev_stats']['completed_transactions'] = (int) $stmt->fetchColumn();
    } catch (Throwable $e) {
        error_log('admin dashboard API prev stats error: ' . $e->getMessage());
    }

    // 月間比較データ（今月 vs 前月）
    $monthlyComparison = [];
    $items = [
        'user_registrations'   => ['label' => '新規ユーザー登録数',   'table' => 'users',       'date_column' => 'created_at'],
        'goods_listings'       => ['label' => '商品出品数',           'table' => 'goods',       'date_column' => 'listed_at'],
        'purchases'            => ['label' => '購入件数',             'table' => 'buy',         'date_column' => 'purchased_at'],
        'inquiries'            => ['label' => 'お問い合わせ件数',     'table' => 'inquiries',   'date_column' => 'created_at'],
        'reports'              => ['label' => '通報件数',             'table' => 'reports',     'date_column' => 'created_at'],
    ];

    $this_month_start = date('Y-m-01');
    $this_month_end   = date('Y-m-t 23:59:59');
    $last_month_start = date('Y-m-01', strtotime('first day of last month'));

    try {
        foreach ($items as $key => $item) {
            $table   = $item['table'];
            $column  = $item['date_column'];

            // 今月の件数
            $stmt = $pdo->prepare(
                'SELECT COUNT(*) FROM ' . $table . ' WHERE ' . $column . ' >= :this_start AND ' . $column . ' <= :this_end'
            );
            $stmt->bindValue(':this_start', $this_month_start, PDO::PARAM_STR);
            $stmt->bindValue(':this_end',   $this_month_end,   PDO::PARAM_STR);
            $stmt->execute();
            $current = (int) $stmt->fetchColumn();

            // 前月の件数
            $stmt = $pdo->prepare(
                'SELECT COUNT(*) FROM ' . $table . ' WHERE ' . $column . ' >= :last_start AND ' . $column . ' <= :last_end'
            );
            $stmt->bindValue(':last_start', $last_month_start, PDO::PARAM_STR);
            $stmt->bindValue(':last_end',   $last_month_end,   PDO::PARAM_STR);
            $stmt->execute();
            $previous = (int) $stmt->fetchColumn();

            // 前月比計算
            if ($previous > 0) {
                $change_percent = round(($current - $previous) / $previous * 100, 1);
                $direction = $current > $previous ? 'up' : ($current < $previous ? 'down' : 'flat');
            } else {
                $change_percent = null;
                $direction = $current > 0 ? 'up' : 'flat';
            }

            $monthlyComparison[$key] = [
                'label'           => $item['label'],
                'current'         => $current,
                'previous'        => $previous,
                'change_percent'  => $change_percent,
                'direction'       => $direction,
            ];
        }
    } catch (Throwable $e) {
        error_log('admin dashboard API monthly comparison error: ' . $e->getMessage());
    }

    $response['monthly_comparison'] = $monthlyComparison;

    // チャートデータ取得（dashboard.php から移植）
    // 直近6か月分の年月ラベルを必ず生成（古い月から新しい月へ）
    $monthLabels = [];
    for ($i = 5; $i >= 0; $i--) {
        $monthLabels[] = date('Y-m', strtotime("-$i months"));
    }

    $startDate = date('Y-m-01', strtotime('-5 months'));

    // データがない月も0として含めるよう、あらかじめ6か月分を0で初期化
    $userData = [];
    foreach ($monthLabels as $month) {
        $userData[] = [
            'month' => $month,
            'count' => 0
        ];
    }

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
    // SQL結果を対応する月のカウントに上書き
    foreach ($userResults as $row) {
        $month = $row['month'];
        $index = array_search($month, $monthLabels, true);
        if ($index !== false) {
            $userData[$index]['count'] = (int) $row['cnt'];
        }
    }
    $response['charts']['user_registrations'] = $userData;

    $goodsData = [];
    foreach ($monthLabels as $month) {
        $goodsData[] = [
            'month' => $month,
            'count' => 0
        ];
    }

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
    // SQL結果を対応する月のカウントに上書き
    foreach ($goodsResults as $row) {
        $month = $row['month'];
        $index = array_search($month, $monthLabels, true);
        if ($index !== false) {
            $goodsData[$index]['count'] = (int) $row['cnt'];
        }
    }
    $response['charts']['goods_listings'] = $goodsData;

    // 最近の活動履歴取得（dashboard.php から移植）
    $activities = [];

    // 1. ユーザー登録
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

    // 2. 商品出品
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

    // 3. 購入・取引開始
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

    // 4. 取引発送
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

    // 5. 取引完了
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

    // 6. アカウント制限の作成・解除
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

    // 日時を基準に新しい順に並べ替え（NULLの場合は0として扱う）
    usort($activities, function ($a, $b) {
        $timeA = $a['activity_time'] ? strtotime($a['activity_time']) : 0;
        $timeB = $b['activity_time'] ? strtotime($b['activity_time']) : 0;
        return $timeB <=> $timeA;
    });

    // 最新15件だけを取得
    $activities = array_slice($activities, 0, 15);
    $response['activities'] = $activities;

    // 未対応の通報・お問い合わせ件数
    $pendingReports = 0;
    $pendingInquiries = 0;
    $pendingShipping = 0;
    $pendingReceipt = 0;
    try {
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM reports WHERE status = :status');
        $stmt->bindValue(':status', 'pending', PDO::PARAM_STR);
        $stmt->execute();
        $pendingReports = (int) $stmt->fetchColumn();

        $stmt = $pdo->prepare('SELECT COUNT(*) FROM inquiries WHERE status = :status');
        $stmt->bindValue(':status', '未対応', PDO::PARAM_STR);
        $stmt->execute();
        $pendingInquiries = (int) $stmt->fetchColumn();

        // 発送待ち取引件数（購入済み）
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM buy WHERE transaction_status = :status');
        $stmt->bindValue(':status', '購入済み', PDO::PARAM_STR);
        $stmt->execute();
        $pendingShipping = (int) $stmt->fetchColumn();

        // 受取確認待ち取引件数（発送済み）
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM buy WHERE transaction_status = :status');
        $stmt->bindValue(':status', '発送済み', PDO::PARAM_STR);
        $stmt->execute();
        $pendingReceipt = (int) $stmt->fetchColumn();
    } catch (Throwable $e) {
        error_log('admin dashboard API pending count error: ' . $e->getMessage());
    }

    // 最近の未対応一覧（最大5件）
    $pendingItems = [];
    try {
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
            LIMIT 5
        ");
        $stmt->bindValue(':report_status', 'pending', PDO::PARAM_STR);
        $stmt->bindValue(':inquiry_status', '未対応', PDO::PARAM_STR);
        $stmt->execute();
        $pendingItems = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Throwable $e) {
        error_log('admin dashboard API pending items error: ' . $e->getMessage());
    }

    $response['pending_reports'] = $pendingReports;
    $response['pending_inquiries'] = $pendingInquiries;
    $response['pending_shipping'] = $pendingShipping;
    $response['pending_receipt'] = $pendingReceipt;
    $response['pending_items'] = $pendingItems;

    // 最近の管理者操作ログ（最大5件）
    $operationLogs = [];
    $actionTypeLabels = [
        'goods_delete' => '商品削除',
        'goods_publish_stop' => '商品公開停止',
        'goods_publish_resume' => '商品公開再開',
        'inquiry_reply' => 'お問い合わせ返信',
        'inquiry_status_change' => 'お問い合わせステータス変更',
        'restriction_create' => 'アカウント利用制限',
        'restriction_revoke' => 'アカウント利用制限解除',
        'report_status_change' => '違反報告ステータス変更',
    ];
    try {
        $stmt = $pdo->prepare('
            SELECT
                l.log_id,
                u.user_name AS admin_name,
                l.action_type,
                l.target_type,
                l.target_id,
                l.details,
                l.created_at
            FROM admin_operation_logs AS l
            LEFT JOIN users AS u ON u.user_id = l.admin_id
            ORDER BY l.created_at DESC, l.log_id DESC
            LIMIT 5
        ');
        $stmt->execute();
        $operationLogResults = $stmt->fetchAll(PDO::FETCH_ASSOC);
        foreach ($operationLogResults as $log) {
            $adminName = $log['admin_name'] !== null && $log['admin_name'] !== ''
                ? $log['admin_name']
                : '削除済みユーザー';
            $actionTypeLabel = $actionTypeLabels[$log['action_type']] ?? $log['action_type'];
            $targetType = $log['target_type'] !== null && $log['target_type'] !== ''
                ? $log['target_type']
                : '－';
            $targetId = $log['target_id'] !== null ? (int) $log['target_id'] : '－';
            $details = $log['details'] !== null && $log['details'] !== ''
                ? $log['details']
                : '－';
            $createdAt = date('Y-m-d H:i:s', strtotime($log['created_at']));
            $operationLogs[] = [
                'log_id' => (int) $log['log_id'],
                'admin_name' => $adminName,
                'action_type_label' => $actionTypeLabel,
                'target_type' => $targetType,
                'target_id' => $targetId,
                'details' => $details,
                'created_at' => $createdAt,
            ];
        }
    } catch (Throwable $e) {
        error_log('admin dashboard API operation logs error: ' . $e->getMessage());
    }

    $response['operation_logs'] = $operationLogs;

    // セキュリティ情報：直近24時間のログイン統計と最近の失敗履歴
    $loginStats = [
        'success_24h' => 0,
        'fail_24h' => 0,
    ];
    $recentFailures = [];
    try {
        $stmt = $pdo->prepare('
            SELECT COUNT(*) FROM login_logs
            WHERE success = 1 AND attempted_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)
        ');
        $stmt->execute();
        $loginStats['success_24h'] = (int) $stmt->fetchColumn();

        $stmt = $pdo->prepare('
            SELECT COUNT(*) FROM login_logs
            WHERE success = 0 AND attempted_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)
        ');
        $stmt->execute();
        $loginStats['fail_24h'] = (int) $stmt->fetchColumn();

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
        error_log('admin dashboard API security stats error: ' . $e->getMessage());
    }

    $response['login_stats'] = $loginStats;
    $response['recent_failures'] = $recentFailures;

    $response['success'] = true;

} catch (Throwable $e) {
    error_log('admin dashboard API error: ' . $e->getMessage());
    http_response_code(500);
    $response = [
        'success' => false,
        'error' => 'データの取得に失敗しました。'
    ];
}

echo json_encode($response, JSON_UNESCAPED_UNICODE);
exit;
