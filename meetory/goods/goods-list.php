<?php
// セッション開始
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

require_once '../../meetory-functions.php';

// データベースに接続
$pdo = getPDO();

// 検索条件を取得
$keyword = $_GET['keyword'] ?? '';
$min_price = $_GET['min_price'] ?? '';
$max_price = $_GET['max_price'] ?? '';
$condition = $_GET['condition'] ?? '';
$category_id = $_GET['category_id'] ?? '';

// 文字列以外が送信された場合は空文字にする
$keyword = is_string($keyword) ? trim($keyword) : '';
$min_price = is_string($min_price) ? trim($min_price) : '';
$max_price = is_string($max_price) ? trim($max_price) : '';
$condition = is_string($condition) ? trim($condition) : '';
$category_id = is_string($category_id) ? trim($category_id) : '';

// 商品一覧を取得（各商品の先頭画像も取得）
$sql = '
    SELECT
        g.goods_id,
        g.seller_id,
        g.goods_name,
        g.description,
        g.price,
        g.`condition`,
        g.listed_at,
        (
            SELECT gi.image_path
            FROM goods_images AS gi
            WHERE gi.goods_id = g.goods_id
            ORDER BY gi.display_order ASC, gi.image_id ASC
            LIMIT 1
        ) AS image_path,
        seller.user_name AS seller_name,
        seller.profile_image_type,
        seller.profile_image
    FROM goods AS g
    INNER JOIN users AS seller
        ON seller.user_id = g.seller_id
';

$conditions = [];
$params = [];

// オークション商品は除外
$conditions[] = 'NOT EXISTS (SELECT 1 FROM auctions a WHERE a.goods_id = g.goods_id)';

// 売却済み商品は除外
$conditions[] = 'g.is_sold = 0';

// 公開停止商品は除外
$conditions[] = 'g.is_active = 1';

// カテゴリーで絞り込み
if ($category_id !== '' && ctype_digit($category_id) && (int) $category_id > 0) {
    $conditions[] = 'g.category_id = :category_id';
    $params[':category_id'] = (int) $category_id;
} else {
    $category_id = '';
}

// 商品名で検索
if ($keyword !== '') {
    $conditions[] = 'goods_name LIKE :keyword';
    $params[':keyword'] = '%' . $keyword . '%';
}

// 最低価格で絞り込み
if ($min_price !== '' && ctype_digit($min_price)) {
    $conditions[] = 'price >= :min_price';
    $params[':min_price'] = (int)$min_price;
}

// 最高価格で絞り込み
if ($max_price !== '' && ctype_digit($max_price)) {
    $conditions[] = 'price <= :max_price';
    $params[':max_price'] = (int)$max_price;
}

// 商品状態で絞り込み
$allowed_conditions = [
    '新品',
    '未使用',
    '目立った傷や汚れなし',
    'やや傷や汚れあり',
    '傷や汚れあり'
];

if (in_array($condition, $allowed_conditions, true)) {
    $conditions[] = '`condition` = :condition';
    $params[':condition'] = $condition;
} else {
    $condition = '';
}

// 検索条件をSQLに追加
if (count($conditions) > 0) {
    $sql .= ' WHERE ' . implode(' AND ', $conditions);
}

$sql .= ' ORDER BY listed_at DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$goods_list = $stmt->fetchAll(PDO::FETCH_ASSOC);

// CSRFトークンを作成
if (
    !isset($_SESSION['csrf_token'])
    or !is_string($_SESSION['csrf_token'])
    or $_SESSION['csrf_token'] === ''
) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrf_token = $_SESSION['csrf_token'];

// ログイン中のユーザーが保存済みの商品ID一覧を取得
$favorited_goods_ids = [];
if (isset($_SESSION['user_id']) && is_int((int) $_SESSION['user_id']) && (int) $_SESSION['user_id'] > 0) {
    $login_user_id = (int) $_SESSION['user_id'];
    $fav_stmt = $pdo->prepare(
        'SELECT goods_id FROM favorites WHERE user_id = ?'
    );
    $fav_stmt->execute([$login_user_id]);
    while ($fav_row = $fav_stmt->fetch(PDO::FETCH_ASSOC)) {
        $favorited_goods_ids[] = (int) $fav_row['goods_id'];
    }
}
?>

<?php require '../../meetory-header.php'; ?>


<!-- ページ固有のスタイルシートを読み込む（キャッシュ自動更新付き） -->
<link rel="stylesheet" href="../assets/css/goods-list.css?v=<?= filemtime(__DIR__ . '/../assets/css/goods-list.css') ?>">
<link rel="stylesheet" href="../assets/css/favorites.css">

