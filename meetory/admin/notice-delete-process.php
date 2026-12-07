<?php

// 管理者認証を共通化
require_once __DIR__ . '/includes/admin-auth.php';

// POST以外のアクセスを拒否
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('不正なアクセスです。');
}

$pdo = getPDO();

// CSRFトークンを検証
$csrf_token = $_POST['csrf_token'] ?? '';
if (
    !is_string($csrf_token) ||
    empty($_SESSION['csrf_token']) ||
    !is_string($_SESSION['csrf_token']) ||
    !hash_equals($_SESSION['csrf_token'], $csrf_token)
) {
    http_response_code(400);
    $_SESSION['notice_flash_message'] = '不正なリクエストです。画面を開き直してください。';
    $_SESSION['notice_flash_type'] = 'error';
    header('Location: notice-list.php');
    exit;
}

// notice_idを整数として検証
$notice_id = filter_input(INPUT_POST, 'notice_id', FILTER_VALIDATE_INT);
if ($notice_id === false || $notice_id === null || $notice_id <= 0) {
    http_response_code(400);
    $_SESSION['notice_flash_message'] = 'お知らせIDが正しくありません。';
    $_SESSION['notice_flash_type'] = 'error';
    header('Location: notice-list.php');
    exit;
}

$admin_id = (int) $_SESSION['user_id'];

try {
    // トランザクション開始
    $pdo->beginTransaction();

    // 対象のお知らせを排他ロックして取得
    $stmt = $pdo->prepare(
        'SELECT n.notice_id, n.title
        FROM notices AS n
        WHERE n.notice_id = ?
        FOR UPDATE'
    );
    $stmt->execute([$notice_id]);
    $notice = $stmt->fetch(PDO::FETCH_ASSOC);

    // お知らせが存在することを確認
    if (!$notice) {
        $pdo->rollBack();
        $_SESSION['notice_flash_message'] = 'お知らせが見つかりません。';
        $_SESSION['notice_flash_type'] = 'error';
        header('Location: notice-list.php');
        exit;
    }

    // 1. お知らせを削除
    $stmt = $pdo->prepare(
        'DELETE FROM notices WHERE notice_id = ?'
    );
    $stmt->execute([$notice_id]);

    if ($stmt->rowCount() !== 1) {
        throw new RuntimeException('お知らせを削除できませんでした。');
    }

    // 2. 対象お知らせに紐づく通知を削除（type='admin' かつ related_id=notice_id のみ）
    $stmt = $pdo->prepare(
        'DELETE FROM notifications
        WHERE type = :type
          AND related_id = :related_id'
    );
    $stmt->execute([
        ':type'      => 'admin',
        ':related_id' => $notice_id,
    ]);

    // コミット
    $pdo->commit();

    // 管理者操作ログを記録（削除が正常に完了した場合のみ）
    createAdminOperationLog(
        $admin_id,
        'notice_delete',
        'notice',
        $notice_id,
        'お知らせID ' . $notice_id . ' を削除'
    );

    // フラッシュメッセージを設定
    $_SESSION['notice_flash_message'] = 'お知らせを削除しました。';
    $_SESSION['notice_flash_type'] = 'success';

    header('Location: notice-list.php');
    exit;

} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('notice-delete-process: ' . $e->getMessage());
    http_response_code(500);
    $_SESSION['notice_flash_message'] = 'お知らせの削除に失敗しました。時間をおいて再度お試しください。';
    $_SESSION['notice_flash_type'] = 'error';
    header('Location: notice-list.php');
    exit;
}
