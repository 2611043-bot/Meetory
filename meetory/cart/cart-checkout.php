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

$pdo = getPDO();

$user_id = (int) $_SESSION['user_id'];

// CSRFトークンを作成
if (
    !isset($_SESSION['csrf_token']) ||
    !is_string($_SESSION['csrf_token']) ||
    $_SESSION['csrf_token'] === ''
) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$csrf_token = $_SESSION['csrf_token'];

// カート内の商品を取得
$sql = '
    SELECT
        c.cart_id,
        g.goods_id,
        g.goods_name,
        g.price,
        g.seller_id,
        g.is_sold,
        g.is_active
    FROM cart AS c
    INNER JOIN goods AS g
        ON c.goods_id = g.goods_id
    WHERE c.user_id = :user_id
    ORDER BY c.added_at DESC
';

$stmt = $pdo->prepare($sql);
$stmt->execute(['user_id' => $user_id]);

$cart_items = $stmt->fetchAll(PDO::FETCH_ASSOC);

// 購入可能な商品のみを抽出
$purchase_items = [];
$total_price = 0;

foreach ($cart_items as $item) {
    if (
        (int) $item['is_sold'] === 0 &&
        (int) $item['is_active'] === 1 &&
        (int) $item['seller_id'] !== $user_id
    ) {
        $purchase_items[] = $item;
        $total_price += (int) $item['price'];
    }
}

$css_path = __DIR__ . '/../assets/css/cart-checkout.css';
$page_css = '../assets/css/cart-checkout.css?v=' . (is_file($css_path) ? filemtime($css_path) : time());
?>

<?php require '../../meetory-header.php'; ?>

<link rel="stylesheet" href="<?= htmlspecialchars($page_css, ENT_QUOTES, 'UTF-8') ?>">

<div class="checkout-page">
    <main class="checkout-container">

        <h1 class="checkout-title">購入内容の確認</h1>

        <?php if (empty($purchase_items)): ?>

            <div class="checkout-empty">
                <p>購入できる商品がカートにありません。</p>
                <a href="cart-list.php" class="checkout-back-link">カートに戻る</a>
            </div>

        <?php else: ?>

            <h2 class="checkout-section-title">購入する商品</h2>

            <div class="checkout-items">
                <?php foreach ($purchase_items as $item): ?>
                    <article class="checkout-item-card">
                        <h3 class="checkout-item-name">
                            <?= htmlspecialchars($item['goods_name'], ENT_QUOTES, 'UTF-8') ?>
                        </h3>
                        <p class="checkout-item-price">
                            <?= number_format((int) $item['price']) ?>円
                        </p>
                    </article>
                <?php endforeach; ?>
            </div>

            <div class="checkout-total-box">
                <h2 class="checkout-total-label">合計金額</h2>
                <p class="checkout-total-amount">
                    <?= number_format($total_price) ?>円
                </p>
            </div>

            <form action="cart-process.php" method="post">

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8') ?>"
                >

                <div class="checkout-form-group">
                    <h2 class="checkout-section-title">配送先住所</h2>
                    <label for="address" class="checkout-label">住所を入力してください</label>
                    <input
                        type="text"
                        id="address"
                        name="address"
                        class="checkout-input"
                        maxlength="255"
                        placeholder="例：大阪府大阪市阿倍野区..."
                        required
                    >
                </div>

                <div class="checkout-form-group">
                    <h2 class="checkout-section-title">支払い方法</h2>
                    <label for="payment_method" class="checkout-label">支払い方法を選択してください</label>
                    <select
                        id="payment_method"
                        name="payment_method"
                        class="checkout-select"
                        required
                    >
                        <option value="">選択してください</option>
                        <option value="銀行振込（テスト）">銀行振込（テスト）</option>
                        <option value="その他（テスト）">その他（テスト）</option>
                    </select>
                </div>

                <p class="checkout-note">
                    ※テスト用のため、実際の決済や送金は行いません。
                </p>

                <div class="checkout-actions">
                    <button type="submit" class="checkout-submit-btn">
                        購入を確定する
                    </button>
                    <a href="cart-list.php" class="checkout-back-link">
                        カートに戻る
                    </a>
                </div>

            </form>

        <?php endif; ?>

    </main>
</div>

<?php require '../../meetory-footer.php'; ?>