<?php

// セッション開始
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

// Meetoryデザイン基準のエラー案内画面を表示して終了する関数
function renderCartProcessError(string $message, bool $showCheckoutBack = false): void
{
    $css_path = __DIR__ . '/../assets/css/cart-process.css';
    $page_css = '../assets/css/cart-process.css?v=' . (is_file($css_path) ? filemtime($css_path) : time());

    require '../../meetory-header.php';
    ?>
    <link rel="stylesheet" href="<?= htmlspecialchars($page_css, ENT_QUOTES, 'UTF-8') ?>">

    <div class="cart-process-page">
        <main class="cart-process-container">
            <div class="cart-process-icon" aria-hidden="true">!</div>
            <h1 class="cart-process-title">購入手続きを完了できませんでした</h1>
            <p class="cart-process-message">
                <?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?>
            </p>

            <div class="cart-process-actions">
                <?php if ($showCheckoutBack): ?>
                    <a href="cart-checkout.php" class="cart-process-primary-btn">
                        購入確認画面に戻る
                    </a>
                    <a href="cart-list.php" class="cart-process-secondary-btn">
                        カートに戻る
                    </a>
                <?php else: ?>
                    <a href="cart-list.php" class="cart-process-primary-btn">
                        カートに戻る
                    </a>
                    <a href="../goods/goods-list.php" class="cart-process-secondary-btn">
                        商品一覧を見る
                    </a>
                <?php endif; ?>
            </div>
        </main>
    </div>

    <?php
    require '../../meetory-footer.php';
    exit;
}

// POST送信以外は拒否
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    renderCartProcessError('不正なアクセスです。');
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
require_once '../notifications/create-notification.php';

$pdo = getPDO();

$user_id = (int) $_SESSION['user_id'];

// CSRF対策
$csrf_token = $_POST['csrf_token'] ?? '';

if (
    !isset($_SESSION['csrf_token']) ||
    !is_string($_SESSION['csrf_token']) ||
    $_SESSION['csrf_token'] === '' ||
    !is_string($csrf_token) ||
    !hash_equals($_SESSION['csrf_token'], $csrf_token)
) {
    renderCartProcessError('不正なリクエストです。購入確認画面を開き直してください。', true);
}

// 配送先を取得
$address_input = $_POST['address'] ?? '';

if (!is_string($address_input)) {
    renderCartProcessError('配送先住所を正しく入力してください。', true);
}

$address = trim($address_input);

// 支払い方法を取得
$payment_method = $_POST['payment_method'] ?? '';

if (!is_string($payment_method)) {
    renderCartProcessError('支払い方法が正しくありません。', true);
}

// 入力チェック
if ($address === '' || mb_strlen($address) > 255) {
    renderCartProcessError('配送先住所を正しく入力してください。', true);
}

// 選択可能な支払い方法を制限する
$allowed_payment_methods = [
    '銀行振込（テスト）',
    'その他（テスト）'
];

if (!in_array($payment_method, $allowed_payment_methods, true)) {
    renderCartProcessError('支払い方法が正しくありません。', true);
}

