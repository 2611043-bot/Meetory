<?php

// セッションを開始
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

// DB接続用の共通ファイルを読み込む
require_once '../../meetory-functions.php';

$pdo = getPDO();
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// URLからプロフィールを表示するユーザーIDを取得
$profile_user_id = filter_input(
    INPUT_GET,
    'user_id',
    FILTER_VALIDATE_INT
);

// user_idが指定されていない場合はログイン中のユーザーIDを使用
if (
    $profile_user_id === false ||
    $profile_user_id === null ||
    $profile_user_id <= 0
) {
    if (isset($_SESSION['user_id']) && is_int((int) $_SESSION['user_id']) && (int) $_SESSION['user_id'] > 0) {
        $profile_user_id = (int) $_SESSION['user_id'];
    } else {
        http_response_code(400);
        exit('ユーザーIDが正しくありません。');
    }
}

// ユーザー情報を取得
$sql = '
    SELECT
        user_id,
        user_name,
        created_at,
        profile_image_type,
        profile_image
    FROM users
    WHERE user_id = :user_id
';

$stmt = $pdo->prepare($sql);
$stmt->execute([
    'user_id' => $profile_user_id
]);

$profile_user = $stmt->fetch(PDO::FETCH_ASSOC);

// ユーザーが見つからない場合
if (!$profile_user) {
    http_response_code(404);
    exit('ユーザーが見つかりません。');
}

$viewer_user_id = isset($_SESSION['user_id'])
    ? filter_var($_SESSION['user_id'], FILTER_VALIDATE_INT)
    : false;
$is_own_profile = $viewer_user_id !== false
    && $viewer_user_id !== null
    && (int) $viewer_user_id === (int) $profile_user['user_id'];

// 評価ごとの件数を取得
$sql = '
    SELECT
        rating,
        COUNT(*) AS review_count
    FROM reviews
    WHERE reviewee_id = :user_id
    GROUP BY rating
';

$stmt = $pdo->prepare($sql);
$stmt->execute([
    'user_id' => $profile_user_id
]);

$rating_counts = [
    5 => 0,
    4 => 0,
    3 => 0,
    2 => 0,
    1 => 0
];

foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
    $rating = (int) $row['rating'];

    if (isset($rating_counts[$rating])) {
        $rating_counts[$rating] = (int) $row['review_count'];
    }
}

$total_reviews = array_sum($rating_counts);

// 最近のレビューを取得
$sql = '
    SELECT
        r.rating,
        r.comment,
        r.created_at,
        reviewer.user_name AS reviewer_name
    FROM reviews AS r
    INNER JOIN users AS reviewer
        ON r.reviewer_id = reviewer.user_id
    WHERE r.reviewee_id = :user_id
    ORDER BY r.created_at DESC, r.review_id DESC
';

$stmt = $pdo->prepare($sql);
$stmt->execute([
    'user_id' => $profile_user_id
]);

$reviews = $stmt->fetchAll(PDO::FETCH_ASSOC);

$active_goods_count_stmt = $pdo->prepare(
    'SELECT COUNT(*)
    FROM goods AS g
    WHERE g.seller_id = :seller_id
        AND g.is_sold = 0
        AND NOT EXISTS (
            SELECT 1
            FROM auctions AS a
            WHERE a.goods_id = g.goods_id
        )'
);
$active_goods_count_stmt->execute(['seller_id' => $profile_user_id]);
$active_goods_count = (int) $active_goods_count_stmt->fetchColumn();

$show_all_goods = isset($_GET['products']) && $_GET['products'] === 'all';
$goods_sql = '
    SELECT
        g.goods_id,
        g.goods_name,
        g.price,
        (
            SELECT gi.image_path
            FROM goods_images AS gi
            WHERE gi.goods_id = g.goods_id
            ORDER BY gi.display_order ASC, gi.image_id ASC
            LIMIT 1
        ) AS image_path
    FROM goods AS g
    WHERE g.seller_id = :seller_id
        AND g.is_sold = 0
        AND NOT EXISTS (
            SELECT 1
            FROM auctions AS a
            WHERE a.goods_id = g.goods_id
        )
    ORDER BY g.listed_at DESC, g.goods_id DESC';

