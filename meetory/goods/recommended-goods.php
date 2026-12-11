<?php
// =============================================
// Meetory おすすめ商品スクロールバー
// 商品情報を取得してHTMLを出力する
// AIは使用しない。既存DBロジックのみで選定。
// =============================================

require_once __DIR__ . '/../../meetory-functions.php';

$pdo = getPDO();

// ログインユーザーIDを取得
$login_user_id = null;
if (
    isset($_SESSION['user_id']) &&
    filter_var($_SESSION['user_id'], FILTER_VALIDATE_INT) !== false &&
    (int) $_SESSION['user_id'] > 0
) {
    $login_user_id = (int) $_SESSION['user_id'];
}

// 共通の商品選定条件（売却済み・非公開・オークション除外）
$base_where = 'g.is_sold = 0 AND g.is_active = 1 AND NOT EXISTS (SELECT 1 FROM auctions a WHERE a.goods_id = g.goods_id)';
$base_params = [];
if ($login_user_id !== null) {
    $base_where .= ' AND g.seller_id != :user_id';
    $base_params[':user_id'] = $login_user_id;
}

$recommended = [];
$fetched_ids = [];

if ($login_user_id !== null) {
    // =============================================
    // ログインユーザー：興味カテゴリーに基づく選定
    // 重み：購入履歴5点、カート4点、お気に入り3点、閲覧履歴1点
    // =============================================
    $category_scores = [];

    // 購入履歴（buy + buy_items + goods）：5点
    $stmt = $pdo->prepare('
        SELECT g.category_id
        FROM buy AS b
        INNER JOIN buy_items AS bi ON b.transaction_id = bi.transaction_id
        INNER JOIN goods AS g ON bi.goods_id = g.goods_id
        WHERE b.buyer_id = :user_id
    ');
    $stmt->execute([':user_id' => $login_user_id]);
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $cid = (int) ($row['category_id'] ?? 0);
        if ($cid > 0) {
            $category_scores[$cid] = ($category_scores[$cid] ?? 0) + 5;
        }
    }

    // カート（cart + goods）：4点
    $stmt = $pdo->prepare('
        SELECT g.category_id
        FROM cart AS c
        INNER JOIN goods AS g ON c.goods_id = g.goods_id
        WHERE c.user_id = :user_id
    ');
    $stmt->execute([':user_id' => $login_user_id]);
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $cid = (int) ($row['category_id'] ?? 0);
        if ($cid > 0) {
            $category_scores[$cid] = ($category_scores[$cid] ?? 0) + 4;
        }
    }

    // お気に入り（favorites + goods）：3点
    $stmt = $pdo->prepare('
        SELECT g.category_id
        FROM favorites AS f
        INNER JOIN goods AS g ON f.goods_id = g.goods_id
        WHERE f.user_id = :user_id
    ');
    $stmt->execute([':user_id' => $login_user_id]);
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $cid = (int) ($row['category_id'] ?? 0);
        if ($cid > 0) {
            $category_scores[$cid] = ($category_scores[$cid] ?? 0) + 3;
        }
    }

    // 閲覧履歴（browsing_history + goods）：1点
    $stmt = $pdo->prepare('
        SELECT g.category_id
        FROM browsing_history AS bh
        INNER JOIN goods AS g ON bh.goods_id = g.goods_id
        WHERE bh.user_id = :user_id
    ');
    $stmt->execute([':user_id' => $login_user_id]);
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $cid = (int) ($row['category_id'] ?? 0);
        if ($cid > 0) {
            $category_scores[$cid] = ($category_scores[$cid] ?? 0) + 1;
        }
    }

    // スコアの高い順にカテゴリーをソート
    arsort($category_scores);
    $interest_categories = array_keys($category_scores);

    // 興味カテゴリーの商品を優先取得（最大5件）
    if (!empty($interest_categories)) {
        $params = $base_params;
        $catPlaceholders = [];
        foreach ($interest_categories as $i => $cid) {
            $key = ':cat_' . $i;
            $catPlaceholders[] = $key;
            $params[$key] = $cid;
        }
        $where = $base_where . ' AND g.category_id IN (' . implode(',', $catPlaceholders) . ')';

        $sql = '
            SELECT
                g.goods_id,
                g.goods_name,
                g.`condition`,
                g.description,
                g.price,
                g.listed_at,
                (
                    SELECT gi.image_path
                    FROM goods_images AS gi
                    WHERE gi.goods_id = g.goods_id
                    ORDER BY gi.display_order ASC, gi.image_id ASC
                    LIMIT 1
                ) AS image_path
            FROM goods AS g
            WHERE ' . $where . '
            ORDER BY g.listed_at DESC
            LIMIT 5
        ';

        $stmt = $pdo->prepare($sql);
        foreach ($params as $key => $val) {
            $stmt->bindValue($key, $val, is_int($val) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        $stmt->execute();

        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $gid = (int) $row['goods_id'];
            if (isset($fetched_ids[$gid])) {
                continue;
            }
            $fetched_ids[$gid] = true;
            $recommended[] = [
                'goods_id' => $gid,
                'goods_name' => $row['goods_name'] ?? '',
                'condition' => $row['condition'] ?? '',
                'description' => $row['description'] ?? '',
                'price' => (int) ($row['price'] ?? 0),
                'image_path' => $row['image_path'] ?? '',
            ];
        }
    }

    // 足りない分を新着商品で補合（既取得商品を除外）
    if (count($recommended) < 5) {
        $need = 5 - count($recommended);
        $params = $base_params;
        $extra_where = $base_where;
        if (!empty($fetched_ids)) {
            $idPlaceholders = [];
            foreach (array_keys($fetched_ids) as $i => $gid) {
                $key = ':excl_' . $i;
                $idPlaceholders[] = $key;
                $params[$key] = $gid;
            }
            $extra_where .= ' AND g.goods_id NOT IN (' . implode(',', $idPlaceholders) . ')';
        }

        $sql = '
            SELECT
                g.goods_id,
                g.goods_name,
                g.`condition`,
                g.description,
                g.price,
                g.listed_at,
                (
                    SELECT gi.image_path
                    FROM goods_images AS gi
                    WHERE gi.goods_id = g.goods_id
                    ORDER BY gi.display_order ASC, gi.image_id ASC
                    LIMIT 1
                ) AS image_path
            FROM goods AS g
            WHERE ' . $extra_where . '
            ORDER BY g.listed_at DESC
            LIMIT :limit
        ';

        $params[':limit'] = $need;
        $stmt = $pdo->prepare($sql);
        foreach ($params as $key => $val) {
            $stmt->bindValue($key, $val, is_int($val) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        $stmt->execute();

        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $gid = (int) $row['goods_id'];
            if (isset($fetched_ids[$gid])) {
                continue;
            }
            $fetched_ids[$gid] = true;
            $recommended[] = [
                'goods_id' => $gid,
                'goods_name' => $row['goods_name'] ?? '',
                'condition' => $row['condition'] ?? '',
                'description' => $row['description'] ?? '',
                'price' => (int) ($row['price'] ?? 0),
                'image_path' => $row['image_path'] ?? '',
            ];
        }
    }
} else {
    // =============================================
    // 未ログイン：共通の新着おすすめ（既存ロジックを維持）
    // =============================================
    $sql = '
        SELECT
            g.goods_id,
            g.goods_name,
            g.`condition`,
            g.description,
            g.price,
            g.listed_at,
            (
                SELECT gi.image_path
                FROM goods_images AS gi
                WHERE gi.goods_id = g.goods_id
                ORDER BY gi.display_order ASC, gi.image_id ASC
                LIMIT 1
            ) AS image_path
        FROM goods AS g
        WHERE ' . $base_where . '
        ORDER BY g.listed_at DESC
        LIMIT 5
    ';

    $stmt = $pdo->prepare($sql);
    foreach ($base_params as $key => $val) {
        $stmt->bindValue($key, $val, is_int($val) ? PDO::PARAM_INT : PDO::PARAM_STR);
    }
    $stmt->execute();

    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $gid = (int) $row['goods_id'];
        if (isset($fetched_ids[$gid])) {
            continue;
        }
        $fetched_ids[$gid] = true;
        $recommended[] = [
            'goods_id' => $gid,
            'goods_name' => $row['goods_name'] ?? '',
            'condition' => $row['condition'] ?? '',
            'description' => $row['description'] ?? '',
            'price' => (int) ($row['price'] ?? 0),
            'image_path' => $row['image_path'] ?? '',
        ];
    }
}

// 画像パスを検証・無効なものは空にする
$valid_goods = [];
foreach ($recommended as $goods) {
    $image_path = $goods['image_path'] ?? '';

    if (
        !is_string($image_path)
        || !preg_match(
            '~\Auploads/goods/[a-zA-Z0-9_-]+\.(?:jpe?g|png|gif|webp)\z~i',
            $image_path
        )
        || !is_file(__DIR__ . '/../../' . $image_path)
    ) {
        $image_path = '';
    }

    $valid_goods[] = [
        'goods_id' => $goods['goods_id'],
        'goods_name' => $goods['goods_name'] ?? '',
        'condition' => $goods['condition'] ?? '',
        'description' => $goods['description'] ?? '',
        'price' => $goods['price'],
        'image_path' => $image_path,
    ];
}

// 0件でもエラーにならないよう空配列を確保
if (!is_array($valid_goods)) {
    $valid_goods = [];
}

?>
<!-- =============================================
     おすすめ商品カルーセル
   ============================================= -->
<section class="recommended-goods-section" aria-label="おすすめ商品">
    <div class="recommended-goods-wrapper">
        <span class="recommended-goods-label">
            <i class="fa-solid fa-star"></i>
            おすすめ商品
        </span>

        <div class="recommended-goods-carousel">
            <button
                type="button"
                class="recommended-goods-nav recommended-goods-nav-prev"
                aria-label="前の商品へ"
            >
                <i class="fa-solid fa-chevron-left"></i>
            </button>

            <div class="recommended-goods-slide-viewport">
                <div class="recommended-goods-slides" id="recommendedGoodsSlides">
                    <?php foreach ($valid_goods as $index => $item): ?>
                        <a
                            href="/Meetory/meetory/goods/goods-detail.php?goods_id=<?= (int) $item['goods_id'] ?>"
                            class="recommended-goods-slide <?= $index === 0 ? 'is-active' : '' ?>"
                            data-index="<?= $index ?>"
                            tabindex="0"
                        >
                            <div class="recommended-goods-image-wrapper">
                                <?php if ($item['image_path'] !== ''): ?>
                                    <img
                                        src="/Meetory/<?= htmlspecialchars($item['image_path'], ENT_QUOTES, 'UTF-8') ?>"
                                        alt="<?= htmlspecialchars($item['goods_name'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                                        class="recommended-goods-image"
                                        loading="lazy"
                                    >
                                <?php else: ?>
                                    <div class="recommended-goods-image recommended-goods-no-image">
                                        <i class="fa-solid fa-image"></i>
                                    </div>
                                <?php endif; ?>
                            </div>

                            <div class="recommended-goods-info">
                                <h3 class="recommended-goods-name"><?= htmlspecialchars($item['goods_name'] ?? '', ENT_QUOTES, 'UTF-8') ?></h3>
                                <div class="recommended-goods-condition">
                                    <span class="recommended-goods-condition-label">商品の状態</span>
                                    <span class="recommended-goods-condition-value"><?= htmlspecialchars($item['condition'] ?? '', ENT_QUOTES, 'UTF-8') ?></span>
                                </div>
                                <p class="recommended-goods-price"><?= number_format($item['price']) ?>円</p>
                                <?php if ($item['description'] !== ''): ?>
                                    <p class="recommended-goods-description-heading">商品説明</p>
                                    <p class="recommended-goods-description"><?= htmlspecialchars(mb_substr($item['description'], 0, 100), ENT_QUOTES, 'UTF-8') ?><?= mb_strlen($item['description']) > 100 ? '…' : '' ?></p>
                                <?php endif; ?>
                                <span class="recommended-goods-detail-link">商品詳細を見る <i class="fa-solid fa-arrow-right"></i></span>
                            </div>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>

            <button
                type="button"
                class="recommended-goods-nav recommended-goods-nav-next"
                aria-label="次の商品へ"
            >
                <i class="fa-solid fa-chevron-right"></i>
            </button>

            <div class="recommended-goods-dots" id="recommendedGoodsDots">
                <?php foreach ($valid_goods as $index => $item): ?>
                    <button
                        type="button"
                        class="recommended-goods-dot <?= $index === 0 ? 'is-active' : '' ?>"
                        data-index="<?= $index ?>"
                        aria-label="スライド<?= ($index + 1) ?>へ切り替え"
                    ></button>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</section>

<?php if (count($valid_goods) > 0): ?>
<link rel="stylesheet" href="/Meetory/meetory/assets/css/recommended-goods.css?v=<?= filemtime(__DIR__ . '/../assets/css/recommended-goods.css') ?>">
<script src="/Meetory/meetory/assets/js/recommended-goods.js?v=<?= filemtime(__DIR__ . '/../assets/js/recommended-goods.js') ?>" defer></script>
<?php endif; ?>
