<?php

// 管理者認証を共通化
require_once __DIR__ . '/includes/admin-auth.php';

require '../../meetory-header.php';
?>

<link rel="stylesheet" href="../assets/css/admin.css?v=<?= filemtime(__DIR__ . '/../assets/css/admin.css') ?>">
<script src="https://cdn.jsdelivr.net/npm/chart.js@3.9.1/dist/chart.js" defer></script>
<style>
/* 検索・閲覧分析：売上・収益管理準拠レイアウト */
html:has(.admin-container),
body:has(.admin-container) {
    background: linear-gradient(135deg, #e6f1fc 0%, #f4f8fc 52%, #ebf3fb 100%) !important;
    background-attachment: fixed !important;
}

.main-container:has(> .admin-container) {
    max-width: none;
}

.main-container.admin-container {
    background: transparent !important;
    box-shadow: none !important;
    border: none !important;
    max-width: none;
    height: auto !important;
    min-height: 0 !important;
    margin: 0 auto;
    padding: 24px 18px 64px !important;
    overflow: visible !important;
}

.main-container.admin-container .admin-layout {
    max-width: none;
    height: auto !important;
    max-height: none !important;
    margin: 0;
    gap: 22px;
    align-items: flex-start;
    background: transparent !important;
    overflow: visible !important;
}

.main-container.admin-container .admin-main-content {
    flex: 1;
    min-width: 0;
    height: auto !important;
    max-height: none !important;
    padding: 28px 32px;
    border: none;
    border-radius: 0;
    background-color: transparent !important;
    box-shadow: none;
    overflow: visible !important;
    box-sizing: border-box;
}

/* 見出し */
.main-container.admin-container .admin-page-title {
    display: flex;
    align-items: center;
    gap: 10px;
    margin: 0 0 18px;
    font-size: 22px;
    font-weight: 800;
    color: #0f2942;
    letter-spacing: -0.01em;
}

.main-container.admin-container .admin-page-title::before {
    content: "";
    display: inline-block;
    width: 5px;
    height: 22px;
    border-radius: 999px;
    background-color: #1976d2;
}

/* パンくずリスト */
.main-container.admin-container .admin-breadcrumb {
    display: inline-flex;
    width: fit-content;
    max-width: 100%;
    justify-self: start;
    box-sizing: border-box;
    align-items: center;
    gap: 8px;
    margin: 0 0 24px;
    padding: 6px 14px;
    border: 1px solid #e2ebf5;
    border-radius: 999px;
    background-color: #f8fbff;
    font-size: 12px;
    font-weight: 600;
    color: #64748b;
}

.main-container.admin-container .admin-breadcrumb a {
    color: #1976d2;
    text-decoration: none;
}

.main-container.admin-container .admin-breadcrumb a:hover {
    text-decoration: underline;
}

/* 統計カードグリッド */
.main-container.admin-container .admin-stats {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 14px;
    margin: 0 0 28px;
}

.main-container.admin-container .admin-stat-card {
    position: relative;
    padding: 18px 20px;
    border: 1px solid #e2ebf5;
    border-radius: 16px;
    background: linear-gradient(180deg, #ffffff 0%, #f8fbff 100%);
    box-shadow: 0 4px 14px rgba(15, 41, 66, 0.04);
}

.main-container.admin-container .admin-stat-title {
    margin: 0 0 10px;
    font-size: 12px;
    font-weight: 700;
    color: #64748b;
}

.main-container.admin-container .admin-stat-value {
    margin: 0;
    font-size: 28px;
    font-weight: 800;
    color: #0f2942;
    line-height: 1.15;
    letter-spacing: -0.02em;
    word-break: break-all;
}

/* ウィジェット */
.main-container.admin-container .admin-section-title {
    margin: 0 0 14px;
    font-size: 16px;
    font-weight: 800;
    color: #0f2942;
}

.main-container.admin-container .admin-widget {
    border: 1px solid #e2ebf5;
    border-radius: 16px;
    background-color: #ffffff;
    box-shadow: 0 4px 14px rgba(15, 41, 66, 0.04);
    box-sizing: border-box;
    margin: 0 0 24px;
    overflow: hidden;
}

.main-container.admin-container .admin-widget > * {
    margin: 0;
}

.main-container.admin-container .admin-widget-title {
    margin: 0;
    padding: 20px 24px;
    font-size: 16px;
    font-weight: 800;
    color: #0f2942;
    border-bottom: 1px solid #e2ebf5;
}

/* 二カラムレイアウト（1440px以上） */
@media (min-width: 1440px) {
    .main-container.admin-container .admin-dashboard-columns {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 24px;
        align-items: start;
    }

    .main-container.admin-container .admin-dashboard-column {
        display: grid;
        gap: 24px;
        align-content: start;
        min-width: 0;
    }

    .main-container.admin-container .admin-dashboard-column > * {
        margin: 0;
        min-width: 0;
    }
}

/* タブレット・スマホ対応 */
@media (max-width: 1100px) {
    .main-container.admin-container .admin-stats {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}

@media (max-width: 768px) {
    .main-container.admin-container {
        padding: 14px 10px 64px !important;
    }

    .main-container.admin-container .admin-main-content {
        padding: 20px 16px;
        border-radius: 16px;
    }

    .main-container.admin-container .admin-stats {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}

/* ランキングテーブル */
.main-container.admin-container .admin-product-ranking-table,
.main-container.admin-container .admin-user-ranking-table {
    width: 100%;
    table-layout: fixed;
    border-collapse: collapse;
    background-color: #ffffff;
    border: 1px solid #e2ebf5;
    border-radius: 12px;
    overflow: hidden;
    margin-top: 12px;
}

.main-container.admin-container .admin-product-ranking-table th,
.main-container.admin-container .admin-user-ranking-table th,
.main-container.admin-container .admin-product-ranking-table td,
.main-container.admin-container .admin-user-ranking-table td {
    border-bottom: 1px solid #f1f5f9;
    padding: 10px 12px;
    font-size: 12px;
    color: #1e293b;
    vertical-align: middle;
    overflow-wrap: anywhere;
    text-align: left;
}

.main-container.admin-container .admin-product-ranking-table th,
.main-container.admin-container .admin-user-ranking-table th {
    background-color: #f8fafc;
    font-size: 11px;
    font-weight: 700;
    color: #64748b;
    text-transform: uppercase;
    letter-spacing: 0.05em;
}

.main-container.admin-container .admin-product-ranking-table tr:last-child td,
.main-container.admin-container .admin-user-ranking-table tr:last-child td {
    border-bottom: none;
}

    .main-container.admin-container .admin-product-ranking-table tr:hover,
    .main-container.admin-container .admin-user-ranking-table tr:hover {
        background-color: #f8fafc;
    }
}

/* 月別閲覧履歴推移グラフ直下の数値サマリー */
.main-container.admin-container .monthly-view-summary-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
    gap: 14px;
    padding: 20px 24px;
    background-color: #f8fbff;
    border-top: 1px solid #e2ebf5;
    border-bottom: 1px solid #e2ebf5;
    margin: 0;
}

.main-container.admin-container .monthly-view-summary-card {
    padding: 16px 18px;
    border: 1px solid #e2ebf5;
    border-radius: 12px;
    background-color: #ffffff;
    box-sizing: border-box;
    display: flex;
    flex-direction: column;
    gap: 4px;
    box-shadow: 0 2px 8px rgba(15, 41, 66, 0.03);
}

.main-container.admin-container .monthly-view-summary-card-title {
    margin: 0;
    font-size: 11px;
    font-weight: 700;
    color: #64748b;
    text-transform: uppercase;
    letter-spacing: 0.05em;
}

.main-container.admin-container .monthly-view-summary-card-value {
    margin: 0;
    font-size: 20px;
    font-weight: 800;
    color: #0f2942;
    line-height: 1.2;
    word-break: break-all;
}

.main-container.admin-container .monthly-view-summary-card-value.placeholder {
    color: #cbd5e1;
    font-weight: 600;
}

.main-container.admin-container .monthly-view-summary-card-amount {
    margin: 0;
    font-size: 16px;
    font-weight: 700;
    color: #1a3a5c;
}

.main-container.admin-container .monthly-view-summary-card-amount.placeholder {
    color: #cbd5e1;
}

@media (max-width: 768px) {
    .main-container.admin-container .monthly-view-summary-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
        padding: 14px 16px;
        gap: 12px;
    }

    .main-container.admin-container .monthly-view-summary-card {
        padding: 14px 16px;
        gap: 3px;
    }

    .main-container.admin-container .monthly-view-summary-card-value {
        font-size: 18px;
    }

    .main-container.admin-container .monthly-view-summary-card-amount {
        font-size: 14px;
    }
}

/* 商品別閲覧ユーザー数ランキングの数値サマリー */
.main-container.admin-container .product-view-summary-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
    gap: 14px;
    padding: 20px 24px;
    background-color: #f8fbff;
    border-top: 1px solid #e2ebf5;
    border-bottom: 1px solid #e2ebf5;
    margin: 0;
}

