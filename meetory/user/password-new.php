
<?php
require_once '../../meetory-functions.php';

$pdo = getPDO();

// URLからトークンを取得
$token = $_GET['token'] ?? '';

// トークンの形式を確認
if (!preg_match('/^[a-f0-9]{64}$/', $token)) {
    exit('リセットURLが正しくありません。');
}

// DBに保存したハッシュ値と照合
$tokenHash = hash('sha256', $token);


$stmt = $pdo->prepare(
    'SELECT reset_id
    FROM password_resets
    WHERE token = :token
    AND expires_at > DATE_ADD(UTC_TIMESTAMP(), INTERVAL 9 HOUR)'
);


$stmt->execute(['token' => $tokenHash]);
$reset = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$reset) {
    $stmt = $pdo->prepare(
    'SELECT reset_id, expires_at
    FROM password_resets
    WHERE token = :token'
);
}
$stmt->execute(['token' => $tokenHash]);
$reset = $stmt->fetch(PDO::FETCH_ASSOC);

// トークンが存在しない場合
if (!$reset) {
    exit('リセットURLが無効です。');
}

// PHP側で有効期限を確認
if (strtotime($reset['expires_at']) <= time()) {
    exit('リセットURLの有効期限が切れています。');
}

require '../../meetory-header.php';
?>
<link rel="stylesheet" href="../assets/css/password-new.css?v=<?= filemtime(__DIR__ . '/../assets/css/password-new.css') ?>">

<div class="password-new-page">
    <div class="password-new-card">
        <div id="password-new-form-view">
            <h1 class="password-new-title">新しいパスワードの設定</h1>

            <p class="password-new-description">
                新しいパスワードを入力してください。
            </p>

            <div id="password-new-message" class="password-new-message" role="alert" aria-live="polite" hidden></div>

            <form id="password-new-form" class="password-new-form" action="password-update.php" method="post" novalidate>
                <input
                    type="hidden"
                    name="token"
                    value="<?= htmlspecialchars($token, ENT_QUOTES, 'UTF-8') ?>"
                >
                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>"
                >

                <div class="password-new-form-group">
                    <label for="password">新しいパスワード</label>
                    <input
                        type="password"
                        id="password"
                        name="password"
                        required
                        minlength="8"
                        autocomplete="new-password"
                    >
                </div>

                <div class="password-new-form-group">
                    <label for="password_confirm">新しいパスワード（確認）</label>
                    <input
                        type="password"
                        id="password_confirm"
                        name="password_confirm"
                        required
                        minlength="8"
                        autocomplete="new-password"
                    >
                </div>

                <button type="submit" class="password-new-submit-btn">
                    パスワードを変更する
                </button>
            </form>

            <a href="login.php" class="password-new-back-link">ログイン画面に戻る</a>
        </div>

        <div id="password-new-complete" class="password-new-complete" role="status" aria-live="polite" hidden>
            <div class="password-new-success-icon" aria-hidden="true">✓</div>
            <h1 class="password-new-title">パスワード変更完了</h1>
            <p class="password-new-description">パスワードを正常に変更しました。</p>
            <a href="login.php" class="password-new-submit-btn password-new-login-link">
                ログイン画面へ戻る
            </a>
        </div>
    </div>
</div>

<script>
(function () {
    var form = document.getElementById('password-new-form');
    if (!form) return;

    var submitButton = form.querySelector('button[type="submit"]');
    var message = document.getElementById('password-new-message');
    var formView = document.getElementById('password-new-form-view');
    var completeView = document.getElementById('password-new-complete');

    form.addEventListener('submit', function (event) {
        event.preventDefault();
        if (submitButton.disabled) return;

        var password = form.elements.password.value;
        var passwordConfirm = form.elements.password_confirm.value;

        if (password === '' || passwordConfirm === '') {
            showError('パスワードを入力してください。');
            return;
        }
        if (password !== passwordConfirm) {
            showError('2つのパスワードが一致しません。');
            return;
        }
        if (password.length < 8) {
            showError('パスワードは8文字以上で入力してください。');
            return;
        }

        submitButton.disabled = true;
        submitButton.textContent = '変更中...';
        message.hidden = true;
        message.className = 'password-new-message';

        fetch(form.action, {
            method: 'POST',
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: new FormData(form),
            credentials: 'same-origin'
        })
            .then(function (response) {
                return response.json().catch(function () {
                    throw new Error('通信エラーが発生しました。');
                }).then(function (data) {
                    if (!response.ok) {
                        throw data;
                    }
                    return data;
                });
            })
            .then(function (data) {
                if (!data.success) {
                    showError(data.message);
                    return;
                }

                formView.hidden = true;
                completeView.hidden = false;
            })
            .catch(function (error) {
                var errorMessage = error && error.message
                    ? error.message
                    : '通信エラーが発生しました。しばらくしてからもう一度お試しください。';
                showError(errorMessage);
            })
            .finally(function () {
                submitButton.disabled = false;
                submitButton.textContent = 'パスワードを変更する';
            });
    });

    function showError(text) {
        message.textContent = text;
        message.className = 'password-new-message is-error';
        message.hidden = false;
    }
})();
</script>
