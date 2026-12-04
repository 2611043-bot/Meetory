<?php

// セッション開始
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

// Meetoryデザイン基準のメッセージ画面を表示して終了する関数
function renderCartAddMessage(string $message, ?int $goods_id = null, bool $showCartLink = false): void
{
    $css_path = __DIR__ . '/../assets/css/cart-add.css';
    $page_css = '../assets/css/cart-add.css?v=' . (is_file($css_path) ? filemtime($css_path) : time());

    require '../../meetory-header.php';
    ?>
    <link rel="stylesheet" href="<?= htmlspecialchars($page_css, ENT_QUOTES, 'UTF-8') ?>">

    <div class="cart-add-page">
        <main class="cart-add-container">
            <div class="cart-add-icon" aria-hidden="true">!</div>
            <h1 class="cart-add-title">カートに追加できませんでした</h1>
            <p class="cart-add-message">
                <?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?>
            </p>

            <div class="cart-add-actions">
                <?php if ($showCartLink): ?>
                    <a href="cart-list.php" class="cart-add-primary-btn">
                        カートを見る
                    </a>
                    <?php if ($goods_id !== null && $goods_id > 0): ?>
                        <a href="../goods/goods-detail.php?goods_id=<?= (int) $goods_id ?>" class="cart-add-secondary-btn">
                            商品詳細に戻る
                        </a>
                    <?php endif; ?>
                <?php elseif ($goods_id !== null && $goods_id > 0): ?>
                    <a href="../goods/goods-detail.php?goods_id=<?= (int) $goods_id ?>" class="cart-add-primary-btn">
                        商品詳細に戻る
                    </a>
                    <a href="cart-list.php" class="cart-add-secondary-btn">
                        カートを見る
                    </a>
                <?php else: ?>
                    <a href="../goods/goods-list.php" class="cart-add-primary-btn">
                        商品一覧へ戻る
                    </a>
                    <a href="cart-list.php" class="cart-add-secondary-btn">
                        カートを見る
                    </a>
                <?php endif; ?>
            </div>
        </main>
    </div>

    <?php
    require '../../meetory-footer.php';
    exit;
}

// POST以外のアクセスを拒否
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    renderCartAddMessage('不正なアクセスです。');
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

// データベース接続
$pdo = getPDO();

// 商品IDを先に取得（エラー時の戻り先リンク用）
$goods_id = filter_input(INPUT_POST, 'goods_id', FILTER_VALIDATE_INT);
$safe_goods_id = ($goods_id !== false && $goods_id !== null && $goods_id > 0) ? (int) $goods_id : null;

// CSRFトークン確認
$csrf_token = $_POST['csrf_token'] ?? '';

if (
    !isset($_SESSION['csrf_token']) ||
    !is_string($_SESSION['csrf_token']) ||
    $_SESSION['csrf_token'] === '' ||
    !is_string($csrf_token) ||
    !hash_equals($_SESSION['csrf_token'], $csrf_token)
) {
    renderCartAddMessage('不正なリクエストです。商品詳細画面を開き直してください。', $safe_goods_id);
}

if (
    $goods_id === false ||
    $goods_id === null ||
    $goods_id <= 0
) {
    renderCartAddMessage('商品IDが正しくありません。');
}

// ユーザーID
$user_id = (int) $_SESSION['user_id'];

try {

    // 商品情報を取得
    $stmt = $pdo->prepare(
        'SELECT goods_id, seller_id, is_sold, is_active
        FROM goods
        WHERE goods_id = ?'
    );

    $stmt->execute([$goods_id]);

    $goods = $stmt->fetch(PDO::FETCH_ASSOC);

    // 商品の存在確認
    if (!$goods) {
        renderCartAddMessage('商品が見つかりません。');
    }

    // 自分の商品は追加できない
    if ((int) $goods['seller_id'] === $user_id) {
        renderCartAddMessage('自分が出品した商品はカートに追加できません。', $safe_goods_id);
    }

    // 売却済み商品は追加できない
    if ((int) $goods['is_sold'] !== 0) {
        renderCartAddMessage('売却済みの商品はカートに追加できません。', $safe_goods_id);
    }

    // 公開停止商品は追加できない
    if ((int) $goods['is_active'] !== 1) {
        renderCartAddMessage('この商品は現在公開停止中です。', $safe_goods_id);
    }

    // すでにカートに入っているか確認
    $stmt = $pdo->prepare(
        'SELECT cart_id
        FROM cart
        WHERE user_id = ?
            AND goods_id = ?'
    );

    $stmt->execute([$user_id, $goods_id]);

    if ($stmt->fetch(PDO::FETCH_ASSOC)) {
        renderCartAddMessage('この商品はすでにカートに入っています。', $safe_goods_id, true);
    }

    // カートに商品を追加
    $stmt = $pdo->prepare(
        'INSERT INTO cart (user_id, goods_id)
        VALUES (?, ?)'
    );

    $stmt->execute([$user_id, $goods_id]);

    // カート一覧へ移動
    header('Location: cart-list.php');
    exit;

} catch (PDOException $e) {

    error_log($e->getMessage());

    renderCartAddMessage('カートへの追加に失敗しました。時間をおいて再度お試しください。', $safe_goods_id);
}