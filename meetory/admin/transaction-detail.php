<?php

// 管理者認証を共通化
require_once __DIR__ . '/includes/admin-auth.php';

$pdo = getPDO();

// 取引IDをURLから取得・検証
$transaction_id = filter_input(INPUT_GET, 'transaction_id', FILTER_VALIDATE_INT);

if ($transaction_id === false || $transaction_id === null || $transaction_id <= 0) {
    require '../../meetory-header.php';
    ?>
    <main class="main-container admin-container">
        <div class="admin-layout">
            <?php require __DIR__ . '/includes/admin-sidebar.php'; ?>
            <div class="admin-main-content">
                <h1 class="admin-page-title">取引詳細</h1>
                <nav class="admin-breadcrumb">
                    <a href="index.php">ホーム</a>
                    <span class="admin-breadcrumb-separator">›</span>
                    <a href="transaction-list.php">取引管理</a>
                    <span class="admin-breadcrumb-separator">›</span>
                    <span>取引詳細</span>
                </nav>
                <p>取引IDが正しくありません。</p>
                <p><a href="transaction-list.php">取引一覧に戻る</a></p>
            </div>
        </div>
    </main>
    <?php
    require '../../meetory-footer.php';
    exit;
}

// 取引情報と購入者情報を取得
$stmt = $pdo->prepare(
    'SELECT
        b.transaction_id,
        b.buyer_id,
        b.total_price,
        b.payment_method,
        b.transaction_status,
        b.purchased_at,
        b.completed_at,
        b.cancelled_at,
        b.cancelled_by,
        b.cancel_reason,
        b.shipping_name,
        b.shipping_postal_code,
        b.shipping_prefecture,
        b.shipping_city,
        b.shipping_address_line,
        b.shipping_building,
        b.shipping_phone,
        b.address,
        buyer.user_name AS buyer_name
    FROM buy AS b
    INNER JOIN users AS buyer
        ON b.buyer_id = buyer.user_id
    WHERE b.transaction_id = ?'
);
$stmt->execute([$transaction_id]);
$transaction = $stmt->fetch(PDO::FETCH_ASSOC);

// 取引が存在しない場合
if (!$transaction) {
    require '../../meetory-header.php';
    ?>
    <main class="main-container admin-container">
        <div class="admin-layout">
            <?php require __DIR__ . '/includes/admin-sidebar.php'; ?>
            <div class="admin-main-content">
                <h1 class="admin-page-title">取引詳細</h1>
                <nav class="admin-breadcrumb">
                    <a href="index.php">ホーム</a>
                    <span class="admin-breadcrumb-separator">›</span>
                    <a href="transaction-list.php">取引管理</a>
                    <span class="admin-breadcrumb-separator">›</span>
                    <span>取引詳細</span>
                </nav>
                <p>指定された取引は存在しません。</p>
                <p><a href="transaction-list.php">取引一覧に戻る</a></p>
            </div>
        </div>
    </main>
    <?php
    require '../../meetory-footer.php';
    exit;
}

// 取引に含まれる商品と出品者を取得
$stmt = $pdo->prepare(
    'SELECT
        g.goods_id,
        g.goods_name,
        bi.purchase_price,
        g.seller_id,
        seller.user_name AS seller_name
    FROM buy_items AS bi
    INNER JOIN goods AS g
        ON bi.goods_id = g.goods_id
    INNER JOIN users AS seller
        ON g.seller_id = seller.user_id
    WHERE bi.transaction_id = ?
    ORDER BY bi.buy_item_id ASC'
);
$stmt->execute([$transaction_id]);
$items = $stmt->fetchAll(PDO::FETCH_ASSOC);

// 配送情報を取得（出品者ごと）
$stmt = $pdo->prepare(
    'SELECT
        d.delivery_id,
        d.seller_id,
        d.carrier,
        d.carrier_other,
        d.tracking_number,
        d.delivery_status,
        d.shipped_at,
        d.received_at,
        seller.user_name AS seller_name
    FROM deliveries AS d
    INNER JOIN users AS seller
        ON seller.user_id = d.seller_id
    WHERE d.transaction_id = ?
    ORDER BY d.seller_id, d.delivery_id ASC'
);
$stmt->execute([$transaction_id]);
$deliveries = $stmt->fetchAll(PDO::FETCH_ASSOC);