if (!$show_all_goods) {
    $goods_sql .= ' LIMIT 4';
}

$goods_stmt = $pdo->prepare($goods_sql);
$goods_stmt->execute(['seller_id' => $profile_user_id]);
$listed_goods = $goods_stmt->fetchAll(PDO::FETCH_ASSOC);

$auction_stmt = $pdo->prepare(
    'SELECT
        g.goods_id,
        g.goods_name,
        a.current_price,
        a.end_at,
        (
            SELECT gi.image_path
            FROM goods_images AS gi
            WHERE gi.goods_id = g.goods_id
            ORDER BY gi.display_order ASC, gi.image_id ASC
            LIMIT 1
        ) AS image_path
    FROM goods AS g
    INNER JOIN auctions AS a
        ON a.goods_id = g.goods_id
    WHERE g.seller_id = :seller_id
        AND a.status = :status
        AND a.start_at <= NOW()
        AND a.end_at > NOW()
        AND g.is_sold = 0
    ORDER BY a.end_at ASC, g.goods_id DESC'
);
$auction_stmt->execute([
    'seller_id' => $profile_user_id,
    'status' => 'active'
]);
$active_auctions = $auction_stmt->fetchAll(PDO::FETCH_ASSOC);

foreach ($listed_goods as &$goods) {
    $image_path = $goods['image_path'] ?? '';
    if (
        !is_string($image_path) ||
        !preg_match(
            '~\Auploads/goods/[a-zA-Z0-9_-]+\.(?:jpe?g|png|gif|webp)\z~i',
            $image_path
        )
    ) {
        $goods['image_path'] = '';
    }
}
unset($goods);

foreach ($active_auctions as &$auction) {
    $image_path = $auction['image_path'] ?? '';
    if (
        !is_string($image_path) ||
        !preg_match(
            '~\Auploads/goods/[a-zA-Z0-9_-]+\.(?:jpe?g|png|gif|webp)\z~i',
            $image_path
        )
    ) {
        $auction['image_path'] = '';
    }
}
unset($auction);

// 評価表示用の情報
$rating_labels = [
    5 => 'すごくよかった',
    4 => '良かった',
    3 => '普通',
    2 => '悪かった',
    1 => 'とても悪かった'
];

$rating_faces = [
    5 => '😄',
    4 => '🙂',
    3 => '😐',
    2 => '🙁',
    1 => '😡'
];

$rating_colors = [
    5 => '#ec4899',
    4 => '#0ea5e9',
    3 => '#ca8a04',
    2 => '#f97316',
    1 => '#dc2626'
];

// 共通ヘッダー
require '../../meetory-header.php';
?>

<link rel="stylesheet" href="../assets/css/profile.css?v=<?= filemtime(__DIR__ . '/../assets/css/profile.css') ?>">

<style>
/* 5セクションを1枚のカードに統合するスタイル */
.profile-unified-card {
    background-color: #ffffff;
    border: 1px solid #e2ebf5;
    border-radius: 16px;
    box-shadow: 0 6px 22px rgba(15, 41, 66, 0.05);
    overflow: hidden;
    margin-bottom: 40px;
}

.profile-unified-card .profile-header {
    border: none !important;
    border-radius: 0 !important;
    box-shadow: none !important;
    margin: 0 !important;
    padding: 36px 32px 28px !important;
}

/* PC版：アイコン・名前・右ボタンをすべて白いエリアへ下げる */
.profile-unified-card .profile-user-identity {
    align-items: center !important;
    margin-top: 38px !important;
}

.profile-unified-card .profile-avatar {
    margin-top: 0 !important;
}

.profile-unified-card .profile-user-identity > div:not(.profile-avatar) {
    padding-top: 0 !important;
}

.profile-unified-card .profile-owner-link {
    margin-top: 38px !important;
    align-self: center !important;
}

.profile-unified-card .profile-rating,
.profile-unified-card .profile-reviews,
.profile-unified-card .profile-products,
.profile-unified-card .profile-auctions {
    border: none !important;
    border-top: 1px solid #e2ebf5 !important;
    border-radius: 0 !important;
    box-shadow: none !important;
    margin: 0 !important;
    padding: 26px 32px !important;
    background-color: transparent !important;
}