try {

    // トランザクション開始
    $pdo->beginTransaction();

    // カート内の商品を取得し、購入直前の状態を確認する
    // FOR UPDATEで対象商品をロックする
    $sql = '
        SELECT
            c.cart_id,
            g.goods_id,
            g.goods_name,
            g.seller_id,
            g.price,
            g.is_sold,
            g.is_active
        FROM cart AS c
        INNER JOIN goods AS g
            ON c.goods_id = g.goods_id
        WHERE c.user_id = ?
        FOR UPDATE
    ';

    $stmt = $pdo->prepare($sql);
    $stmt->execute([$user_id]);

    $cart_items = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // カートが空の場合
    if (empty($cart_items)) {
        throw new RuntimeException(
            'カートに商品がありません。'
        );
    }

    $total_price = 0;

    // カート内の全商品をチェックする
    foreach ($cart_items as $item) {

        // 自分が出品した商品は購入できない
        if ((int) $item['seller_id'] === $user_id) {
            throw new RuntimeException(
                '自分が出品した商品がカートに含まれています。カートから削除してください。'
            );
        }

        // 売却済みの商品は購入できない
        if ((int) $item['is_sold'] !== 0) {
            throw new RuntimeException(
                '売却済みの商品がカートに含まれています。カートから削除してください。'
            );
        }

        // 公開停止商品は購入できない
        if ((int) $item['is_active'] !== 1) {
            throw new RuntimeException(
                '公開停止中の商品がカートに含まれています。カートから削除してください。'
            );
        }

        // 合計金額を計算する
        $total_price += (int) $item['price'];
    }

    // 購入情報をbuyテーブルに登録する
    $sql = '
        INSERT INTO buy (
            buyer_id,
            total_price,
            purchased_at,
            payment_method,
            transaction_status,
            address
        )
        VALUES (?, ?, NOW(), ?, ?, ?)
    ';

    $stmt = $pdo->prepare($sql);

    $stmt->execute([
        $user_id,
        $total_price,
        $payment_method,
        '購入済み',
        $address
    ]);

    // 登録した購入情報のIDを取得する
    $transaction_id = (int) $pdo->lastInsertId();

    // 商品ごとの購入情報を登録する
    $insert_item_sql = '
        INSERT INTO buy_items (
            transaction_id,
            goods_id,
            purchase_price
        )
        VALUES (?, ?, ?)
    ';

    $insert_item_stmt = $pdo->prepare($insert_item_sql);

    // 商品を売却済みに変更するSQL
    $update_goods_sql = '
        UPDATE goods
        SET is_sold = 1
        WHERE goods_id = ?
            AND is_sold = 0
            AND is_active = 1
    ';

    $update_goods_stmt = $pdo->prepare($update_goods_sql);

    // 購入した商品をカートから削除するSQL
    $delete_cart_sql = '
        DELETE FROM cart
        WHERE cart_id = ?
            AND user_id = ?
    ';

    $delete_cart_stmt = $pdo->prepare($delete_cart_sql);

    foreach ($cart_items as $item) {

        $goods_id = (int) $item['goods_id'];
        $price = (int) $item['price'];
        $cart_id = (int) $item['cart_id'];

        // 購入商品を登録する
        $insert_item_stmt->execute([
            $transaction_id,
            $goods_id,
            $price
        ]);

        // 商品を売却済みにする
        $update_goods_stmt->execute([$goods_id]);

        // 1件更新されなければ処理を中止する
        if ($update_goods_stmt->rowCount() !== 1) {
            throw new RuntimeException(
                '商品の購入処理に失敗しました。'
            );
        }

        // カートから購入済み商品を削除する
        $delete_cart_stmt->execute([
            $cart_id,
            $user_id
        ]);

        // 削除できなかった場合は処理を中止する
        if ($delete_cart_stmt->rowCount() !== 1) {
            throw new RuntimeException(
                'カートの更新に失敗しました。'
            );
        }
    }

    // すべて成功したら確定
    $pdo->commit();

    // 出品者へ購入通知を作成（重複は作成しない）
    // 出品者ごとに購入商品名をまとめる
    $sellerGoods = [];
    foreach ($cart_items as $item) {
        $sellerId = (int) $item['seller_id'];
        $sellerGoods[$sellerId][] = $item['goods_name'];
    }

    $stmtNotify = $pdo->prepare(
        'SELECT COUNT(*) FROM notifications
         WHERE user_id = ? AND type = ? AND related_id = ?'
    );

    foreach ($sellerGoods as $sellerId => $goodsNames) {
        $stmtNotify->execute([$sellerId, 'purchase', $transaction_id]);
        $alreadyNotified = $stmtNotify->fetchColumn() > 0;

        if (!$alreadyNotified) {
            $goodsList = implode('、', $goodsNames);
            createNotification(
                $pdo,
                $sellerId,
                'purchase',
                '商品が購入されました',
                '出品した「' . $goodsList . '」が購入されました',
                $transaction_id
            );
        }
    }

    // 購入完了画面へ移動
    header(
        'Location: cart-complete.php?transaction_id='
        . $transaction_id
    );
    exit;

} catch (PDOException $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log($e->getMessage());

    renderCartProcessError('購入処理中にエラーが発生しました。');

} catch (RuntimeException $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    renderCartProcessError($e->getMessage());

} catch (Throwable $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log($e->getMessage());

    renderCartProcessError('購入処理中にエラーが発生しました。');
}