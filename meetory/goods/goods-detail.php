<?php

// セッション開始
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 共通処理を読み込む
require_once '../../meetory-functions.php';

$css_path = __DIR__ . '/../assets/css/goods-detail.css';
$page_css = '/Meetory/meetory/assets/css/goods-detail.css?v=' . (is_file($css_path) ? filemtime($css_path) : time());

// エラー・公開停止画面表示ヘルパー（goods-detail.css を共通利用）
$render_goods_detail_error = static function (string $message, int $status_code = 400, string $title = '商品を表示できませんでした') use ($page_css): void {
    http_response_code($status_code);

    require '../../meetory-header.php';
    ?>
    <link rel="stylesheet" href="<?= htmlspecialchars($page_css, ENT_QUOTES, 'UTF-8') ?>">

    <main>
        <div class="goods-detail-error-container">
            <div class="goods-detail-error-icon" aria-hidden="true">!</div>
            <h2 class="goods-detail-error-title"><?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?></h2>
            <p class="goods-detail-error-message">
                <?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?>
            </p>

            <div class="goods-detail-error-actions">
                <a href="goods-list.php" class="goods-detail-error-primary-btn">
                    商品一覧に戻る
                </a>
                <a href="../index.php" class="goods-detail-error-secondary-btn">
                    ホームへ戻る
                </a>
            </div>
        </div>
    </main>

    <?php
    require '../../meetory-footer.php';
    exit;
};

// データベースに接続
$pdo = getPDO();

// 商品IDをURLから取得
$goods_id = filter_input(INPUT_GET, 'goods_id', FILTER_VALIDATE_INT);

// 商品IDが正しくない場合
if ($goods_id === false || $goods_id === null || $goods_id <= 0) {
    $render_goods_detail_error('商品IDが正しくありません。', 400);
}

// オークション商品の場合はオークション詳細ページへリダイレクト
$auction_sql = 'SELECT 1 FROM auctions WHERE goods_id = ? LIMIT 1';
$auction_stmt = $pdo->prepare($auction_sql);
$auction_stmt->execute([$goods_id]);

if ($auction_stmt->fetch(PDO::FETCH_ASSOC) !== false) {
    header('Location: ../auction/auction-detail.php?goods_id=' . (int) $goods_id);
    exit;
}

// 商品情報を取得
$sql = 'SELECT
    goods_id,
    seller_id,
    goods_name,
    description,
    price,
    `condition`,
    listed_at,
    is_sold,
    is_active,
    seller.user_name AS seller_name,
    seller.profile_image_type,
    seller.profile_image
FROM goods
INNER JOIN users AS seller
    ON seller.user_id = goods.seller_id
WHERE goods_id = ?';

$stmt = $pdo->prepare($sql);
$stmt->execute([$goods_id]);

$goods = $stmt->fetch(PDO::FETCH_ASSOC);

// 商品が見つからない場合
if ($goods === false) {
    $render_goods_detail_error('商品が見つかりません。', 404);
}

// 出品者の評価（レビュー）を集計
$seller_rating_counts = [
    5 => 0,
    4 => 0,
    3 => 0,
    2 => 0,
    1 => 0
];
$seller_rating_stmt = $pdo->prepare(
    'SELECT rating, COUNT(*) AS review_count FROM reviews WHERE reviewee_id = ? GROUP BY rating'
);
$seller_rating_stmt->execute([(int) $goods['seller_id']]);
foreach ($seller_rating_stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
    $rating = (int) $row['rating'];
    if (isset($seller_rating_counts[$rating])) {
        $seller_rating_counts[$rating] = (int) $row['review_count'];
    }
}
$seller_total_reviews = array_sum($seller_rating_counts);

// 評価表示用のラベル・顔文字・色
$seller_rating_labels = [
    5 => 'すごくよかった',
    4 => '良かった',
    3 => '普通',
    2 => '悪かった',
    1 => 'とても悪かった'
];
$seller_rating_faces = [
    5 => '😄',
    4 => '🙂',
    3 => '😐',
    2 => '🙁',
    1 => '😡'
];
$seller_rating_colors = [
    5 => '#ec4899',
    4 => '#0ea5e9',
    3 => '#ca8a04',
    2 => '#f97316',
    1 => '#dc2626'
];

// 出品者・管理者判定（公開停止チェックで使用）
$is_owner = isset($_SESSION['user_id'])
    && (int) $_SESSION['user_id'] === (int) $goods['seller_id'];
