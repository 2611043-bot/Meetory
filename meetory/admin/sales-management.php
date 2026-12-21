<?php

// 管理者認証を共通化
require_once __DIR__ . '/includes/admin-auth.php';

require '../../meetory-header.php';
?>

<link rel="stylesheet" href="../assets/css/admin.css?v=<?= filemtime(__DIR__ . '/../assets/css/admin.css') ?>">
<script src="https://cdn.jsdelivr.net/npm/chart.js@3.9.1/dist/chart.js" defer></script>
<style>
/* 売上・収益管理：ダッシュボード準拠レイアウト */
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

.main-container.admin-container .admin-stat-value.placeholder {
    color: #cbd5e1;
    font-weight: 600;
}

/* キャンセル率カード */
.main-container.admin-container .admin-stat-card-cancel-rate {
    border-left: 4px solid #dc2626;
}

.main-container.admin-container .admin-stat-card-cancel-rate .admin-stat-value {
    color: #dc2626;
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

/* 集計期間フィルター */
.main-container.admin-container .sales-filter-area {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 14px 16px;
    padding: 20px 24px;
    background-color: #f8fbff;
}

.main-container.admin-container .sales-filter-area label {
    display: flex;
    flex-direction: column;
    gap: 5px;
    font-size: 12px;
    font-weight: 700;
    color: #334155;
}

.main-container.admin-container .sales-filter-area input[type="date"],
.main-container.admin-container .sales-filter-area input[type="search"] {
    height: 40px;
    padding: 0 14px;
    border: 1px solid #cbd5e1;
    border-radius: 8px;
    background-color: #ffffff;
    font-size: 13px;
    color: #0f172a;
    box-sizing: border-box;
    outline: none;
    transition: border-color 0.15s, box-shadow 0.15s;
}

.main-container.admin-container .sales-filter-area input[type="date"]:focus,
.main-container.admin-container .sales-filter-area input[type="search"]:focus {
    border-color: #1976d2;
    box-shadow: 0 0 0 3px rgba(25, 118, 210, 0.14);
}

.main-container.admin-container .sales-filter-area button[type="submit"] {
    height: 40px;
    padding: 0 20px;
    border: none;
    border-radius: 8px;
    background-color: #1976d2;
    color: #ffffff;
    font-size: 13px;
    font-weight: 700;
    cursor: pointer;
    box-shadow: 0 3px 10px rgba(25, 118, 210, 0.22);
    transition: background-color 0.15s;
}

.main-container.admin-container .sales-filter-area button[type="submit"]:hover {
    background-color: #1565c0;
}

.main-container.admin-container .sales-filter-note {
    font-size: 12px;
    color: #64748b;
    margin-left: auto;
    white-space: nowrap;
}

.main-container.admin-container .sales-error-msg {
    color: #dc2626;
    font-size: 13px;
    font-weight: 700;
    margin-left: auto;
    white-space: nowrap;
}

/* 前期間比較 */
.main-container.admin-container .sales-comparison-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 14px;
    padding: 20px 24px;
}

.main-container.admin-container .sales-comparison-card {
    padding: 16px 20px;
    border: 1px solid #e2ebf5;
    border-radius: 12px;
    background-color: #f8fbff;
    box-sizing: border-box;
    display: flex;
    flex-direction: column;
    gap: 6px;
}

.main-container.admin-container .sales-comparison-card-title {
    margin: 0;
    font-size: 12px;
    font-weight: 700;
    color: #64748b;
}

.main-container.admin-container .sales-comparison-card-value {
    margin: 0;
    font-size: 20px;
    font-weight: 800;
    color: #0f2942;
    line-height: 1.2;
    letter-spacing: -0.01em;
    word-break: break-all;
}

.main-container.admin-container .sales-comparison-card-value.placeholder {
    color: #cbd5e1;
    font-weight: 600;
}

/* 前期間比較の方向・増減色 */
.main-container.admin-container .admin-direction-up {
    color: #0f766e;
    font-weight: 700;
}

.main-container.admin-container .admin-direction-down {
    color: #b42318;
    font-weight: 700;
}

