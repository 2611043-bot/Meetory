<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// CSRFトークンを生成
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

require_once '../../meetory-functions.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ../user/login.php');
    exit;
}

$css_path = __DIR__ . '/../assets/css/goods-edit.css';
$page_css = '../assets/css/goods-edit.css?v=' . (is_file($css_path) ? filemtime($css_path) : time());

// エラー画面表示ヘルパー（goods-edit.css を共通利用）
$render_goods_edit_form_error = static function (string $message, int $status_code = 400) use ($page_css): void {
    http_response_code($status_code);

    require '../../meetory-header.php';
    ?>
    <link rel="stylesheet" href="<?= htmlspecialchars($page_css, ENT_QUOTES, 'UTF-8') ?>">

    <div class="goods-edit-confirm-error-page">
        <main class="goods-edit-confirm-error-container">
            <div class="goods-edit-confirm-error-icon" aria-hidden="true">!</div>
            <h1 class="goods-edit-confirm-error-title">商品編集画面を表示できませんでした</h1>

            <p class="goods-edit-confirm-error-message">
                <?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?>
            </p>

            <div class="goods-edit-confirm-error-actions">
                <a href="goods-list.php" class="goods-edit-confirm-error-primary-btn">
                    商品一覧へ戻る
                </a>
                <a href="../user/mypage.php" class="goods-edit-confirm-error-secondary-btn">
                    マイページへ戻る
                </a>
            </div>
        </main>
    </div>

    <?php
    require '../../meetory-footer.php';
    exit;
};

$goods_id = filter_input(INPUT_GET, 'goods_id', FILTER_VALIDATE_INT);

if ($goods_id === false || $goods_id === null || $goods_id <= 0) {
    $render_goods_edit_form_error('商品IDが正しくありません。', 400);
}

$pdo = getPDO();

// 出品制限の確認
if (!canListGoods($pdo, (int) $_SESSION['user_id'])) {
    $suspension = isAccountSuspended($pdo, (int) $_SESSION['user_id']);
    if ($suspension !== null) {
        $render_goods_edit_form_error('アカウント停止中のため商品を編集できません。', 403);
    }
    $render_goods_edit_form_error('出品制限が適用されているため商品を編集できません。', 403);
}

$is_admin = isset($_SESSION['role'])
    && $_SESSION['role'] === 'admin';

// 商品情報を取得
$sql = 'SELECT goods_id, seller_id, goods_name, description, price, `condition`, category_id
        FROM goods
        WHERE goods_id = ?';

$stmt = $pdo->prepare($sql);
$stmt->execute([$goods_id]);

$goods = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$goods) {
    $render_goods_edit_form_error('商品が見つかりません。', 404);
}

// 管理者でなく、出品者本人でもない場合は拒否
if (
    !$is_admin &&
    (string)$goods['seller_id'] !== (string)$_SESSION['user_id']
) {
    $render_goods_edit_form_error('この商品を編集する権限がありません。', 403);
}

// カテゴリー一覧を取得
$sql = 'SELECT category_id, category_name FROM categories';
$stmt = $pdo->query($sql);
$categories = $stmt->fetchAll(PDO::FETCH_ASSOC);

require '../../meetory-header.php';
?>

<link rel="stylesheet" href="<?= htmlspecialchars($page_css, ENT_QUOTES, 'UTF-8') ?>">

<h2>商品編集</h2>

<form action="goods-edit-process.php" method="post">

    <input type="hidden" name="goods_id"
            value="<?= htmlspecialchars((string)$goods['goods_id'], ENT_QUOTES, 'UTF-8') ?>">
            
    <!-- CSRFトークンを送信 -->
    <input
        type="hidden"
        name="csrf_token"
        value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>"
    >

    <p>
        <label for="goods_name">商品名</label><br>
        <input type="text" id="goods_name" name="goods_name"
                value="<?= htmlspecialchars($goods['goods_name'], ENT_QUOTES, 'UTF-8') ?>"
                required maxlength="255">
    </p>

    <p>
        <label for="description">商品説明</label><br>
        <textarea id="description" name="description" required><?= htmlspecialchars($goods['description'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>
    </p>

    <p>
        <label for="price">価格</label><br>
        <input type="number" id="price" name="price"
                value="<?= htmlspecialchars((string)$goods['price'], ENT_QUOTES, 'UTF-8') ?>"
                min="0" required>
    </p>

    <p>
        <label for="condition">商品の状態</label><br>
        <select id="condition" name="condition" required>
            <?php
            $conditions = ['新品', '未使用', '目立った傷や汚れなし',
                            'やや傷や汚れあり', '傷や汚れあり'];

            foreach ($conditions as $condition) {
                $selected = ($goods['condition'] === $condition) ? 'selected' : '';
                echo '<option value="' .
                    htmlspecialchars($condition, ENT_QUOTES, 'UTF-8') . '" ' .
                    $selected . '>' .
                    htmlspecialchars($condition, ENT_QUOTES, 'UTF-8') .
                    '</option>';
            }
            ?>
        </select>
    </p>

    <p>
        <label for="category_id">カテゴリー</label><br>
        <select id="category_id" name="category_id" required>
            <?php foreach ($categories as $category): ?>
                <option value="<?= (int)$category['category_id'] ?>"
                    <?= ((int)$goods['category_id'] === (int)$category['category_id']) ? 'selected' : '' ?>>
                    <?= htmlspecialchars($category['category_name'], ENT_QUOTES, 'UTF-8') ?>
                </option>
            <?php endforeach; ?>
        </select>
    </p>

    <div class="goods-edit-actions">
        <a class="goods-edit-cancel" href="goods-detail.php?goods_id=<?= (int)$goods['goods_id'] ?>">
            キャンセル
        </a>
        <button type="submit">変更を保存</button>
    </div>
</form>

<?php require '../../meetory-footer.php'; ?>