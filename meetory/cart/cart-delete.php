<?php

// セッション開始
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

// 共通処理を読み込む
require_once '../../meetory-functions.php';

// エラー画面表示ヘルパー（home.css 基準のデザイン / cart-delete.css を共通利用）
$render_cart_delete_error = static function (string $message, int $status_code = 400): void {
    http_response_code($status_code);

    $css_path = __DIR__ . '/../assets/css/cart-delete.css';
    $page_css = '../assets/css/cart-delete.css?v=' . (is_file($css_path) ? filemtime($css_path) : time());

    require_once '../../meetory-header.php';
    ?>
    <link rel="stylesheet" href="<?= htmlspecialchars($page_css, ENT_QUOTES, 'UTF-8') ?>">

    <div class="cart-delete-error-page">
        <main class="cart-delete-error-container">
            <div class="cart-delete-error-icon" aria-hidden="true">!</div>
            <h1 class="cart-delete-error-title">商品を削除できませんでした</h1>
            <p class="cart-delete-error-message">
                <?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?>
            </p>

            <div class="cart-delete-error-actions">
                <a href="cart-list.php" class="cart-delete-error-primary-btn">
                    カートに戻る
                </a>
                <a href="../goods/goods-list.php" class="cart-delete-error-secondary-btn">
                    商品一覧へ戻る
                </a>
            </div>
        </main>
    </div>

    <?php
    require_once '../../meetory-footer.php';
    exit;
};

// POST以外のアクセスを拒否
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $render_cart_delete_error('不正なアクセスです。', 405);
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

// データベース接続
$pdo = getPDO();

// CSRFトークン確認
$csrf_token = $_POST['csrf_token'] ?? '';

if (
    !isset($_SESSION['csrf_token']) ||
    !is_string($_SESSION['csrf_token']) ||
    $_SESSION['csrf_token'] === '' ||
    !is_string($csrf_token) ||
    !hash_equals($_SESSION['csrf_token'], $csrf_token)
) {
    $render_cart_delete_error('不正なリクエストです。カート画面を開き直してください。', 400);
}

// カートIDを取得
$cart_id = filter_input(INPUT_POST, 'cart_id', FILTER_VALIDATE_INT);

if (
    $cart_id === false ||
    $cart_id === null ||
    $cart_id <= 0
) {
    $render_cart_delete_error('カートIDが正しくありません。', 400);
}

// ログイン中のユーザーID
$user_id = (int) $_SESSION['user_id'];

try {
    // 自分のカートに入っている商品だけ削除する
    $stmt = $pdo->prepare(
        'DELETE FROM cart
        WHERE cart_id = :cart_id
            AND user_id = :user_id'
    );

    $stmt->execute([
        'cart_id' => $cart_id,
        'user_id' => $user_id
    ]);

    // 削除できたか確認する
    if ($stmt->rowCount() !== 1) {
        $render_cart_delete_error('削除対象の商品が見つからないか、削除できませんでした。', 404);
    }

    // 削除に成功した場合はカート一覧に戻る
    header('Location: cart-list.php');
    exit;

} catch (Throwable $e) {
    error_log('cart-delete-process: ' . $e->getMessage());
    $render_cart_delete_error('削除処理に失敗しました。時間をおいて再度お試しください。', 500);
}