
<?php
ini_set('display_errors', '0');
ob_start();

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

require_once '../../meetory-functions.php';

header('Content-Type: application/json; charset=UTF-8');

function passwordUpdateJsonResponse(array $data, int $status = 200): void
{
    if (ob_get_length()) {
        ob_clean();
    }
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

// POST以外のアクセスを拒否
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    passwordUpdateJsonResponse([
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
    passwordUpdateJsonResponse([
        'success' => false,
        'message' => 'セッションが無効です。ページを読み直してお試しください。'
    ], 403);
}

// 入力値を取得
$token = $_POST['token'] ?? '';
$password = $_POST['password'] ?? '';
$passwordConfirm = $_POST['password_confirm'] ?? '';

// トークンの形式を確認
if (!preg_match('/^[a-f0-9]{64}$/', $token)) {
    passwordUpdateJsonResponse([
        'success' => false,
        'message' => 'リセットURLが正しくありません。'
    ], 422);
}

// パスワードの入力確認
if ($password === '' || $passwordConfirm === '') {
    passwordUpdateJsonResponse([
        'success' => false,
        'message' => 'パスワードを入力してください。'
    ], 422);
}

// パスワードの一致確認
if ($password !== $passwordConfirm) {
    passwordUpdateJsonResponse([
        'success' => false,
        'message' => '2つのパスワードが一致しません。'
    ], 422);
}

// パスワードの長さを確認（8文字以上）
if (strlen($password) < 8) {
    passwordUpdateJsonResponse([
        'success' => false,
        'message' => 'パスワードは8文字以上で入力してください。'
    ], 422);
}

// トークンをハッシュ化
$tokenHash = hash('sha256', $token);

// トークンを検索
try {
    $pdo = null;
    $pdo = getPDO();
    $pdo->beginTransaction();

    // 同時送信時もトークンを1回だけ使用できるよう行ロックを取得
    $stmt = $pdo->prepare(
        'SELECT reset_id, user_id, expires_at
        FROM password_resets
        WHERE token = :token
        FOR UPDATE'
    );
    $stmt->execute(['token' => $tokenHash]);
    $reset = $stmt->fetch(PDO::FETCH_ASSOC);

    // トークンの存在確認
    if (!$reset) {
        $pdo->rollBack();
        passwordUpdateJsonResponse([
            'success' => false,
            'message' => 'リセットURLが無効です。'
        ], 422);
    }

    // 有効期限を確認
    if (strtotime($reset['expires_at']) <= time()) {
        $pdo->rollBack();
        passwordUpdateJsonResponse([
            'success' => false,
            'message' => 'リセットURLの有効期限が切れています。'
        ], 422);
    }

    $passwordHash = password_hash($password, PASSWORD_DEFAULT);

    // パスワードを更新
    $stmt = $pdo->prepare(
        'UPDATE users
        SET password = :password
        WHERE user_id = :user_id'
    );

    $stmt->execute([
        'password' => $passwordHash,
        'user_id' => $reset['user_id']
    ]);

    // 使用済みのリセット情報を削除
    $stmt = $pdo->prepare(
        'DELETE FROM password_resets
        WHERE reset_id = :reset_id'
    );

    $stmt->execute([
        'reset_id' => $reset['reset_id']
    ]);

    $pdo->commit();

    passwordUpdateJsonResponse([
        'success' => true,
        'message' => 'パスワードを正常に変更しました。'
    ]);

} catch (\Throwable $e) {
    if ($pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log('Meetory password update error: ' . $e->getMessage());
    passwordUpdateJsonResponse([
        'success' => false,
        'message' => 'パスワードの変更に失敗しました。'
    ], 500);
}