<?php

// セッション開始
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

// ログイン確認
if (
    !isset($_SESSION['user_id']) ||
    filter_var($_SESSION['user_id'], FILTER_VALIDATE_INT) === false ||
    (int) $_SESSION['user_id'] <= 0
) {
    header('Location: ../user/login.php');
    exit;
}

// 共通処理を読み込む
require_once '../../meetory-functions.php';

$css_path = __DIR__ . '/../assets/css/cart-complete.css';
$page_css = '../assets/css/cart-complete.css?v=' . (is_file($css_path) ? filemtime($css_path) : time());

// エラー画面表示ヘルパー（cart-complete.css を共通利用）
$render_cart_complete_error = static function (string $message, int $status_code = 400) use ($page_css): void {
    http_response_code($status_code);

    require_once '../../meetory-header.php';
    ?>
    <link rel="stylesheet" href="<?= htmlspecialchars($page_css, ENT_QUOTES, 'UTF-8') ?>">

    <div class="complete-page">
        <main class="complete-container">
            <div class="complete-header">
                <div class="complete-badge is-error" aria-hidden="true">!</div>
                <h1 class="complete-title">購入情報を表示できませんでした</h1>
            </div>

            <p class="complete-error-box">
                <?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?>
            </p>

            <div class="complete-actions is-stacked">
                <a href="../user/mypage.php" class="complete-back-btn">
                    マイページへ戻る
                </a>
                <a href="../goods/goods-list.php" class="complete-secondary-btn">
                    商品一覧へ戻る
                </a>
            </div>
        </main>
    </div>

    <?php
    require_once '../../meetory-footer.php';
    exit;
};

$pdo = getPDO();

$user_id = (int) $_SESSION['user_id'];

// URLから取引IDを取得
$transaction_id = filter_input(
    INPUT_GET,
    'transaction_id',
    FILTER_VALIDATE_INT
);

// 取引IDの確認
if (
    $transaction_id === false ||
    $transaction_id === null ||
    $transaction_id <= 0
) {
    $render_cart_complete_error('取引IDが正しくありません。', 400);
}

// ログイン中のユーザー自身の購入情報だけを取得
$sql = '
    SELECT
        transaction_id,
        total_price,
        purchased_at,
        payment_method,
        transaction_status,
        address
    FROM buy
    WHERE transaction_id = ?
        AND buyer_id = ?
';

$stmt = $pdo->prepare($sql);
$stmt->execute([$transaction_id, $user_id]);

$purchase = $stmt->fetch(PDO::FETCH_ASSOC);

// 購入情報が見つからない場合
if ($purchase === false) {
    $render_cart_complete_error('購入情報が見つかりません。', 404);
}
?>

<?php require '../../meetory-header.php'; ?>

<link rel="stylesheet" href="<?= htmlspecialchars($page_css, ENT_QUOTES, 'UTF-8') ?>">

<div class="complete-page">
    <main class="complete-container">

        <div class="complete-header">
            <div class="complete-badge" aria-hidden="true">✓</div>
            <h1 class="complete-title">購入完了</h1>
            <p class="complete-lead">ご購入ありがとうございます！</p>
        </div>

        <h2 class="complete-section-title">購入情報</h2>

        <dl class="complete-details">
            <div class="complete-detail-row">
                <dt class="complete-detail-label">取引ID</dt>
                <dd class="complete-detail-value">
                    <?= (int) $purchase['transaction_id'] ?>
                </dd>
            </div>

            <div class="complete-detail-row is-total">
                <dt class="complete-detail-label">合計金額</dt>
                <dd class="complete-detail-value">
                    <?= number_format((int) $purchase['total_price']) ?>円
                </dd>
            </div>

            <div class="complete-detail-row">
                <dt class="complete-detail-label">購入日時</dt>
                <dd class="complete-detail-value">
                    <?= htmlspecialchars($purchase['purchased_at'], ENT_QUOTES, 'UTF-8') ?>
                </dd>
            </div>

            <div class="complete-detail-row">
                <dt class="complete-detail-label">支払い方法</dt>
                <dd class="complete-detail-value">
                    <?= htmlspecialchars($purchase['payment_method'], ENT_QUOTES, 'UTF-8') ?>
                </dd>
            </div>

            <div class="complete-detail-row">
                <dt class="complete-detail-label">配送先</dt>
                <dd class="complete-detail-value">
                    <?= htmlspecialchars($purchase['address'], ENT_QUOTES, 'UTF-8') ?>
                </dd>
            </div>

            <div class="complete-detail-row">
                <dt class="complete-detail-label">取引状況</dt>
                <dd class="complete-detail-value">
                    <span class="complete-status-badge">
                        <?= htmlspecialchars($purchase['transaction_status'], ENT_QUOTES, 'UTF-8') ?>
                    </span>
                </dd>
            </div>
        </dl>

        <p class="complete-note">
            ※現在はテスト用のため、実際の決済や送金は行われません。
        </p>

        <div class="complete-actions">
            <a href="../goods/goods-list.php" class="complete-back-btn">
                商品一覧へ戻る
            </a>
        </div>

    </main>
</div>

<?php require '../../meetory-footer.php'; ?>