$is_admin = isset($_SESSION['role'])
    && $_SESSION['role'] === 'admin';

// 公開停止商品へのアクセス制御
if ((int) $goods['is_active'] !== 1 && !$is_owner && !$is_admin) {
    $render_goods_detail_error('この商品は現在公開停止中です。', 403, '現在この商品は公開されていません');
}

// 閲覧履歴を保存（ログイン中の場合のみ）
if (
    isset($_SESSION['user_id']) &&
    filter_var($_SESSION['user_id'], FILTER_VALIDATE_INT) !== false &&
    (int) $_SESSION['user_id'] > 0
) {
    try {
        $login_user_id = (int) $_SESSION['user_id'];
        $history_sql = '
            INSERT INTO browsing_history (user_id, goods_id, viewed_at)
            VALUES (:user_id, :goods_id, CURRENT_TIMESTAMP)
            ON DUPLICATE KEY UPDATE viewed_at = CURRENT_TIMESTAMP
        ';
        $history_stmt = $pdo->prepare($history_sql);
        $history_stmt->execute([
            ':user_id' => $login_user_id,
            ':goods_id' => $goods_id,
        ]);
    } catch (Throwable $e) {
        // 閲覧履歴の保存に失敗してもページ表示を妨げない
        error_log($e->getMessage());
    }
}

// 商品画像を取得
$image_sql = '
    SELECT image_path
    FROM goods_images
    WHERE goods_id = ?
    ORDER BY display_order ASC, image_id ASC
';

$image_stmt = $pdo->prepare($image_sql);
$image_stmt->execute([$goods_id]);

$goods_images = $image_stmt->fetchAll(PDO::FETCH_ASSOC);

// 商品画像のパスを検証
foreach ($goods_images as &$image) {
    $image_path = $image['image_path'] ?? '';

    if (
        !is_string($image_path) ||
        !preg_match(
            '~\Auploads/goods/[a-zA-Z0-9_-]+\.(?:jpe?g|png|gif|webp)\z~i',
            $image_path
        ) ||
        !is_file(__DIR__ . '/../../' . $image_path)
    ) {
        $image['image_path'] = '';
    }
}
unset($image);

$main_image_path = '';
foreach ($goods_images as $image) {
    if ($image['image_path'] !== '') {
        $main_image_path = $image['image_path'];
        break;
    }
}

// CSRFトークンを作成
if (
    !isset($_SESSION['csrf_token']) ||
    !is_string($_SESSION['csrf_token']) ||
    $_SESSION['csrf_token'] === ''
) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$csrf_token = $_SESSION['csrf_token'];

// カートに入れられる条件
$can_add_cart = isset($_SESSION['user_id'])
    && !$is_owner
    && (int) $goods['is_sold'] === 0
    && (int) $goods['is_active'] === 1;

// ほしいものリストに保存済みか確認
$is_favorited = false;
if (isset($_SESSION['user_id']) && is_int((int) $_SESSION['user_id']) && (int) $_SESSION['user_id'] > 0) {
    $login_user_id = (int) $_SESSION['user_id'];
    $fav_stmt = $pdo->prepare(
        'SELECT favorite_id FROM favorites WHERE user_id = ? AND goods_id = ?'
    );
    $fav_stmt->execute([$login_user_id, $goods_id]);
    $is_favorited = $fav_stmt->fetch(PDO::FETCH_ASSOC) !== false;
}

?>

<?php require '../../meetory-header.php'; ?>

<!-- ページ固有のスタイルシートを読み込む（商品詳細専用） -->
<link rel="stylesheet" href="../assets/css/favorites.css">
<link rel="stylesheet" href="<?= htmlspecialchars($page_css, ENT_QUOTES, 'UTF-8') ?>">
<style>
.goods-detail-layout .goods-detail-gallery,
.goods-detail-layout .goods-gallery-thumbnails,
.goods-detail-layout .goods-gallery-stage {
    position: static !important;
    top: auto !important;
}
</style>