.main-container.admin-container .product-view-summary-card {
    padding: 16px 18px;
    border: 1px solid #e2ebf5;
    border-radius: 12px;
    background-color: #ffffff;
    box-sizing: border-box;
    display: flex;
    flex-direction: column;
    gap: 4px;
    box-shadow: 0 2px 8px rgba(15, 41, 66, 0.03);
}

.main-container.admin-container .product-view-summary-card-title {
    margin: 0;
    font-size: 11px;
    font-weight: 700;
    color: #64748b;
    text-transform: uppercase;
    letter-spacing: 0.05em;
}

.main-container.admin-container .product-view-summary-card-value {
    margin: 0;
    font-size: 20px;
    font-weight: 800;
    color: #0f2942;
    line-height: 1.2;
    word-break: break-all;
}

.main-container.admin-container .product-view-summary-card-value.placeholder {
    color: #cbd5e1;
    font-weight: 600;
}

.main-container.admin-container .product-view-summary-card-amount {
    margin: 0;
    font-size: 16px;
    font-weight: 700;
    color: #1a3a5c;
}

.main-container.admin-container .product-view-summary-card-amount.placeholder {
    color: #cbd5e1;
}

/* 商品販売状態別閲覧履歴の数値サマリー */
.main-container.admin-container .sales-status-summary-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
    gap: 14px;
    padding: 20px 24px;
    background-color: #f8fbff;
    border-top: 1px solid #e2ebf5;
    border-bottom: 1px solid #e2ebf5;
    margin: 0;
}

.main-container.admin-container .sales-status-summary-card {
    padding: 16px 18px;
    border: 1px solid #e2ebf5;
    border-radius: 12px;
    background-color: #ffffff;
    box-sizing: border-box;
    display: flex;
    flex-direction: column;
    gap: 4px;
    box-shadow: 0 2px 8px rgba(15, 41, 66, 0.03);
}

