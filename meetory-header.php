<?php

// セッションが開始されていなければ開始する
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

// CSRFトークンを生成（全ページで利用可能にするため）
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// 共通関数を読み込む
require_once __DIR__ . '/meetory-functions.php';

// 現在アクセスしているファイル名
$current_page = basename($_SERVER['SCRIPT_NAME']);

// ログイン・会員登録関連の画面か判定
$is_auth_page = in_array(
    $current_page,
    ['login.php', 'register.php', 'password-reset.php', 'password-new.php'],
    true
);

// 通知ベル：ログインユーザーの未読件数（COUNTで効率的に取得）
$unreadNotificationCount = 0;
if (
    isset($_SESSION['user_id']) &&
    filter_var($_SESSION['user_id'], FILTER_VALIDATE_INT) !== false &&
    (int) $_SESSION['user_id'] > 0
) {
    // 既存のDB接続を再利用し、なければ共通関数で取得（重複接続を避ける）
    $pdoNotif = isset($pdo) && $pdo instanceof PDO ? $pdo : getPDO();
    $user_id = (int) $_SESSION['user_id'];

    // 通知設定を取得
    $settings = getNotificationSettings($pdoNotif, $user_id);
    $notificationsEnabled = (int) $settings['enabled'] === 1;

    // 許可されている通知タイプを設定から構築
    $allowedTypeKeys = [];
    $typeColumnMap = [
        'message'    => 'type_message',
        'purchase'   => 'type_purchase',
        'shipping'   => 'type_shipping',
        'received'   => 'type_received',
        'review'     => 'type_review',
        'favorite'   => 'type_favorite',
        'price_down' => 'type_price_down',
        'follow'     => 'type_follow',
        'admin'      => 'type_admin',
    ];

    foreach ($typeColumnMap as $typeKey => $colName) {
        if ((int) $settings[$colName] === 1) {
            $allowedTypeKeys[] = $typeKey;
        }
    }

    // 通知全体がONかつ有効なタイプがある場合のみカウント
    if ($notificationsEnabled && !empty($allowedTypeKeys)) {
        $typePlaceholders = implode(',', array_map(fn($i) => ":type_$i", array_keys($allowedTypeKeys)));
        $stmtUnread = $pdoNotif->prepare(
            'SELECT COUNT(*) FROM notifications WHERE user_id = :user_id AND is_read = 0 AND type IN (' . $typePlaceholders . ')'
        );
        $stmtUnread->bindValue(':user_id', $user_id, PDO::PARAM_INT);
        foreach ($allowedTypeKeys as $i => $typeKey) {
            $stmtUnread->bindValue(":type_$i", $typeKey, PDO::PARAM_STR);
        }
        $stmtUnread->execute();
        $unreadNotificationCount = (int) $stmtUnread->fetchColumn();
    }
}

// ログインユーザーのプロフィール画像を取得
$profileAvatarUrl = '/Meetory/meetory/assets/images/profile-icons/preset-01.svg';
if (
    isset($_SESSION['user_id']) &&
    filter_var($_SESSION['user_id'], FILTER_VALIDATE_INT) !== false &&
    (int) $_SESSION['user_id'] > 0
) {
    // 既存のDB接続を再利用し、なければ共通関数で取得
    $pdoAvatar = isset($pdo) && $pdo instanceof PDO ? $pdo : getPDO();
    $user_id = (int) $_SESSION['user_id'];

    $stmtAvatar = $pdoAvatar->prepare(
        'SELECT profile_image_type, profile_image FROM users WHERE user_id = :user_id LIMIT 1'
    );
    $stmtAvatar->bindValue(':user_id', $user_id, PDO::PARAM_INT);
    $stmtAvatar->execute();
    $avatarData = $stmtAvatar->fetch(PDO::FETCH_ASSOC);

    if ($avatarData) {
        $profileAvatarUrl = getProfileAvatarUrl($avatarData);
    }
}