.profile-section-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    margin-bottom: 16px;
}

.profile-section-header h2 {
    margin: 0 !important;
}

.profile-section-count {
    display: inline-flex;
    align-items: center;
    padding: 3px 10px;
    border-radius: 999px;
    background-color: #eef6fd;
    color: #1976d2;
    font-size: 12px;
    font-weight: 700;
}

/* スマホ版専用レイアウト調整 */
@media (max-width: 700px) {
    .profile-unified-card {
        border-radius: 14px;
        margin-bottom: 80px;
    }

    /* 上部青い帯の高さをスマホ向けにスリム化 */
    .profile-unified-card .profile-header::before {
        height: 44px !important;
    }

    .profile-unified-card .profile-header {
        padding: 16px 14px 18px !important;
    }

    /* スマホ版は「左にアイコン＋右に名前・登録日」を横並びにしてスッキリ収める */
    .profile-unified-card .profile-user-identity {
        display: flex !important;
        flex-direction: row !important;
        align-items: center !important;
        gap: 12px !important;
        margin-top: 34px !important;
        text-align: left !important;
    }

    .profile-unified-card .profile-avatar {
        width: 64px !important;
        height: 64px !important;
        flex-shrink: 0 !important;
        margin: 0 !important;
    }

    .profile-unified-card .profile-user-identity > div:not(.profile-avatar) {
        flex: 1 !important;
        min-width: 0 !important;
        padding-top: 0 !important;
    }

    .profile-unified-card .profile-user-identity h1 {
        font-size: 18px !important;
        margin: 0 0 4px !important;
    }

    .profile-unified-card .profile-user-identity p {
        font-size: 12px !important;
        margin: 2px 0 !important;
    }

    /* ボタン2つを横並び1行にして縦の占有を減らす */
    .profile-unified-card .profile-owner-link {
        display: flex !important;
        flex-direction: row !important;
        gap: 8px !important;
        width: 100% !important;
        margin-top: 14px !important;
    }

    .profile-unified-card .profile-owner-link a {
        flex: 1 !important;
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        padding: 9px 8px !important;
        font-size: 12px !important;
        text-align: center !important;
        white-space: nowrap !important;
    }

    .profile-unified-card .profile-rating,
    .profile-unified-card .profile-reviews,
    .profile-unified-card .profile-products,
    .profile-unified-card .profile-auctions {
        padding: 18px 14px !important;
    }

    /* 購入者からの評価5つをスマホ幅でもコンパクトに並べる */
    .profile-unified-card .rating-summary {
        display: grid !important;
        grid-template-columns: repeat(5, minmax(0, 1fr)) !important;
        gap: 6px !important;
    }

    .profile-unified-card .rating-item {
        padding: 8px 2px !important;
    }

    .profile-unified-card .rating-face {
        font-size: 20px !important;
    }

    .profile-unified-card .rating-count {
        font-size: 13px !important;
    }

    .profile-unified-card .rating-label {
        font-size: 9px !important;
        white-space: nowrap !important;
    }
}
</style>

