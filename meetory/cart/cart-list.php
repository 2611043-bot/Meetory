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

// データベースに接続
$pdo = getPDO();

// ログイン中のユーザーID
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
        g.is_active,
        u.user_name AS seller_name,
        (
            SELECT gi.image_path
            FROM goods_images AS gi
            WHERE gi.goods_id = g.goods_id
            ORDER BY gi.display_order ASC, gi.image_id ASC
            LIMIT 1
        ) AS image_path
    FROM cart AS c
    INNER JOIN goods AS g
        ON c.goods_id = g.goods_id
    INNER JOIN users AS u
        ON g.seller_id = u.user_id
    WHERE c.user_id = :user_id
    ORDER BY c.added_at DESC
';

$stmt = $pdo->prepare($sql);
$stmt->execute([
    'user_id' => $user_id
]);

$cart_items = $stmt->fetchAll(PDO::FETCH_ASSOC);

// 合計金額を計算
$total_price = 0;
$available_count = 0;

foreach ($cart_items as $item) {
    // 売却済み商品は合計に含めない
    if ((int) $item['is_sold'] === 0 && (int) $item['is_active'] === 1) {
        // 自分が出品した商品も購入対象にしない
        if ((int) $item['seller_id'] !== $user_id) {
            $total_price += (int) $item['price'];
            $available_count++;
        }
    }
}

?>

<?php require '../../meetory-header.php'; ?>

<!-- ページ固有のスタイルシートを読み込む（ショッピングカート専用） -->
<link rel="stylesheet" href="../assets/css/cart-list.css?v=<?= is_file(__DIR__ . '/../assets/css/cart-list.css') ? filemtime(__DIR__ . '/../assets/css/cart-list.css') : time() ?>">

<main class="main-container cart-container">

    <h1 class="cart-page-title">ショッピングカート</h1>

    <?php if (empty($cart_items)): ?>

        <div class="cart-empty-card">
            <p>カートに商品はありません。</p>
            <p>
                <a href="../goods/goods-list.php" class="cart-btn-sub">
                    商品一覧を見る
                </a>
            </p>
        </div>

    <?php else: ?>

        <div class="cart-layout">
            <div class="cart-items-list">
                <?php foreach ($cart_items as $item): ?>

                    <?php
                    $image_path = $item['image_path'] ?? '';

                    if (
                        !is_string($image_path) ||
                        !preg_match(
                            '~\Auploads/goods/[a-zA-Z0-9_-]+\.(?:jpe?g|png|gif|webp)\z~i',
                            $image_path
                        ) ||
                        !is_file(__DIR__ . '/../../' . $image_path)
                    ) {
                        $image_path = '';
                    }

                    $is_unavailable = ((int) $item['is_sold'] === 1)
                        || ((int) $item['is_active'] !== 1)
                        || ((int) $item['seller_id'] === $user_id);
                    ?>

                    <article class="cart-item-card <?= $is_unavailable ? 'is-unavailable' : '' ?>">

                        <div class="cart-item-thumb">
                            <?php if ($image_path !== ''): ?>
                                <img
                                    src="/Meetory/<?= htmlspecialchars($image_path, ENT_QUOTES, 'UTF-8') ?>"
                                    alt="<?= htmlspecialchars($item['goods_name'], ENT_QUOTES, 'UTF-8') ?>"
                                    loading="lazy"
                                >
                            <?php else: ?>
                                <span class="cart-item-no-image">画像なし</span>
                            <?php endif; ?>
                        </div>

                        <div class="cart-item-body">
                            <h2 class="cart-item-name">
                                <?= htmlspecialchars($item['goods_name'], ENT_QUOTES, 'UTF-8') ?>
                            </h2>

                            <p class="cart-item-meta">
                                出品者：<?= htmlspecialchars($item['seller_name'], ENT_QUOTES, 'UTF-8') ?>
                            </p>

                            <p class="cart-item-price">
                                <?= number_format((int) $item['price']) ?>円
                            </p>

                            <?php if ((int) $item['is_sold'] === 1): ?>
                                <p class="cart-item-alert">この商品は売却済みです。購入できません。</p>
                            <?php elseif ((int) $item['is_active'] !== 1): ?>
                                <p class="cart-item-alert">この商品は現在公開停止中です。購入できません。</p>
                            <?php elseif ((int) $item['seller_id'] === $user_id): ?>
                                <p class="cart-item-alert">自分が出品した商品は購入できません。</p>
                            <?php endif; ?>

                            <div class="cart-item-actions">
                                <a href="../goods/goods-detail.php?goods_id=<?= (int) $item['goods_id'] ?>" class="cart-btn-sub">
                                    商品詳細を見る
                                </a>

                                <form action="cart-delete.php" method="post">
                                    <input
                                        type="hidden"
                                        name="cart_id"
                                        value="<?= (int) $item['cart_id'] ?>"
                                    >
                                    <input
                                        type="hidden"
                                        name="csrf_token"
                                        value="<?= htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8') ?>"
                                    >
                                    <button type="submit" class="cart-btn-danger">カートから削除</button>
                                </form>
                            </div>
                        </div>

                    </article>

                <?php endforeach; ?>
            </div>

            <aside class="cart-summary-card">
                <h2 class="cart-summary-title">ご注文内容</h2>

                <div class="cart-summary-row">
                    <span>購入可能な商品数</span>
                    <strong><?= $available_count ?>点</strong>
                </div>

                <div class="cart-summary-row">
                    <span>合計金額</span>
                    <span class="cart-summary-total"><?= number_format($total_price) ?>円</span>
                </div>

                <?php if ($available_count > 0): ?>
                    <p class="cart-summary-note">
                        ※ 購入手続き機能は、次の工程で実装します。
                    </p>
                <?php else: ?>
                    <p class="cart-summary-note">
                        購入できる商品がないため、購入手続きに進めません。
                    </p>
                <?php endif; ?>

                <div class="cart-summary-actions">
                    <?php if ($available_count > 0): ?>
                        <a href="cart-checkout.php" class="cart-btn-primary">
                            購入手続きへ進む
                        </a>
                    <?php endif; ?>

                    <a href="../goods/goods-list.php" class="cart-btn-sub">
                        商品一覧に戻る
                    </a>
                </div>
            </aside>
        </div>

    <?php endif; ?>

</main>

<?php require '../../meetory-footer.php'; ?>