<?php

// 管理者認証を共通化
require_once __DIR__ . '/includes/admin-auth.php';

$pdo = getPDO();

// レビューIDを取得
$review_id = filter_input(
    INPUT_GET,
    'review_id',
    FILTER_VALIDATE_INT
);

if (
    $review_id === false ||
    $review_id === null ||
    $review_id <= 0
) {
    require '../../meetory-header.php';
    ?>
    <main class="main-container admin-container">
        <div class="admin-layout">
            <?php require __DIR__ . '/includes/admin-sidebar.php'; ?>
            <div class="admin-main-content">
                <h1 class="admin-page-title">レビュー詳細</h1>
                <nav class="admin-breadcrumb">
                    <a href="index.php">ホーム</a>
                    <span class="admin-breadcrumb-separator">›</span>
                    <a href="review-list.php">レビュー管理</a>
                    <span class="admin-breadcrumb-separator">›</span>
                    <span>レビュー詳細</span>
                </nav>
                <div class="admin-review-empty">レビューIDが正しくありません。</div>
                <p><a href="review-list.php" class="admin-review-detail-link">レビュー一覧へ戻る</a></p>
            </div>
        </div>
    </main>
    <?php
    require '../../meetory-footer.php';
    exit;
}

// レビュー詳細を取得
$stmt = $pdo->prepare("
    SELECT
        r.review_id,
        r.rating,
        r.comment,
        r.created_at,
        reviewer.user_id AS reviewer_id,
        reviewer.user_name AS reviewer_name,
        reviewee.user_id AS reviewee_id,
        reviewee.user_name AS reviewee_name,
        b.transaction_id,
        b.purchased_at,
        b.transaction_status
    FROM reviews AS r
    INNER JOIN users AS reviewer
        ON r.reviewer_id = reviewer.user_id
    INNER JOIN users AS reviewee
        ON r.reviewee_id = reviewee.user_id
    INNER JOIN buy AS b
        ON r.transaction_id = b.transaction_id
    WHERE r.review_id = :review_id
");

$stmt->execute([':review_id' => $review_id]);
$review = $stmt->fetch(PDO::FETCH_ASSOC);

// レビューが存在しない場合
if (!$review) {
    require '../../meetory-header.php';
    ?>
    <main class="main-container admin-container">
        <div class="admin-layout">
            <?php require __DIR__ . '/includes/admin-sidebar.php'; ?>
            <div class="admin-main-content">
                <h1 class="admin-page-title">レビュー詳細</h1>
                <nav class="admin-breadcrumb">
                    <a href="index.php">ホーム</a>
                    <span class="admin-breadcrumb-separator">›</span>
                    <a href="review-list.php">レビュー管理</a>
                    <span class="admin-breadcrumb-separator">›</span>
                    <span>レビュー詳細</span>
                </nav>
                <div class="admin-review-empty">指定されたレビューは存在しません。</div>
                <p><a href="review-list.php" class="admin-review-detail-link">レビュー一覧へ戻る</a></p>
            </div>
        </div>
    </main>
    <?php
    require '../../meetory-footer.php';
    exit;
}

// 評価表示用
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

$rating = (int) $review['rating'];
$ratingLabel = $rating_labels[$rating] ?? '評価なし';
$ratingFace = $rating_faces[$rating] ?? '';
$ratingColor = $rating_colors[$rating] ?? '#333333';
$comment = $review['comment'] !== null && $review['comment'] !== ''
    ? $review['comment']
    : 'コメントなし';
$createdAt = date('Y/m/d H:i', strtotime($review['created_at']));

// 取引に含まれる商品情報を取得
$items = [];
$stmtItems = $pdo->prepare("
    SELECT
        g.goods_id,
        g.goods_name,
        bi.purchase_price
    FROM buy_items AS bi
    INNER JOIN goods AS g
        ON bi.goods_id = g.goods_id
    WHERE bi.transaction_id = :transaction_id
    ORDER BY g.goods_id ASC
");
$stmtItems->execute([':transaction_id' => (int) $review['transaction_id']]);
$items = $stmtItems->fetchAll(PDO::FETCH_ASSOC);

$escape = static function ($value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
};

// CSRFトークンを作成（共通パターンに合わせる）
if (
    !isset($_SESSION['csrf_token']) ||
    !is_string($_SESSION['csrf_token']) ||
    $_SESSION['csrf_token'] === ''
) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrf_token = $_SESSION['csrf_token'];

require '../../meetory-header.php';
?>

<link rel="stylesheet" href="../assets/css/admin.css?v=<?= filemtime(__DIR__ . '/../assets/css/admin.css') ?>">
<style>
/* レビュー管理詳細：レイアウト */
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

/* 詳細カード */
.admin-review-detail-card {
    border: 1px solid #e2ebf5;
    border-radius: 16px;
    background-color: #ffffff;
    box-shadow: 0 4px 14px rgba(15, 41, 66, 0.04);
    box-sizing: border-box;
    margin: 0 0 24px;
    overflow: hidden;
}

.admin-review-detail-card h2 {
    margin: 0;
    padding: 16px 20px;
    font-size: 16px;
    font-weight: 800;
    color: #0f2942;
    border-bottom: 1px solid #e2ebf5;
}

.admin-review-detail-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 16px;
    padding: 20px 24px;
}

.admin-review-detail-item {
    display: flex;
    flex-direction: column;
    gap: 4px;
}

.admin-review-detail-label {
    font-size: 11px;
    font-weight: 700;
    color: #64748b;
    text-transform: uppercase;
    letter-spacing: 0.05em;
}

.admin-review-detail-value {
    font-size: 13px;
    color: #1e293b;
    word-break: break-word;
}

.admin-review-detail-value.mono {
    font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
}

/* 評価点表示 */
.admin-review-rating-badge {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    font-size: 13px;
    font-weight: 700;
    white-space: nowrap;
}

/* コメント全文 */
.admin-review-comment {
    padding: 20px 24px;
    border-top: 1px solid #f1f5f9;
    background-color: #f8fbff;
}

.admin-review-comment p {
    margin: 0;
    font-size: 14px;
    color: #334155;
    line-height: 1.6;
    white-space: pre-wrap;
    word-break: break-word;
}

/* 商品一覧テーブル */
.admin-review-items-table {
    width: 100%;
    border-collapse: collapse;
    background-color: #ffffff;
    border: 1px solid #e2ebf5;
    border-radius: 12px;
    overflow: hidden;
}

.admin-review-items-table th {
    background-color: #f8fbff;
    border-bottom: 1px solid #e2ebf5;
    padding: 12px 16px;
    font-size: 12px;
    font-weight: 700;
    color: #64748b;
    text-align: left;
}

.admin-review-items-table td {
    border-bottom: 1px solid #f1f5f9;
    padding: 12px 16px;
    font-size: 13px;
    color: #1e293b;
}

.admin-review-items-table tr:last-child td {
    border-bottom: none;
}

/* 戻るリンク */
.admin-review-back-link {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    height: 40px;
    padding: 0 20px;
    border: 1px solid #1976d2;
    border-radius: 8px;
    background-color: #ffffff;
    color: #1976d2;
    font-size: 13px;
    font-weight: 700;
    text-decoration: none;
    transition: background-color 0.15s;
}

.admin-review-back-link:hover {
    background-color: #eef6fd;
}

/* アクションボタン群 */
.admin-review-action-buttons {
    display: flex;
    align-items: center;
    gap: 12px;
    margin-top: 20px;
    flex-wrap: wrap;
}

/* レビュー削除ボタン */
.admin-review-delete-btn {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    height: 40px;
    padding: 0 20px;
    border: 1px solid #dc2626;
    border-radius: 8px;
    background-color: #ffffff;
    color: #dc2626;
    font-size: 13px;
    font-weight: 700;
    cursor: pointer;
    transition: background-color 0.15s, border-color 0.15s;
}

.admin-review-delete-btn:hover {
    background-color: #fef2f2;
    border-color: #b91c1c;
}

/* レビュー削除確認モーダル */
.admin-review-modal-overlay {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background-color: rgba(0, 0, 0, 0.5);
    backdrop-filter: blur(2px);
    display: flex;
    align-items: center;
    justify-content: center;
    z-index: 1000;
    padding: 16px;
    box-sizing: border-box;
}

.admin-review-modal-container {
    width: 100%;
    max-width: 480px;
    background-color: #ffffff;
    border-radius: 16px;
    box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
    padding: 24px;
    box-sizing: border-box;
    animation: adminReviewModalFadeIn 0.2s ease-out;
}

@keyframes adminReviewModalFadeIn {
    from {
        opacity: 0;
        transform: translateY(-8px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.admin-review-modal-title {
    margin: 0 0 12px;
    font-size: 18px;
    font-weight: 800;
    color: #0f2942;
}

.admin-review-modal-desc {
    margin: 0 0 24px;
    font-size: 14px;
    color: #475569;
    line-height: 1.5;
}

.admin-review-modal-actions {
    display: flex;
    gap: 10px;
    justify-content: flex-end;
}

.admin-review-modal-btn {
    height: 40px;
    padding: 0 20px;
    border: none;
    border-radius: 8px;
    font-size: 13px;
    font-weight: 700;
    cursor: pointer;
    transition: background-color 0.15s, opacity 0.15s;
}

.admin-review-modal-btn-cancel {
    background-color: #f1f5f9;
    color: #334155;
    border: 1px solid #cbd5e1;
}

.admin-review-modal-btn-cancel:hover {
    background-color: #e2e8f0;
}

.admin-review-modal-btn-delete {
    background-color: #dc2626;
    color: #ffffff;
}

.admin-review-modal-btn-delete:hover {
    background-color: #b91c1c;
}

/* 空状態 */
.admin-review-empty {
    margin: 0;
    padding: 40px 20px;
    border: 1px solid #e2ebf5;
    border-radius: 16px;
    background-color: #ffffff;
    box-shadow: 0 6px 22px rgba(15, 41, 66, 0.05);
    text-align: center;
    font-size: 14px;
    color: #64748b;
}

/* レスポンシブ */
@media (max-width: 768px) {
    .main-container.admin-container {
        padding: 14px 10px 100px;
    }

    .main-container.admin-container .admin-main-content {
        padding: 20px 16px;
    }

    .admin-review-detail-grid {
        grid-template-columns: 1fr;
    }
}
</style>

<main class="main-container admin-container">
    <div class="admin-layout">
        <?php require __DIR__ . '/includes/admin-sidebar.php'; ?>
        <div class="admin-main-content">

    <h1 class="admin-page-title">レビュー詳細</h1>

    <nav class="admin-breadcrumb">
        <a href="index.php">ホーム</a>
        <span class="admin-breadcrumb-separator">›</span>
        <a href="review-list.php">レビュー管理</a>
        <span class="admin-breadcrumb-separator">›</span>
        <span>レビュー詳細</span>
    </nav>

    <div class="admin-review-detail-card">
        <h2>レビュー情報</h2>
        <div class="admin-review-detail-grid">
            <div class="admin-review-detail-item">
                <span class="admin-review-detail-label">レビューID</span>
                <span class="admin-review-detail-value mono"><?= (int) $review['review_id'] ?></span>
            </div>
            <div class="admin-review-detail-item">
                <span class="admin-review-detail-label">投稿日時</span>
                <span class="admin-review-detail-value"><?= $escape($createdAt) ?></span>
            </div>
            <div class="admin-review-detail-item">
                <span class="admin-review-detail-label">評価点</span>
                <span class="admin-review-rating-badge" style="color: <?= $escape($ratingColor) ?>;">
                    <?= $escape($ratingFace) ?> <?= $escape($ratingLabel) ?>
                </span>
            </div>
            <div class="admin-review-detail-item">
                <span class="admin-review-detail-label">関連取引ID</span>
                <span class="admin-review-detail-value mono"><?= (int) $review['transaction_id'] ?></span>
            </div>
            <div class="admin-review-detail-item">
                <span class="admin-review-detail-label">取引日時</span>
                <span class="admin-review-detail-value"><?= $escape(date('Y/m/d H:i', strtotime($review['purchased_at']))) ?></span>
            </div>
            <div class="admin-review-detail-item">
                <span class="admin-review-detail-label">取引ステータス</span>
                <span class="admin-review-detail-value"><?= $escape($review['transaction_status']) ?></span>
            </div>
        </div>
    </div>

    <div class="admin-review-detail-card">
        <h2>投稿者情報</h2>
        <div class="admin-review-detail-grid">
            <div class="admin-review-detail-item">
                <span class="admin-review-detail-label">ユーザーID</span>
                <span class="admin-review-detail-value mono"><?= (int) $review['reviewer_id'] ?></span>
            </div>
            <div class="admin-review-detail-item">
                <span class="admin-review-detail-label">ユーザー名</span>
                <span class="admin-review-detail-value"><?= $escape($review['reviewer_name']) ?></span>
            </div>
        </div>
    </div>

    <div class="admin-review-detail-card">
        <h2>評価対象者情報</h2>
        <div class="admin-review-detail-grid">
            <div class="admin-review-detail-item">
                <span class="admin-review-detail-label">ユーザーID</span>
                <span class="admin-review-detail-value mono"><?= (int) $review['reviewee_id'] ?></span>
            </div>
            <div class="admin-review-detail-item">
                <span class="admin-review-detail-label">ユーザー名</span>
                <span class="admin-review-detail-value"><?= $escape($review['reviewee_name']) ?></span>
            </div>
        </div>
    </div>

    <div class="admin-review-detail-card">
        <h2>コメント</h2>
        <div class="admin-review-comment">
            <p><?= $escape($comment) ?></p>
        </div>
    </div>

    <?php if (!empty($items)): ?>
    <div class="admin-review-detail-card">
        <h2>取引に含まれる商品</h2>
        <table class="admin-review-items-table">
            <thead>
                <tr>
                    <th>商品ID</th>
                    <th>商品名</th>
                    <th>購入価格</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($items as $item): ?>
                    <tr>
                        <td><?= (int) $item['goods_id'] ?></td>
                        <td><?= $escape($item['goods_name']) ?></td>
                        <td><?= number_format((int) $item['purchase_price']) ?>円</td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>

    <div class="admin-review-action-buttons">
        <a href="review-list.php" class="admin-review-back-link">レビュー一覧へ戻る</a>

        <!-- レビュー削除フォーム -->
        <form id="reviewDeleteForm" action="review-delete-process.php" method="post">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="review_id" value="<?= (int) $review['review_id'] ?>">
            <button
                type="button"
                onclick="openReviewDeleteModal()"
                class="admin-review-delete-btn"
            >
                レビューを削除
            </button>
        </form>
    </div>

    <!-- レビュー削除確認モーダル -->
    <div id="reviewDeleteModal" class="admin-review-modal-overlay" role="dialog" aria-modal="true" aria-labelledby="reviewDeleteModalTitle" aria-describedby="reviewDeleteModalDesc" style="display: none;">
        <div class="admin-review-modal-container">
            <h2 id="reviewDeleteModalTitle" class="admin-review-modal-title">レビューを削除しますか？</h2>
            <p id="reviewDeleteModalDesc" class="admin-review-modal-desc">この操作は取り消せません。レビューと関連する通知が削除されます。</p>
            <div class="admin-review-modal-actions">
                <button type="button" class="admin-review-modal-btn admin-review-modal-btn-cancel" onclick="closeReviewDeleteModal()">キャンセル</button>
                <button type="button" class="admin-review-modal-btn admin-review-modal-btn-delete" onclick="confirmReviewDelete()">削除する</button>
            </div>
        </div>
    </div>

        </div>
    </div>
</main>

<?php require '../../meetory-footer.php'; ?>

<script>
(function () {
    'use strict';

    var modal = document.getElementById('reviewDeleteModal');
    var form = document.getElementById('reviewDeleteForm');
    var isSubmitting = false;

    function openReviewDeleteModal() {
        if (modal) {
            modal.style.display = 'flex';
            // Cancel ボタンにフォーカスを移動（アクセシビリティ）
            var cancelBtn = modal.querySelector('.admin-review-modal-btn-cancel');
            if (cancelBtn) {
                cancelBtn.focus();
            }
        }
    }

    function closeReviewDeleteModal() {
        if (modal) {
            modal.style.display = 'none';
        }
    }

    function confirmReviewDelete() {
        if (isSubmitting) {
            return;
        }
        isSubmitting = true;
        if (form) {
            form.submit();
        }
    }

    // グローバルスコープに公開（HTMLのonclick属性から呼び出すため）
    window.openReviewDeleteModal = openReviewDeleteModal;
    window.closeReviewDeleteModal = closeReviewDeleteModal;
    window.confirmReviewDelete = confirmReviewDelete;

    // オーバーレイ部分のクリックで閉じる
    if (modal) {
        modal.addEventListener('click', function (event) {
            if (event.target === modal) {
                closeReviewDeleteModal();
            }
        });
    }

    // Escキーで閉じる
    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && modal && modal.style.display === 'flex') {
            closeReviewDeleteModal();
        }
    });
})();
</script>
