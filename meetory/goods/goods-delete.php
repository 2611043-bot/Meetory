<?php require_once '../../meetory-functions.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ログイン確認
if (!isset($_SESSION['user_id'])) {
    header('Location: ../user/login.php');
    exit;
}

$css_path = __DIR__ . '/../assets/css/goods-delete.css';
$page_css = '../assets/css/goods-delete.css?v=' . (is_file($css_path) ? filemtime($css_path) : time());

// エラー画面表示ヘルパー（goods-delete.css を共通利用）
$render_goods_delete_confirm_error = static function (string $message, int $status_code = 400) use ($page_css): void {
    http_response_code($status_code);

    require '../../meetory-header.php';
    ?>
    <link rel="stylesheet" href="<?= htmlspecialchars($page_css, ENT_QUOTES, 'UTF-8') ?>">

    <main class="goods-delete-page">
        <section class="goods-delete-card is-error">
            <div class="goods-delete-error-icon" aria-hidden="true">!</div>
            <h1>削除確認画面を表示できませんでした</h1>

            <p class="goods-delete-error-message">
                <?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?>
            </p>

            <div class="goods-delete-error-actions">
                <a href="goods-list.php" class="goods-delete-error-primary-btn">
                    商品一覧へ戻る
                </a>
                <a href="../user/mypage.php" class="goods-delete-error-secondary-btn">
                    マイページへ戻る
                </a>
            </div>
        </section>
    </main>

    <?php
    require '../../meetory-footer.php';
    exit;
};

// CSRFトークンを生成
if (
    !isset($_SESSION['csrf_token']) ||
    !is_string($_SESSION['csrf_token']) ||
    $_SESSION['csrf_token'] === ''
) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// 商品IDを取得
$goods_id = filter_input(INPUT_GET, 'goods_id', FILTER_VALIDATE_INT);

if ($goods_id === false || $goods_id === null || $goods_id <= 0) {
    $render_goods_delete_confirm_error('商品IDが正しくありません。', 400);
}

$pdo = getPDO();

// 出品制限の確認
if (!canListGoods($pdo, (int) $_SESSION['user_id'])) {
    $suspension = isAccountSuspended($pdo, (int) $_SESSION['user_id']);
    if ($suspension !== null) {
        $render_goods_delete_confirm_error('アカウント停止中のため商品を削除できません。', 403);
    }
    $render_goods_delete_confirm_error('出品制限が適用されているため商品を削除できません。', 403);
}

$is_admin = isset($_SESSION['role'])
    && $_SESSION['role'] === 'admin';

// 商品情報を取得
$sql = 'SELECT goods_id, seller_id, goods_name, price
        FROM goods
        WHERE goods_id = ?';

$stmt = $pdo->prepare($sql);
$stmt->execute([$goods_id]);

$goods = $stmt->fetch(PDO::FETCH_ASSOC);

// 商品が存在するか確認
if (!$goods) {
    $render_goods_delete_confirm_error('商品が見つかりません。', 404);
}

// 管理者でなく、出品者本人でもない場合は拒否
if (
    !$is_admin &&
    (string)$goods['seller_id'] !== (string)$_SESSION['user_id']
) {
    $render_goods_delete_confirm_error('この商品を削除する権限がありません。', 403);
}

require '../../meetory-header.php';
?>

<link rel="stylesheet" href="<?= htmlspecialchars($page_css, ENT_QUOTES, 'UTF-8') ?>">

<main class="goods-delete-page">
    <section class="goods-delete-card">
        <h1>商品を削除しますか？</h1>

        <p class="goods-delete-intro">次の商品を削除してもよろしいですか？</p>

        <div class="goods-delete-product">
            <h2>
                <?= htmlspecialchars($goods['goods_name'], ENT_QUOTES, 'UTF-8') ?>
            </h2>

            <p class="goods-delete-price">
                価格：<?= number_format((int)$goods['price']) ?>円
            </p>
        </div>

        <p class="goods-delete-warning">削除すると元に戻せません。</p>

        <div class="goods-delete-actions">
            <a class="goods-delete-cancel" href="goods-detail.php?goods_id=<?= (int)$goods['goods_id'] ?>">
                キャンセル
            </a>

            <form action="goods-delete-process.php" method="post">
                <input
                    type="hidden"
                    name="goods_id"
                    value="<?= (int)$goods['goods_id'] ?>"
                >

                <!-- CSRFトークン -->
                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= htmlspecialchars(
                        $_SESSION['csrf_token'],
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>"
                >

                <button type="submit">削除する</button>
            </form>
        </div>
    </section>
</main>

<?php require '../../meetory-footer.php'; ?>