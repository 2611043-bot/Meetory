<?php
ini_set('display_errors', '0');
ob_start();

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

use PHPMailer\PHPMailer\PHPMailer;

require_once '../../meetory-functions.php';
require_once '../vendor/autoload.php';

header('Content-Type: application/json; charset=UTF-8');

function resetJsonResponse(array $data, int $status = 200): void
{
    if (ob_get_length()) {
        ob_clean();
    }
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

// POST以外のアクセスはJSONで拒否
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    resetJsonResponse([
        'success' => false,
        'message' => '不正なリクエストです。'
    ], 405);
}

$csrfToken = $_POST['csrf_token'] ?? '';
if (
    !isset($_SESSION['csrf_token']) ||
    !is_string($_SESSION['csrf_token']) ||
    $_SESSION['csrf_token'] === '' ||
    !is_string($csrfToken) ||
    !hash_equals($_SESSION['csrf_token'], $csrfToken)
) {
    resetJsonResponse([
        'success' => false,
        'message' => 'セッションが無効です。ページを読み直してお試しください。'
    ], 403);
}

$email = trim((string) ($_POST['email'] ?? ''));

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    resetJsonResponse([
        'success' => false,
        'message' => 'メールアドレスの形式が正しくありません。'
    ], 422);
}

try {
    $pdo = getPDO();

    // 登録メールアドレスを確認
    $stmt = $pdo->prepare(
        'SELECT user_id FROM users WHERE email = :email'
    );
    $stmt->execute(['email' => $email]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    // 未登録メールアドレスはリセット処理を実行せず、画面内にエラーを返す
    if (!$user) {
        resetJsonResponse([
            'success' => false,
            'message' => 'このメールアドレスは登録されていません。'
        ], 422);
    }

    // 登録済みのユーザーの場合のみリセット処理を行う
    if ($user) {
    // ランダムなトークンを生成
    $token = bin2hex(random_bytes(32));

    // DBにはトークンのハッシュ値を保存
    $tokenHash = hash('sha256', $token);

    // 有効期限を30分後に設定
    $expiresAt = date('Y-m-d H:i:s', time() + 1800);

    // 以前のリセット情報を削除
    $stmt = $pdo->prepare(
        'DELETE FROM password_resets WHERE user_id = :user_id'
    );
    $stmt->execute(['user_id' => $user['user_id']]);

    // 新しいリセット情報を保存
    $stmt = $pdo->prepare(
        'INSERT INTO password_resets
            (user_id, token, expires_at)
        VALUES
            (:user_id, :token, :expires_at)'
    );

    $stmt->execute([
        'user_id' => $user['user_id'],
        'token' => $tokenHash,
        'expires_at' => $expiresAt
    ]);

    // リセットURLを生成
    $isHttps = (
        isset($_SERVER['HTTPS'])
        && $_SERVER['HTTPS'] !== 'off'
    );

    $scheme = $isHttps ? 'https' : 'http';
    $basePath = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\');

    $resetUrl = $scheme . '://' . $_SERVER['HTTP_HOST']
        . $basePath . '/password-new.php?token='
        . urlencode($token);

    $mailSent = false;
    try {
        // Gmailの設定を読み込む
        $mailConfig = require '../../mail-config.php';

        $mail = new PHPMailer(true);

        // GmailのSMTP設定
        $mail->isSMTP();
        $mail->Host = 'smtp.gmail.com';
        $mail->SMTPAuth = true;
        $mail->Username = $mailConfig['username'];
        $mail->Password = $mailConfig['password'];
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
        $mail->Port = 465;

        // 文字コード設定
        $mail->CharSet = 'UTF-8';

        // 送信元と送信先
        $mail->setFrom(
            $mailConfig['username'],
            'Meetory'
        );
        $mail->addAddress($email);

        // メール本文
        $mail->isHTML(false);
        $mail->Subject = 'パスワード再設定のご案内';
        $mail->Body =
            "パスワードの再設定が申請されました。\n\n"
            . "以下のURLから新しいパスワードを設定してください。\n\n"
            . $resetUrl . "\n\n"
            . "このURLの有効期限は30分です。\n"
            . "心当たりがない場合は、このメールを無視してください。";

        // メール送信
        $mail->send();
        $mailSent = true;

    } catch (\Throwable $e) {
        // 詳細はサーバーのエラーログに記録する
        error_log('Meetory password reset mail error: '
            . $e->getMessage());

        // 送信に失敗したリセット情報を削除
        $stmt = $pdo->prepare(
            'DELETE FROM password_resets WHERE user_id = :user_id'
        );
        $stmt->execute(['user_id' => $user['user_id']]);
    }

    if (!$mailSent) {
        resetJsonResponse([
            'success' => false,
            'message' => 'リセットメールの送信に失敗しました。しばらくしてからもう一度お試しください。'
        ], 500);
    }
    }

    resetJsonResponse([
        'success' => true,
        'message' => 'リセットメールを送信しました。URLの有効期限は30分です。'
    ]);
} catch (\Throwable $e) {
    error_log('Meetory password reset error: ' . $e->getMessage());
    resetJsonResponse([
        'success' => false,
        'message' => 'リセット申請の処理に失敗しました。しばらくしてからもう一度お試しください。'
    ], 500);
}