.main-container.admin-container .sales-status-summary-card-title {
    margin: 0;
    font-size: 11px;
    font-weight: 700;
    color: #64748b;
    text-transform: uppercase;
    letter-spacing: 0.05em;
}

.main-container.admin-container .sales-status-summary-card-value {
    margin: 0;
    font-size: 20px;
    font-weight: 800;
    color: #0f2942;
    line-height: 1.2;
    word-break: break-all;
}

.main-container.admin-container .sales-status-summary-card-value.placeholder {
    color: #cbd5e1;
    font-weight: 600;
}

/* ユーザー別閲覧商品数ランキングの数値サマリー */
.main-container.admin-container .user-view-summary-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
    gap: 14px;
    padding: 20px 24px;
    background-color: #f8fbff;
    border-top: 1px solid #e2ebf5;
    border-bottom: 1px solid #e2ebf5;
    margin: 0;
}

.main-container.admin-container .user-view-summary-card {
    padding: 16px 18px;
    border: 1px solid #e2ebf5;
    border-radius: 12px;
    background-color: #ffffff;
    box-sizing: border-box;
    display: flex;
    flex-direction: column;
    gap: 4px;
    box-shadow: 0 2px 8px rgba(15, 41, 66, 0.03);
}

.main-container.admin-container .user-view-summary-card-title {
    margin: 0;
    font-size: 11px;
    font-weight: 700;
    color: #64748b;
    text-transform: uppercase;
    letter-spacing: 0.05em;
}

.main-container.admin-container .user-view-summary-card-value {
    margin: 0;
    font-size: 20px;
    font-weight: 800;
    color: #0f2942;
    line-height: 1.2;
    word-break: break-all;
}

.main-container.admin-container .user-view-summary-card-value.placeholder {
    color: #cbd5e1;
    font-weight: 600;
}

.main-container.admin-container .user-view-summary-card-amount {
    margin: 0;
    font-size: 16px;
    font-weight: 700;
    color: #1a3a5c;
}

.main-container.admin-container .user-view-summary-card-amount.placeholder {
    color: #cbd5e1;
}

@media (max-width: 768px) {
    .main-container.admin-container .product-view-summary-grid,
    .main-container.admin-container .sales-status-summary-grid,
    .main-container.admin-container .user-view-summary-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
        padding: 14px 16px;
        gap: 12px;
    }

    .main-container.admin-container .product-view-summary-card,
    .main-container.admin-container .sales-status-summary-card,
    .main-container.admin-container .user-view-summary-card {
        padding: 14px 16px;
        gap: 3px;
    }

    .main-container.admin-container .product-view-summary-card-value,
    .main-container.admin-container .sales-status-summary-card-value,
    .main-container.admin-container .user-view-summary-card-value {
        font-size: 18px;
    }

    .main-container.admin-container .product-view-summary-card-amount,
    .main-container.admin-container .sales-status-summary-card-amount,
    .main-container.admin-container .user-view-summary-card-amount {
        font-size: 14px;
    }
}
</style>