// ログイン中のユーザーのデフォルト住所を取得
$defaultAddressLabel = '住所を登録';
if (
    isset($_SESSION['user_id']) &&
    filter_var($_SESSION['user_id'], FILTER_VALIDATE_INT) !== false &&
    (int) $_SESSION['user_id'] > 0
) {
    $pdoAddr = isset($pdo) && $pdo instanceof PDO ? $pdo : getPDO();
    $addr_user_id = (int) $_SESSION['user_id'];
    $stmtAddr = $pdoAddr->prepare(
        'SELECT prefecture, city FROM user_addresses WHERE user_id = :user_id AND is_default = 1 LIMIT 1'
    );
    $stmtAddr->bindValue(':user_id', $addr_user_id, PDO::PARAM_INT);
    $stmtAddr->execute();
    $addrRow = $stmtAddr->fetch(PDO::FETCH_ASSOC);
    if (!$addrRow) {
        $stmtAddr2 = $pdoAddr->prepare(
            'SELECT prefecture, city FROM user_addresses WHERE user_id = :user_id ORDER BY address_id DESC LIMIT 1'
        );
        $stmtAddr2->bindValue(':user_id', $addr_user_id, PDO::PARAM_INT);
        $stmtAddr2->execute();
        $addrRow = $stmtAddr2->fetch(PDO::FETCH_ASSOC);
    }
    if ($addrRow && isset($addrRow['prefecture'], $addrRow['city'])) {
        $defaultAddressLabel = trim($addrRow['prefecture'] . $addrRow['city']);
        if ($defaultAddressLabel === '') {
            $defaultAddressLabel = '住所を登録';
        }
    }
}

// ログイン中のユーザーのカート商品数を取得
$cartCount = 0;
if (
    isset($_SESSION['user_id']) &&
    filter_var($_SESSION['user_id'], FILTER_VALIDATE_INT) !== false &&
    (int) $_SESSION['user_id'] > 0
) {
    $pdoCart = isset($pdo) && $pdo instanceof PDO ? $pdo : getPDO();
    $cart_user_id = (int) $_SESSION['user_id'];
    $stmtCart = $pdoCart->prepare('SELECT COUNT(*) FROM cart WHERE user_id = :user_id');
    $stmtCart->bindValue(':user_id', $cart_user_id, PDO::PARAM_INT);
    $stmtCart->execute();
    $cartCount = (int) $stmtCart->fetchColumn();
}

// ログイン中のユーザーのアカウント停止・利用制限状態を確認
$userRestrictions = [];
$restrictionBanner = '';
if (
    isset($_SESSION['user_id']) &&
    filter_var($_SESSION['user_id'], FILTER_VALIDATE_INT) !== false &&
    (int) $_SESSION['user_id'] > 0 &&
    !$is_auth_page
) {
    $pdoRestrict = isset($pdo) && $pdo instanceof PDO ? $pdo : getPDO();
    $auth_user_id = (int) $_SESSION['user_id'];

    // アカウント停止中の場合は次回アクセス時にログアウトする
    $suspension = isAccountSuspended($pdoRestrict, $auth_user_id);
    if ($suspension !== null) {
        $_SESSION = [];
        if (isset($_COOKIE[session_name()])) {
            setcookie(session_name(), '', time() - 42000, '/');
        }
        session_destroy();
        $return = str_replace('\\', '/', $_SERVER['REQUEST_URI'] ?? '/Meetory/meetory/index.php');
        header('Location: /Meetory/meetory/user/login.php?error=suspended&return_url=' . urlencode($return)
            . '&reason=' . urlencode($suspension['reason'] ?? '')
            . '&starts=' . urlencode($suspension['starts_at'] ?? '')
            . '&ends=' . urlencode($suspension['ends_at'] ?? ''));
        exit;
    }

    // 利用制限がある場合はバナー用に保持する
    $userRestrictions = getActiveRestrictions($pdoRestrict, $auth_user_id);
    if (!empty($userRestrictions)) {
        $parts = [];
        foreach ($userRestrictions as $r) {
            $label = getRestrictionTypeLabel($r['restriction_type']);
            $ends = $r['ends_at'] !== null
                ? date('Y/m/d', strtotime($r['ends_at']))
                : '無期限';
            $parts[] = htmlspecialchars($label, ENT_QUOTES, 'UTF-8') .
                '（' . htmlspecialchars($ends, ENT_QUOTES, 'UTF-8') . 'まで）';
        }
        $restrictionBanner = implode('・', $parts);
    }
}
?>
<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Meetory</title>

    <!-- アイコン用のFont Awesome -->
    <link
        rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css"
    >

    <!-- ヘッダー専用CSS -->
    <link
        rel="stylesheet"
        href="/Meetory/meetory/assets/css/header.css?v=<?= filemtime(__DIR__ . '/meetory/assets/css/header.css') ?>"
    >

    <!-- アカウント停止・利用制限用CSS -->
    <link
        rel="stylesheet"
        href="/Meetory/meetory/assets/css/restriction.css?v=<?= filemtime(__DIR__ . '/meetory/assets/css/restriction.css') ?>"
    >

    <!-- サイトのアイコン -->
    <link rel="icon" type="image/png" href="/Meetory/meetory/image/logo_white.png">