.main-container.admin-container .admin-direction-flat {
    color: #64748b;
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

    .main-container.admin-container .sales-comparison-grid {
        grid-template-columns: 1fr;
    }

    .main-container.admin-container .sales-filter-area {
        flex-direction: column;
        align-items: stretch;
    }

    .main-container.admin-container .sales-filter-area input[type="date"],
    .main-container.admin-container .sales-filter-area input[type="search"] {
        min-width: auto;
        width: 100%;
    }

    .main-container.admin-container .sales-filter-area button[type="submit"] {
        width: 100%;
    }

    .main-container.admin-container .sales-filter-note {
        margin-left: 0;
        margin-top: 8px;
    }

    .main-container.admin-container .sales-error-msg {
        margin-left: 0;
        margin-top: 8px;
    }
}

/* 数値サマリー（売上推移グラフ直下） */
.main-container.admin-container .sales-summary-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
    gap: 14px;
    padding: 20px 24px;
    background-color: #f8fbff;
    border-top: 1px solid #e2ebf5;
    border-bottom: 1px solid #e2ebf5;
    margin: 0;
}

.main-container.admin-container .sales-summary-card {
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

.main-container.admin-container .sales-summary-card-title {
    margin: 0;
    font-size: 11px;
    font-weight: 700;
    color: #64748b;
    text-transform: uppercase;
    letter-spacing: 0.05em;
}

.main-container.admin-container .sales-summary-card-value {
    margin: 0;
    font-size: 20px;
    font-weight: 800;
    color: #0f2942;
    line-height: 1.2;
    word-break: break-all;
}

.main-container.admin-container .sales-summary-card-value.placeholder {
    color: #cbd5e1;
    font-weight: 600;
}

.main-container.admin-container .sales-summary-card-amount {
    margin: 0;
    font-size: 16px;
    font-weight: 700;
    color: #1a3a5c;
}

.main-container.admin-container .sales-summary-card-amount.placeholder {
    color: #cbd5e1;
}

@media (max-width: 768px) {
    .main-container.admin-container .sales-summary-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
        padding: 14px 16px;
        gap: 12px;
    }

    .main-container.admin-container .sales-summary-card {
        padding: 14px 16px;
        gap: 3px;
    }

    .main-container.admin-container .sales-summary-card-value {
        font-size: 18px;
    }

    .main-container.admin-container .sales-summary-card-amount {
        font-size: 14px;
    }
}
</style>

