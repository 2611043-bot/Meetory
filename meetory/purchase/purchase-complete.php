<?php

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

if (
    !isset($_SESSION['user_id']) ||
    filter_var($_SESSION['user_id'], FILTER_VALIDATE_INT) === false ||
    (int) $_SESSION['user_id'] <= 0
) {
    header('Location: ../user/login.php');
    exit;
}

require_once '../../meetory-functions.php';

$pdo = getPDO();

// URLから取引IDを取得
$transaction_id = filter_input(
    INPUT_GET,
    'transaction_id',
    FILTER_VALIDATE_INT
);

if (
    $transaction_id === false ||
    $transaction_id === null ||
    $transaction_id <= 0
) {
    exit('取引IDが正しくありません。');
}

// ログイン中のユーザー自身の購入情報だけ取得
$stmt = $pdo->prepare(
    'SELECT transaction_id, total_price, purchased_at
    FROM buy
    WHERE transaction_id = :transaction_id
        AND buyer_id = :buyer_id'
);

$stmt->execute([
    'transaction_id' => $transaction_id,
    'buyer_id' => (int) $_SESSION['user_id']
]);

$purchase = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$purchase) {
    exit('購入情報が見つかりません。');
}

$css_path = __DIR__ . '/../assets/css/purchase-complete.css';
$page_css = '../assets/css/purchase-complete.css?v=' . (is_file($css_path) ? filemtime($css_path) : time());
?>

<?php require_once '../../meetory-header.php'; ?>

<link rel="stylesheet" href="<?= htmlspecialchars($page_css, ENT_QUOTES, 'UTF-8') ?>">

<div class="purchase-complete-page">
    <main class="purchase-complete-container">

        <div class="purchase-complete-header">
            <div class="purchase-complete-badge" aria-hidden="true">✓</div>
            <h1 class="purchase-complete-title">購入が完了しました！</h1>
            <p class="purchase-complete-lead">ご購入ありがとうございます。</p>
        </div>

        <dl class="purchase-complete-details">
            <div class="purchase-complete-row">
                <dt class="purchase-complete-label">取引ID</dt>
                <dd class="purchase-complete-value">
                    <?= (int) $purchase['transaction_id'] ?>
                </dd>
            </div>

            <div class="purchase-complete-row is-amount">
                <dt class="purchase-complete-label">購入金額</dt>
                <dd class="purchase-complete-value">
                    <?= number_format((int) $purchase['total_price']) ?>円
                </dd>
            </div>

            <div class="purchase-complete-row">
                <dt class="purchase-complete-label">購入日時</dt>
                <dd class="purchase-complete-value">
                    <?= htmlspecialchars($purchase['purchased_at'], ENT_QUOTES, 'UTF-8') ?>
                </dd>
            </div>
        </dl>

        <p class="purchase-complete-note">
            ※テスト用のため、実際の決済や送金は行われていません。
        </p>

        <div class="purchase-complete-actions">
            <a href="../goods/goods-list.php" class="purchase-complete-back-btn">商品一覧に戻る</a>
        </div>

    </main>
</div>

<?php require_once '../../meetory-footer.php'; ?>