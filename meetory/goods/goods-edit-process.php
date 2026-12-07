<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$base_dir = __DIR__ . '/../..';
require_once $base_dir . '/meetory-functions.php';
require_once __DIR__ . '/../notifications/create-notification.php';
// エラー画面表示ヘルパー（home.css 基準のデザイン）
$render_goods_edit_error = static function (string $message, int $status_code = 400, int $goods_id = 0) use ($base_dir): void {
    http_response_code($status_code);

    $css_path = __DIR__ . '/../assets/css/goods-edit-process.css';
    $page_css = '../assets/css/goods-edit-process.css?v=' . (is_file($css_path) ? filemtime($css_path) : time());

    $primary_href = $goods_id > 0
        ? 'goods-edit.php?goods_id=' . $goods_id
        : 'goods-list.php';
    $primary_label = $goods_id > 0
        ? '商品編集画面へ戻る'
        : '商品一覧へ戻る';

    require_once $base_dir . '/meetory-header.php';
    ?>
    <link rel="stylesheet" href="<?= htmlspecialchars($page_css, ENT_QUOTES, 'UTF-8') ?>">

    <div class="goods-edit-error-page">
        <main class="goods-edit-error-container">
            <div class="goods-edit-error-icon" aria-hidden="true">!</div>
            <h1 class="goods-edit-error-title">商品を更新できませんでした</h1>
            <p class="goods-edit-error-message">
                <?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?>
            </p>

            <div class="goods-edit-error-actions">
                <a href="<?= htmlspecialchars($primary_href, ENT_QUOTES, 'UTF-8') ?>" class="goods-edit-error-primary-btn">
                    <?= htmlspecialchars($primary_label, ENT_QUOTES, 'UTF-8') ?>
                </a>
                <a href="goods-list.php" class="goods-edit-error-secondary-btn">
                    商品一覧へ戻る
                </a>
            </div>
        </main>
    </div>

    <?php
    require_once $base_dir . '/meetory-footer.php';
    exit;
};

// ログイン確認
if (!isset($_SESSION['user_id'])) {
    header('Location: ../user/login.php');
    exit;
}

// POST送信確認
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $render_goods_edit_error('不正なアクセスです。', 405);
}

// CSRF対策
$csrf_token = $_POST['csrf_token'] ?? '';

if (
    !is_string($csrf_token) ||
    !isset($_SESSION['csrf_token']) ||
    !is_string($_SESSION['csrf_token']) ||
    $_SESSION['csrf_token'] === '' ||
    !hash_equals($_SESSION['csrf_token'], $csrf_token)
) {
    $render_goods_edit_error('不正なリクエストです。商品編集画面を開き直してください。', 400);
}

// 商品ID確認
$goods_id_input = $_POST['goods_id'] ?? '';

if (
    !is_string($goods_id_input) ||
    !ctype_digit($goods_id_input) ||
    (int)$goods_id_input < 1
) {
    $render_goods_edit_error('商品IDが正しくありません。', 400);
}

$goods_id = (int)$goods_id_input;
$user_id = $_SESSION['user_id'];

// 管理者かどうか確認
$is_admin = isset($_SESSION['role'])
    && $_SESSION['role'] === 'admin';

$goods_name = trim($_POST['goods_name'] ?? '');
$description = trim($_POST['description'] ?? '');
$price_input = $_POST['price'] ?? '';
$condition = $_POST['condition'] ?? '';
$category_id_input = $_POST['category_id'] ?? '';

// 入力チェック
if ($goods_name === '' || $description === '') {
    $render_goods_edit_error('商品名と商品説明を入力してください。', 400, $goods_id);
}

if (
    !is_string($price_input) ||
    !ctype_digit($price_input)
) {
    $render_goods_edit_error('価格は0以上の整数で入力してください。', 400, $goods_id);
}

$price = (int)$price_input;

if ($price > 2147483647) {
    $render_goods_edit_error('価格が大きすぎます。', 400, $goods_id);
}