<main class="main-container admin-container">
    <div class="admin-layout">
        <?php require __DIR__ . '/includes/admin-sidebar.php'; ?>
        <div class="admin-main-content">

    <h1 class="admin-page-title">売上・収益管理</h1>

    <nav class="admin-breadcrumb">
        <a href="index.php">ホーム</a>
        <span class="admin-breadcrumb-separator">›</span>
        <span>売上・収益管理</span>
    </nav>

    <!-- 集計期間フィルター -->
    <section class="admin-widget">
        <h2 class="admin-widget-title">集計期間</h2>
        <div class="sales-filter-area">
            <label>
                開始日
                <input type="date" id="sales-start-date-input" name="sales_start_date">
            </label>
            <label>
                終了日
                <input type="date" id="sales-end-date-input" name="sales_end_date">
            </label>
            <button type="submit" id="sales-calculate-btn">集計</button>
            <span id="sales-error-msg" class="sales-error-msg"></span>
            <span class="sales-filter-note">日付を指定しない場合は直近6か月を表示します。</span>
        </div>
    </section>

    <!-- 統計カード -->
    <section class="admin-stats">
        <div class="admin-stat-card">
            <h2 class="admin-stat-title">総売上</h2>
            <p id="sales-total-sales" class="admin-stat-value placeholder">―円</p>
        </div>
        <div class="admin-stat-card">
            <h2 class="admin-stat-title">売上対象取引件数</h2>
            <p id="sales-transaction-count" class="admin-stat-value placeholder">―件</p>
        </div>
        <div class="admin-stat-card">
            <h2 class="admin-stat-title">平均取引金額</h2>
            <p id="sales-average-amount" class="admin-stat-value placeholder">―円</p>
        </div>
        <div class="admin-stat-card">
            <h2 class="admin-stat-title">キャンセル件数</h2>
            <p id="sales-cancel-count" class="admin-stat-value placeholder">―件</p>
        </div>
        <div class="admin-stat-card">
            <h2 class="admin-stat-title">想定運営収益</h2>
            <p id="sales-operating-revenue" class="admin-stat-value placeholder">―円</p>
        </div>
        <div class="admin-stat-card admin-stat-card-cancel-rate">
            <h2 class="admin-stat-title">キャンセル率</h2>
            <p id="sales-cancel-rate" class="admin-stat-value placeholder">―%</p>
        </div>
    </section>

    <!-- 二カラムレイアウト -->
    <div class="admin-dashboard-columns">
        <div class="admin-dashboard-column">
            <!-- 売上推移グラフ -->
            <section class="admin-widget">
                <h2 class="admin-widget-title">売上推移</h2>
                <div class="admin-chart-container" style="position: relative; height: 300px;">
                    <canvas id="salesTrendChart"></canvas>
                </div>

                <!-- 数値サマリー -->
                <div class="sales-summary-grid">
                    <div class="sales-summary-card">
                        <h3 class="sales-summary-card-title">合計売上</h3>
                        <p id="summary-total-sales" class="sales-summary-card-value placeholder">―円</p>
                    </div>
                    <div class="sales-summary-card">
                        <h3 class="sales-summary-card-title">月平均売上</h3>
                        <p id="summary-average-sales" class="sales-summary-card-value placeholder">―円</p>
                    </div>
                    <div class="sales-summary-card">
                        <h3 class="sales-summary-card-title">最高売上月</h3>
                        <p id="summary-max-month" class="sales-summary-card-value placeholder">―</p>
                        <p id="summary-max-amount" class="sales-summary-card-amount placeholder">0円</p>
                    </div>
                    <div class="sales-summary-card">
                        <h3 class="sales-summary-card-title">最低売上月</h3>
                        <p id="summary-min-month" class="sales-summary-card-value placeholder">―</p>
                        <p id="summary-min-amount" class="sales-summary-card-amount placeholder">0円</p>
                    </div>
                    <div class="sales-summary-card">
                        <h3 class="sales-summary-card-title">取引件数</h3>
                        <p id="summary-transaction-count" class="sales-summary-card-value placeholder">―件</p>
                    </div>
                </div>
            </section>
        </div>
        <div class="admin-dashboard-column">
            <!-- 前期間比較 -->
            <section class="admin-widget">
                <h2 class="admin-widget-title">前期間比較</h2>
                <div class="sales-comparison-grid">
                    <div class="sales-comparison-card">
                        <h2 class="sales-comparison-card-title">売上金額</h2>
                        <p id="sales-prev-total-sales" class="sales-comparison-card-value placeholder">―円</p>
                    </div>
                    <div class="sales-comparison-card">
                        <h2 class="sales-comparison-card-title">取引件数</h2>
                        <p id="sales-prev-transaction-count" class="sales-comparison-card-value placeholder">―件</p>
                    </div>
                </div>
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

    document.addEventListener('DOMContentLoaded', function () {
        // DOM要素
        const startDateInput = document.getElementById('sales-start-date-input');
        const endDateInput = document.getElementById('sales-end-date-input');
        const calculateBtn = document.getElementById('sales-calculate-btn');
        const errorMsgEl = document.getElementById('sales-error-msg');

        // 表示要素
        const totalSalesEl = document.getElementById('sales-total-sales');
        const transactionCountEl = document.getElementById('sales-transaction-count');
        const averageAmountEl = document.getElementById('sales-average-amount');
        const cancelCountEl = document.getElementById('sales-cancel-count');
        const cancelRateEl = document.getElementById('sales-cancel-rate');
        const operatingRevenueEl = document.getElementById('sales-operating-revenue');
        const prevTotalSalesEl = document.getElementById('sales-prev-total-sales');
        const prevTransactionCountEl = document.getElementById('sales-prev-transaction-count');

        // Chart
        const ctx = document.getElementById('salesTrendChart');
        let salesChart = null;
        let isFetching = false;
        let abortController = null;

        // エラー表示
        function showError(msg) {
            if (errorMsgEl) {
                errorMsgEl.textContent = msg;
                errorMsgEl.style.display = 'inline';
            }
        }

        function hideError() {
            if (errorMsgEl) {
                errorMsgEl.textContent = '';
                errorMsgEl.style.display = 'none';
            }
        }

        // 数値フォーマット
        function formatAmount(val) {
            return val.toLocaleString('ja-JP') + '円';
        }

        function formatCount(val) {
            return val.toLocaleString('ja-JP') + '件';
        }

        function formatRate(val) {
            return val.toLocaleString('ja-JP') + '%';
        }

        // 方向ラベル
        function directionLabel(dir) {
            if (dir === 'up') return '増加';
            if (dir === 'down') return '減少';
            return '変化なし';
        }

        // 表示更新
        function updateDisplay(data) {
            hideError();

            totalSalesEl.textContent = formatAmount(data.total_sales);
            totalSalesEl.className = 'admin-stat-value';
            transactionCountEl.textContent = formatCount(data.transaction_count);
            transactionCountEl.className = 'admin-stat-value';
            averageAmountEl.textContent = formatAmount(data.average_amount);
            averageAmountEl.className = 'admin-stat-value';
            cancelCountEl.textContent = formatCount(data.cancel_count);
            cancelCountEl.className = 'admin-stat-value';
            cancelRateEl.textContent = formatRate(data.cancel_rate);
            cancelRateEl.className = 'admin-stat-value';
            operatingRevenueEl.textContent = formatAmount(data.operating_revenue);
            operatingRevenueEl.className = 'admin-stat-value';

            // 前期間比較
            const comp = data.comparison;
            if (comp) {
                const sales = comp.total_sales;
                const count = comp.transaction_count;

                prevTotalSalesEl.innerHTML =
                    formatAmount(sales.current) +
                    '（前期 ' + formatAmount(sales.previous) + ' / ' +
                    '<span class="admin-direction-' + sales.direction + '">' +
                    sales.change_percent + '% ' + directionLabel(sales.direction) +
                    '</span>）';
                prevTotalSalesEl.className = 'admin-stat-value';

                prevTransactionCountEl.innerHTML =
                    formatCount(count.current) +
                    '（前期 ' + formatCount(count.previous) + ' / ' +
                    '<span class="admin-direction-' + count.direction + '">' +
                    count.change_percent + '% ' + directionLabel(count.direction) +
                    '</span>）';
                prevTransactionCountEl.className = 'admin-stat-value';
            }
        }

        // 数値サマリー更新
        function updateSummary(data) {
            const monthlySales = data.monthly_sales || [];

            const totalSalesEl = document.getElementById('summary-total-sales');
            const averageSalesEl = document.getElementById('summary-average-sales');
            const maxMonthEl = document.getElementById('summary-max-month');
            const maxAmountEl = document.getElementById('summary-max-amount');
            const minMonthEl = document.getElementById('summary-min-month');
            const minAmountEl = document.getElementById('summary-min-amount');
            const txnCountEl = document.getElementById('summary-transaction-count');

            if (!totalSalesEl || !averageSalesEl || !txnCountEl) {
                return;
            }

            // データなしの場合はゼロ・プレースホルダーで表示
            if (!monthlySales || monthlySales.length === 0) {
                totalSalesEl.textContent = '0円';
                totalSalesEl.className = 'sales-summary-card-value';
                averageSalesEl.textContent = '0円';
                averageSalesEl.className = 'sales-summary-card-value';
                maxMonthEl.textContent = '―';
                maxMonthEl.className = 'sales-summary-card-value placeholder';
                maxAmountEl.textContent = '0円';
                maxAmountEl.className = 'sales-summary-card-amount placeholder';
                minMonthEl.textContent = '―';
                minMonthEl.className = 'sales-summary-card-value placeholder';
                minAmountEl.textContent = '0円';
                minAmountEl.className = 'sales-summary-card-amount placeholder';
                txnCountEl.textContent = '0件';
                txnCountEl.className = 'sales-summary-card-value';
                return;
            }

            const amounts = monthlySales.map(function (m) { return m.amount; });
            const counts = monthlySales.map(function (m) { return m.count; });

            const totalSales = amounts.reduce(function (sum, a) { return sum + a; }, 0);
            const totalCount = counts.reduce(function (sum, c) { return sum + c; }, 0);
            const avgSales = monthlySales.length > 0 ? Math.round(totalSales / monthlySales.length) : 0;

            const maxAmount = Math.max.apply(null, amounts);
            const minAmount = Math.min.apply(null, amounts);
            const maxIdx = amounts.indexOf(maxAmount);
            const minIdx = amounts.indexOf(minAmount);

            totalSalesEl.textContent = formatAmount(totalSales);
            totalSalesEl.className = 'sales-summary-card-value';
            averageSalesEl.textContent = formatAmount(avgSales);
            averageSalesEl.className = 'sales-summary-card-value';

            if (maxIdx >= 0) {
                maxMonthEl.textContent = monthlySales[maxIdx].month;
                maxMonthEl.className = 'sales-summary-card-value';
                maxAmountEl.textContent = formatAmount(maxAmount);
                maxAmountEl.className = 'sales-summary-card-amount';
            }

            if (minIdx >= 0) {
                minMonthEl.textContent = monthlySales[minIdx].month;
                minMonthEl.className = 'sales-summary-card-value';
                minAmountEl.textContent = formatAmount(minAmount);
                minAmountEl.className = 'sales-summary-card-amount';
            }

            txnCountEl.textContent = formatCount(totalCount);
            txnCountEl.className = 'sales-summary-card-value';
        }

        // グラフ描画
        function drawChart(monthlySales) {
            if (!ctx || !window.Chart) {
                return;
            }
            if (salesChart) {
                salesChart.destroy();
                salesChart = null;
            }

            const labels = monthlySales.map(function (m) { return m.month; });
            const data = monthlySales.map(function (m) { return m.amount; });

            salesChart = new window.Chart(ctx, {
                type: 'line',
                data: {
                    labels: labels,
                    datasets: [{
                        label: '売上金額',
                        data: data,
                        borderColor: '#1a3a5c',
                        backgroundColor: 'rgba(26, 58, 92, 0.1)',
                        borderWidth: 2,
                        pointBackgroundColor: '#1a3a5c',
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
                        legend: { display: false },
                        tooltip: {
                            callbacks: {
                                label: function (context) {
                                    return context.parsed.y.toLocaleString('ja-JP') + '円';
                                }
                            }
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: {
                                callback: function (value) {
                                    return value.toLocaleString('ja-JP') + '円';
                                }
                            }
                        }
                    }
                }
            });
        }

        // API取得
        async function fetchSalesData() {
            // 実行中のリクエストがあればキャンセルして重複実行を防ぐ
            const controller = new AbortController();
            const prevController = abortController;
            if (prevController) {
                prevController.abort();
            }
            abortController = controller;

            isFetching = true;
            calculateBtn.disabled = true;
            hideError();

            const params = new URLSearchParams();
            if (startDateInput.value) params.set('sales_start_date', startDateInput.value);
            if (endDateInput.value) params.set('sales_end_date', endDateInput.value);

            try {
                const response = await fetch('./api/sales-data.php?' + params.toString(), {
                    method: 'GET',
                    signal: controller.signal,
                    headers: { 'X-Requested-With': 'XMLHttpRequest' }
                });

                if (!response.ok) {
                    throw new Error('通信エラーが発生しました（' + response.status + '）');
                }

                const data = await response.json();
                if (!data.success) {
                    throw new Error(data.error || 'データの取得に失敗しました。');
                }

                updateDisplay(data);
                drawChart(data.monthly_sales);
                updateSummary(data);
            } catch (err) {
                if (err.name === 'AbortError') {
                    return;
                }
                console.error(err);
                showError(err.message || '予期しないエラーが発生しました。');
            } finally {
                // このリクエストが最新の場合のみ状態をリセットする
                if (abortController === controller) {
                    isFetching = false;
                    calculateBtn.disabled = false;
                    abortController = null;
                }
            }
        }

        // 集計ボタンクリック
        calculateBtn.addEventListener('click', function (e) {
            e.preventDefault();

            // 片方のみ入力のチェック
            if ((startDateInput.value && !endDateInput.value) ||
                (!startDateInput.value && endDateInput.value)) {
                showError('開始日と終了日の両方を入力してください。');
                return;
            }

            hideError();
            fetchSalesData();
        });

        // 初期表示（日付未指定で直近6か月）
        fetchSalesData();
    });
})();
</script>
