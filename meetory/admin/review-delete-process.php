<?php

// 管理者認証を共通化
require_once __DIR__ . '/includes/admin-auth.php';

// POST以外のアクセスを拒否
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);

    $css_path = __DIR__ . '/../assets/css/admin-review-delete-process.css';
    $page_css = '../assets/css/admin-review-delete-process.css?v=' . (is_file($css_path) ? filemtime($css_path) : time());

    require_once __DIR__ . '/../../meetory-header.php';
    ?>
    <link rel="stylesheet" href="<?= htmlspecialchars($page_css, ENT_QUOTES, 'UTF-8') ?>">

    <div class="admin-review-delete-page">
        <main class="admin-review-delete-container">
            <div class="admin-review-delete-icon" aria-hidden="true">!</div>
            <h1 class="admin-review-delete-title">操作を完了できませんでした</h1>
            <p class="admin-review-delete-message">
                不正なアクセスです。
            </p>

            <div class="admin-review-delete-actions">
                <a href="review-list.php" class="admin-review-delete-primary-btn">
                    レビュー管理一覧へ戻る
                </a>
                <a href="index.php" class="admin-review-delete-secondary-btn">
                    管理画面トップへ戻る
                </a>
            </div>
        </main>
    </div>

    <?php
    require_once __DIR__ . '/../../meetory-footer.php';
    exit;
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
    $_SESSION['review_flash_message'] = '不正なリクエストです。画面を開き直してください。';
    $_SESSION['review_flash_type'] = 'error';
    header('Location: review-list.php');
    exit;
}

// review_idを整数として検証
$review_id = filter_input(INPUT_POST, 'review_id', FILTER_VALIDATE_INT);
if ($review_id === false || $review_id === null || $review_id <= 0) {
    http_response_code(400);
    $_SESSION['review_flash_message'] = 'レビューIDが正しくありません。';
    $_SESSION['review_flash_type'] = 'error';
    header('Location: review-list.php');
    exit;
}

$admin_id = (int) $_SESSION['user_id'];

try {
    // トランザクション開始
    $pdo->beginTransaction();

    // 対象レビューを排他ロックして取得
    $stmt = $pdo->prepare(
        'SELECT r.review_id, r.transaction_id, r.rating, r.comment
        FROM reviews AS r
        WHERE r.review_id = ?
        FOR UPDATE'
    );
    $stmt->execute([$review_id]);
    $review = $stmt->fetch(PDO::FETCH_ASSOC);

    // レビューが存在することを確認
    if (!$review) {
        $pdo->rollBack();
        $_SESSION['review_flash_message'] = 'レビューが見つかりません。';
        $_SESSION['review_flash_type'] = 'error';
        header('Location: review-list.php');
        exit;
    }

    $transactionId = (int) $review['transaction_id'];

    // 1. レビューを削除
    $stmt = $pdo->prepare(
        'DELETE FROM reviews WHERE review_id = ?'
    );
    $stmt->execute([$review_id]);

    if ($stmt->rowCount() !== 1) {
        throw new RuntimeException('レビューを削除できませんでした。');
    }

    // 2. 対象レビューに紐づくレビュー通知を削除（type='review' かつ related_id=transaction_id のみ）
    $stmt = $pdo->prepare(
        'DELETE FROM notifications
        WHERE type = :type
          AND related_id = :related_id'
    );
    $stmt->execute([
        ':type'       => 'review',
        ':related_id' => $transactionId,
    ]);

    // コミット
    $pdo->commit();

    // 管理者操作ログを記録（削除が正常に完了した場合のみ）
    // この関数は別PDO接続を使用し、ログ登録失敗時も例外を投げない
    createAdminOperationLog(
        $admin_id,
        'review_delete',
        'review',
        $review_id,
        'レビューID ' . $review_id . '（取引ID ' . $transactionId . '）を削除。評価：' . (int) $review['rating'] . '点'
    );

    // フラッシュメッセージを設定
    $_SESSION['review_flash_message'] = 'レビューを削除しました。';
    $_SESSION['review_flash_type'] = 'success';

    header('Location: review-list.php');
    exit;

} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('review-delete-process: ' . $e->getMessage());
    http_response_code(500);
    $_SESSION['review_flash_message'] = 'レビューの削除に失敗しました。時間をおいて再度お試しください。';
    $_SESSION['review_flash_type'] = 'error';
    header('Location: review-list.php');
    exit;
}