// キャンセル実行者名を取得
$cancelled_by_name = null;
if (!empty($transaction['cancelled_by'])) {
    $stmt = $pdo->prepare(
        'SELECT user_name FROM users WHERE user_id = ?'
    );
    $stmt->execute([(int) $transaction['cancelled_by']]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    $cancelled_by_name = $row['user_name'] ?? null;
}

// 取引ステータスのラベル
$statusLabels = [
    '購入済み' => '購入済み',
    '発送済み' => '発送済み',
    '取引完了' => '取引完了',
    'キャンセル済み' => 'キャンセル済み',
];

// 配送ステータスのラベル
$deliveryStatusLabels = [
    'awaiting_shipment' => '発送待ち',
    'shipped' => '発送済み',
    'received' => '受取確認済み',
];

$escape = static function ($value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
};

require '../../meetory-header.php';
?>

<link rel="stylesheet" href="../assets/css/admin.css?v=<?= filemtime(__DIR__ . '/../assets/css/admin.css') ?>">
<style>
/* ダッシュボード準拠レイアウト（構造上書き） */
.main-container:has(> .admin-container) {
    max-width: none;
}

.main-container.admin-container {
    max-width: none;
    margin: 0 auto;
    padding: 24px 18px 110px;
}

.main-container.admin-container .admin-layout {
    max-width: none;
    margin: 0;
    gap: 22px;
}

.main-container.admin-container .admin-main-content {
    padding: 28px 32px;
    border: none;
    border-radius: 0;
    background-color: transparent;
    box-shadow: none;
    max-height: none;
    overflow-y: visible;
}

@media (max-width: 768px) {
    .main-container.admin-container {
        padding: 14px 10px 100px;
    }

    .main-container.admin-container .admin-main-content {
        padding: 20px 16px;
    }
}

/* 取引詳細：情報カード */
.admin-transaction-detail-card {
    border: 1px solid #e2ebf5;
    border-radius: 12px;
    background-color: #ffffff;
    box-shadow: 0 4px 14px rgba(15, 41, 66, 0.04);
    margin: 0 0 24px;
    box-sizing: border-box;
}

.admin-transaction-detail-card-header {
    padding: 14px 20px;
    border-bottom: 1px solid #f1f5f9;
    background-color: #f8fbff;
    font-size: 14px;
    font-weight: 700;
    color: #1e293b;
}

.admin-transaction-detail-card-body {
    padding: 20px;
}

.admin-transaction-detail-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
    gap: 16px;
}

.admin-transaction-detail-item {
    display: flex;
    flex-direction: column;
    gap: 4px;
}

.admin-transaction-detail-label {
    font-size: 12px;
    font-weight: 700;
    color: #64748b;
}

.admin-transaction-detail-value {
    font-size: 14px;
    color: #1e293b;
    word-break: break-all;
}

/* 商品・出品者リスト */
.admin-transaction-item-list {
    display: flex;
    flex-direction: column;
    gap: 16px;
}

.admin-transaction-item-card {
    border: 1px solid #e2ebf5;
    border-radius: 10px;
    background-color: #ffffff;
    padding: 16px;
    box-sizing: border-box;
}

/* 配送情報リスト */
.admin-transaction-delivery-list {
    display: flex;
    flex-direction: column;
    gap: 16px;
}

.admin-transaction-delivery-card {
    border: 1px solid #e2ebf5;
    border-radius: 10px;
    background-color: #ffffff;
    padding: 16px;
    box-sizing: border-box;
}

/* キャンセル情報 */
.admin-transaction-cancel-info {
    border: 1px solid #fecaca;
    border-radius: 10px;
    background-color: #fef2f2;
    padding: 16px;
    box-sizing: border-box;
    color: #dc2626;
}

/* ステータスバッジ */
.admin-transaction-status {
    display: inline-flex;
    align-items: center;
    padding: 3px 8px;
    border-radius: 6px;
    font-size: 11px;
    font-weight: 700;
    white-space: nowrap;
}

.admin-transaction-status-purchased {
    background-color: #eef6fd;
    color: #1565c0;
}

.admin-transaction-status-shipped {
    background-color: #fff7ed;
    color: #b45309;
}

.admin-transaction-status-completed {
    background-color: #dcfce7;
    color: #15803d;
}

.admin-transaction-status-cancelled {
    background-color: #fef2f2;
    color: #dc2626;
}

/* 取引一覧に戻るボタン */
.main-container.admin-container .admin-main-content > p > a {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    margin-top: 4px;
    padding: 6px 16px;
    border: 1px solid #90caf9;
    border-radius: 999px;
    background-color: #ffffff;
    color: #0f6ebd;
    font-size: 13px;
    font-weight: 700;
    text-decoration: none;
    transition: background-color 0.15s, border-color 0.15s, color 0.15s;
}

.main-container.admin-container .admin-main-content > p > a:hover {
    background-color: #eef6fd;
    border-color: #4facfe;
    color: #0f6ebd;
}
</style>

