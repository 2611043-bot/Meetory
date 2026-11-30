<?php

require_once __DIR__ . '/../../admin/includes/admin-auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('不正なアクセスです。');
}

$csrf_token = $_POST['csrf_token'] ?? '';
if (
    !is_string($csrf_token) ||
    empty($_SESSION['csrf_token']) ||
    !is_string($_SESSION['csrf_token']) ||
    !hash_equals($_SESSION['csrf_token'], $csrf_token)
) {
    http_response_code(403);
    exit('不正なリクエストです。');
}

$report_id = filter_input(INPUT_POST, 'report_id', FILTER_VALIDATE_INT);
if ($report_id === false || $report_id === null || $report_id <= 0) {
    http_response_code(400);
    exit('通報IDが正しくありません。');
}

$status = $_POST['status'] ?? '';
if (!is_string($status) || !isValidReportStatus($status)) {
    http_response_code(400);
    exit('対応状況が正しくありません。');
}

$pdo = getPDO();

$stmt = $pdo->prepare('SELECT 1 FROM reports WHERE report_id = ? LIMIT 1');
$stmt->execute([$report_id]);
if (!$stmt->fetchColumn()) {
    http_response_code(404);
    exit('通報が見つかりません。');
}

// 変更前のステータスを取得
$stmt = $pdo->prepare('SELECT status FROM reports WHERE report_id = ? LIMIT 1');
$stmt->execute([$report_id]);
$oldStatusRow = $stmt->fetch(PDO::FETCH_ASSOC);
$oldStatus = $oldStatusRow['status'] ?? '';

try {
    $stmt = $pdo->prepare(
        'UPDATE reports
         SET status = :status, updated_at = CURRENT_TIMESTAMP
         WHERE report_id = :report_id'
    );
    $stmt->execute([
        ':status'    => $status,
        ':report_id' => $report_id,
    ]);

    if ($stmt->rowCount() === 0) {
        http_response_code(400);
        exit('対応状況の更新に失敗しました。');
    }

    // 管理者操作履歴を記録
    createAdminOperationLog(
        (int) $_SESSION['user_id'],
        'report_status_change',
        'report',
        $report_id,
        "ステータスを「{$oldStatus}」から「{$status}」に変更"
    );
} catch (Throwable $e) {
    error_log('report status update error: ' . $e->getMessage());
    http_response_code(500);
    exit('対応状況の更新に失敗しました。');
}

$_SESSION['report_status_flash'] = '対応状況を変更しました。';
header('Location: detail.php?report_id=' . $report_id);
exit;