<div class="goods-list-page">
    <main class="goods-list-container">
        <h1>商品一覧</h1>

        <!-- 商品検索フォーム -->
        <form action="goods-list.php" method="get" class="goods-search-form">

            <?php if ($category_id !== ''): ?>
                <input
                    type="hidden"
                    name="category_id"
                    value="<?= (int) $category_id ?>"
                >
            <?php endif; ?>

            <div class="search-field">
                <label for="keyword">商品名：</label>
                <input
                    type="text"
                    id="keyword"
                    name="keyword"
                    value="<?= htmlspecialchars($keyword, ENT_QUOTES, 'UTF-8') ?>"
                    placeholder="商品名を入力してください"
                >
            </div>

            <div class="search-field search-price">
                <label for="min_price">最低価格：</label>
                <input
                    type="number"
                    id="min_price"
                    name="min_price"
                    min="0"
                    value="<?= htmlspecialchars($min_price, ENT_QUOTES, 'UTF-8') ?>"
                    placeholder="例：1000"
                >
                <span>円</span>
            </div>

            <div class="search-field search-price">
                <label for="max_price">最高価格：</label>
                <input
                    type="number"
                    id="max_price"
                    name="max_price"
                    min="0"
                    value="<?= htmlspecialchars($max_price, ENT_QUOTES, 'UTF-8') ?>"
                    placeholder="例：10000"
                >
                <span>円</span>
            </div>

            <div class="search-field">
                <label for="condition">商品状態：</label>

                <select id="condition" name="condition">
                    <option value="">すべて</option>

                    <option value="新品"
                        <?= $condition === '新品' ? 'selected' : '' ?>>
                        新品
                    </option>

                    <option value="未使用"
                        <?= $condition === '未使用' ? 'selected' : '' ?>>
                        未使用
                    </option>

                    <option value="目立った傷や汚れなし"
                        <?= $condition === '目立った傷や汚れなし' ? 'selected' : '' ?>>
                        目立った傷や汚れなし
                    </option>

                    <option value="やや傷や汚れあり"
                        <?= $condition === 'やや傷や汚れあり' ? 'selected' : '' ?>>
                        やや傷や汚れあり
                    </option>

                    <option value="傷や汚れあり"
                        <?= $condition === '傷や汚れあり' ? 'selected' : '' ?>>
                        傷や汚れあり
                    </option>
                </select>
            </div>

            <div class="search-actions">
                <button type="submit">検索</button>
                <a href="goods-list.php">検索をリセット</a>
            </div>

        </form>

        <?php if (count($goods_list) > 0): ?>

            <div class="goods-list">

        <?php foreach ($goods_list as $goods): ?>

            <?php
            // 商品画像のパスを取得
            $image_path = $goods['image_path'] ?? '';

            // 想定した保存先・ファイル名か確認
            if (
                !is_string($image_path)
                or !preg_match(
                    '~\Auploads/goods/[a-zA-Z0-9_-]+\.(?:jpe?g|png|gif|webp)\z~i',
                    $image_path
                )
                or !is_file(__DIR__ . '/../../' . $image_path)
            ) {
                $image_path = '';
            }
            ?>

            <?php $is_favorited = in_array((int) $goods['goods_id'], $favorited_goods_ids, true); ?>

            <article
                class="goods-item"
                data-detail-url="goods-detail.php?goods_id=<?= (int) $goods['goods_id'] ?>"
            >

                <!-- ほしいものリストボタン -->
                <form
                    action="<?= $is_favorited
                        ? '../goods/goods-favorite-delete.php'
                        : '../goods/goods-favorite-add.php' ?>"
                    method="post"
                    class="favorite-form"
                >
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8') ?>">
                    <input type="hidden" name="goods_id" value="<?= (int) $goods['goods_id'] ?>">
                    <input type="hidden" name="return_url" value="<?= htmlspecialchars('/Meetory/meetory/goods/goods-list.php?' . http_build_query(['keyword' => $keyword, 'min_price' => $min_price, 'max_price' => $max_price, 'condition' => $condition, 'category_id' => $category_id]), ENT_QUOTES, 'UTF-8') ?>">
                    <button
                        type="submit"
                        class="js-favorite-btn favorite-btn<?= $is_favorited ? ' is-favorited' : '' ?>"
                        data-goods-id="<?= (int) $goods['goods_id'] ?>"
                        data-is-logged-in="<?= isset($_SESSION['user_id']) ? '1' : '0' ?>"
                        data-csrf-token="<?= htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8') ?>"
                        aria-label="<?= $is_favorited ? 'ほしいものリストから削除' : 'ほしいものリストに追加' ?>"
                        aria-pressed="<?= $is_favorited ? 'true' : 'false' ?>"
                    >
                        <i class="<?= $is_favorited ? 'fa-solid fa-heart' : 'fa-regular fa-heart' ?>"></i>
                    </button>
                </form>

                <!-- 商品画像 -->
                <?php if ($image_path !== ''): ?>

                    <div class="goods-image">
                        <img
                            src="/Meetory/<?= htmlspecialchars(
                                $image_path,
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>"
                            alt="<?= htmlspecialchars(
                                $goods['goods_name'],
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>"
                            width="200"
                            loading="lazy"
                        >
                    </div>

                <?php else: ?>

                    <p class="no-image-box">画像はありません</p>

                <?php endif; ?>

                <!-- 商品名 -->
                <h2>
                    <?= htmlspecialchars($goods['goods_name'], ENT_QUOTES, 'UTF-8') ?>
                </h2>

                <p class="goods-price">
                    価格：
                    <?= number_format((int)$goods['price']) ?>円
                </p>

                <p class="goods-condition">
                    商品の状態：
                    <?= htmlspecialchars($goods['condition'], ENT_QUOTES, 'UTF-8') ?>
                </p>

                <a
                    class="goods-seller"
                    href="../user/profile.php?user_id=<?= (int) $goods['seller_id'] ?>"
                >
                    <span class="goods-seller-avatar">
                        <?= renderProfileAvatar($goods, '', '') ?>
                    </span>
                    <span>
                        出品者：
                        <?= htmlspecialchars($goods['seller_name'], ENT_QUOTES, 'UTF-8') ?>
                    </span>
                </a>

                <p class="goods-description">
                    <?= nl2br(htmlspecialchars($goods['description'], ENT_QUOTES, 'UTF-8')) ?>
                </p>

            </article>

            <hr>

        <?php endforeach; ?>

            </div>

        <?php else: ?>

            <p class="goods-empty">現在、出品されている商品はありません。</p>

        <?php endif; ?>

    </main>
</div>

<!-- ほしいものリスト用JavaScript -->
<script src="../assets/js/favorites.js?v=<?= filemtime(__DIR__ . '/../assets/js/favorites.js') ?>" defer></script>

<?php require '../../meetory-footer.php'; ?>