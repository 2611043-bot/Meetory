<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
require '../../meetory-header.php';
?>

<link rel="stylesheet" href="../assets/css/password-reset.css?v=<?= time() ?>">

<div class="password-reset-page">

    <div class="password-reset-card">

        <h1 class="password-reset-title">パスワードリセット</h1>

        <p class="password-reset-description">
            登録したメールアドレスを入力してください。
        </p>

        <div id="password-reset-message" class="password-reset-message" role="status" aria-live="polite" hidden></div>

        <form id="password-reset-form" action="password-reset-process.php" method="post" novalidate>
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">

            <div class="form-group">
                <label for="email">メールアドレス</label>
                <input
                    type="email"
                    id="email"
                    name="email"
                    placeholder="example@example.com"
                    required
                >
            </div>

            <button type="submit" class="reset-submit-btn">
                リセットメールを送信
            </button>

        </form>

        <a href="login.php" class="back-login-link">ログイン画面に戻る</a>

    </div>

</div>

<script>
(function () {
    var form = document.getElementById('password-reset-form');
    if (!form) return;

    var submitButton = form.querySelector('button[type="submit"]');
    var message = document.getElementById('password-reset-message');
    var description = document.querySelector('.password-reset-description');

    form.addEventListener('submit', function (event) {
        event.preventDefault();

        if (submitButton.disabled) return;

        var emailInput = form.querySelector('#email');
        var email = emailInput ? emailInput.value.trim() : '';
        if (!email || !emailInput.validity.valid) {
            message.textContent = 'メールアドレスの形式が正しくありません。';
            message.className = 'password-reset-message is-error';
            message.hidden = false;
            if (emailInput) emailInput.focus();
            return;
        }

        submitButton.disabled = true;
        submitButton.textContent = '送信中...';
        message.hidden = true;
        message.className = 'password-reset-message';

        var formData = new FormData(form);

        fetch(form.action, {
            method: 'POST',
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: formData,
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
                message.textContent = data.message;
                message.classList.add(data.success ? 'is-success' : 'is-error');
                message.hidden = false;

                if (data.success) {
                    form.hidden = true;
                    if (description) description.hidden = true;
                }
            })
            .catch(function (error) {
                var errorMessage = error && error.message
                    ? error.message
                    : '通信エラーが発生しました。しばらくしてからもう一度お試しください。';

                message.textContent = errorMessage;
                message.classList.add('is-error');
                message.hidden = false;
            })
            .finally(function () {
                submitButton.disabled = false;
                submitButton.textContent = 'リセットメールを送信';
            });
    });
})();
</script>