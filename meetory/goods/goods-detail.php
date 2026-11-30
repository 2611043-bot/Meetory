<?php

// セッション開始
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 共通処理を読み込む
require_once '../../meetory-functions.php';

// データベースに接続
$pdo = getPDO();

// 商品IDをURLから取得
$goods_id = filter_input(INPUT_GET, 'goods_id', FILTER_VALIDATE_INT);

// 商品IDが正しくない場合
if ($goods_id === false || $goods_id === null || $goods_id <= 0) {
    exit('商品IDが正しくありません。');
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
    exit('商品が見つかりません。');
}

// 出品者・管理者判定（公開停止チェックで使用）
$is_owner = isset($_SESSION['user_id'])
    && (int) $_SESSION['user_id'] === (int) $goods['seller_id'];
$is_admin = isset($_SESSION['role'])
    && $_SESSION['role'] === 'admin';

// 公開停止商品へのアクセス制御
if ((int) $goods['is_active'] !== 1 && !$is_owner && !$is_admin) {
    require '../../meetory-header.php';
    ?>
    <link rel="stylesheet" href="/Meetory/meetory/assets/css/goods-detail.css?v=<?= filemtime(__DIR__ . '/../assets/css/goods-detail.css') ?>">
    <main>
        <h1>商品詳細</h1>
        <p>この商品は現在公開停止中です。</p>
<<<<<<< HEAD
        <p><a href="goods-list.php" class="goods-detail-sub-btn">商品一覧に戻る</a></p>
=======
        <p><a class="goods-detail-back-link" href="goods-list.php">商品一覧に戻る</a></p>
>>>>>>> 51e5b2ec30ba846f0b633e1e70cee09a836b5bda
    </main>
    <?php
    require '../../meetory-footer.php';
    exit;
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
<<<<<<< HEAD
<link rel="stylesheet" href="../assets/css/goods-detail.css">
<style>
/* ==============================
    home.css 基準ボタンスタイル統一
   ============================== */

/* メインボタン（#1976d2 塗りつぶし・角丸 8px） */
main .goods-detail-primary-btn {
    display: inline-flex !important;
    align-items: center;
    justify-content: center;
    gap: 8px;
    height: 44px;
    padding: 0 24px;
    border: 1px solid #1976d2 !important;
    border-radius: 8px !important;
    background-color: #1976d2 !important;
    color: #ffffff !important;
    font-size: 14px !important;
    font-weight: 700 !important;
    font-family: inherit;
    text-decoration: none !important;
    white-space: nowrap;
    cursor: pointer;
    box-sizing: border-box;
    box-shadow: none !important;
    transition: background-color 0.15s, border-color 0.15s;
}

main .goods-detail-primary-btn:hover {
    background-color: #1565c0 !important;
    border-color: #1565c0 !important;
}

/* サブボタン（白背景・1px solid #1976d2・角丸 8px・ホバー #eef6fd） */
main .goods-detail-sub-btn,
main .favorite-form .favorite-btn-detail {
    display: inline-flex !important;
    align-items: center;
    justify-content: center;
    gap: 8px;
    height: 42px;
    padding: 0 20px;
    border: 1px solid #1976d2 !important;
    border-radius: 8px !important;
    background-color: #ffffff !important;
    color: #1976d2 !important;
    font-size: 13px !important;
    font-weight: 700 !important;
    font-family: inherit;
    text-decoration: none !important;
    white-space: nowrap;
    cursor: pointer;
    box-sizing: border-box;
    box-shadow: none !important;
    transition: background-color 0.15s, border-color 0.15s, color 0.15s;
}

main .goods-detail-sub-btn:hover,
main .favorite-form .favorite-btn-detail:hover {
    background-color: #eef6fd !important;
    color: #1976d2 !important;
}

/* ほしいものリスト登録済み状態 */
main .favorite-form .favorite-btn-detail.is-favorited {
    border-color: #e11d48 !important;
    background-color: #fff1f2 !important;
    color: #e11d48 !important;
}

main .favorite-form .favorite-btn-detail.is-favorited:hover {
    background-color: #ffe4e6 !important;
}

/* 危険操作ボタン（削除・通報：白背景・赤枠線・角丸 8px） */
main .goods-detail-danger-btn {
    display: inline-flex !important;
    align-items: center;
    justify-content: center;
    gap: 8px;
    height: 42px;
    padding: 0 20px;
    border: 1px solid #dc2626 !important;
    border-radius: 8px !important;
    background-color: #ffffff !important;
    color: #dc2626 !important;
    font-size: 13px !important;
    font-weight: 700 !important;
    font-family: inherit;
    text-decoration: none !important;
    white-space: nowrap;
    cursor: pointer;
    box-sizing: border-box;
    box-shadow: none !important;
    transition: background-color 0.15s;
}

main .goods-detail-danger-btn:hover {
    background-color: #fef2f2 !important;
}

/* ボタン配置グループ */
.favorite-form {
    margin: 14px 0;
}

.goods-detail-btn-row {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 12px;
    margin-top: 12px;
}

.goods-detail-btn-row form {
    margin: 0;
}

@media (max-width: 520px) {
    main .favorite-form .favorite-btn-detail,
    .goods-detail-btn-row {
        flex-direction: column;
        align-items: stretch;
        width: 100%;
    }

    main .goods-detail-primary-btn,
    main .goods-detail-sub-btn,
    main .goods-detail-danger-btn {
        width: 100%;
    }
}
</style>
=======
<link rel="stylesheet" href="/Meetory/meetory/assets/css/goods-detail.css?v=<?= filemtime(__DIR__ . '/../assets/css/goods-detail.css') ?>">
>>>>>>> 51e5b2ec30ba846f0b633e1e70cee09a836b5bda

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

        <!-- ほしいものリストボタン -->
        <form
            action="<?= $is_favorited ? '../goods/goods-favorite-delete.php' : '../goods/goods-favorite-add.php' ?>"
            method="post"
            class="favorite-form"
        >
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="goods_id" value="<?= (int) $goods['goods_id'] ?>">
            <input type="hidden" name="return_url" value="goods-detail.php?goods_id=<?= (int) $goods['goods_id'] ?>">
            <button
                type="submit"
                class="js-favorite-btn favorite-btn-detail<?= $is_favorited ? ' is-favorited' : '' ?>"
                data-goods-id="<?= (int) $goods['goods_id'] ?>"
                data-is-logged-in="<?= isset($_SESSION['user_id']) ? '1' : '0' ?>"
                data-csrf-token="<?= htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8') ?>"
            >
                <i class="fa-solid fa-heart<?= $is_favorited ? '' : '-o' ?>"></i>
                <?= $is_favorited ? ' ほしいものリストから解除' : ' ほしいものリストに追加' ?>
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

<<<<<<< HEAD
        <div class="goods-detail-btn-row">
            <a href="../messages/message-start.php?goods_id=<?= (int) $goods['goods_id'] ?>" class="goods-detail-sub-btn">
                出品者にDMを送る
            </a>
        </div>
=======
            <p>
                <a href="../messages/message-start.php?goods_id=<?= (int) $goods['goods_id'] ?>">
                    出品者にDMを送る
                </a>
            </p>
        </section>
>>>>>>> 51e5b2ec30ba846f0b633e1e70cee09a836b5bda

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
                <button type="submit" class="goods-detail-sub-btn">カートに入れる</button>
            </form>

            <a href="../purchase/buy.php?goods_id=<?= (int) $goods['goods_id'] ?>" class="goods-detail-primary-btn">
                この商品を購入する
            </a>
        </div>

    <?php elseif (!isset($_SESSION['user_id'])): ?>

        <p>カートの利用・購入にはログインしてください。</p>

        <div class="goods-detail-btn-row">
            <a href="../user/login.php" class="goods-detail-primary-btn">ログイン</a>
        </div>

    <?php elseif ($is_owner): ?>

        <p>自分が出品した商品は購入できません。</p>

    <?php else: ?>

        <p>この商品はカートに追加できません。</p>

    <?php endif; ?>

    </section>

    <section class="goods-detail-tools">
        <h2>その他</h2>

<<<<<<< HEAD
    <div class="goods-detail-btn-row">
        <a href="goods-list.php" class="goods-detail-sub-btn">商品一覧に戻る</a>

        <?php if (isset($_SESSION['user_id']) && !$is_owner): ?>
            <a href="../reports/report.php?target_type=goods&amp;target_id=<?= (int) $goods['goods_id'] ?>" class="goods-detail-danger-btn">
                この商品を通報する
            </a>
        <?php endif; ?>

        <?php if ($is_admin || $is_owner): ?>
            <a href="goods-edit.php?goods_id=<?= (int) $goods['goods_id'] ?>" class="goods-detail-sub-btn">
                商品を編集する
            </a>

            <a href="goods-delete.php?goods_id=<?= (int) $goods['goods_id'] ?>" class="goods-detail-danger-btn">
                商品を削除する
            </a>
        <?php endif; ?>
=======
        <div class="goods-detail-tool-actions">
            <a class="goods-detail-tool-button is-back" href="goods-list.php">
                <i class="fa-solid fa-arrow-left" aria-hidden="true"></i>
                商品一覧に戻る
            </a>

            <?php if (isset($_SESSION['user_id']) && !$is_owner): ?>
                <a
                    class="goods-detail-tool-button is-report"
                    href="../reports/report.php?target_type=goods&amp;target_id=<?= (int) $goods['goods_id'] ?>"
                >
                    <i class="fa-solid fa-flag" aria-hidden="true"></i>
                    この商品を通報する
                </a>
            <?php endif; ?>

            <?php if ($is_admin || $is_owner): ?>
                <a
                    class="goods-detail-tool-button is-edit"
                    href="goods-edit.php?goods_id=<?= (int) $goods['goods_id'] ?>"
                >
                    <i class="fa-solid fa-pen-to-square" aria-hidden="true"></i>
                    商品を編集する
                </a>

                <a
                    class="goods-detail-tool-button is-delete"
                    href="goods-delete.php?goods_id=<?= (int) $goods['goods_id'] ?>"
                >
                    <i class="fa-solid fa-trash" aria-hidden="true"></i>
                    商品を削除する
                </a>
            <?php endif; ?>
        </div>

    </section>

        </div>
>>>>>>> 51e5b2ec30ba846f0b633e1e70cee09a836b5bda
    </div>

</main>

<!-- ほしいものリスト用JavaScript -->
<script src="../assets/js/favorites.js" defer></script>
<script src="../assets/js/goods-detail.js" defer></script>

<style>
/* goods-detail.css を最優先で上書きして home.css 基準のボタンに統一 */
html body main a.goods-detail-primary-btn,
html body main button.goods-detail-primary-btn {
    display: inline-flex !important;
    align-items: center !important;
    justify-content: center !important;
    gap: 8px !important;
    height: 44px !important;
    padding: 0 24px !important;
    border: 1px solid #1976d2 !important;
    border-radius: 8px !important;
    background: #1976d2 !important;
    background-color: #1976d2 !important;
    color: #ffffff !important;
    font-size: 14px !important;
    font-weight: 700 !important;
    text-decoration: none !important;
    box-shadow: none !important;
    cursor: pointer !important;
}

html body main a.goods-detail-primary-btn:hover,
html body main button.goods-detail-primary-btn:hover {
    background: #1565c0 !important;
    background-color: #1565c0 !important;
}

html body main a.goods-detail-sub-btn,
html body main button.goods-detail-sub-btn,
html body main form.favorite-form button.favorite-btn-detail {
    display: inline-flex !important;
    align-items: center !important;
    justify-content: center !important;
    gap: 8px !important;
    height: 42px !important;
    padding: 0 20px !important;
    border: 1px solid #1976d2 !important;
    border-radius: 8px !important;
    background: #ffffff !important;
    background-color: #ffffff !important;
    color: #1976d2 !important;
    font-size: 13px !important;
    font-weight: 700 !important;
    text-decoration: none !important;
    box-shadow: none !important;
    cursor: pointer !important;
}

html body main a.goods-detail-sub-btn:hover,
html body main button.goods-detail-sub-btn:hover,
html body main form.favorite-form button.favorite-btn-detail:hover {
    background: #eef6fd !important;
    background-color: #eef6fd !important;
    color: #1976d2 !important;
}

html body main form.favorite-form button.favorite-btn-detail.is-favorited {
    border-color: #e11d48 !important;
    background: #fff1f2 !important;
    background-color: #fff1f2 !important;
    color: #e11d48 !important;
}

html body main a.goods-detail-danger-btn,
html body main button.goods-detail-danger-btn {
    display: inline-flex !important;
    align-items: center !important;
    justify-content: center !important;
    gap: 8px !important;
    height: 42px !important;
    padding: 0 20px !important;
    border: 1px solid #dc2626 !important;
    border-radius: 8px !important;
    background: #ffffff !important;
    background-color: #ffffff !important;
    color: #dc2626 !important;
    font-size: 13px !important;
    font-weight: 700 !important;
    text-decoration: none !important;
    box-shadow: none !important;
    cursor: pointer !important;
}

html body main a.goods-detail-danger-btn:hover,
html body main button.goods-detail-danger-btn:hover {
    background: #fef2f2 !important;
    background-color: #fef2f2 !important;
}
</style>
<?php require '../../meetory-footer.php'; ?>