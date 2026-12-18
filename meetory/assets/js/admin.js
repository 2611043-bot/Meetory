/* ============================================================
    管理者ダッシュボード専用JavaScript
    Chart.js を使用した推移グラフ描画処理
    自動更新機能（fetch API による定期取得）
   ============================================================ */

(function () {
    'use strict';

    // ネイビー系配色
    const NAVY = '#1a3a5c';
    const NAVY_LIGHT = 'rgba(26, 58, 92, 0.1)';

    // Chart.js インスタンス保存用
    let userChart = null;
    let goodsChart = null;

    // 自動更新制御
    let isFetching = false;
    let refreshTimer = null;
    const REFRESH_INTERVAL = 10000; // 10秒
    const API_URL = './api/dashboard-data.php';

    // HTML要素（後から追加される可能性があるため、取得時にチェック）
    const autoRefreshButton = document.getElementById('autoRefreshButton');
    const lastUpdatedElement = document.getElementById('lastUpdated');
    const autoRefreshStatusElement = document.getElementById('autoRefreshStatus');

    // 折れ線グラフ：ユーザー登録推移
    function drawUserRegistrationChart(labels, data) {
        const ctx = document.getElementById('userRegistrationChart');
        if (!ctx) {
            return;
        }

        // 既存インスタンスがあれば破棄
        if (userChart) {
            userChart.destroy();
        }

        userChart = new Chart(ctx, {
            type: 'line',
            data: {
                labels: labels,
                datasets: [{
                    label: '新規登録数',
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
                        intersect: false
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            stepSize: 1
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

    // 棒グラフ：商品出品推移
    function drawGoodsListingChart(labels, data) {
        const ctx = document.getElementById('goodsListingChart');
        if (!ctx) {
            return;
        }

        // 既存インスタンスがあれば破棄
        if (goodsChart) {
            goodsChart.destroy();
        }

        goodsChart = new Chart(ctx, {
            type: 'bar',
            data: {
                labels: labels,
                datasets: [{
                    label: '新規出品数',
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
                plugins: {
                    legend: {
                        display: false
                    },
                    tooltip: {
                        mode: 'index',
                        intersect: false
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            stepSize: 1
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

    // APIからデータを取得
    async function fetchDashboardData() {
        if (isFetching) {
            return;
        }

        isFetching = true;

        // 更新ステータス表示
        if (autoRefreshStatusElement) {
            autoRefreshStatusElement.textContent = '更新中...';
            autoRefreshStatusElement.style.color = '#1a3a5c';
        }

        try {
            const response = await fetch(API_URL, {
                method: 'GET',
                headers: {
                    Accept: 'application/json'
                }
            });

            if (!response.ok) {
                throw new Error(`HTTP ${response.status}`);
            }

            const data = await response.json();

            if (!data.success) {
                throw new Error(data.error || 'データの取得に失敗しました。');
            }

            // 統計情報更新
            updateStats(data.stats, data.prev_stats);

            // 月間比較更新
            updateMonthlyComparison(data.monthly_comparison);

            // グラフ更新
            updateCharts(data.charts);

            // 活動履歴更新
            updateActivities(data.activities);

            // 未対応件数・一覧更新
            updatePendingCounts(data.pending_reports, data.pending_inquiries, data.pending_shipping, data.pending_receipt);
            updatePendingItems(data.pending_items);

            // 操作ログ更新
            updateOperationLogs(data.operation_logs);

            // セキュリティ情報更新
            updateSecurityInfo(data.login_stats, data.recent_failures);

            // 最終更新時刻
            if (data.updated_at && lastUpdatedElement) {
                lastUpdatedElement.textContent = data.updated_at;
            }

            // 更新完了
            if (autoRefreshStatusElement) {
                autoRefreshStatusElement.textContent = '更新完了';
                autoRefreshStatusElement.style.color = '#0f766e';
            }
        } catch (error) {
            console.error('自動更新エラー:', error);
            if (autoRefreshStatusElement) {
                autoRefreshStatusElement.textContent = '更新エラー';
                autoRefreshStatusElement.style.color = '#b42318';
            }
        } finally {
            isFetching = false;
        }
    }

   // 統計情報更新
    function updateStats(stats, prevStats) {
        const statValues = document.querySelectorAll('.admin-stat-value');
        const statChanges = document.querySelectorAll('.admin-stat-change');
        if (!statValues || statValues.length < 4) {
            return;
        }

        const statKeys = [
            { key: 'total_users', prevKey: 'total_users', unit: '人' },
            { key: 'total_goods', prevKey: 'total_goods', unit: '点' },
            { key: 'total_transactions', prevKey: 'total_transactions', unit: '件' },
            { key: 'completed_transactions', prevKey: 'completed_transactions', unit: '件' }
        ];

        statKeys.forEach((item, index) => {
            const current = stats[item.key] ?? 0;
            const previous = prevStats ? (prevStats[item.prevKey] ?? 0) : 0;
            const diff = current - previous;

            statValues[index].textContent = current;

            const changeEl = statChanges[index];
            if (!changeEl) {
                return;
            }

            let pct;
            let direction;
            if (previous > 0) {
                pct = Math.round((diff / previous) * 100 * 10) / 10;
                direction = diff > 0 ? 'up' : (diff < 0 ? 'down' : 'flat');
            } else {
                pct = null;
                direction = diff > 0 ? 'up' : 'flat';
            }

            changeEl.className = 'admin-stat-change admin-stat-change-' + direction;

            if (pct !== null) {
                const sign = diff >= 0 ? '+' : '';
                changeEl.textContent = sign + diff + item.unit + '（' + pct + '%）';
            } else {
                changeEl.textContent = '比較対象なし';
            }
        });
    }

    // 月間比較更新
    function updateMonthlyComparison(comparison) {
        if (!comparison) {
            return;
        }

        const itemMap = {
            'user_registrations': '新規ユーザー登録数',
            'goods_listings': '商品出品数',
            'purchases': '購入件数',
            'inquiries': 'お問い合わせ件数',
            'reports': '通報件数'
        };

        Object.entries(comparison).forEach(([key, item]) => {
            const rows = document.querySelectorAll('.admin-comparison-table tbody tr');
            rows.forEach(row => {
                const labelCell = row.querySelector('td:first-child');
                if (!labelCell || labelCell.textContent.trim() !== item.label) {
                    return;
                }

                const currentCell = row.children[1];
                const previousCell = row.children[2];
                const changeCell = row.children[3];
                const directionCell = row.children[4];

                if (currentCell) currentCell.textContent = item.current.toLocaleString();
                if (previousCell) previousCell.textContent = item.previous.toLocaleString();

                if (changeCell) {
                    if (item.change_percent !== null) {
                        const sign = item.change_percent >= 0 ? '+' : '';
                        changeCell.textContent = sign + item.change_percent + '%';
                        changeCell.className = 'admin-change-' + item.direction;
                    } else {
                        changeCell.textContent = '比較対象なし';
                        changeCell.className = 'admin-change-flat';
                    }
                }

                if (directionCell) {
                    const dirText = item.direction === 'up' ? '増加' : (item.direction === 'down' ? '減少' : '変化なし');
                    directionCell.textContent = dirText;
                    directionCell.className = 'admin-direction-' + item.direction;
                }
            });
        });
    }
    // グラフ更新
    function updateCharts(charts) {
        // ユーザー登録推移グラフ
        if (userChart && charts.user_registrations) {
            userChart.data.labels = charts.user_registrations.map((item) => item.month);
            userChart.data.datasets[0].data = charts.user_registrations.map((item) => item.count);
            userChart.update();
        } else if (charts.user_registrations) {
            const labels = charts.user_registrations.map((item) => item.month);
            const data = charts.user_registrations.map((item) => item.count);
            drawUserRegistrationChart(labels, data);
        }

        // APIデータを sessionStorage に保存（ページリロード時の即時表示用）
        if (charts.user_registrations) {
            try {
                sessionStorage.setItem('userRegSummaryData', JSON.stringify(charts.user_registrations));
            } catch (e) {
                // sessionStorage 利用不可の場合は無視
            }
        }

        // ユーザー登録推移の数値サマリー更新
        updateUserRegistrationSummary(charts.user_registrations);

        // 商品出品推移グラフ
        if (goodsChart && charts.goods_listings) {
            goodsChart.data.labels = charts.goods_listings.map((item) => item.month);
            goodsChart.data.datasets[0].data = charts.goods_listings.map((item) => item.count);
            goodsChart.update();
        } else if (charts.goods_listings) {
            const labels = charts.goods_listings.map((item) => item.month);
            const data = charts.goods_listings.map((item) => item.count);
            drawGoodsListingChart(labels, data);
        }

        // APIデータを sessionStorage に保存（ページリロード時の即時表示用）
        if (charts.goods_listings) {
            try {
                sessionStorage.setItem('goodsListingSummaryData', JSON.stringify(charts.goods_listings));
            } catch (e) {
                // sessionStorage 利用不可の場合は無視
            }
        }

        // 商品出品推移の数値サマリー更新
        updateGoodsListingSummary(charts.goods_listings);
    }

    // ユーザー登録推移の数値サマリー更新
    function updateUserRegistrationSummary(data) {
        const monthlyData = data || [];

        const totalEl = document.getElementById('user-reg-summary-total');
        const averageEl = document.getElementById('user-reg-summary-average');
        const maxMonthEl = document.getElementById('user-reg-summary-max-month');
        const maxCountEl = document.getElementById('user-reg-summary-max-count');
        const minMonthEl = document.getElementById('user-reg-summary-min-month');
        const minCountEl = document.getElementById('user-reg-summary-min-count');
        const monthsEl = document.getElementById('user-reg-summary-months');

        if (!totalEl || !averageEl || !monthsEl) {
            return;
        }

        // データがない場合はゼロ・プレースホルダーで表示
        if (!monthlyData || monthlyData.length === 0) {
            totalEl.textContent = '0人';
            totalEl.className = 'user-registration-summary-card-value';
            averageEl.textContent = '0人';
            averageEl.className = 'user-registration-summary-card-value';
            maxMonthEl.textContent = '―';
            maxMonthEl.className = 'user-registration-summary-card-value placeholder';
            maxCountEl.textContent = '0人';
            maxCountEl.className = 'user-registration-summary-card-amount placeholder';
            minMonthEl.textContent = '―';
            minMonthEl.className = 'user-registration-summary-card-value placeholder';
            minCountEl.textContent = '0人';
            minCountEl.className = 'user-registration-summary-card-amount placeholder';
            monthsEl.textContent = '0か月';
            monthsEl.className = 'user-registration-summary-card-value';
            return;
        }

        const counts = monthlyData.map(function (m) { return m.count; });
        const total = counts.reduce(function (sum, c) { return sum + c; }, 0);
        const average = monthlyData.length > 0 ? Math.round(total / monthlyData.length) : 0;

        const maxCount = Math.max.apply(null, counts);
        const minCount = Math.min.apply(null, counts);
        const maxIdx = counts.indexOf(maxCount);
        const minIdx = counts.indexOf(minCount);

        totalEl.textContent = total + '人';
        totalEl.className = 'user-registration-summary-card-value';
        averageEl.textContent = average + '人';
        averageEl.className = 'user-registration-summary-card-value';

        if (maxIdx >= 0) {
            maxMonthEl.textContent = monthlyData[maxIdx].month;
            maxMonthEl.className = 'user-registration-summary-card-value';
            maxCountEl.textContent = maxCount + '人';
            maxCountEl.className = 'user-registration-summary-card-amount';
        }

        if (minIdx >= 0) {
            minMonthEl.textContent = monthlyData[minIdx].month;
            minMonthEl.className = 'user-registration-summary-card-value';
            minCountEl.textContent = minCount + '人';
            minCountEl.className = 'user-registration-summary-card-amount';
        }

        monthsEl.textContent = monthlyData.length + 'か月';
        monthsEl.className = 'user-registration-summary-card-value';
    }

    // 商品出品推移の数値サマリー更新
    function updateGoodsListingSummary(data) {
        const monthlyData = data || [];

        const totalEl = document.getElementById('goods-reg-summary-total');
        const averageEl = document.getElementById('goods-reg-summary-average');
        const maxMonthEl = document.getElementById('goods-reg-summary-max-month');
        const maxCountEl = document.getElementById('goods-reg-summary-max-count');
        const minMonthEl = document.getElementById('goods-reg-summary-min-month');
        const minCountEl = document.getElementById('goods-reg-summary-min-count');
        const monthsEl = document.getElementById('goods-reg-summary-months');

        if (!totalEl || !averageEl || !monthsEl) {
            return;
        }

        // データがない場合はゼロ・プレースホルダーで表示
        if (!monthlyData || monthlyData.length === 0) {
            totalEl.textContent = '0点';
            totalEl.className = 'goods-listing-summary-card-value';
            averageEl.textContent = '0点';
            averageEl.className = 'goods-listing-summary-card-value';
            maxMonthEl.textContent = '―';
            maxMonthEl.className = 'goods-listing-summary-card-value placeholder';
            maxCountEl.textContent = '0点';
            maxCountEl.className = 'goods-listing-summary-card-amount placeholder';
            minMonthEl.textContent = '―';
            minMonthEl.className = 'goods-listing-summary-card-value placeholder';
            minCountEl.textContent = '0点';
            minCountEl.className = 'goods-listing-summary-card-amount placeholder';
            monthsEl.textContent = '0か月';
            monthsEl.className = 'goods-listing-summary-card-value';
            return;
        }

        const counts = monthlyData.map(function (m) { return m.count; });
        const total = counts.reduce(function (sum, c) { return sum + c; }, 0);
        const average = monthlyData.length > 0 ? Math.round(total / monthlyData.length) : 0;

        const maxCount = Math.max.apply(null, counts);
        const minCount = Math.min.apply(null, counts);
        const maxIdx = counts.indexOf(maxCount);
        const minIdx = counts.indexOf(minCount);

        totalEl.textContent = total + '点';
        totalEl.className = 'goods-listing-summary-card-value';
        averageEl.textContent = average + '点';
        averageEl.className = 'goods-listing-summary-card-value';

        if (maxIdx >= 0) {
            maxMonthEl.textContent = monthlyData[maxIdx].month;
            maxMonthEl.className = 'goods-listing-summary-card-value';
            maxCountEl.textContent = maxCount + '点';
            maxCountEl.className = 'goods-listing-summary-card-amount';
        }

        if (minIdx >= 0) {
            minMonthEl.textContent = monthlyData[minIdx].month;
            minMonthEl.className = 'goods-listing-summary-card-value';
            minCountEl.textContent = minCount + '点';
            minCountEl.className = 'goods-listing-summary-card-amount';
        }

        monthsEl.textContent = monthlyData.length + 'か月';
        monthsEl.className = 'goods-listing-summary-card-value';
    }

    // 活動履歴更新
    function updateActivities(activities) {
        const tbody = document.querySelector('.admin-activity-table tbody');
        if (!tbody) {
            return;
        }

        // 既存の行をすべて削除
        tbody.replaceChildren();

        if (!activities || activities.length === 0) {
            return;
        }

        activities.forEach((activity) => {
            const tr = document.createElement('tr');

            const tdTime = document.createElement('td');
            tdTime.textContent = activity.activity_time
                ? new Date(activity.activity_time).toLocaleString('ja-JP', {
                      year: 'numeric',
                      month: '2-digit',
                      day: '2-digit',
                      hour: '2-digit',
                      minute: '2-digit'
                  })
                : '';
            tr.appendChild(tdTime);

            const tdType = document.createElement('td');
            const badge = document.createElement('span');
            badge.className = `admin-activity-badge admin-activity-${activity.activity_type}`;
            badge.textContent = activity.activity_label;
            tdType.appendChild(badge);
            tr.appendChild(tdType);

            const tdContent = document.createElement('td');
            tdContent.textContent = activity.activity_content;
            tr.appendChild(tdContent);

            const tdUser = document.createElement('td');
            tdUser.textContent = activity.activity_user;
            tr.appendChild(tdUser);

            tbody.appendChild(tr);
        });
    }

    // 未対応件数更新
    function updatePendingCounts(pendingReports, pendingInquiries, pendingShipping, pendingReceipt) {
        const reportsEl = document.getElementById('pendingReportsValue');
        const inquiriesEl = document.getElementById('pendingInquiriesValue');
        const shippingEl = document.getElementById('pendingShippingValue');
        const receiptEl = document.getElementById('pendingReceiptValue');
        if (reportsEl) {
            reportsEl.textContent = (pendingReports ?? 0) + '件';
        }
        if (inquiriesEl) {
            inquiriesEl.textContent = (pendingInquiries ?? 0) + '件';
        }
        if (shippingEl) {
            shippingEl.textContent = (pendingShipping ?? 0) + '件';
        }
        if (receiptEl) {
            receiptEl.textContent = (pendingReceipt ?? 0) + '件';
        }
    }

    // 未対応一覧更新
    function updatePendingItems(pendingItems) {
        const table = document.getElementById('pendingItemsTable');
        const tbody = table ? table.querySelector('tbody') : null;
        const emptyEl = document.getElementById('pendingItemsEmpty');

        if (!tbody) {
            return;
        }

        tbody.replaceChildren();

        if (!pendingItems || pendingItems.length === 0) {
            if (emptyEl) {
                emptyEl.style.display = '';
            }
            if (table) {
                table.style.display = 'none';
            }
            return;
        }

        if (emptyEl) {
            emptyEl.style.display = 'none';
        }
        if (table) {
            table.style.display = '';
        }

        pendingItems.forEach((item) => {
            const tr = document.createElement('tr');

            // 種類バッジ
            const tdType = document.createElement('td');
            const badge = document.createElement('span');
            badge.className = 'admin-notice-badge ' + (item.item_type === 'report' ? 'admin-notice-badge-report' : 'admin-notice-badge-inquiry');
            badge.textContent = item.item_label || '';
            tdType.appendChild(badge);
            tr.appendChild(tdType);

            // 件名・内容
            const tdTitle = document.createElement('td');
            tdTitle.textContent = item.item_title || '(内容なし)';
            tr.appendChild(tdTitle);

            // 受付日時
            const tdDate = document.createElement('td');
            tdDate.textContent = item.item_created_at
                ? new Date(item.item_created_at).toLocaleString('ja-JP', {
                      year: 'numeric',
                      month: '2-digit',
                      day: '2-digit',
                      hour: '2-digit',
                      minute: '2-digit'
                  })
                : '';
            tr.appendChild(tdDate);

            // 対応状況
            const tdStatus = document.createElement('td');
            tdStatus.textContent = item.item_status || '';
            tr.appendChild(tdStatus);

            // 詳細リンク
            const tdLink = document.createElement('td');
            const link = document.createElement('a');
            link.className = 'admin-notice-link';
            link.textContent = '詳細';
            if (item.item_type === 'report') {
                link.href = '/Meetory/meetory/reports/admin/detail.php?report_id=' + parseInt(item.item_id);
            } else {
                link.href = '/Meetory/meetory/reports/admin/inquiry-detail.php?inquiry_id=' + parseInt(item.item_id);
            }
            tdLink.appendChild(link);
            tr.appendChild(tdLink);

            tbody.appendChild(tr);
        });
    }

    // 操作ログ更新
    function updateOperationLogs(operationLogs) {
        const table = document.getElementById('operationLogsTable');
        const tbody = document.getElementById('operationLogsBody');
        const emptyEl = document.getElementById('operationLogsEmpty');

        if (!tbody) {
            return;
        }

        tbody.replaceChildren();

        if (!operationLogs || operationLogs.length === 0) {
            if (emptyEl) {
                emptyEl.style.display = '';
            }
            if (table) {
                table.style.display = 'none';
            }
            return;
        }

        if (emptyEl) {
            emptyEl.style.display = 'none';
        }
        if (table) {
            table.style.display = '';
        }

        operationLogs.forEach((log) => {
            const tr = document.createElement('tr');

            // 操作日時
            const tdTime = document.createElement('td');
            tdTime.textContent = log.created_at
                ? new Date(log.created_at).toLocaleString('ja-JP', {
                      year: 'numeric',
                      month: '2-digit',
                      day: '2-digit',
                      hour: '2-digit',
                      minute: '2-digit'
                  })
                : '';
            tr.appendChild(tdTime);

            // 管理者名
            const tdAdmin = document.createElement('td');
            tdAdmin.textContent = log.admin_name || '－';
            tr.appendChild(tdAdmin);

            // 操作内容
            const tdAction = document.createElement('td');
            tdAction.textContent = log.action_type_label || '－';
            tr.appendChild(tdAction);

            // 対象
            const tdTarget = document.createElement('td');
            const targetId = log.target_id !== null && log.target_id !== '－' ? log.target_id : '－';
            tdTarget.textContent = log.target_type + ' #' + targetId;
            tr.appendChild(tdTarget);

            // 詳細リンク
            const tdLink = document.createElement('td');
            const link = document.createElement('a');
            link.className = 'admin-notice-link';
            link.textContent = '詳細';
            link.href = '/Meetory/meetory/admin/operation-log-detail.php?log_id=' + parseInt(log.log_id);
            tdLink.appendChild(link);
            tr.appendChild(tdLink);

            tbody.appendChild(tr);
        });
    }

    // セキュリティ情報更新
    function updateSecurityInfo(loginStats, recentFailures) {
        const successEl = document.getElementById('loginSuccess24h');
        const failEl = document.getElementById('loginFail24h');
        const table = document.getElementById('securityFailuresTable');
        const tbody = document.getElementById('securityFailuresBody');
        const emptyEl = document.getElementById('securityFailuresEmpty');

        if (successEl && loginStats !== undefined) {
            successEl.textContent = (loginStats.success_24h ?? 0) + '件';
        }
        if (failEl && loginStats !== undefined) {
            failEl.textContent = (loginStats.fail_24h ?? 0) + '件';
        }

        if (!tbody) {
            return;
        }

        tbody.replaceChildren();

        if (!recentFailures || recentFailures.length === 0) {
            if (emptyEl) {
                emptyEl.style.display = '';
            }
            if (table) {
                table.style.display = 'none';
            }
            return;
        }

        if (emptyEl) {
            emptyEl.style.display = 'none';
        }
        if (table) {
            table.style.display = '';
        }

        recentFailures.forEach((failure) => {
            const tr = document.createElement('tr');

            const tdTime = document.createElement('td');
            tdTime.textContent = failure.attempted_at
                ? new Date(failure.attempted_at).toLocaleString('ja-JP', {
                      year: 'numeric',
                      month: '2-digit',
                      day: '2-digit',
                      hour: '2-digit',
                      minute: '2-digit'
                  })
                : '';
            tr.appendChild(tdTime);

            const tdUser = document.createElement('td');
            tdUser.textContent = failure.user_name || '－';
            tr.appendChild(tdUser);

            tbody.appendChild(tr);
        });
    }

    // 自動更新開始
    function startAutoRefresh() {
        if (refreshTimer) {
            clearInterval(refreshTimer);
        }
        refreshTimer = setInterval(() => {
            if (document.visibilityState === 'visible') {
                fetchDashboardData();
            }
        }, REFRESH_INTERVAL);
    }

    // 自動更新停止
    function stopAutoRefresh() {
        if (refreshTimer) {
            clearInterval(refreshTimer);
            refreshTimer = null;
        }
    }

    // 初期化処理
    function init() {
        // グラフ描画（既存のロジック）
        if (typeof userChartLabels !== 'undefined' && typeof userChartData !== 'undefined') {
            drawUserRegistrationChart(userChartLabels, userChartData);
        }
        if (typeof goodsChartLabels !== 'undefined' && typeof goodsChartData !== 'undefined') {
            drawGoodsListingChart(goodsChartLabels, goodsChartData);
        }

        // ユーザー登録推移の数値サマリーを即座に表示（インラインデータ使用）
        if (typeof userChartLabels !== 'undefined' && typeof userChartData !== 'undefined') {
            const inlineData = userChartLabels.map(function (label, index) {
                return {
                    month: label,
                    count: userChartData[index] || 0
                };
            });
            updateUserRegistrationSummary(inlineData);
        }

        // 商品出品推移の数値サマリーを即座に表示（インラインデータ使用）
        if (typeof goodsChartLabels !== 'undefined' && typeof goodsChartData !== 'undefined') {
            const inlineGoodsData = goodsChartLabels.map(function (label, index) {
                return {
                    month: label,
                    count: goodsChartData[index] || 0
                };
            });
            updateGoodsListingSummary(inlineGoodsData);
        }

        // 自動更新開始（ダッシュボードページのみ。分析ページでは独自の自動更新を使用）
        if (document.getElementById('userRegistrationChart') || document.getElementById('goodsListingChart')) {
            startAutoRefresh();
        }

        // 手動更新ボタン（存在する場合のみ）
        if (autoRefreshButton) {
            autoRefreshButton.addEventListener('click', () => {
                fetchDashboardData();
            });
        }

        // タブ表示/非表示時の処理
        document.addEventListener('visibilitychange', () => {
            if (document.visibilityState === 'visible') {
                startAutoRefresh();
                fetchDashboardData();
            } else {
                stopAutoRefresh();
            }
        });

        // ページ離脱時にタイマーを停止
        window.addEventListener('beforeunload', () => {
            stopAutoRefresh();
        });
    }

    // DOM読み込み完了後に初期化
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