</head>

<body class="<?= isset($body_class) ? htmlspecialchars($body_class, ENT_QUOTES, 'UTF-8') : '' ?>">

<header class="site-header">
    <div class="header-main <?= $is_auth_page ? 'auth-header' : '' ?>">

        <!-- ロゴ -->
        <a href="/Meetory/meetory/index.php" class="header-logo">
            <img
                src="/Meetory/meetory/image/logo.png"
                alt="Meetory"
                class="logo-img"
            >
        </a>

        <?php if (!$is_auth_page): ?>

        <!-- お届け先住所 -->
        <?php if (isset($_SESSION['user_id'])): ?>
        <a
            href="/Meetory/meetory/user/address-list.php"
            class="header-address"
            aria-label="お届け先住所"
        >
            <span class="header-address-label">📍 お届け先</span>
            <span class="header-address-value"><?= htmlspecialchars($defaultAddressLabel, ENT_QUOTES, 'UTF-8') ?></span>
        </a>
        <?php endif; ?>

        <!-- 検索バー -->
        <form
                action="/Meetory/meetory/goods/goods-list.php"
                method="GET"
                class="header-search-form"
            >
                <div class="search-input-group">
                    <input
                        type="text"
                        name="keyword"
                        id="searchInput"
                        class="header-search-input"
                        placeholder="Meetoryで商品を検索..."
                        autocomplete="off"
                        aria-autocomplete="list"
                        aria-controls="searchSuggestions"
                        aria-expanded="false"
                    >

                    <button
                        type="submit"
                        class="search-submit-btn"
                        title="検索"
                    >
                        <i class="fa-solid fa-magnifying-glass"></i>
                    </button>
                </div>
                <div
                    class="search-suggestions"
                    id="searchSuggestions"
                    role="region"
                    aria-label="検索候補"
                    hidden
                ></div>
            </form>

            <!-- 右側のメニュー -->
            <div class="header-actions">

                <?php if (isset($_SESSION['user_id'])): ?>

                    <!-- カート -->
                    <a
                        href="/Meetory/meetory/cart/cart-list.php"
                        class="icon-btn cart-btn"
                        aria-label="カート"
                    >
                        <i class="fa-solid fa-cart-shopping"></i>
                        <?php if ($cartCount > 0): ?>
                            <span class="cart-badge">
                                <?= $cartCount >= 100 ? '99+' : $cartCount ?>
                            </span>
                        <?php endif; ?>
                    </a>

                    <!-- ユーザー名表示（マイページへリンク） -->
                    <?php if (isset($_SESSION['user_name'])): ?>
                    <a
                        href="/Meetory/meetory/user/mypage.php"
                        class="header-user-name"
                        aria-label="マイページへ"
                    >
                        <img
                            src="<?= htmlspecialchars($profileAvatarUrl, ENT_QUOTES, 'UTF-8') ?>"
                            alt=""
                            class="header-user-avatar"
                            loading="lazy"
                        >
                        <span><?= htmlspecialchars($_SESSION['user_name'], ENT_QUOTES, 'UTF-8') ?></span>
                    </a>
                    <?php endif; ?>

                    <!-- 通知ベル（未読件数バッジ付き） -->
                    <a
                        id="notificationBell"
                        href="/Meetory/meetory/notifications/index.php"
                        class="icon-btn notification-bell-btn"
                        aria-label="通知（未読<?= $unreadNotificationCount ?>件）"
                        rel="nofollow"
                    >