<main class="main-container admin-container">
    <div class="admin-layout">
        <?php require __DIR__ . '/includes/admin-sidebar.php'; ?>
        <div class="admin-main-content">

    <h1 class="admin-page-title">検索・閲覧分析</h1>

    <nav class="admin-breadcrumb">
        <a href="index.php">ホーム</a>
        <span class="admin-breadcrumb-separator">›</span>
        <span>検索・閲覧分析</span>
    </nav>

    <!-- 統計カード -->
    <section class="admin-stats">
        <div class="admin-stat-card">
            <h2 class="admin-stat-title">閲覧履歴レコード数</h2>
            <p class="admin-stat-value" id="statTotalViewCount"><?= htmlspecialchars((string) $totalViewCount ?? '0', ENT_QUOTES, 'UTF-8') ?></p>
        </div>
        <div class="admin-stat-card">
            <h2 class="admin-stat-title">閲覧ユーザー数（ユニーク）</h2>
            <p class="admin-stat-value" id="statUniqueUserCount"><?= htmlspecialchars((string) $uniqueUserCount ?? '0', ENT_QUOTES, 'UTF-8') ?></p>
        </div>
    </section>

    <!-- 二カラムレイアウト -->
    <div class="admin-dashboard-columns">
        <div class="admin-dashboard-column">
            <!-- 月別閲覧履歴推移 -->
            <section class="admin-widget">
                <h2 class="admin-widget-title">月別閲覧履歴推移</h2>
                <div class="admin-chart-container" style="position: relative; height: 300px;">
                    <canvas id="monthlyViewChart"></canvas>
                </div>

                <!-- 数値サマリー -->
                <div class="monthly-view-summary-grid">
                    <div class="monthly-view-summary-card">
                        <h3 class="monthly-view-summary-card-title">合計閲覧数</h3>
                        <p id="monthly-view-summary-total" class="monthly-view-summary-card-value placeholder">―回</p>
                    </div>
                    <div class="monthly-view-summary-card">
                        <h3 class="monthly-view-summary-card-title">月平均閲覧数</h3>
                        <p id="monthly-view-summary-average" class="monthly-view-summary-card-value placeholder">―回</p>
                    </div>
                    <div class="monthly-view-summary-card">
                        <h3 class="monthly-view-summary-card-title">最高閲覧月</h3>
                        <p id="monthly-view-summary-max-month" class="monthly-view-summary-card-value placeholder">―</p>
                        <p id="monthly-view-summary-max-count" class="monthly-view-summary-card-amount placeholder">0回</p>
                    </div>
                    <div class="monthly-view-summary-card">
                        <h3 class="monthly-view-summary-card-title">最低閲覧月</h3>
                        <p id="monthly-view-summary-min-month" class="monthly-view-summary-card-value placeholder">―</p>
                        <p id="monthly-view-summary-min-count" class="monthly-view-summary-card-amount placeholder">0回</p>
                    </div>
                    <div class="monthly-view-summary-card">
                        <h3 class="monthly-view-summary-card-title">対象月数</h3>
                        <p id="monthly-view-summary-months" class="monthly-view-summary-card-value placeholder">―か月</p>
                    </div>
                </div>
            </section>

            <!-- 商品別閲覧ユーザー数ランキング -->
            <section class="admin-widget">
                <h2 class="admin-widget-title">商品別閲覧ユーザー数ランキング TOP10</h2>
                <div class="admin-chart-container" style="position: relative; height: 400px;">
                    <canvas id="productViewRankingChart"></canvas>
                </div>

                <!-- 数値サマリー -->
                <div class="product-view-summary-grid">
                    <div class="product-view-summary-card">
                        <h3 class="product-view-summary-card-title">合計閲覧ユーザー数（TOP10）</h3>
                        <p id="product-view-summary-total" class="product-view-summary-card-value placeholder">―人</p>
                    </div>
                    <div class="product-view-summary-card">
                        <h3 class="product-view-summary-card-title">最高閲覧商品</h3>
                        <p id="product-view-summary-top-item" class="product-view-summary-card-value placeholder">―</p>
                        <p id="product-view-summary-top-count" class="product-view-summary-card-amount placeholder">0人</p>
                    </div>
                    <div class="product-view-summary-card">
                        <h3 class="product-view-summary-card-title">最低閲覧商品</h3>
                        <p id="product-view-summary-bottom-item" class="product-view-summary-card-value placeholder">―</p>
                        <p id="product-view-summary-bottom-count" class="product-view-summary-card-amount placeholder">0人</p>
                    </div>
                    <div class="product-view-summary-card">
                        <h3 class="product-view-summary-card-title">対象件数</h3>
                        <p id="product-view-summary-count" class="product-view-summary-card-value placeholder">―件</p>
                    </div>
                </div>
                <table class="admin-product-ranking-table">
                    <thead>
                        <tr>
                            <th>順位</th>
                            <th>商品名</th>
                            <th>閲覧ユーザー数</th>
                        </tr>
                    </thead>
                    <tbody id="productViewRankingTableBody">
                    </tbody>
                </table>
            </section>
        </div>
        <div class="admin-dashboard-column">
            <!-- 商品販売状態別閲覧履歴 -->
            <section class="admin-widget">
                <h2 class="admin-widget-title">商品販売状態別閲覧履歴</h2>
                <div class="admin-chart-container" style="position: relative; height: 300px;">
                    <canvas id="salesStatusViewChart"></canvas>
                </div>

                <!-- 数値サマリー -->
                <div class="sales-status-summary-grid">
                    <div class="sales-status-summary-card">
                        <h3 class="sales-status-summary-card-title">合計閲覧履歴数</h3>
                        <p id="sales-status-summary-total" class="sales-status-summary-card-value placeholder">―回</p>
                    </div>
                    <div class="sales-status-summary-card">
                        <h3 class="sales-status-summary-card-title">販売中閲覧数</h3>
                        <p id="sales-status-summary-active" class="sales-status-summary-card-value placeholder">―回</p>
                    </div>
                    <div class="sales-status-summary-card">
                        <h3 class="sales-status-summary-card-title">売却済み閲覧数</h3>
                        <p id="sales-status-summary-sold" class="sales-status-summary-card-value placeholder">―回</p>
                    </div>
                    <div class="sales-status-summary-card">
                        <h3 class="sales-status-summary-card-title">出品停止閲覧数</h3>
                        <p id="sales-status-summary-inactive" class="sales-status-summary-card-value placeholder">―回</p>
                    </div>
                    <div class="sales-status-summary-card">
                        <h3 class="sales-status-summary-card-title">対象項目数</h3>
                        <p id="sales-status-summary-items" class="sales-status-summary-card-value placeholder">―項目</p>
                    </div>
                </div>
            </section>

            <!-- ユーザー別閲覧商品数ランキング -->
            <section class="admin-widget">
                <h2 class="admin-widget-title">ユーザー別閲覧商品数ランキング TOP10</h2>
                <div class="admin-chart-container" style="position: relative; height: 400px;">
                    <canvas id="userViewRankingChart"></canvas>
                </div>

                <!-- 数値サマリー -->
                <div class="user-view-summary-grid">
                    <div class="user-view-summary-card">
                        <h3 class="user-view-summary-card-title">合計閲覧商品数（TOP10）</h3>
                        <p id="user-view-summary-total" class="user-view-summary-card-value placeholder">―点</p>
                    </div>
                    <div class="user-view-summary-card">
                        <h3 class="user-view-summary-card-title">最高閲覧ユーザー</h3>
                        <p id="user-view-summary-top-item" class="user-view-summary-card-value placeholder">―</p>
                        <p id="user-view-summary-top-count" class="user-view-summary-card-amount placeholder">0点</p>
                    </div>
                    <div class="user-view-summary-card">
                        <h3 class="user-view-summary-card-title">最低閲覧ユーザー</h3>
                        <p id="user-view-summary-bottom-item" class="user-view-summary-card-value placeholder">―</p>
                        <p id="user-view-summary-bottom-count" class="user-view-summary-card-amount placeholder">0点</p>
                    </div>
                    <div class="user-view-summary-card">
                        <h3 class="user-view-summary-card-title">対象件数</h3>
                        <p id="user-view-summary-count" class="user-view-summary-card-value placeholder">―件</p>
                    </div>
                </div>
                <table class="admin-user-ranking-table">
                    <thead>
                        <tr>
                            <th>順位</th>
                            <th>ユーザー名</th>
                            <th>閲覧商品数</th>
                        </tr>
                    </thead>
                    <tbody id="userViewRankingTableBody">
                    </tbody>
                </table>
            </section>
        </div>
    </div>

        </div>
    </div>