<main class="main-container admin-container">
    <div class="admin-layout">
        <?php require __DIR__ . '/includes/admin-sidebar.php'; ?>
        <div class="admin-main-content">

    <h1 class="admin-page-title">取引詳細</h1>

    <nav class="admin-breadcrumb">
        <a href="index.php">ホーム</a>
        <span class="admin-breadcrumb-separator">›</span>
        <a href="transaction-list.php">取引管理</a>
        <span class="admin-breadcrumb-separator">›</span>
        <span>取引詳細</span>
    </nav>

    <!-- 取引概要 -->
    <div class="admin-transaction-detail-card">
        <div class="admin-transaction-detail-card-header">取引概要</div>
        <div class="admin-transaction-detail-card-body">
            <div class="admin-transaction-detail-grid">
                <div class="admin-transaction-detail-item">
                    <span class="admin-transaction-detail-label">取引ID</span>
                    <span class="admin-transaction-detail-value"><?= (int) $transaction['transaction_id'] ?></span>
                </div>
                <div class="admin-transaction-detail-item">
                    <span class="admin-transaction-detail-label">取引ステータス</span>
                    <span class="admin-transaction-detail-value">
                        <?php
                        $status_class = 'admin-transaction-status-' . str_replace(' ', '-', mb_strtolower($transaction['transaction_status']));
                        ?>
                        <span class="admin-transaction-status <?= $status_class ?>">
                            <?= $escape($transaction['transaction_status']) ?>
                        </span>
                    </span>
                </div>
                <div class="admin-transaction-detail-item">
                    <span class="admin-transaction-detail-label">取引金額</span>
                    <span class="admin-transaction-detail-value"><?= number_format((int) $transaction['total_price']) ?>円</span>
                </div>
                <div class="admin-transaction-detail-item">
                    <span class="admin-transaction-detail-label">購入日時</span>
                    <span class="admin-transaction-detail-value"><?= $escape($transaction['purchased_at']) ?></span>
                </div>
                <div class="admin-transaction-detail-item">
                    <span class="admin-transaction-detail-label">支払い方法</span>
                    <span class="admin-transaction-detail-value"><?= $escape($transaction['payment_method']) ?></span>
                </div>
                <div class="admin-transaction-detail-item">
                    <span class="admin-transaction-detail-label">完了日時</span>
                    <span class="admin-transaction-detail-value"><?= $transaction['completed_at'] !== null ? $escape($transaction['completed_at']) : '－' ?></span>
                </div>
            </div>
        </div>
    </div>

    <!-- 購入者情報 -->
    <div class="admin-transaction-detail-card">
        <div class="admin-transaction-detail-card-header">購入者情報</div>
        <div class="admin-transaction-detail-card-body">
            <div class="admin-transaction-detail-grid">
                <div class="admin-transaction-detail-item">
                    <span class="admin-transaction-detail-label">ユーザー名</span>
                    <span class="admin-transaction-detail-value"><?= $escape($transaction['buyer_name']) ?></span>
                </div>
                <div class="admin-transaction-detail-item">
                    <span class="admin-transaction-detail-label">配送先氏名</span>
                    <span class="admin-transaction-detail-value"><?= !empty($transaction['shipping_name']) ? $escape($transaction['shipping_name']) : '未設定' ?></span>
                </div>
                <div class="admin-transaction-detail-item">
                    <span class="admin-transaction-detail-label">郵便番号</span>
                    <span class="admin-transaction-detail-value"><?= !empty($transaction['shipping_postal_code']) ? $escape($transaction['shipping_postal_code']) : '未設定' ?></span>
                </div>
                <div class="admin-transaction-detail-item" style="grid-column: 1 / -1;">
                    <span class="admin-transaction-detail-label">住所</span>
                    <span class="admin-transaction-detail-value">
                        <?php
                        $addressParts = [];
                        if (!empty($transaction['shipping_prefecture'])) $addressParts[] = $escape($transaction['shipping_prefecture']);
                        if (!empty($transaction['shipping_city'])) $addressParts[] = $escape($transaction['shipping_city']);
                        if (!empty($transaction['shipping_address_line'])) $addressParts[] = $escape($transaction['shipping_address_line']);
                        if (!empty($transaction['shipping_building'])) $addressParts[] = $escape($transaction['shipping_building']);
                        echo implode('', $addressParts) ?: '未設定';
                        ?>
                    </span>
                </div>
                <div class="admin-transaction-detail-item">
                    <span class="admin-transaction-detail-label">電話番号</span>
                    <span class="admin-transaction-detail-value"><?= !empty($transaction['shipping_phone']) ? $escape($transaction['shipping_phone']) : '未設定' ?></span>
                </div>
            </div>
        </div>
    </div>

    <!-- 商品・出品者情報 -->
    <div class="admin-transaction-detail-card">
        <div class="admin-transaction-detail-card-header">商品・出品者情報</div>
        <div class="admin-transaction-detail-card-body">
            <?php if (empty($items)): ?>
                <p>商品情報が見つかりません。</p>
            <?php else: ?>
                <div class="admin-transaction-item-list">
                    <?php foreach ($items as $item): ?>
                        <div class="admin-transaction-item-card">
                            <div class="admin-transaction-detail-grid">
                                <div class="admin-transaction-detail-item">
                                    <span class="admin-transaction-detail-label">商品ID</span>
                                    <span class="admin-transaction-detail-value"><?= (int) $item['goods_id'] ?></span>
                                </div>
                                <div class="admin-transaction-detail-item" style="grid-column: 1 / -1;">
                                    <span class="admin-transaction-detail-label">商品名</span>
                                    <span class="admin-transaction-detail-value"><?= $escape($item['goods_name']) ?></span>
                                </div>
                                <div class="admin-transaction-detail-item">
                                    <span class="admin-transaction-detail-label">購入時価格</span>
                                    <span class="admin-transaction-detail-value"><?= number_format((int) $item['purchase_price']) ?>円</span>
                                </div>
                                <div class="admin-transaction-detail-item">
                                    <span class="admin-transaction-detail-label">出品者名</span>
                                    <span class="admin-transaction-detail-value"><?= $escape($item['seller_name']) ?></span>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- 配送情報 -->
    <div class="admin-transaction-detail-card">
        <div class="admin-transaction-detail-card-header">配送情報</div>
        <div class="admin-transaction-detail-card-body">
            <?php if (empty($deliveries)): ?>
                <p>配送情報はまだ登録されていません。</p>
            <?php else: ?>
                <div class="admin-transaction-delivery-list">
                    <?php foreach ($deliveries as $delivery): ?>
                        <div class="admin-transaction-delivery-card">
                            <div class="admin-transaction-detail-grid">
                                <div class="admin-transaction-detail-item" style="grid-column: 1 / -1;">
                                    <span class="admin-transaction-detail-label">出品者名</span>
                                    <span class="admin-transaction-detail-value"><?= $escape($delivery['seller_name']) ?></span>
                                </div>
                                <div class="admin-transaction-detail-item">
                                    <span class="admin-transaction-detail-label">配送業者</span>
                                    <span class="admin-transaction-detail-value">
                                        <?= $delivery['carrier'] === 'その他' && !empty($delivery['carrier_other']) ? $escape($delivery['carrier_other']) : $escape($delivery['carrier']) ?>
                                    </span>
                                </div>
                                <div class="admin-transaction-detail-item">
                                    <span class="admin-transaction-detail-label">追跡番号</span>
                                    <span class="admin-transaction-detail-value"><?= !empty($delivery['tracking_number']) ? $escape($delivery['tracking_number']) : '－' ?></span>
                                </div>
                                <div class="admin-transaction-detail-item">
                                    <span class="admin-transaction-detail-label">配送状況</span>
                                    <span class="admin-transaction-detail-value"><?= $escape($deliveryStatusLabels[$delivery['delivery_status']] ?? $delivery['delivery_status']) ?></span>
                                </div>
                                <div class="admin-transaction-detail-item">
                                    <span class="admin-transaction-detail-label">発送日時</span>
                                    <span class="admin-transaction-detail-value"><?= $delivery['shipped_at'] !== null ? $escape($delivery['shipped_at']) : '－' ?></span>
                                </div>
                                <div class="admin-transaction-detail-item">
                                    <span class="admin-transaction-detail-label">受取日時</span>
                                    <span class="admin-transaction-detail-value"><?= $delivery['received_at'] !== null ? $escape($delivery['received_at']) : '－' ?></span>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <p>
        <a href="transaction-list.php">取引一覧に戻る</a>
    </p>

    <!-- キャンセル情報 -->
    <?php if (!empty($transaction['cancelled_at'])): ?>
        <div class="admin-transaction-detail-card admin-transaction-cancel-info">
            <div class="admin-transaction-detail-card-header">キャンセル情報</div>
            <div class="admin-transaction-detail-card-body">
                <div class="admin-transaction-detail-grid">
                    <div class="admin-transaction-detail-item">
                        <span class="admin-transaction-detail-label">キャンセル日時</span>
                        <span class="admin-transaction-detail-value"><?= $escape($transaction['cancelled_at']) ?></span>
                    </div>
                    <div class="admin-transaction-detail-item">
                        <span class="admin-transaction-detail-label">キャンセル実行者</span>
                        <span class="admin-transaction-detail-value"><?= $cancelled_by_name !== null ? $escape($cancelled_by_name) : '不明' ?></span>
                    </div>
                    <div class="admin-transaction-detail-item" style="grid-column: 1 / -1;">
                        <span class="admin-transaction-detail-label">キャンセル理由</span>
                        <span class="admin-transaction-detail-value"><?= !empty($transaction['cancel_reason']) ? nl2br($escape($transaction['cancel_reason'])) : 'なし' ?></span>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>

        </div>
    </div>
</main>

<?php require '../../meetory-footer.php'; ?>