if (
    !is_string($category_id_input) ||
    !ctype_digit($category_id_input) ||
    (int)$category_id_input < 1
) {
    $render_goods_edit_error('カテゴリーが正しくありません。', 400, $goods_id);
}

$category_id = (int)$category_id_input;

$conditions = [
    '新品',
    '未使用',
    '目立った傷や汚れなし',
    'やや傷や汚れあり',
    '傷や汚れあり'
];

if (
    !is_string($condition) ||
    !in_array($condition, $conditions, true)
) {
    $render_goods_edit_error('商品の状態が正しくありません。', 400, $goods_id);
}

$pdo = getPDO();

// 出品制限の確認
if (!canListGoods($pdo, (int) $user_id)) {
    $suspension = isAccountSuspended($pdo, (int) $user_id);
    if ($suspension !== null) {
        $render_goods_edit_error('アカウント停止中のため商品を編集できません。', 403, $goods_id);
    }
    $render_goods_edit_error('出品制限が適用されているため商品を編集できません。', 403, $goods_id);
}

try {
    // 商品の出品者・現在の価格・商品名・売却状態を確認
    $sql = 'SELECT seller_id, price AS old_price, goods_name, is_sold
            FROM goods
            WHERE goods_id = ?';

    $stmt = $pdo->prepare($sql);
    $stmt->execute([$goods_id]);

    $product = $stmt->fetch(PDO::FETCH_ASSOC);

    // 商品が存在するか確認
    if (!$product) {
        $render_goods_edit_error('商品が見つかりません。', 404);
    }

    $oldPrice = (int) $product['old_price'];
    $sellerId = (int) $product['seller_id'];
    $goodsName = $product['goods_name'];
    $isSold = (int) $product['is_sold'];

    // 管理者でなく、出品者本人でもない場合は拒否
    if (
        !$is_admin &&
        (string)$product['seller_id'] !== (string)$user_id
    ) {
        $render_goods_edit_error('この商品を編集する権限がありません。', 403);
    }

    // カテゴリーが存在するか確認
    $sql = 'SELECT COUNT(*)
            FROM categories
            WHERE category_id = ?';

    $stmt = $pdo->prepare($sql);
    $stmt->execute([$category_id]);

    if ((int)$stmt->fetchColumn() === 0) {
        $render_goods_edit_error('カテゴリーが存在しません。', 400, $goods_id);
    }

    // 商品を更新
    $sql = 'UPDATE goods
            SET goods_name = ?,
                description = ?,
                price = ?,
                `condition` = ?,
                category_id = ?
            WHERE goods_id = ?';

    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        $goods_name,
        $description,
        $price,
        $condition,
        $category_id,
        $goods_id
    ]);

    // 価格が値下げされた場合、お気に入り登録者へ通知を作成
    if ($price < $oldPrice && $isSold === 0) {
        // お気に入り登録者（出品者本人を除く）を取得
        $stmtFav = $pdo->prepare(
            'SELECT user_id
            FROM favorites
            WHERE goods_id = ?
              AND user_id <> ?'
        );
        $stmtFav->execute([$goods_id, $sellerId]);
        $favoritedUserIds = $stmtFav->fetchAll(PDO::FETCH_COLUMN);

        foreach ($favoritedUserIds as $favoritedUserId) {
            // 通知設定を確認（type_price_down = 0 の場合はスキップ）
            $settings = getNotificationSettings($pdo, (int) $favoritedUserId);
            if ((int) $settings['type_price_down'] !== 1) {
                continue;
            }

            createNotification(
                $pdo,
                (int) $favoritedUserId,
                'price_down',
                'お気に入り商品の価格が下がりました',
                'お気に入り登録している「' . $goodsName . '」が' .
                number_format($oldPrice) . '円から' . number_format($price) . '円に値下げされました',
                $goods_id
            );
        }
    }

    // 商品詳細画面へ戻る
    header('Location: goods-detail.php?goods_id=' . $goods_id);
    exit;

} catch (Throwable $e) {
    error_log('goods-edit-process: ' . $e->getMessage());
    $render_goods_edit_error('商品の更新に失敗しました。時間をおいて再度お試しください。', 500, $goods_id);
}