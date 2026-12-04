<?php

// セッション開始
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

$is_ajax_request = isset($_SERVER['HTTP_X_REQUESTED_WITH'])
    && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
$send_json = static function (int $status, array $response): void {
    http_response_code($status);
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode($response, JSON_UNESCAPED_UNICODE);
    exit;
};

// POST以外のアクセスを拒否
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    if ($is_ajax_request) {
        $send_json(405, ['success' => false, 'message' => '不正なアクセスです。']);
    }
    exit('不正なアクセスです。');
}

// ログイン確認
if (
    !isset($_SESSION['user_id']) ||
    filter_var($_SESSION['user_id'], FILTER_VALIDATE_INT) === false ||
    (int) $_SESSION['user_id'] <= 0
) {
    if ($is_ajax_request) {
        $send_json(401, ['success' => false, 'message' => 'ログインしてください。']);
    }
    $redirect = isset($_POST['return_url']) && is_string($_POST['return_url'])
        ? htmlspecialchars($_POST['return_url'], ENT_QUOTES, 'UTF-8')
        : '/Meetory/meetory/user/login.php';
    header('Location: ' . $redirect);
    exit;
}

// 共通処理を読み込む
require_once '../../meetory-functions.php';
require_once '../notifications/create-notification.php';

// データベース接続
$pdo = getPDO();

// CSRFトークン確認
$csrf_token = $_POST['csrf_token'] ?? '';

if (
    !isset($_SESSION['csrf_token']) ||
    !is_string($_SESSION['csrf_token']) ||
    $_SESSION['csrf_token'] === '' ||
    !is_string($csrf_token) ||
    !hash_equals($_SESSION['csrf_token'], $csrf_token)
) {
    if ($is_ajax_request) {
        $send_json(403, ['success' => false, 'message' => '認証情報が無効です。ページを再読み込みしてください。']);
    }
    exit('不正なリクエストです。商品ページを開き直してください。');
}

// 商品IDを取得
$goods_id = filter_input(INPUT_POST, 'goods_id', FILTER_VALIDATE_INT);

if (
    $goods_id === false ||
    $goods_id === null ||
    $goods_id <= 0
) {
    if ($is_ajax_request) {
        $send_json(400, ['success' => false, 'message' => '商品IDが正しくありません。']);
    }
    exit('商品IDが正しくありません。');
}

// ユーザーID
$user_id = (int) $_SESSION['user_id'];

// 戻り先URL（外部リダイレクト防止のため同一オリジンのみ許可）
$return_url = isset($_POST['return_url']) && is_string($_POST['return_url']) ? $_POST['return_url'] : '';
if (!preg_match('~\A/Meetory/meetory/.*\z~', $return_url)) {
    $return_url = '/Meetory/meetory/goods/goods-detail.php?goods_id=' . $goods_id;
}

try {
    // 商品の存在確認
    $stmt = $pdo->prepare(
        'SELECT goods_id, seller_id, goods_name
        FROM goods
        WHERE goods_id = ?'
    );
    $stmt->execute([$goods_id]);

    $goods = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$goods) {
        if ($is_ajax_request) {
            $send_json(404, ['success' => false, 'message' => '商品が見つかりません。']);
        }
        exit('商品が見つかりません。');
    }

    $sellerId = (int) $goods['seller_id'];
    $goodsName = $goods['goods_name'];

    // すでに保存済みか確認
    $stmt = $pdo->prepare(
        'SELECT favorite_id
        FROM favorites
        WHERE user_id = ?
            AND goods_id = ?'
    );
    $stmt->execute([$user_id, $goods_id]);

    if ($stmt->fetch(PDO::FETCH_ASSOC)) {
        // すでに登録済みの場合は重複登録せず元のページへ戻す
        if ($is_ajax_request) {
            $send_json(200, ['success' => true, 'is_favorited' => true]);
        }
        header('Location: ' . $return_url);
        exit;
    }

    // favoritesにINSERT
    $stmt = $pdo->prepare(
        'INSERT INTO favorites (user_id, goods_id)
        VALUES (?, ?)'
    );
    $stmt->execute([$user_id, $goods_id]);

    // 出品者へお気に入り通知を作成（重複・自分自身への通知は作成しない）
    if ($sellerId !== $user_id) {
        $stmtNotify = $pdo->prepare(
            'SELECT COUNT(*) FROM notifications
             WHERE user_id = ? AND type = ? AND related_id = ?'
        );
        $stmtNotify->execute([$sellerId, 'favorite', $goods_id]);
        $alreadyNotified = $stmtNotify->fetchColumn() > 0;

        if (!$alreadyNotified) {
            createNotification(
                $pdo,
                $sellerId,
                'favorite',
                '商品がお気に入り登録されました',
                '出品した「' . $goodsName . '」がお気に入り登録されました',
                $goods_id
            );
        }
    }

    if ($is_ajax_request) {
        $send_json(200, ['success' => true, 'is_favorited' => true]);
    }

    // 元の商品ページへ戻す
    header('Location: ' . $return_url);
    exit;

} catch (PDOException $e) {
    error_log($e->getMessage());
    if ($is_ajax_request) {
        $send_json(500, ['success' => false, 'message' => 'ほしいものリストへの追加に失敗しました。時間をおいて再度お試しください。']);
    }
    exit('ほしいものリストへの追加に失敗しました。時間をおいて再度お試しください。');
}
