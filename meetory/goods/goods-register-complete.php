<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (empty($_SESSION['goods_register_success'])) {
    header('Location: /Meetory/meetory/goods/goods-list.php');
    exit;
}

unset($_SESSION['goods_register_success']);

$page_css = '/Meetory/meetory/assets/css/goods-register-complete.css?v='
    . filemtime(__DIR__ . '/../assets/css/goods-register-complete.css');

?>
<link rel="stylesheet" href="<?= htmlspecialchars($page_css, ENT_QUOTES, 'UTF-8') ?>">

<?php require_once '../../meetory-header.php'; ?>

<div class="goods-register-success-overlay">
    <section
        class="goods-register-success-modal"
        role="dialog"
        aria-modal="true"
        aria-labelledby="goods-register-success-title"
    >
        <div class="goods-register-success-icon" aria-hidden="true">
            <svg viewBox="0 0 48 48" focusable="false">
                <circle cx="24" cy="24" r="22"></circle>
                <path d="m14 24 7 7 14-15"></path>
            </svg>
        </div>
        <h1 id="goods-register-success-title">商品情報を登録しました！</h1>
        <a class="goods-register-success-button" href="/Meetory/meetory/goods/goods-list.php">
            商品一覧を見る
        </a>
    </section>
</div>

<?php require '../../meetory-footer.php'; ?>
