<?php
// =============================================
// Meetory おすすめ商品スクロールバー
// 商品情報を取得してHTMLを出力する
// AIは使用しない。既存DBロジックのみで選定。
// =============================================

require_once __DIR__ . '/../../meetory-functions.php';

$pdo = getPDO();

// 公開可能な商品のみ取得（オークション・売却済み・非公開を除外）
$sql = '
    SELECT
        g.goods_id,
        g.goods_name,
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
    WHERE g.is_sold = 0
      AND g.is_active = 1
      AND NOT EXISTS (SELECT 1 FROM auctions a WHERE a.goods_id = g.goods_id)
    ORDER BY g.listed_at DESC
    LIMIT 30
';

$stmt = $pdo->prepare($sql);
$stmt->execute();
$goods_rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

// 画像パスを検証・無効なものは空にする
$valid_goods = [];
foreach ($goods_rows as $goods) {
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
        'goods_id' => (int) $goods['goods_id'],
        'goods_name' => $goods['goods_name'] ?? '',
        'price' => (int) ($goods['price'] ?? 0),
        'image_path' => $image_path,
    ];
}

// 新着順で取得した後に、若干のランダム性を持たせる（同じ商品ばかり流れないように）
// 先頭8件を新着優先、それ以降をシャッフルして混ぜる
$priority = array_slice($valid_goods, 0, 8);
$rest = array_slice($valid_goods, 8);
shuffle($rest);
$recommended = array_merge($priority, array_slice($rest, 0, 12));

// スクロールループ用に商品を2重に複製（途切れなく繰り返し表示するため）
$display_goods = array_merge($recommended, $recommended);

// 0件でもエラーにならないよう空配列を確保
if (!is_array($display_goods)) {
    $display_goods = [];
}

?>
<!-- =============================================
     おすすめ商品スクロールバー
  ============================================= -->
<section class="recommended-goods-section" aria-label="おすすめ商品">
    <div class="recommended-goods-wrapper">
        <span class="recommended-goods-label">
            <i class="fa-solid fa-star"></i>
            おすすめ商品
        </span>

        <div class="recommended-goods-container">
            <button
                type="button"
                class="recommended-goods-nav recommended-goods-nav-prev"
                aria-label="前の商品へ"
            >
                <i class="fa-solid fa-chevron-left"></i>
            </button>

            <div class="recommended-goods-track" id="recommendedGoodsTrack">
                <?php foreach ($display_goods as $index => $item): ?>
                    <a
                        href="/Meetory/meetory/goods/goods-detail.php?goods_id=<?= (int) $item['goods_id'] ?>"
                        class="recommended-goods-item"
                        tabindex="0"
                    >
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

                        <div class="recommended-goods-info">
                            <h3 class="recommended-goods-name"><?= htmlspecialchars($item['goods_name'] ?? '', ENT_QUOTES, 'UTF-8') ?></h3>
                            <p class="recommended-goods-price"><?= number_format($item['price']) ?>円</p>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>

            <button
                type="button"
                class="recommended-goods-nav recommended-goods-nav-next"
                aria-label="次の商品へ"
            >
                <i class="fa-solid fa-chevron-right"></i>
            </button>
        </div>
    </div>
</section>

<?php if (count($display_goods) > 0): ?>
<link rel="stylesheet" href="/Meetory/meetory/assets/css/recommended-goods.css?v=<?= filemtime(__DIR__ . '/../assets/css/recommended-goods.css') ?>">
<script src="/Meetory/meetory/assets/js/recommended-goods.js?v=<?= filemtime(__DIR__ . '/../assets/js/recommended-goods.js') ?>" defer></script>
<?php endif; ?>