<main>

    <h1>商品詳細</h1>

    <div class="goods-detail-layout">
        <aside
            class="goods-detail-gallery<?= $main_image_path === '' ? ' is-empty' : '' ?>"
            aria-label="商品画像"
        >
            <div
                class="goods-gallery-thumbnails<?= $main_image_path === '' ? ' is-empty' : '' ?>"
                role="group"
                aria-label="商品画像を選択"
            >
                <?php
                $image_index = 0;
                foreach ($goods_images as $image):
                    if ($image['image_path'] === '') {
                        continue;
                    }
                    $image_index++;
                ?>
                    <button
                        type="button"
                        class="goods-gallery-thumb"
                        data-image-src="/Meetory/<?= htmlspecialchars($image['image_path'], ENT_QUOTES, 'UTF-8') ?>"
                        data-image-alt="<?= htmlspecialchars($goods['goods_name'] . ' 商品画像 ' . $image_index, ENT_QUOTES, 'UTF-8') ?>"
                        aria-label="商品画像<?= $image_index ?>を表示"
                        aria-pressed="<?= $image_index === 1 ? 'true' : 'false' ?>"
                    >
                        <img
                            src="/Meetory/<?= htmlspecialchars($image['image_path'], ENT_QUOTES, 'UTF-8') ?>"
                            alt=""
                            loading="lazy"
                        >
                    </button>
                <?php endforeach; ?>
            </div>

            <div class="goods-gallery-stage">
                <?php if ($main_image_path !== ''): ?>
                    <img
                        class="goods-gallery-main-image"
                        src="/Meetory/<?= htmlspecialchars($main_image_path, ENT_QUOTES, 'UTF-8') ?>"
                        alt="<?= htmlspecialchars($goods['goods_name'], ENT_QUOTES, 'UTF-8') ?>"
                    >
                <?php else: ?>
                    <p>画像はありません</p>
                <?php endif; ?>
            </div>
        </aside>

        <div class="goods-detail-content">
        <article class="goods-detail-product">
            <div class="goods-detail-info">
        <h2>
            <?= htmlspecialchars($goods['goods_name'], ENT_QUOTES, 'UTF-8') ?>
        </h2>

        <p>
            価格：
            <?= number_format((int) $goods['price']) ?>円
        </p>

        <a
            class="goods-detail-seller"
            href="../user/profile.php?user_id=<?= (int) $goods['seller_id'] ?>"
        >
            <span class="goods-detail-seller-avatar">
                <?= renderProfileAvatar(
                    $goods,
                    '',
                    $goods['seller_name'] . 'のプロフィールアイコン'
                ) ?>
            </span>
            <span>
                <small>出品者</small>
                <strong><?= htmlspecialchars($goods['seller_name'], ENT_QUOTES, 'UTF-8') ?></strong>
            </span>
        </a>

        <!-- 出品者の評価（レビュー） -->
        <div class="goods-detail-seller-rating">
            <span class="goods-detail-rating-label">出品者の評価</span>
            <?php if ($seller_total_reviews > 0): ?>
                <div class="goods-detail-rating-summary">
                    <?php foreach ($seller_rating_counts as $rating => $count): ?>
                        <span
                            class="goods-detail-rating-item"
                            style="color: <?= $seller_rating_colors[$rating] ?>;"
                            aria-label="<?= htmlspecialchars($seller_rating_labels[$rating], ENT_QUOTES, 'UTF-8') ?>"
                        >
                            <?= $seller_rating_faces[$rating] ?> <?= (int) $count ?>件
                        </span>
                    <?php endforeach; ?>
                </div>
                <span class="goods-detail-rating-total">計 <?= (int) $seller_total_reviews ?>件</span>
            <?php else: ?>
                <span class="goods-detail-rating-none">まだ評価がありません</span>
            <?php endif; ?>
        </div>

        <!-- ほしいものリストボタン -->
        <form
            action="<?= $is_favorited ? '../goods/goods-favorite-delete.php' : '../goods/goods-favorite-add.php' ?>"
            method="post"
            class="favorite-form"
        >
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="goods_id" value="<?= (int) $goods['goods_id'] ?>">
            <input type="hidden" name="return_url" value="<?= htmlspecialchars('/Meetory/meetory/goods/goods-detail.php?goods_id=' . (int) $goods['goods_id'], ENT_QUOTES, 'UTF-8') ?>">
            <button
                type="submit"
                class="js-favorite-btn goods-detail-action-button favorite-btn-detail<?= $is_favorited ? ' is-favorited' : '' ?>"
                data-goods-id="<?= (int) $goods['goods_id'] ?>"
                data-is-logged-in="<?= isset($_SESSION['user_id']) ? '1' : '0' ?>"
                data-csrf-token="<?= htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8') ?>"
                aria-label="<?= $is_favorited ? 'ほしいものリストから削除' : 'ほしいものリストに追加' ?>"
                aria-pressed="<?= $is_favorited ? 'true' : 'false' ?>"
            >
                <i class="<?= $is_favorited ? 'fa-solid fa-heart' : 'fa-regular fa-heart' ?>"></i>
                <span class="favorite-button-label"><?= $is_favorited ? 'ほしいものリストから解除' : 'ほしいものリストに追加' ?></span>
            </button>
        </form>

        <h3>商品説明</h3>

        <p>
            <?= nl2br(htmlspecialchars($goods['description'], ENT_QUOTES, 'UTF-8')) ?>
        </p>

        <p>
            商品の状態：
            <?= htmlspecialchars($goods['condition'], ENT_QUOTES, 'UTF-8') ?>
        </p>

        <p>
            出品日時：
            <?= htmlspecialchars($goods['listed_at'], ENT_QUOTES, 'UTF-8') ?>
        </p>

        <?php if ((int) $goods['is_sold'] === 1): ?>

            <p class="goods-sold-notice">この商品は売却済みです。</p>

        <?php endif; ?>
        </div>

    </article>

    <!-- 出品者にDMを送る -->
    <?php if (
        isset($_SESSION['user_id']) &&
        (int) $_SESSION['user_id'] !== (int) $goods['seller_id']
    ): ?>

        <section class="goods-detail-contact">
            <h2>出品者へのお問い合わせ</h2>

            <p>
                <a class="goods-detail-action-button" href="../messages/message-start.php?goods_id=<?= (int) $goods['goods_id'] ?>">
                    出品者にDMを送る
                </a>
            </p>
        </section>

    <?php endif; ?>

    <section class="goods-detail-purchase">
        <h2>購入・カート</h2>

    <?php if ($can_add_cart): ?>

        <div class="goods-detail-btn-row">
            <form action="../cart/cart-add.php" method="post">
                <input
                    type="hidden"
                    name="goods_id"
                    value="<?= (int) $goods['goods_id'] ?>"
                >
                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8') ?>"
                >
                <button type="submit" class="goods-detail-action-button goods-detail-sub-btn">カートに入れる</button>
            </form>

            <a href="../purchase/buy.php?goods_id=<?= (int) $goods['goods_id'] ?>" class="goods-detail-action-button goods-detail-primary-btn">
                この商品を購入する
            </a>
        </div>

    <?php elseif (!isset($_SESSION['user_id'])): ?>

        <p>カートの利用・購入にはログインしてください。</p>

        <div class="goods-detail-btn-row">
            <a href="../user/login.php" class="goods-detail-action-button goods-detail-primary-btn">ログイン</a>
        </div>

    <?php elseif ($is_owner): ?>

        <p>自分が出品した商品は購入できません。</p>

    <?php else: ?>

        <p>この商品はカートに追加できません。</p>

    <?php endif; ?>

    </section>

    <section class="goods-detail-tools">
        <h2>その他</h2>

        <div class="goods-detail-tool-actions">
            <a class="goods-detail-action-button goods-detail-tool-button is-back" href="goods-list.php">
                <i class="fa-solid fa-arrow-left" aria-hidden="true"></i>
                商品一覧に戻る
            </a>

            <?php if (isset($_SESSION['user_id']) && !$is_owner): ?>
                <a
                    class="goods-detail-action-button goods-detail-tool-button is-report"
                    href="../reports/report.php?target_type=goods&amp;target_id=<?= (int) $goods['goods_id'] ?>"
                >
                    <i class="fa-solid fa-flag" aria-hidden="true"></i>
                    この商品を通報する
                </a>
            <?php endif; ?>

            <?php if ($is_admin || $is_owner): ?>
                <a
                    class="goods-detail-action-button goods-detail-tool-button is-edit"
                    href="goods-edit.php?goods_id=<?= (int) $goods['goods_id'] ?>"
                >
                    <i class="fa-solid fa-pen-to-square" aria-hidden="true"></i>
                    商品を編集する
                </a>

                <button
                    type="button"
                    class="goods-detail-action-button goods-detail-tool-button is-delete"
                    id="goodsDeleteTrigger"
                >
                    <i class="fa-solid fa-trash" aria-hidden="true"></i>
                    商品を削除する
                </button>
            <?php endif; ?>
        </div>

    </section>

        </div>
    </div>

    <?php if ($is_admin || $is_owner): ?>
        <div class="delete-account-modal-overlay" id="goodsDeleteOverlay" aria-hidden="true"></div>
        <div
            class="delete-account-modal goods-delete-modal"
            id="goodsDeleteModal"
            role="dialog"
            aria-modal="true"
            aria-labelledby="goodsDeleteTitle"
            aria-hidden="true"
            tabindex="-1"
        >
            <div class="delete-account-modal-content">
                <h2 class="delete-account-modal-title" id="goodsDeleteTitle">この商品を削除しますか？</h2>
                <p class="delete-account-modal-warning">削除すると元に戻せません。</p>

                <div class="goods-delete-modal-product">
                    <?php if ($main_image_path !== ''): ?>
                        <img
                            src="/Meetory/<?= htmlspecialchars($main_image_path, ENT_QUOTES, 'UTF-8') ?>"
                            alt="<?= htmlspecialchars($goods['goods_name'], ENT_QUOTES, 'UTF-8') ?>"
                        >
                    <?php else: ?>
                        <div class="goods-delete-modal-image-placeholder" aria-label="商品画像なし">画像なし</div>
                    <?php endif; ?>
                    <div class="goods-delete-modal-info">
                        <h3><?= htmlspecialchars($goods['goods_name'], ENT_QUOTES, 'UTF-8') ?></h3>
                        <p>価格：<?= number_format((int) $goods['price']) ?>円</p>
                    </div>
                </div>

                <form id="goodsDeleteForm" action="goods-delete-process.php" method="post">
                    <input type="hidden" name="goods_id" value="<?= (int) $goods['goods_id'] ?>">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8') ?>">
                    <div class="delete-account-modal-actions goods-delete-modal-actions">
                        <button
                            type="button"
                            class="delete-account-modal-btn delete-account-modal-cancel"
                            id="goodsDeleteCancel"
                        >キャンセル</button>
                        <button
                            type="submit"
                            class="delete-account-modal-btn delete-account-modal-confirm"
                            id="goodsDeleteSubmit"
                        >削除する</button>
                    </div>
                </form>
            </div>
        </div>
    <?php endif; ?>

