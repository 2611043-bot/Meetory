<?php

// 管理者専用共通認証ファイル

// セッションが開始されていなければ開始する
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

// 共通関数を読み込む
require_once __DIR__ . '/../../../meetory-functions.php';

// ログインチェック
if (empty($_SESSION['user_id']) || (int) $_SESSION['user_id'] <= 0) {
    $return = str_replace('\\', '/', $_SERVER['REQUEST_URI'] ?? '/Meetory/meetory/admin/index.php');
    header('Location: ../../user/login.php?return_url=' . urlencode($return));
    exit;
}

// 管理者権限チェック
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    http_response_code(403);

    $css_path = __DIR__ . '/../../assets/css/admin-auth.css';
    $page_css = '../assets/css/admin-auth.css?v=' . (is_file($css_path) ? filemtime($css_path) : time());

    require_once __DIR__ . '/../../../meetory-header.php';
    ?>
    <link rel="stylesheet" href="<?= htmlspecialchars($page_css, ENT_QUOTES, 'UTF-8') ?>">

    <div class="admin-auth-page">
        <main class="admin-auth-container">
            <div class="admin-auth-icon" aria-hidden="true">!</div>
            <h1 class="admin-auth-title">アクセス権限がありません</h1>
            <p class="admin-auth-message">
                このページを閲覧する権限がありません。
            </p>

            <div class="admin-auth-actions">
                <a href="../index.php" class="admin-auth-primary-btn">
                    ホームへ戻る
                </a>
                <a href="../user/mypage.php" class="admin-auth-secondary-btn">
                    マイページへ戻る
                </a>
            </div>
        </main>
    </div>

    <?php
    require_once __DIR__ . '/../../../meetory-footer.php';
    exit;
}

// CSRFトークン（既存を上書きしない）
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}