<i class="fa-solid fa-bell"></i>
                    <?php if ($unreadNotificationCount > 0): ?>
                            <span
                                id="notificationBadge"
                                class="notification-badge"
                                aria-hidden="true"
                            >
                                <?= $unreadNotificationCount >= 100 ? '99+' : $unreadNotificationCount ?>
                            </span>
                        <?php endif; ?>
                    </a>

                    <!-- ハンバーガーメニューボタン -->
                    <button
                        type="button"
                        class="icon-btn"
                        id="hamburgerBtn"
                        aria-label="メニューを開く"
                    >
<i class="fa-solid fa-bars"></i>
</button>

                <?php else: ?>

                    <a
                        href="/Meetory/meetory/user/register.php"
                        class="nav-link"
                    >
                        会員登録
                    </a>

                    <a
                        href="/Meetory/meetory/user/login.php"
                        class="nav-link"
                    >
                        ログイン
                    </a>

                    <!-- ハンバーガーメニューボタン（未ログイン時も表示） -->
                    <button
                        type="button"
                        class="icon-btn"
                        id="hamburgerBtn"
                        aria-label="メニューを開く"
                    >
<i class="fa-solid fa-bars"></i>
</button>

                <?php endif; ?>

            </div>

        <?php endif; ?>

    </div>

    <!-- サイドメニューオーバーレイ（header-mainの外に配置） -->
    <div class="sidebar-overlay" id="sidebarOverlay"></div>

    <!-- サイドメニュー（header-mainの外に配置） -->
    <div class="sidebar-menu" id="sidebarMenu">
        <button
            type="button"
            class="sidebar-close"
            id="sidebarClose"
            aria-label="メニューを閉じる"
        >
            <i class="fa-solid fa-xmark"></i>
        </button>
        <nav class="sidebar-nav">
            <!-- ショッピング -->
            <h2 class="sidebar-section-title">ショッピング</h2>
            <a
                href="/Meetory/meetory/index.php"
                class="sidebar-link"
            >
                <i class="fa-solid fa-house"></i>
                ホーム
            </a>
                    <a
                        href="/Meetory/meetory/goods/goods-list.php"
                        class="sidebar-link"
                    >
                        <i class="fa-solid fa-magnifying-glass"></i>
                        商品一覧
                    </a>
                    <a
                        href="/Meetory/meetory/user/favorites.php"
                        class="sidebar-link"
                    >
                        <i class="fa-solid fa-heart"></i>
                        ほしいものリスト
                    </a>

            <!-- アカウント -->
            <?php if (isset($_SESSION['user_id'])): ?>
            <h2 class="sidebar-section-title">アカウント</h2>
            <a
                href="/Meetory/meetory/user/mypage.php"
                class="sidebar-link"
            >
                <i class="fa-solid fa-history"></i>
                マイページ
            </a>
                    <a
                        href="/Meetory/meetory/user/profile.php?user_id=<?= (int) $_SESSION['user_id'] ?>"
                        class="sidebar-link"
                    >
                        <i class="fa-solid fa-user-gear"></i>
                        プロフィール・設定
                    </a>

            <h2 class="sidebar-section-title">サポート</h2>
            <a
                href="/Meetory/meetory/user/contact.php"
                class="sidebar-link"
            >
                <i class="fa-solid fa-envelope"></i>
                お問い合わせ
            </a>
            <a
                href="/Meetory/meetory/user/my-inquiries.php"
                class="sidebar-link"
            >
                <i class="fa-solid fa-comment-dots"></i>
                お問い合わせ履歴
            </a>
            <a
                href="/Meetory/meetory/user/notice-list.php"
                class="sidebar-link"
            >
                <i class="fa-solid fa-bullhorn"></i>
                お知らせ
            </a>

            <h2 class="sidebar-section-title">設定</h2>
            <a
                href="/Meetory/meetory/user/notification-settings.php"
                class="sidebar-link"
            >
                <i class="fa-solid fa-bell"></i>
                通知設定
            </a>
            <a
                href="/Meetory/meetory/user/blocked-list.php"
                class="sidebar-link"
            >
                <i class="fa-solid fa-user-slash"></i>
                ブロック一覧
            </a>
            <?php endif; ?>

            <!-- 管理（管理者のみ） -->
            <?php if (isset($_SESSION['user_id']) && isset($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
            <h2 class="sidebar-section-title">管理</h2>
            <a
                href="/Meetory/meetory/admin/index.php"
                class="sidebar-link"
            >
                <i class="fa-solid fa-chart-pie"></i>
                管理者ダッシュボード
            </a>
            <?php endif; ?>

            <!-- その他 -->
            <h2 class="sidebar-section-title">その他</h2>
            <?php if (isset($_SESSION['user_id'])): ?>
            <a
                href="/Meetory/meetory/user/logout.php"
                class="sidebar-link sidebar-logout"
            >
                <i class="fa-solid fa-sign-out-alt"></i>
                ログアウト
            </a>
            <a
                href="/Meetory/meetory/user/account-delete.php"
                class="sidebar-link sidebar-delete"
                data-delete-account
            >
                <i class="fa-solid fa-user-minus"></i>
                アカウント削除
            </a>
            <?php else: ?>
            <a
                href="/Meetory/meetory/user/login.php"
                class="sidebar-link sidebar-logout"
            >
                <i class="fa-solid fa-sign-in-alt"></i>
                ログイン
            </a>
            <?php endif; ?>
        </nav>
    </div>

    <!-- アカウント削除確認モーダル -->
    <div class="delete-account-modal-overlay" id="deleteAccountModalOverlay"></div>
    <div class="delete-account-modal" id="deleteAccountModal">
        <div class="delete-account-modal-content">
            <h2 class="delete-account-modal-title">アカウントを削除しますか？</h2>
            <p class="delete-account-modal-warning">
                削除するとアカウントを元に戻せなくなります。
            </p>
            <div class="delete-account-modal-actions">
                <button
                    type="button"
                    class="delete-account-modal-btn delete-account-modal-cancel"
                    id="deleteAccountCancel"
                >
                    いいえ
                </button>
                <button
                    type="button"
                    class="delete-account-modal-btn delete-account-modal-confirm"
                    id="deleteAccountConfirm"
                >
                    はい
                </button>
            </div>
        </div>
    </div>

</header>

<!-- 検索時のオーバーレイ -->
<div class="search-overlay" id="searchOverlay"></div>

    <!-- ヘッダー専用JavaScript -->
    <script
        src="/Meetory/meetory/assets/js/header.js?v=<?= filemtime(__DIR__ . '/meetory/assets/js/header.js') ?>"
        defer
    ></script>
    <script
        src="/Meetory/meetory/assets/js/notifications.js?v=<?= filemtime(__DIR__ . '/meetory/assets/js/notifications.js') ?>"
        defer
    ></script>
    <script
        src="/Meetory/meetory/assets/js/search-suggest.js?v=<?= filemtime(__DIR__ . '/meetory/assets/js/search-suggest.js') ?>"
        defer
    ></script>

    <!-- CSRFトークン（全ページ共通、アカウント削除等で使用） -->
    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">

    <!-- 利用制限中のユーザーへの通知バナー -->
    <?php if (!empty($restrictionBanner)): ?>
    <div class="restriction-banner" role="alert">
        <p>
            <strong>アカウントに利用制限が適用されています：</strong>
            <?= htmlspecialchars($restrictionBanner, ENT_QUOTES, 'UTF-8') ?>
        </p>
        <p>
            <a href="/Meetory/meetory/user/account-status.php">制限の詳細を確認する</a>
        </p>
    </div>
    <?php endif; ?>

<main class="main-container">