</main>

<!-- ほしいものリスト用JavaScript -->
<script src="../assets/js/favorites.js?v=<?= filemtime(__DIR__ . '/../assets/js/favorites.js') ?>" defer></script>
<script src="../assets/js/goods-detail.js" defer></script>
<?php if ($is_admin || $is_owner): ?>
<script>
(function () {
    var trigger = document.getElementById('goodsDeleteTrigger');
    var overlay = document.getElementById('goodsDeleteOverlay');
    var modal = document.getElementById('goodsDeleteModal');
    var cancelButton = document.getElementById('goodsDeleteCancel');
    var form = document.getElementById('goodsDeleteForm');
    var submitButton = document.getElementById('goodsDeleteSubmit');
    var previousBodyOverflow = '';

    if (!trigger || !overlay || !modal || !cancelButton || !form || !submitButton) {
        return;
    }

    function openModal() {
        previousBodyOverflow = document.body.style.overflow;
        document.body.style.overflow = 'hidden';
        overlay.classList.add('open');
        modal.classList.add('open');
        overlay.setAttribute('aria-hidden', 'false');
        modal.setAttribute('aria-hidden', 'false');
        cancelButton.focus();
    }

    function closeModal() {
        overlay.classList.remove('open');
        modal.classList.remove('open');
        overlay.setAttribute('aria-hidden', 'true');
        modal.setAttribute('aria-hidden', 'true');
        document.body.style.overflow = previousBodyOverflow;
        trigger.focus();
    }

    trigger.addEventListener('click', function (event) {
        event.preventDefault();
        openModal();
    });

    cancelButton.addEventListener('click', closeModal);
    overlay.addEventListener('click', function (event) {
        if (event.target === overlay) {
            closeModal();
        }
    });
    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && modal.classList.contains('open')) {
            closeModal();
        }
    });
    form.addEventListener('submit', function (event) {
        if (form.dataset.submitting === 'true') {
            event.preventDefault();
            return;
        }

        form.dataset.submitting = 'true';
        submitButton.disabled = true;
        submitButton.textContent = '削除中...';
    });
})();
</script>
<?php endif; ?>

<?php require '../../meetory-footer.php'; ?>