<main class="profile-container">

    <div class="profile-unified-card">

        <!-- 1. プロフィール基本情報 -->
        <section class="profile-header">
            <div class="profile-user-identity">
                <div class="profile-avatar">
                    <?= renderProfileAvatar(
                        $profile_user,
                        '',
                        $profile_user['user_name'] . 'のプロフィールアイコン'
                    ) ?>
                </div>
                <div>
                    <h1>
                        <?= htmlspecialchars(
                            $profile_user['user_name'],
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>
                    </h1>

                    <p>Meetory メンバー</p>

                    <p>
                        会員登録日：
                        <?= htmlspecialchars(
                            date('Y年m月d日', strtotime($profile_user['created_at'])),
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>
                    </p>
                </div>
            </div>

            <?php if ($is_own_profile): ?>
                <p class="profile-owner-link">
                    <a href="mypage.php">マイページへ戻る</a>
                    <a href="profile-image.php">アイコンを変更する</a>
                </p>
            <?php elseif ($viewer_user_id !== false && $viewer_user_id !== null && (int)$viewer_user_id > 0): ?>
                <?php
                $is_blocked = isUserBlocked($pdo, (int)$viewer_user_id, (int)$profile_user_id);
                $is_blocked_either = isBlockedEitherWay($pdo, (int)$viewer_user_id, (int)$profile_user_id);
                $can_send_message = canSendMessage($pdo, (int)$viewer_user_id);
                ?>
                <?php if (!$is_blocked_either && $can_send_message): ?>
                    <p class="profile-dm-link">
                        <a href="../messages/message-room.php?user_id=<?= (int)$profile_user_id ?>">メッセージを送る</a>
                    </p>
                <?php endif; ?>
                <?php if ($is_blocked): ?>
                    <form method="POST" action="unblock-user.php" style="display:inline">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                        <input type="hidden" name="target_id" value="<?= (int)$profile_user_id ?>">
                        <input type="hidden" name="redirect" value="profile.php?user_id=<?= (int)$profile_user_id ?>">
                        <button type="submit">ブロック解除</button>
                    </form>
                <?php else: ?>
                    <a href="block-confirm.php?target_id=<?= (int)$profile_user_id ?>"><button type="button">ブロックする</button></a>
                <?php endif; ?>
                <p class="profile-report-link">
                    <a href="../reports/report.php?target_type=user&amp;target_id=<?= (int)$profile_user_id ?>">このユーザーを通報する</a>
                </p>
            <?php endif; ?>
        </section>

        <!-- 2. 購入者からの評価 -->
        <section class="profile-rating">
            <div class="profile-section-header">
                <h2>購入者からの評価</h2>
                <span class="profile-section-count">計 <?= (int) $total_reviews ?>件</span>
            </div>

            <div class="rating-summary">
                <?php foreach ($rating_labels as $rating => $label): ?>
                    <div class="rating-item">
                        <span
                            class="rating-face"
                            style="color: <?= $rating_colors[$rating] ?>;"
                            aria-label="<?= htmlspecialchars(
                                $label,
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>"
                        >
                            <?= $rating_faces[$rating] ?>
                        </span>

                        <span class="rating-count">
                            <?= $rating_counts[$rating] ?>件
                        </span>

                        <span class="rating-label">
                            <?= htmlspecialchars(
                                $label,
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>
                        </span>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>

        <!-- 3. 最近のレビュー -->
        <section class="profile-reviews">
            <h2>最近のレビュー</h2>

            <?php if (empty($reviews)): ?>
                <p>まだレビューはありません。</p>
            <?php else: ?>
                <?php foreach ($reviews as $review): ?>
                    <?php $rating = (int) $review['rating']; ?>

                    <article class="review-card">
                        <div
                            class="review-heading"
                            style="color: <?= $rating_colors[$rating] ?? '#333' ?>;"
                        >
                            <?= $rating_faces[$rating] ?? '' ?>

                            <?= htmlspecialchars(
                                $rating_labels[$rating] ?? '評価なし',
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>
                        </div>

                        <?php if (
                            $review['comment'] !== null &&
                            $review['comment'] !== ''
                        ): ?>
                            <p class="review-comment"><?= htmlspecialchars(
                                $review['comment'],
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?></p>
                        <?php else: ?>
                            <p class="review-comment">コメントはありません。</p>
                        <?php endif; ?>

                        <p class="review-date">
                            投稿者：
                            <?= htmlspecialchars(
                                $review['reviewer_name'],
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>

                            <?= htmlspecialchars(
                                date(
                                    'Y年m月d日',
                                    strtotime($review['created_at'])
                                ),
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>
                        </p>
                    </article>
                <?php endforeach; ?>

                <?php if ($total_reviews > 3): ?>
                    <div class="review-more">
                        <button type="button" id="show-more-button">
                            もっと見る
                        </button>

                        <button type="button" id="collapse-button" hidden>
                            非表示にする
                        </button>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </section>

        <!-- 4. 出品中の商品 -->
        <section class="profile-products" id="profile-products">
            <div class="profile-section-header">
                <h2>出品中の商品</h2>
                <span class="profile-section-count"><?= (int) $active_goods_count ?>件</span>
            </div>

            <?php if (empty($listed_goods)): ?>
                <p>現在出品中の商品はありません。</p>
            <?php else: ?>
                <div class="profile-goods-list">
                    <?php foreach ($listed_goods as $goods): ?>
                        <article class="profile-goods-card">
                            <a href="../goods/goods-detail.php?goods_id=<?= (int) $goods['goods_id'] ?>">
                                <?php
                                $prof_image_path = $goods['image_path'] ?? '';
                                $is_valid_prof_image = is_string($prof_image_path)
                                    && preg_match(
                                        '~\Auploads/goods/[a-zA-Z0-9_-]+\.(?:jpe?g|png|gif|webp)\z~i',
                                        $prof_image_path
                                    )
                                    && is_file(__DIR__ . '/../../' . $prof_image_path);
                                ?>
                                <?php if ($is_valid_prof_image): ?>
                                    <img
                                        src="/Meetory/<?= htmlspecialchars(
                                            ltrim($prof_image_path, '/'),
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>"
                                        alt="<?= htmlspecialchars(
                                            $goods['goods_name'],
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>"
                                        loading="lazy"
                                    >
                                <?php else: ?>
                                    <div class="profile-no-image">画像なし</div>
                                <?php endif; ?>
                                <h3><?= htmlspecialchars(
                                    $goods['goods_name'],
                                    ENT_QUOTES,
                                    'UTF-8'
                                ) ?></h3>
                            </a>
                            <p class="profile-goods-price">
                                <?= number_format((int) $goods['price']) ?>円
                            </p>
                        </article>
                    <?php endforeach; ?>
                </div>

                <?php if ($active_goods_count > 4): ?>
                    <p class="profile-products-more">
                        <?php if ($show_all_goods): ?>
                            <a href="profile.php?user_id=<?= (int) $profile_user_id ?>#profile-products">
                                4件に戻す
                            </a>
                        <?php else: ?>
                            <a href="profile.php?user_id=<?= (int) $profile_user_id ?>&amp;products=all#profile-products">
                                すべての商品を見る
                            </a>
                        <?php endif; ?>
                    </p>
                <?php endif; ?>
            <?php endif; ?>
        </section>

        <!-- 5. 開催中のオークション -->
        <section class="profile-auctions" id="profile-auctions">
            <div class="profile-section-header">
                <h2>開催中のオークション</h2>
                <span class="profile-section-count"><?= count($active_auctions) ?>件</span>
            </div>

            <?php if (empty($active_auctions)): ?>
                <p>開催中のオークションはありません。</p>
            <?php else: ?>
                <div class="profile-auction-list">
                    <?php foreach ($active_auctions as $auction): ?>
                        <a
                            class="profile-auction-card"
                            href="../auction/auction-detail.php?goods_id=<?= (int) $auction['goods_id'] ?>"
                        >
                            <?php
                            $auc_image_path = $auction['image_path'] ?? '';
                            $is_valid_auc_image = is_string($auc_image_path)
                                && preg_match(
                                    '~\Auploads/goods/[a-zA-Z0-9_-]+\.(?:jpe?g|png|gif|webp)\z~i',
                                    $auc_image_path
                                )
                                && is_file(__DIR__ . '/../../' . $auc_image_path);
                            ?>
                            <?php if ($is_valid_auc_image): ?>
                                <img
                                    src="/Meetory/<?= htmlspecialchars(
                                        $auc_image_path,
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>"
                                    alt="<?= htmlspecialchars(
                                        $auction['goods_name'],
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>"
                                    loading="lazy"
                                >
                            <?php else: ?>
                                <span class="profile-no-image">画像なし</span>
                            <?php endif; ?>
                            <span class="profile-auction-info">
                                <strong><?= htmlspecialchars(
                                    $auction['goods_name'],
                                    ENT_QUOTES,
                                    'UTF-8'
                                ) ?></strong>
                                <span>現在価格：<?= number_format((int) $auction['current_price']) ?>円</span>
                                <span>終了日時：<?= htmlspecialchars(
                                    date('Y/m/d H:i', strtotime($auction['end_at'])),
                                    ENT_QUOTES,
                                    'UTF-8'
                                ) ?></span>
                            </span>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>

    </div>

</main>

<?php require '../../meetory-footer.php'; ?>
<script src="../assets/js/profile.js"></script>