</main>

<?php require '../../meetory-footer.php'; ?>

<script>
(function () {
    'use strict';

    // ネイビー系配色
    const NAVY = '#1a3a5c';
    const NAVY_LIGHT = 'rgba(26, 58, 92, 0.1)';
    const GREEN = '#0f766e';
    const GREEN_LIGHT = 'rgba(15, 118, 110, 0.1)';
    const ROSE = '#e11d48';
    const ROSE_LIGHT = 'rgba(225, 29, 72, 0.1)';
    const AMBER = '#d97706';
    const AMBER_LIGHT = 'rgba(217, 119, 6, 0.1)';

    // Chart.js インスタンス保存用
    let monthlyViewChart = null;
    let salesStatusViewChart = null;
    let productViewRankingChart = null;
    let userViewRankingChart = null;

    // API URL
    const API_URL = './api/browsing-analysis-data.php';

    // 自動更新制御
    let isFetching = false;
    let refreshTimer = null;
    const REFRESH_INTERVAL = 10000; // 10秒

    // 折れ線グラフ：月別閲覧履歴推移
    function drawMonthlyViewChart(labels, data) {
        const ctx = document.getElementById('monthlyViewChart');
        if (!ctx) {
            return;
        }

        if (monthlyViewChart) {
            monthlyViewChart.destroy();
        }

        monthlyViewChart = new Chart(ctx, {
            type: 'line',
            data: {
                labels: labels,
                datasets: [{
                    label: '閲覧履歴レコード数',
                    data: data,
                    borderColor: NAVY,
                    backgroundColor: NAVY_LIGHT,
                    borderWidth: 2,
                    pointBackgroundColor: NAVY,
                    pointBorderColor: '#ffffff',
                    pointBorderWidth: 2,
                    pointRadius: 4,
                    fill: true,
                    tension: 0.3
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    },
                    tooltip: {
                        mode: 'index',
                        intersect: false,
                        callbacks: {
                            label: function (context) {
                                return context.parsed.y + '件';
                            }
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            maxTicksLimit: 10
                        },
                        title: {
                            display: false
                        }
                    },
                    x: {
                        title: {
                            display: false
                        }
                    }
                }
            }
        });
    }

    // ドーナツグラフ：商品販売状態別閲覧履歴
    function drawSalesStatusViewChart(labels, data) {
        const ctx = document.getElementById('salesStatusViewChart');
        if (!ctx) {
            return;
        }

        if (salesStatusViewChart) {
            salesStatusViewChart.destroy();
        }

        salesStatusViewChart = new Chart(ctx, {
            type: 'doughnut',
            data: {
                labels: labels,
                datasets: [{
                    label: '閲覧履歴レコード数',
                    data: data,
                    backgroundColor: [GREEN, ROSE, AMBER],
                    borderColor: '#ffffff',
                    borderWidth: 2
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'right',
                        labels: { font: { size: 12 } }
                    },
                    tooltip: {
                        callbacks: {
                            label: function (context) {
                                return context.label + ': ' + context.parsed + '件';
                            }
                        }
                    }
                }
            }
        });
    }

    // 横棒グラフ：商品別閲覧ユーザー数ランキング
    function drawProductViewRankingChart(labels, data) {
        const ctx = document.getElementById('productViewRankingChart');
        if (!ctx) {
            return;
        }

        if (productViewRankingChart) {
            productViewRankingChart.destroy();
        }

        productViewRankingChart = new Chart(ctx, {
            type: 'bar',
            data: {
                labels: labels,
                datasets: [{
                    label: '閲覧ユーザー数',
                    data: data,
                    backgroundColor: NAVY,
                    borderRadius: 4,
                    barPercentage: 0.7,
                    categoryPercentage: 0.8
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                indexAxis: 'y',
                plugins: {
                    legend: {
                        display: false
                    },
                    tooltip: {
                        callbacks: {
                            label: function (context) {
                                return context.parsed.x + '人';
                            }
                        }
                    }
                },
                scales: {
                    x: {
                        beginAtZero: true,
                        ticks: {
                            maxTicksLimit: 10
                        },
                        title: {
                            display: false
                        }
                    },
                    y: {
                        title: {
                            display: false
                        }
                    }
                }
            }
        });
    }

    // 横棒グラフ：ユーザー別閲覧商品数ランキング
    function drawUserViewRankingChart(labels, data) {
        const ctx = document.getElementById('userViewRankingChart');
        if (!ctx) {
            return;
        }

        if (userViewRankingChart) {
            userViewRankingChart.destroy();
        }

        userViewRankingChart = new Chart(ctx, {
            type: 'bar',
            data: {
                labels: labels,
                datasets: [{
                    label: '閲覧商品数',
                    data: data,
                    backgroundColor: AMBER,
                    borderRadius: 4,
                    barPercentage: 0.7,
                    categoryPercentage: 0.8
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                indexAxis: 'y',
                plugins: {
                    legend: {
                        display: false
                    },
                    tooltip: {
                        callbacks: {
                            label: function (context) {
                                return context.parsed.x + '点';
                            }
                        }
                    }
                },
                scales: {
                    x: {
                        beginAtZero: true,
                        ticks: {
                            maxTicksLimit: 10
                        },
                        title: {
                            display: false
                        }
                    },
                    y: {
                        title: {
                            display: false
                        }
                    }
                }
            }
        });
    }

    // HTMLエスケープ
    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }

    // 月別閲覧履歴推移の数値サマリー更新
    function updateMonthlyViewSummary(data) {
        const monthlyData = data || [];

        const totalEl = document.getElementById('monthly-view-summary-total');
        const averageEl = document.getElementById('monthly-view-summary-average');
        const maxMonthEl = document.getElementById('monthly-view-summary-max-month');
        const maxCountEl = document.getElementById('monthly-view-summary-max-count');
        const minMonthEl = document.getElementById('monthly-view-summary-min-month');
        const minCountEl = document.getElementById('monthly-view-summary-min-count');
        const monthsEl = document.getElementById('monthly-view-summary-months');

        if (!totalEl || !averageEl || !monthsEl) {
            return;
        }

        // データがない場合はゼロ・プレースホルダーで表示
        if (!monthlyData || monthlyData.length === 0) {
            totalEl.textContent = '0回';
            totalEl.className = 'monthly-view-summary-card-value';
            averageEl.textContent = '0回';
            averageEl.className = 'monthly-view-summary-card-value';
            maxMonthEl.textContent = '―';
            maxMonthEl.className = 'monthly-view-summary-card-value placeholder';
            maxCountEl.textContent = '0回';
            maxCountEl.className = 'monthly-view-summary-card-amount placeholder';
            minMonthEl.textContent = '―';
            minMonthEl.className = 'monthly-view-summary-card-value placeholder';
            minCountEl.textContent = '0回';
            minCountEl.className = 'monthly-view-summary-card-amount placeholder';
            monthsEl.textContent = '0か月';
            monthsEl.className = 'monthly-view-summary-card-value';
            return;
        }

        const counts = monthlyData.map(function (m) { return m.count; });
        const total = counts.reduce(function (sum, c) { return sum + c; }, 0);
        const average = monthlyData.length > 0 ? Math.round(total / monthlyData.length) : 0;

        const maxCount = Math.max.apply(null, counts);
        const minCount = Math.min.apply(null, counts);
        const maxIdx = counts.indexOf(maxCount);
        const minIdx = counts.indexOf(minCount);

        totalEl.textContent = total + '回';
        totalEl.className = 'monthly-view-summary-card-value';
        averageEl.textContent = average + '回';
        averageEl.className = 'monthly-view-summary-card-value';

        if (maxIdx >= 0) {
            maxMonthEl.textContent = monthlyData[maxIdx].month;
            maxMonthEl.className = 'monthly-view-summary-card-value';
            maxCountEl.textContent = maxCount + '回';
            maxCountEl.className = 'monthly-view-summary-card-amount';
        }

        if (minIdx >= 0) {
            minMonthEl.textContent = monthlyData[minIdx].month;
            minMonthEl.className = 'monthly-view-summary-card-value';
            minCountEl.textContent = minCount + '回';
            minCountEl.className = 'monthly-view-summary-card-amount';
        }

        monthsEl.textContent = monthlyData.length + 'か月';
        monthsEl.className = 'monthly-view-summary-card-value';
    }

    // 商品別閲覧ユーザー数ランキングの数値サマリー更新
    function updateProductViewSummary(data) {
        const rankingData = data || [];

        const totalEl = document.getElementById('product-view-summary-total');
        const topItemEl = document.getElementById('product-view-summary-top-item');
        const topCountEl = document.getElementById('product-view-summary-top-count');
        const bottomItemEl = document.getElementById('product-view-summary-bottom-item');
        const bottomCountEl = document.getElementById('product-view-summary-bottom-count');
        const countEl = document.getElementById('product-view-summary-count');

        if (!totalEl || !countEl) {
            return;
        }

        // データがない場合はゼロ・プレースホルダーで表示
        if (!rankingData || rankingData.length === 0) {
            totalEl.textContent = '0人';
            totalEl.className = 'product-view-summary-card-value';
            topItemEl.textContent = '―';
            topItemEl.className = 'product-view-summary-card-value placeholder';
            topCountEl.textContent = '0人';
            topCountEl.className = 'product-view-summary-card-amount placeholder';
            bottomItemEl.textContent = '―';
            bottomItemEl.className = 'product-view-summary-card-value placeholder';
            bottomCountEl.textContent = '0人';
            bottomCountEl.className = 'product-view-summary-card-amount placeholder';
            countEl.textContent = '0件';
            countEl.className = 'product-view-summary-card-value';
            return;
        }

        const counts = rankingData.map(function (m) { return m.view_user_count; });
        const total = counts.reduce(function (sum, c) { return sum + c; }, 0);

        const maxCount = Math.max.apply(null, counts);
        const minCount = Math.min.apply(null, counts);
        const maxIdx = counts.indexOf(maxCount);
        const minIdx = counts.indexOf(minCount);

        totalEl.textContent = total + '人';
        totalEl.className = 'product-view-summary-card-value';

        if (maxIdx >= 0) {
            topItemEl.textContent = rankingData[maxIdx].goods_name;
            topItemEl.className = 'product-view-summary-card-value';
            topCountEl.textContent = maxCount + '人';
            topCountEl.className = 'product-view-summary-card-amount';
        }

        if (minIdx >= 0) {
            bottomItemEl.textContent = rankingData[minIdx].goods_name;
            bottomItemEl.className = 'product-view-summary-card-value';
            bottomCountEl.textContent = minCount + '人';
            bottomCountEl.className = 'product-view-summary-card-amount';
        }

        countEl.textContent = rankingData.length + '件';
        countEl.className = 'product-view-summary-card-value';
    }

    // 商品販売状態別閲覧履歴の数値サマリー更新
    function updateSalesStatusSummary(data) {
        const statusData = data || [];

        const totalEl = document.getElementById('sales-status-summary-total');
        const activeEl = document.getElementById('sales-status-summary-active');
        const soldEl = document.getElementById('sales-status-summary-sold');
        const inactiveEl = document.getElementById('sales-status-summary-inactive');
        const itemsEl = document.getElementById('sales-status-summary-items');

        if (!totalEl || !itemsEl) {
            return;
        }

        // データがない場合はゼロ・プレースホルダーで表示
        if (!statusData || statusData.length === 0) {
            totalEl.textContent = '0回';
            totalEl.className = 'sales-status-summary-card-value';
            activeEl.textContent = '0回';
            activeEl.className = 'sales-status-summary-card-value placeholder';
            soldEl.textContent = '0回';
            soldEl.className = 'sales-status-summary-card-value placeholder';
            inactiveEl.textContent = '0回';
            inactiveEl.className = 'sales-status-summary-card-value placeholder';
            itemsEl.textContent = '0項目';
            itemsEl.className = 'sales-status-summary-card-value';
            return;
        }

        const counts = statusData.map(function (m) { return m.count; });
        const total = counts.reduce(function (sum, c) { return sum + c; }, 0);

        totalEl.textContent = total + '回';
        totalEl.className = 'sales-status-summary-card-value';

        statusData.forEach(function (item) {
            if (item.label === '販売中') {
                activeEl.textContent = item.count + '回';
                activeEl.className = 'sales-status-summary-card-value';
            }
            if (item.label === '売却済み') {
                soldEl.textContent = item.count + '回';
                soldEl.className = 'sales-status-summary-card-value';
            }
            if (item.label === '出品停止') {
                inactiveEl.textContent = item.count + '回';
                inactiveEl.className = 'sales-status-summary-card-value';
            }
        });

        itemsEl.textContent = statusData.length + '項目';
        itemsEl.className = 'sales-status-summary-card-value';
    }

    // ユーザー別閲覧商品数ランキングの数値サマリー更新
    function updateUserViewSummary(data) {
        const rankingData = data || [];

        const totalEl = document.getElementById('user-view-summary-total');
        const topItemEl = document.getElementById('user-view-summary-top-item');
        const topCountEl = document.getElementById('user-view-summary-top-count');
        const bottomItemEl = document.getElementById('user-view-summary-bottom-item');
        const bottomCountEl = document.getElementById('user-view-summary-bottom-count');
        const countEl = document.getElementById('user-view-summary-count');

        if (!totalEl || !countEl) {
            return;
        }

        // データがない場合はゼロ・プレースホルダーで表示
        if (!rankingData || rankingData.length === 0) {
            totalEl.textContent = '0点';
            totalEl.className = 'user-view-summary-card-value';
            topItemEl.textContent = '―';
            topItemEl.className = 'user-view-summary-card-value placeholder';
            topCountEl.textContent = '0点';
            topCountEl.className = 'user-view-summary-card-amount placeholder';
            bottomItemEl.textContent = '―';
            bottomItemEl.className = 'user-view-summary-card-value placeholder';
            bottomCountEl.textContent = '0点';
            bottomCountEl.className = 'user-view-summary-card-amount placeholder';
            countEl.textContent = '0件';
            countEl.className = 'user-view-summary-card-value';
            return;
        }

        const counts = rankingData.map(function (m) { return m.view_goods_count; });
        const total = counts.reduce(function (sum, c) { return sum + c; }, 0);

        const maxCount = Math.max.apply(null, counts);
        const minCount = Math.min.apply(null, counts);
        const maxIdx = counts.indexOf(maxCount);
        const minIdx = counts.indexOf(minCount);

        totalEl.textContent = total + '点';
        totalEl.className = 'user-view-summary-card-value';

        if (maxIdx >= 0) {
            topItemEl.textContent = rankingData[maxIdx].user_name;
            topItemEl.className = 'user-view-summary-card-value';
            topCountEl.textContent = maxCount + '点';
            topCountEl.className = 'user-view-summary-card-amount';
        }

        if (minIdx >= 0) {
            bottomItemEl.textContent = rankingData[minIdx].user_name;
            bottomItemEl.className = 'user-view-summary-card-value';
            bottomCountEl.textContent = minCount + '点';
            bottomCountEl.className = 'user-view-summary-card-amount';
        }

        countEl.textContent = rankingData.length + '件';
        countEl.className = 'user-view-summary-card-value';
    }

    // APIからデータを取得
    async function fetchAnalysisData() {
        if (isFetching) {
            return;
        }

        isFetching = true;

        try {
            const response = await fetch(API_URL, {
                method: 'GET',
                headers: {
                    'Accept': 'application/json'
                }
            });

            if (!response.ok) {
                throw new Error(`HTTP ${response.status}`);
            }

            const data = await response.json();

            if (!data.success) {
                throw new Error(data.error || 'データの取得に失敗しました。');
            }

            // 統計カード更新
            const totalViewEl = document.getElementById('statTotalViewCount');
            const uniqueUserEl = document.getElementById('statUniqueUserCount');
            if (totalViewEl && data.totalViewCount !== undefined) {
                totalViewEl.textContent = data.totalViewCount.toLocaleString();
            }
            if (uniqueUserEl && data.uniqueUserCount !== undefined) {
                uniqueUserEl.textContent = data.uniqueUserCount.toLocaleString();
            }

            // 月ラベル
            const labels = data.monthLabels || [];

            // 月別閲覧履歴推移グラフ更新
            if (Array.isArray(data.monthlyViewData)) {
                const monthlyLabels = data.monthlyViewData.map((item) => item.month);
                const monthlyValues = data.monthlyViewData.map((item) => item.count);
                if (monthlyViewChart) {
                    monthlyViewChart.data.labels = monthlyLabels;
                    monthlyViewChart.data.datasets[0].data = monthlyValues;
                    monthlyViewChart.update();
                } else {
                    drawMonthlyViewChart(monthlyLabels, monthlyValues);
                }

                // 月別閲覧履歴推移の数値サマリー更新
                updateMonthlyViewSummary(data.monthlyViewData);
            }

            // 商品販売状態別閲覧履歴グラフ更新
            if (Array.isArray(data.salesStatusViewData)) {
                const statusLabels = data.salesStatusViewData.map((item) => item.label);
                const statusValues = data.salesStatusViewData.map((item) => item.count);
                if (salesStatusViewChart) {
                    salesStatusViewChart.data.labels = statusLabels;
                    salesStatusViewChart.data.datasets[0].data = statusValues;
                    salesStatusViewChart.update();
                } else {
                    drawSalesStatusViewChart(statusLabels, statusValues);
                }

                // 商品販売状態別閲覧履歴の数値サマリー更新
                updateSalesStatusSummary(data.salesStatusViewData);
            }

            // 商品別閲覧ユーザー数ランキング更新
            if (Array.isArray(data.productViewRankingData)) {
                const rankingLabels = data.productViewRankingData.map((item) => item.goods_name);
                const rankingValues = data.productViewRankingData.map((item) => item.view_user_count);
                if (productViewRankingChart) {
                    productViewRankingChart.data.labels = rankingLabels;
                    productViewRankingChart.data.datasets[0].data = rankingValues;
                    productViewRankingChart.update();
                } else {
                    drawProductViewRankingChart(rankingLabels, rankingValues);
                }

                // ランキング一覧テーブル更新
                const tbody = document.getElementById('productViewRankingTableBody');
                if (tbody) {
                    tbody.innerHTML = '';
                    data.productViewRankingData.forEach((item, index) => {
                        const tr = document.createElement('tr');
                        tr.innerHTML =
                            '<td>' + (index + 1) + '</td>' +
                            '<td>' + escapeHtml(item.goods_name) + '</td>' +
                            '<td>' + item.view_user_count.toLocaleString() + '人</td>';
                        tbody.appendChild(tr);
                    });
                }

                // 商品別閲覧ユーザー数ランキングの数値サマリー更新
                updateProductViewSummary(data.productViewRankingData);
            }

            // ユーザー別閲覧商品数ランキング更新
            if (Array.isArray(data.userViewRankingData)) {
                const rankingLabels = data.userViewRankingData.map((item) => item.user_name);
                const rankingValues = data.userViewRankingData.map((item) => item.view_goods_count);
                if (userViewRankingChart) {
                    userViewRankingChart.data.labels = rankingLabels;
                    userViewRankingChart.data.datasets[0].data = rankingValues;
                    userViewRankingChart.update();
                } else {
                    drawUserViewRankingChart(rankingLabels, rankingValues);
                }

                // ランキング一覧テーブル更新
                const tbody = document.getElementById('userViewRankingTableBody');
                if (tbody) {
                    tbody.innerHTML = '';
                    data.userViewRankingData.forEach((item, index) => {
                        const tr = document.createElement('tr');
                        tr.innerHTML =
                            '<td>' + (index + 1) + '</td>' +
                            '<td>' + escapeHtml(item.user_name) + '</td>' +
                            '<td>' + item.view_goods_count.toLocaleString() + '点</td>';
                        tbody.appendChild(tr);
                    });
                }

                // ユーザー別閲覧商品数ランキングの数値サマリー更新
                updateUserViewSummary(data.userViewRankingData);
            }

        } catch (error) {
            console.error('閲覧分析データ取得エラー:', error);
        } finally {
            isFetching = false;
        }
    }

    // 自動更新開始
    function startAnalysisAutoRefresh() {
        if (refreshTimer) {
            clearInterval(refreshTimer);
        }
        refreshTimer = setInterval(() => {
            if (document.visibilityState === 'visible') {
                fetchAnalysisData();
            }
        }, REFRESH_INTERVAL);
    }

    // 自動更新停止
    function stopAnalysisAutoRefresh() {
        if (refreshTimer) {
            clearInterval(refreshTimer);
            refreshTimer = null;
        }
    }

    // 初期化
    function initAnalysis() {
        fetchAnalysisData();
        startAnalysisAutoRefresh();

        document.addEventListener('visibilitychange', () => {
            if (document.visibilityState === 'visible') {
                startAnalysisAutoRefresh();
                fetchAnalysisData();
            } else {
                stopAnalysisAutoRefresh();
            }
        });

        window.addEventListener('beforeunload', () => {
            stopAnalysisAutoRefresh();
        });
    }

    // DOM読み込み完了後に初期化
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initAnalysis);
    } else {
        initAnalysis();
    }
})();
</script>
