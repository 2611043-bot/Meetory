<?php

// 管理者認証を共通化
require_once __DIR__ . '/includes/admin-auth.php';

require '../../meetory-header.php';
?>

<link rel="stylesheet" href="../assets/css/admin.css?v=<?= filemtime(__DIR__ . '/../assets/css/admin.css') ?>">
<script src="https://cdn.jsdelivr.net/npm/chart.js@3.9.1/dist/chart.js" defer></script>
<style>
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
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 16px;
    align-items: start;
    padding: 28px 32px;
    border: none;
    border-radius: 0;
    background-color: transparent;
    box-shadow: none;
    max-height: none;
    overflow-y: visible;
}

.main-container.admin-container .admin-main-content > .admin-page-title,
.main-container.admin-container .admin-main-content > .admin-breadcrumb,
.main-container.admin-container .admin-main-content > .admin-analysis-overview,
.main-container.admin-container .admin-main-content > .admin-product-analysis,
.main-container.admin-container .admin-main-content > .admin-user-analysis,
.main-container.admin-container .admin-main-content > .admin-inquiry-report-analysis {
    grid-column: 1 / -1;
}

.main-container.admin-container .admin-main-content > .admin-breadcrumb {
    width: fit-content;
    max-width: 100%;
    justify-self: start;
    box-sizing: border-box;
}

.admin-analysis-overview,
.admin-product-analysis,
.admin-user-analysis,
.admin-inquiry-report-analysis {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 16px;
    align-items: start;
    width: 100%;
    max-width: 1280px;
    justify-self: center;
}

.admin-analysis-overview {
    max-width: none;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    grid-template-areas: none;
}

.admin-analysis-purchases,
.admin-analysis-completed,
.admin-analysis-sales { grid-area: auto; }

.admin-analysis-sales {
    width: 100%;
    max-width: none;
    justify-self: stretch;
}

@media (max-width: 1400px) {
    .admin-analysis-overview {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    .admin-analysis-sales {
        grid-column: 1 / -1;
        max-width: 760px;
        justify-self: center;
    }
}

.admin-product-analysis {
    max-width: 1500px;
    grid-template-areas:
        "title title"
        "category status"
        "ranking sales";
}

.admin-product-analysis > .admin-section-title { grid-area: title; }
.admin-product-category { grid-area: category; }
.admin-product-status { grid-area: status; }
.admin-product-ranking { grid-area: ranking; }
.admin-category-sales {
    grid-area: sales;
    width: 100%;
    max-width: 760px;
    justify-self: center;
}

.admin-product-ranking {
    max-width: none;
    justify-self: stretch;
}

@media (max-width: 1400px) {
    .admin-product-analysis {
        max-width: 1280px;
        grid-template-areas:
            "title title"
            "category status"
            "ranking ranking"
            "sales sales";
    }

    .admin-product-ranking {
        max-width: 1100px;
        justify-self: center;
    }

    .admin-user-analysis {
        max-width: 1280px;
    }

}

.admin-user-analysis {
    max-width: 1500px;
    grid-template-areas:
        "title title"
        "registration login"
        "rankings rankings";
}

.admin-user-analysis > .admin-section-title { grid-area: title; }
.admin-user-registration { grid-area: registration; }
.admin-user-login-activity { grid-area: login; }

.admin-user-ranking-grid {
    display: grid;
    grid-area: rankings;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 16px;
    min-width: 0;
}

.admin-user-ranking-grid > .admin-widget {
    width: 100%;
    max-width: none;
    min-width: 0;
    margin-bottom: 0;
    justify-self: stretch;
}

@media (max-width: 1400px) {
    .admin-user-ranking-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}

.admin-product-ranking,
.admin-user-purchase-ranking,
.admin-user-listing-ranking,
.admin-user-rating-ranking {
    width: 100%;
    max-width: 1100px;
    justify-self: center;
}

.admin-inquiry-report-analysis {
    grid-template-areas:
        "title title"
        "charts charts"
        "reasons reasons";
}

.admin-inquiry-report-analysis > .admin-section-title { grid-area: title; }
.admin-inquiry-report-analysis > .admin-widget-grid {
    grid-area: charts;
    grid-template-columns: repeat(2, minmax(0, 1fr));
}
.admin-report-reasons {
    grid-area: reasons;
    width: 100%;
    max-width: 1100px;
    justify-self: center;
}

.admin-analysis-overview > .admin-widget,
.admin-product-analysis > .admin-widget,
.admin-user-analysis > .admin-widget,
.admin-user-ranking-grid > .admin-widget,
.admin-inquiry-report-analysis .admin-widget-grid > .admin-widget,
.admin-report-reasons {
    min-width: 0;
    margin-bottom: 0;
}

@media (max-width: 1000px) {
    .main-container.admin-container .admin-main-content,
    .admin-analysis-overview,
    .admin-product-analysis,
    .admin-user-analysis,
    .admin-inquiry-report-analysis,
    .admin-inquiry-report-analysis > .admin-widget-grid {
        grid-template-columns: minmax(0, 1fr);
    }

    .admin-product-analysis {
        grid-template-areas:
            "title"
            "category"
            "status"
            "ranking"
            "sales";
    }

    .admin-user-analysis {
        grid-template-areas:
            "title"
            "registration"
            "login"
            "rankings";
    }

    .admin-user-ranking-grid {
        grid-template-columns: minmax(0, 1fr);
    }

    .admin-inquiry-report-analysis {
        grid-template-areas:
            "title"
            "charts"
            "reasons";
    }
}

@media (max-width: 768px) {
    .main-container.admin-container {
        padding: 14px 10px 100px;
    }

    .main-container.admin-container .admin-main-content {
        padding: 20px 16px;
    }
}

/* 月別お問い合わせ件数グラフ直下の数値サマリー */
.main-container.admin-container .inquiry-monthly-summary-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
    gap: 14px;
    padding: 20px 24px;
    background-color: #f8fbff;
    border-top: 1px solid #e2ebf5;
    border-bottom: 1px solid #e2ebf5;
    margin: 0;
}

.main-container.admin-container .inquiry-monthly-summary-card {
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

.main-container.admin-container .inquiry-monthly-summary-card-title {
    margin: 0;
    font-size: 11px;
    font-weight: 700;
    color: #64748b;
    text-transform: uppercase;
    letter-spacing: 0.05em;
}

.main-container.admin-container .inquiry-monthly-summary-card-value {
    margin: 0;
    font-size: 20px;
    font-weight: 800;
    color: #0f2942;
    line-height: 1.2;
    word-break: break-all;
}

.main-container.admin-container .inquiry-monthly-summary-card-value.placeholder {
    color: #cbd5e1;
    font-weight: 600;
}

.main-container.admin-container .inquiry-monthly-summary-card-amount {
    margin: 0;
    font-size: 16px;
    font-weight: 700;
    color: #1a3a5c;
}

.main-container.admin-container .inquiry-monthly-summary-card-amount.placeholder {
    color: #cbd5e1;
}

/* 月別通報件数グラフ直下の数値サマリー */
.main-container.admin-container .report-monthly-summary-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
    gap: 14px;
    padding: 20px 24px;
    background-color: #f8fbff;
    border-top: 1px solid #e2ebf5;
    border-bottom: 1px solid #e2ebf5;
    margin: 0;
}

.main-container.admin-container .report-monthly-summary-card {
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

.main-container.admin-container .report-monthly-summary-card-title {
    margin: 0;
    font-size: 11px;
    font-weight: 700;
    color: #64748b;
    text-transform: uppercase;
    letter-spacing: 0.05em;
}

.main-container.admin-container .report-monthly-summary-card-value {
    margin: 0;
    font-size: 20px;
    font-weight: 800;
    color: #0f2942;
    line-height: 1.2;
    word-break: break-all;
}

.main-container.admin-container .report-monthly-summary-card-value.placeholder {
    color: #cbd5e1;
    font-weight: 600;
}

.main-container.admin-container .report-monthly-summary-card-amount {
    margin: 0;
    font-size: 16px;
    font-weight: 700;
    color: #1a3a5c;
}

.main-container.admin-container .report-monthly-summary-card-amount.placeholder {
    color: #cbd5e1;
}

@media (max-width: 768px) {
    .main-container.admin-container .inquiry-monthly-summary-grid,
    .main-container.admin-container .report-monthly-summary-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
        padding: 14px 16px;
        gap: 12px;
    }

    .main-container.admin-container .inquiry-monthly-summary-card,
    .main-container.admin-container .report-monthly-summary-card {
        padding: 14px 16px;
        gap: 3px;
    }

    .main-container.admin-container .inquiry-monthly-summary-card-value,
    .main-container.admin-container .report-monthly-summary-card-value {
        font-size: 18px;
    }

    .main-container.admin-container .inquiry-monthly-summary-card-amount,
    .main-container.admin-container .report-monthly-summary-card-amount {
        font-size: 14px;
    }
}

/* お問い合わせ対応状況の数値サマリー */
.main-container.admin-container .inquiry-status-summary-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
    gap: 14px;
    padding: 20px 24px;
    background-color: #f8fbff;
    border-top: 1px solid #e2ebf5;
    border-bottom: 1px solid #e2ebf5;
    margin: 0;
}

.main-container.admin-container .inquiry-status-summary-card {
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

.main-container.admin-container .inquiry-status-summary-card-title {
    margin: 0;
    font-size: 11px;
    font-weight: 700;
    color: #64748b;
    text-transform: uppercase;
    letter-spacing: 0.05em;
}

.main-container.admin-container .inquiry-status-summary-card-value {
    margin: 0;
    font-size: 20px;
    font-weight: 800;
    color: #0f2942;
    line-height: 1.2;
    word-break: break-all;
}

.main-container.admin-container .inquiry-status-summary-card-value.placeholder {
    color: #cbd5e1;
    font-weight: 600;
}

/* 通報対応状況の数値サマリー */
.main-container.admin-container .report-status-summary-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
    gap: 14px;
    padding: 20px 24px;
    background-color: #f8fbff;
    border-top: 1px solid #e2ebf5;
    border-bottom: 1px solid #e2ebf5;
    margin: 0;
}

.main-container.admin-container .report-status-summary-card {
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

.main-container.admin-container .report-status-summary-card-title {
    margin: 0;
    font-size: 11px;
    font-weight: 700;
    color: #64748b;
    text-transform: uppercase;
    letter-spacing: 0.05em;
}

.main-container.admin-container .report-status-summary-card-value {
    margin: 0;
    font-size: 20px;
    font-weight: 800;
    color: #0f2942;
    line-height: 1.2;
    word-break: break-all;
}

.main-container.admin-container .report-status-summary-card-value.placeholder {
    color: #cbd5e1;
    font-weight: 600;
}

/* 通報理由ランキングの数値サマリー */
.main-container.admin-container .report-reason-summary-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
    gap: 14px;
    padding: 20px 24px;
    background-color: #f8fbff;
    border-top: 1px solid #e2ebf5;
    border-bottom: 1px solid #e2ebf5;
    margin: 0;
}

.main-container.admin-container .report-reason-summary-card {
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

.main-container.admin-container .report-reason-summary-card-title {
    margin: 0;
    font-size: 11px;
    font-weight: 700;
    color: #64748b;
    text-transform: uppercase;
    letter-spacing: 0.05em;
}

.main-container.admin-container .report-reason-summary-card-value {
    margin: 0;
    font-size: 20px;
    font-weight: 800;
    color: #0f2942;
    line-height: 1.2;
    word-break: break-all;
}

.main-container.admin-container .report-reason-summary-card-value.placeholder {
    color: #cbd5e1;
    font-weight: 600;
}

.main-container.admin-container .report-reason-summary-card-amount {
    margin: 0;
    font-size: 16px;
    font-weight: 700;
    color: #1a3a5c;
}

.main-container.admin-container .report-reason-summary-card-amount.placeholder {
    color: #cbd5e1;
}

@media (max-width: 768px) {
    .main-container.admin-container .inquiry-status-summary-grid,
    .main-container.admin-container .report-status-summary-grid,
    .main-container.admin-container .report-reason-summary-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
        padding: 14px 16px;
        gap: 12px;
    }

    .main-container.admin-container .inquiry-status-summary-card,
    .main-container.admin-container .report-status-summary-card,
    .main-container.admin-container .report-reason-summary-card {
        padding: 14px 16px;
        gap: 3px;
    }

    .main-container.admin-container .inquiry-status-summary-card-value,
    .main-container.admin-container .report-status-summary-card-value,
    .main-container.admin-container .report-reason-summary-card-value {
        font-size: 18px;
    }

    .main-container.admin-container .report-reason-summary-card-amount {
        font-size: 14px;
    }
}

/* カテゴリー別出品数の数値サマリー */
.main-container.admin-container .category-listing-summary-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
    gap: 14px;
    padding: 20px 24px;
    background-color: #f8fbff;
    border-top: 1px solid #e2ebf5;
    border-bottom: 1px solid #e2ebf5;
    margin: 0;
}

.main-container.admin-container .category-listing-summary-card {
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

.main-container.admin-container .category-listing-summary-card-title {
    margin: 0;
    font-size: 11px;
    font-weight: 700;
    color: #64748b;
    text-transform: uppercase;
    letter-spacing: 0.05em;
}

.main-container.admin-container .category-listing-summary-card-value {
    margin: 0;
    font-size: 20px;
    font-weight: 800;
    color: #0f2942;
    line-height: 1.2;
    word-break: break-all;
}

.main-container.admin-container .category-listing-summary-card-value.placeholder {
    color: #cbd5e1;
    font-weight: 600;
}

.main-container.admin-container .category-listing-summary-card-amount {
    margin: 0;
    font-size: 16px;
    font-weight: 700;
    color: #1a3a5c;
}

.main-container.admin-container .category-listing-summary-card-amount.placeholder {
    color: #cbd5e1;
}

/* 商品の販売状況の数値サマリー */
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

@media (max-width: 768px) {
    .main-container.admin-container .category-listing-summary-grid,
    .main-container.admin-container .sales-status-summary-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
        padding: 14px 16px;
        gap: 12px;
    }

    .main-container.admin-container .category-listing-summary-card,
    .main-container.admin-container .sales-status-summary-card {
        padding: 14px 16px;
        gap: 3px;
    }

    .main-container.admin-container .category-listing-summary-card-value,
    .main-container.admin-container .sales-status-summary-card-value {
        font-size: 18px;
    }

    .main-container.admin-container .category-listing-summary-card-amount,
    .main-container.admin-container .sales-status-summary-card-amount {
        font-size: 14px;
    }
}

/* 商品別売上ランキング TOP10 の数値サマリー */
.main-container.admin-container .product-ranking-summary-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
    gap: 14px;
    padding: 20px 24px;
    background-color: #f8fbff;
    border-top: 1px solid #e2ebf5;
    border-bottom: 1px solid #e2ebf5;
    margin: 0;
}

.main-container.admin-container .product-ranking-summary-card {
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

.main-container.admin-container .product-ranking-summary-card-title {
    margin: 0;
    font-size: 11px;
    font-weight: 700;
    color: #64748b;
    text-transform: uppercase;
    letter-spacing: 0.05em;
}

.main-container.admin-container .product-ranking-summary-card-value {
    margin: 0;
    font-size: 20px;
    font-weight: 800;
    color: #0f2942;
    line-height: 1.2;
    word-break: break-all;
}

.main-container.admin-container .product-ranking-summary-card-value.placeholder {
    color: #cbd5e1;
    font-weight: 600;
}

.main-container.admin-container .product-ranking-summary-card-amount {
    margin: 0;
    font-size: 16px;
    font-weight: 700;
    color: #1a3a5c;
}

.main-container.admin-container .product-ranking-summary-card-amount.placeholder {
    color: #cbd5e1;
}

/* 月別ユーザー登録推移の数値サマリー */
.main-container.admin-container .user-registration-summary-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
    gap: 14px;
    padding: 20px 24px;
    background-color: #f8fbff;
    border-top: 1px solid #e2ebf5;
    border-bottom: 1px solid #e2ebf5;
    margin: 0;
}

.main-container.admin-container .user-registration-summary-card {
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

.main-container.admin-container .user-registration-summary-card-title {
    margin: 0;
    font-size: 11px;
    font-weight: 700;
    color: #64748b;
    text-transform: uppercase;
    letter-spacing: 0.05em;
}

.main-container.admin-container .user-registration-summary-card-value {
    margin: 0;
    font-size: 20px;
    font-weight: 800;
    color: #0f2942;
    line-height: 1.2;
    word-break: break-all;
}

.main-container.admin-container .user-registration-summary-card-value.placeholder {
    color: #cbd5e1;
    font-weight: 600;
}

.main-container.admin-container .user-registration-summary-card-amount {
    margin: 0;
    font-size: 16px;
    font-weight: 700;
    color: #1a3a5c;
}

.main-container.admin-container .user-registration-summary-card-amount.placeholder {
    color: #cbd5e1;
}

/* 月別ログイン活動状況の数値サマリー */
.main-container.admin-container .login-activity-summary-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
    gap: 14px;
    padding: 20px 24px;
    background-color: #f8fbff;
    border-top: 1px solid #e2ebf5;
    border-bottom: 1px solid #e2ebf5;
    margin: 0;
}

.main-container.admin-container .login-activity-summary-card {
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

.main-container.admin-container .login-activity-summary-card-title {
    margin: 0;
    font-size: 11px;
    font-weight: 700;
    color: #64748b;
    text-transform: uppercase;
    letter-spacing: 0.05em;
}

.main-container.admin-container .login-activity-summary-card-value {
    margin: 0;
    font-size: 20px;
    font-weight: 800;
    color: #0f2942;
    line-height: 1.2;
    word-break: break-all;
}

.main-container.admin-container .login-activity-summary-card-value.placeholder {
    color: #cbd5e1;
    font-weight: 600;
}

@media (max-width: 768px) {
    .main-container.admin-container .product-ranking-summary-grid,
    .main-container.admin-container .user-registration-summary-grid,
    .main-container.admin-container .login-activity-summary-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
        padding: 14px 16px;
        gap: 12px;
    }

    .main-container.admin-container .product-ranking-summary-card,
    .main-container.admin-container .user-registration-summary-card,
    .main-container.admin-container .login-activity-summary-card {
        padding: 14px 16px;
        gap: 3px;
    }

    .main-container.admin-container .product-ranking-summary-card-value,
    .main-container.admin-container .user-registration-summary-card-value,
    .main-container.admin-container .login-activity-summary-card-value {
        font-size: 18px;
    }
}

/* ユーザー別購入回数ランキング TOP10 の数値サマリー */
.main-container.admin-container .user-purchase-summary-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
    gap: 14px;
    padding: 20px 24px;
    background-color: #f8fbff;
    border-top: 1px solid #e2ebf5;
    border-bottom: 1px solid #e2ebf5;
    margin: 0;
}

.main-container.admin-container .user-purchase-summary-card {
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

.main-container.admin-container .user-purchase-summary-card-title {
    margin: 0;
    font-size: 11px;
    font-weight: 700;
    color: #64748b;
    text-transform: uppercase;
    letter-spacing: 0.05em;
}

.main-container.admin-container .user-purchase-summary-card-value {
    margin: 0;
    font-size: 20px;
    font-weight: 800;
    color: #0f2942;
    line-height: 1.2;
    word-break: break-all;
}

.main-container.admin-container .user-purchase-summary-card-value.placeholder {
    color: #cbd5e1;
    font-weight: 600;
}

.main-container.admin-container .user-purchase-summary-card-amount {
    margin: 0;
    font-size: 16px;
    font-weight: 700;
    color: #1a3a5c;
}

.main-container.admin-container .user-purchase-summary-card-amount.placeholder {
    color: #cbd5e1;
}

@media (max-width: 768px) {
    .main-container.admin-container .product-ranking-summary-grid,
    .main-container.admin-container .user-registration-summary-grid,
    .main-container.admin-container .login-activity-summary-grid,
    .main-container.admin-container .user-purchase-summary-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
        padding: 14px 16px;
        gap: 12px;
    }

    .main-container.admin-container .product-ranking-summary-card,
    .main-container.admin-container .user-registration-summary-card,
    .main-container.admin-container .login-activity-summary-card,
    .main-container.admin-container .user-purchase-summary-card {
        padding: 14px 16px;
        gap: 3px;
    }

    .main-container.admin-container .product-ranking-summary-card-value,
    .main-container.admin-container .user-registration-summary-card-value,
    .main-container.admin-container .login-activity-summary-card-value,
    .main-container.admin-container .user-purchase-summary-card-value {
        font-size: 18px;
    }

    .main-container.admin-container .product-ranking-summary-card-amount,
    .main-container.admin-container .user-purchase-summary-card-amount {
        font-size: 14px;
    }
}

/* ユーザー別出品数ランキング TOP10 の数値サマリー */
.main-container.admin-container .user-listing-summary-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
    gap: 14px;
    padding: 20px 24px;
    background-color: #f8fbff;
    border-top: 1px solid #e2ebf5;
    border-bottom: 1px solid #e2ebf5;
    margin: 0;
}

.main-container.admin-container .user-listing-summary-card {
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

.main-container.admin-container .user-listing-summary-card-title {
    margin: 0;
    font-size: 11px;
    font-weight: 700;
    color: #64748b;
    text-transform: uppercase;
    letter-spacing: 0.05em;
}

.main-container.admin-container .user-listing-summary-card-value {
    margin: 0;
    font-size: 20px;
    font-weight: 800;
    color: #0f2942;
    line-height: 1.2;
    word-break: break-all;
}

.main-container.admin-container .user-listing-summary-card-value.placeholder {
    color: #cbd5e1;
    font-weight: 600;
}

.main-container.admin-container .user-listing-summary-card-amount {
    margin: 0;
    font-size: 16px;
    font-weight: 700;
    color: #1a3a5c;
}

.main-container.admin-container .user-listing-summary-card-amount.placeholder {
    color: #cbd5e1;
}

@media (max-width: 768px) {
    .main-container.admin-container .product-ranking-summary-grid,
    .main-container.admin-container .user-registration-summary-grid,
    .main-container.admin-container .login-activity-summary-grid,
    .main-container.admin-container .user-purchase-summary-grid,
    .main-container.admin-container .user-listing-summary-grid,
    .main-container.admin-container .user-rating-summary-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
        padding: 14px 16px;
        gap: 12px;
    }

    .main-container.admin-container .product-ranking-summary-card,
    .main-container.admin-container .user-registration-summary-card,
    .main-container.admin-container .login-activity-summary-card,
    .main-container.admin-container .user-purchase-summary-card,
    .main-container.admin-container .user-listing-summary-card,
    .main-container.admin-container .user-rating-summary-card {
        padding: 14px 16px;
        gap: 3px;
    }

    .main-container.admin-container .product-ranking-summary-card-value,
    .main-container.admin-container .user-registration-summary-card-value,
    .main-container.admin-container .login-activity-summary-card-value,
    .main-container.admin-container .user-purchase-summary-card-value,
    .main-container.admin-container .user-listing-summary-card-value,
    .main-container.admin-container .user-rating-summary-card-value {
        font-size: 18px;
    }

    .main-container.admin-container .product-ranking-summary-card-amount,
    .user-purchase-summary-card-amount,
    .user-listing-summary-card-amount,
    .user-rating-summary-card-amount {
        font-size: 14px;
    }
}

/* ユーザー別平均評価ランキング TOP10 の数値サマリー */
.main-container.admin-container .user-rating-summary-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
    gap: 14px;
    padding: 20px 24px;
    background-color: #f8fbff;
    border-top: 1px solid #e2ebf5;
    border-bottom: 1px solid #e2ebf5;
    margin: 0;
}

.main-container.admin-container .user-rating-summary-card {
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

.main-container.admin-container .user-rating-summary-card-title {
    margin: 0;
    font-size: 11px;
    font-weight: 700;
    color: #64748b;
    text-transform: uppercase;
    letter-spacing: 0.05em;
}

.main-container.admin-container .user-rating-summary-card-value {
    margin: 0;
    font-size: 20px;
    font-weight: 800;
    color: #0f2942;
    line-height: 1.2;
    word-break: break-all;
}

.main-container.admin-container .user-rating-summary-card-value.placeholder {
    color: #cbd5e1;
    font-weight: 600;
}

.main-container.admin-container .user-rating-summary-card-amount {
    margin: 0;
    font-size: 16px;
    font-weight: 700;
    color: #1a3a5c;
}

.main-container.admin-container .user-rating-summary-card-amount.placeholder {
    color: #cbd5e1;
}
}
</style>

<main class="main-container admin-container">
    <div class="admin-layout">
        <?php require __DIR__ . '/includes/admin-sidebar.php'; ?>
        <div class="admin-main-content">

    <h1 class="admin-page-title">統計・分析</h1>

    <nav class="admin-breadcrumb">
        <a href="index.php">ホーム</a>
        <span class="admin-breadcrumb-separator">›</span>
        <span>統計・分析</span>
    </nav>

    <div class="admin-analysis-overview">
    <!-- 月別購入件数（折れ線グラフ） -->
    <section class="admin-widget admin-analysis-purchases">
        <h2 class="admin-widget-title">月別購入件数</h2>
        <div class="admin-chart-container" style="position: relative; height: 300px;">
            <canvas id="purchaseCountChart"></canvas>
        </div>

        <!-- 数値サマリー -->
        <div class="purchase-count-summary-grid">
            <div class="purchase-count-summary-card">
                <h3 class="purchase-count-summary-card-title">合計購入件数</h3>
                <p id="purchase-count-summary-total" class="purchase-count-summary-card-value placeholder">―件</p>
            </div>
            <div class="purchase-count-summary-card">
                <h3 class="purchase-count-summary-card-title">月平均購入件数</h3>
                <p id="purchase-count-summary-average" class="purchase-count-summary-card-value placeholder">―件</p>
            </div>
            <div class="purchase-count-summary-card">
                <h3 class="purchase-count-summary-card-title">最多購入月</h3>
                <p id="purchase-count-summary-max-month" class="purchase-count-summary-card-value placeholder">―</p>
                <p id="purchase-count-summary-max-count" class="purchase-count-summary-card-amount placeholder">0件</p>
            </div>
        </div>
    </section>

    <!-- 月別取引完了件数（折れ線グラフ） -->
    <section class="admin-widget admin-analysis-completed">
        <h2 class="admin-widget-title">月別取引完了件数</h2>
        <div class="admin-chart-container" style="position: relative; height: 300px;">
            <canvas id="completedCountChart"></canvas>
        </div>

        <!-- 数値サマリー -->
        <div class="completed-count-summary-grid">
            <div class="completed-count-summary-card">
                <h3 class="completed-count-summary-card-title">合計完了件数</h3>
                <p id="completed-count-summary-total" class="completed-count-summary-card-value placeholder">―件</p>
            </div>
            <div class="completed-count-summary-card">
                <h3 class="completed-count-summary-card-title">月平均完了件数</h3>
                <p id="completed-count-summary-average" class="completed-count-summary-card-value placeholder">―件</p>
            </div>
            <div class="completed-count-summary-card">
                <h3 class="completed-count-summary-card-title">最多完了月</h3>
                <p id="completed-count-summary-max-month" class="completed-count-summary-card-value placeholder">―</p>
                <p id="completed-count-summary-max-count" class="completed-count-summary-card-amount placeholder">0件</p>
            </div>
        </div>
    </section>

    <!-- 月別売上金額（棒グラフ） -->
    <section class="admin-widget admin-analysis-sales">
        <h2 class="admin-widget-title">月別売上金額</h2>
        <div class="admin-chart-container" style="position: relative; height: 300px;">
            <canvas id="salesAmountChart"></canvas>
        </div>

        <!-- 数値サマリー -->
        <div class="sales-amount-summary-grid">
            <div class="sales-amount-summary-card">
                <h3 class="sales-amount-summary-card-title">合計売上額</h3>
                <p id="sales-amount-summary-total" class="sales-amount-summary-card-value placeholder">―円</p>
            </div>
            <div class="sales-amount-summary-card">
                <h3 class="sales-amount-summary-card-title">月平均売上額</h3>
                <p id="sales-amount-summary-average" class="sales-amount-summary-card-value placeholder">―円</p>
            </div>
            <div class="sales-amount-summary-card">
                <h3 class="sales-amount-summary-card-title">最高売上月</h3>
                <p id="sales-amount-summary-max-month" class="sales-amount-summary-card-value placeholder">―</p>
                <p id="sales-amount-summary-max-amount" class="sales-amount-summary-card-amount placeholder">0円</p>
            </div>
        </div>
    </section>
    </div>

    <!-- 商品分析 -->
    <section class="admin-product-analysis">
        <h2 class="admin-section-title">商品分析</h2>

        <!-- カテゴリー別出品数（円グラフ） -->
        <section class="admin-widget admin-product-category">
            <h2 class="admin-widget-title">カテゴリー別出品数</h2>
            <div class="admin-chart-container" style="position: relative; height: 300px;">
                <canvas id="categoryListingChart"></canvas>
            </div>

            <!-- 数値サマリー -->
            <div class="category-listing-summary-grid">
                <div class="category-listing-summary-card">
                    <h3 class="category-listing-summary-card-title">合計出品数</h3>
                    <p id="category-listing-summary-total" class="category-listing-summary-card-value placeholder">―点</p>
                </div>
                <div class="category-listing-summary-card">
                    <h3 class="category-listing-summary-card-title">出品最多カテゴリ</h3>
                    <p id="category-listing-summary-top-category" class="category-listing-summary-card-value placeholder">―</p>
                    <p id="category-listing-summary-top-count" class="category-listing-summary-card-amount placeholder">0点</p>
                </div>
                <div class="category-listing-summary-card">
                    <h3 class="category-listing-summary-card-title">対象カテゴリ数</h3>
                    <p id="category-listing-summary-count" class="category-listing-summary-card-value placeholder">―カテゴリ</p>
                </div>
            </div>
        </section>

        <!-- 商品の販売状況（ドーナツグラフ） -->
        <section class="admin-widget admin-product-status">
            <h2 class="admin-widget-title">商品の販売状況</h2>
            <div class="admin-chart-container" style="position: relative; height: 300px;">
                <canvas id="salesStatusChart"></canvas>
            </div>

            <!-- 数値サマリー -->
            <div class="sales-status-summary-grid">
                <div class="sales-status-summary-card">
                    <h3 class="sales-status-summary-card-title">合計商品数</h3>
                    <p id="sales-status-summary-total" class="sales-status-summary-card-value placeholder">―点</p>
                </div>
                <div class="sales-status-summary-card">
                    <h3 class="sales-status-summary-card-title">販売中件数</h3>
                    <p id="sales-status-summary-active" class="sales-status-summary-card-value placeholder">―点</p>
                </div>
                <div class="sales-status-summary-card">
                    <h3 class="sales-status-summary-card-title">出品停止件数</h3>
                    <p id="sales-status-summary-inactive" class="sales-status-summary-card-value placeholder">―点</p>
                </div>
                <div class="sales-status-summary-card">
                    <h3 class="sales-status-summary-card-title">売却済み件数</h3>
                    <p id="sales-status-summary-sold" class="sales-status-summary-card-value placeholder">―点</p>
                </div>
                <div class="sales-status-summary-card">
                    <h3 class="sales-status-summary-card-title">対象状態数</h3>
                    <p id="sales-status-summary-items" class="sales-status-summary-card-value placeholder">―状態</p>
                </div>
            </div>
        </section>

        <!-- 商品別売上ランキング TOP10（横棒グラフ＋一覧） -->
        <section class="admin-widget admin-product-ranking">
            <h2 class="admin-widget-title">商品別売上ランキング TOP10</h2>
            <div class="admin-chart-container" style="position: relative; height: 400px;">
                <canvas id="productRankingChart"></canvas>
            </div>

            <!-- 数値サマリー -->
            <div class="product-ranking-summary-grid">
                <div class="product-ranking-summary-card">
                    <h3 class="product-ranking-summary-card-title">TOP10合計売上額</h3>
                    <p id="product-ranking-summary-total" class="product-ranking-summary-card-value placeholder">―円</p>
                </div>
                <div class="product-ranking-summary-card">
                    <h3 class="product-ranking-summary-card-title">売上最多商品</h3>
                    <p id="product-ranking-summary-top-product" class="product-ranking-summary-card-value placeholder">―</p>
                    <p id="product-ranking-summary-top-amount" class="product-ranking-summary-card-amount placeholder">0円</p>
                </div>
                <div class="product-ranking-summary-card">
                    <h3 class="product-ranking-summary-card-title">対象商品数</h3>
                    <p id="product-ranking-summary-count" class="product-ranking-summary-card-value placeholder">―件</p>
                </div>
            </div>

            <table class="admin-product-ranking-table">
                <thead>
                    <tr>
                        <th>順位</th>
                        <th>商品名</th>
                        <th>カテゴリー</th>
                        <th>購入件数</th>
                        <th>売上金額</th>
                    </tr>
                </thead>
                <tbody id="productRankingTableBody">
                </tbody>
            </table>
        </section>

        <!-- カテゴリー別売上金額（横棒グラフ） -->
        <section class="admin-widget admin-category-sales">
            <h2 class="admin-widget-title">カテゴリー別売上金額</h2>
            <div class="admin-chart-container" style="position: relative; height: 300px;">
                <canvas id="categorySalesChart"></canvas>
            </div>

            <!-- 数値サマリー -->
            <div class="category-sales-summary-grid">
                <div class="category-sales-summary-card">
                    <h3 class="category-sales-summary-card-title">合計売上額</h3>
                    <p id="category-sales-summary-total" class="category-sales-summary-card-value placeholder">―円</p>
                </div>
                <div class="category-sales-summary-card">
                    <h3 class="category-sales-summary-card-title">売上最多カテゴリ</h3>
                    <p id="category-sales-summary-top-category" class="category-sales-summary-card-value placeholder">―</p>
                    <p id="category-sales-summary-top-amount" class="category-sales-summary-card-amount placeholder">0円</p>
                </div>
            </div>
        </section>
    </section>

    <!-- ユーザー分析 -->
    <section class="admin-user-analysis">
        <h2 class="admin-section-title">ユーザー分析</h2>

        <!-- 月別ユーザー登録推移（折れ線グラフ、一般ユーザーのみ） -->
        <section class="admin-widget admin-user-registration">
            <h2 class="admin-widget-title">月別ユーザー登録推移（一般ユーザー）</h2>
            <div class="admin-chart-container" style="position: relative; height: 300px;">
                <canvas id="userRegistrationCountChart"></canvas>
            </div>

            <!-- 数値サマリー -->
            <div class="user-registration-summary-grid">
                <div class="user-registration-summary-card">
                    <h3 class="user-registration-summary-card-title">合計登録数</h3>
                    <p id="user-registration-summary-total" class="user-registration-summary-card-value placeholder">―人</p>
                </div>
                <div class="user-registration-summary-card">
                    <h3 class="user-registration-summary-card-title">月平均登録数</h3>
                    <p id="user-registration-summary-average" class="user-registration-summary-card-value placeholder">―人</p>
                </div>
                <div class="user-registration-summary-card">
                    <h3 class="user-registration-summary-card-title">最多登録月</h3>
                    <p id="user-registration-summary-max-month" class="user-registration-summary-card-value placeholder">―</p>
                    <p id="user-registration-summary-max-count" class="user-registration-summary-card-amount placeholder">0人</p>
                </div>
                <div class="user-registration-summary-card">
                    <h3 class="user-registration-summary-card-title">対象月数</h3>
                    <p id="user-registration-summary-months" class="user-registration-summary-card-value placeholder">―か月</p>
                </div>
            </div>
        </section>

        <!-- 月別ログイン活動状況（成功・失敗2系列、折れ線グラフ） -->
        <section class="admin-widget admin-user-login-activity">
            <h2 class="admin-widget-title">月別ログイン活動状況</h2>
            <div class="admin-chart-container" style="position: relative; height: 300px;">
                <canvas id="loginActivityChart"></canvas>
            </div>

            <!-- 数値サマリー -->
            <div class="login-activity-summary-grid">
                <div class="login-activity-summary-card">
                    <h3 class="login-activity-summary-card-title">合計ログイン成功数</h3>
                    <p id="login-activity-summary-success" class="login-activity-summary-card-value placeholder">―回</p>
                </div>
                <div class="login-activity-summary-card">
                    <h3 class="login-activity-summary-card-title">合計ログイン失敗数</h3>
                    <p id="login-activity-summary-fail" class="login-activity-summary-card-value placeholder">―回</p>
                </div>
                <div class="login-activity-summary-card">
                    <h3 class="login-activity-summary-card-title">ログイン成功率</h3>
                    <p id="login-activity-summary-rate" class="login-activity-summary-card-value placeholder">―％</p>
                </div>
                <div class="login-activity-summary-card">
                    <h3 class="login-activity-summary-card-title">対象月数</h3>
                    <p id="login-activity-summary-months" class="login-activity-summary-card-value placeholder">―か月</p>
                </div>
            </div>
        </section>

        <div class="admin-user-ranking-grid">
        <!-- ユーザー別購入回数ランキング TOP10（横棒グラフ＋一覧） -->
        <section class="admin-widget admin-user-purchase-ranking">
            <h2 class="admin-widget-title">ユーザー別購入回数ランキング TOP10</h2>
            <div class="admin-chart-container" style="position: relative; height: 400px;">
                <canvas id="userPurchaseRankingChart"></canvas>
            </div>

            <!-- 数値サマリー -->
            <div class="user-purchase-summary-grid">
                <div class="user-purchase-summary-card">
                    <h3 class="user-purchase-summary-card-title">TOP10合計購入件数</h3>
                    <p id="user-purchase-summary-total" class="user-purchase-summary-card-value placeholder">―件</p>
                </div>
                <div class="user-purchase-summary-card">
                    <h3 class="user-purchase-summary-card-title">購入最多ユーザー</h3>
                    <p id="user-purchase-summary-top-user" class="user-purchase-summary-card-value placeholder">―</p>
                    <p id="user-purchase-summary-top-count" class="user-purchase-summary-card-amount placeholder">0件</p>
                </div>
                <div class="user-purchase-summary-card">
                    <h3 class="user-purchase-summary-card-title">対象ユーザー数</h3>
                    <p id="user-purchase-summary-count" class="user-purchase-summary-card-value placeholder">―人</p>
                </div>
            </div>

            <table class="admin-user-ranking-table">
                <thead>
                    <tr>
                        <th>順位</th>
                        <th>ユーザー名</th>
                        <th>購入件数</th>
                    </tr>
                </thead>
                <tbody id="userPurchaseRankingTableBody">
                </tbody>
            </table>
        </section>

        <!-- ユーザー別出品数ランキング TOP10（横棒グラフ＋一覧） -->
        <section class="admin-widget admin-user-listing-ranking">
            <h2 class="admin-widget-title">ユーザー別出品数ランキング TOP10</h2>
            <div class="admin-chart-container" style="position: relative; height: 400px;">
                <canvas id="userListingRankingChart"></canvas>
            </div>

            <!-- 数値サマリー -->
            <div class="user-listing-summary-grid">
                <div class="user-listing-summary-card">
                    <h3 class="user-listing-summary-card-title">TOP10合計出品数</h3>
                    <p id="user-listing-summary-total" class="user-listing-summary-card-value placeholder">―点</p>
                </div>
                <div class="user-listing-summary-card">
                    <h3 class="user-listing-summary-card-title">出品最多ユーザー</h3>
                    <p id="user-listing-summary-top-user" class="user-listing-summary-card-value placeholder">―</p>
                    <p id="user-listing-summary-top-count" class="user-listing-summary-card-amount placeholder">0点</p>
                </div>
                <div class="user-listing-summary-card">
                    <h3 class="user-listing-summary-card-title">対象ユーザー数</h3>
                    <p id="user-listing-summary-count" class="user-listing-summary-card-value placeholder">―人</p>
                </div>
            </div>

            <table class="admin-user-ranking-table">
                <thead>
                    <tr>
                        <th>順位</th>
                        <th>ユーザー名</th>
                        <th>出品件数（合計）</th>
                        <th>販売中</th>
                        <th>出品停止</th>
                        <th>売却済み</th>
                    </tr>
                </thead>
                <tbody id="userListingRankingTableBody">
                </tbody>
            </table>
        </section>

        <!-- ユーザー別平均評価ランキング TOP10（横棒グラフ＋一覧） -->
        <section class="admin-widget admin-user-rating-ranking">
            <h2 class="admin-widget-title">ユーザー別平均評価ランキング TOP10</h2>
            <div class="admin-chart-container" style="position: relative; height: 400px;">
                <canvas id="userRatingRankingChart"></canvas>
            </div>

            <!-- 数値サマリー -->
            <div class="user-rating-summary-grid">
                <div class="user-rating-summary-card">
                    <h3 class="user-rating-summary-card-title">TOP10合計レビュー件数</h3>
                    <p id="user-rating-summary-total" class="user-rating-summary-card-value placeholder">―件</p>
                </div>
                <div class="user-rating-summary-card">
                    <h3 class="user-rating-summary-card-title">評価最高ユーザー名</h3>
                    <p id="user-rating-summary-top-user" class="user-rating-summary-card-value placeholder">―</p>
                </div>
                <div class="user-rating-summary-card">
                    <h3 class="user-rating-summary-card-title">最高平均評価</h3>
                    <p id="user-rating-summary-top-rating" class="user-rating-summary-card-value placeholder">―点</p>
                </div>
                <div class="user-rating-summary-card">
                    <h3 class="user-rating-summary-card-title">対象ユーザー数</h3>
                    <p id="user-rating-summary-count" class="user-rating-summary-card-value placeholder">―人</p>
                </div>
            </div>

            <table class="admin-user-ranking-table">
                <thead>
                    <tr>
                        <th>順位</th>
                        <th>ユーザー名</th>
                        <th>レビュー件数</th>
                        <th>平均評価</th>
                    </tr>
                </thead>
                <tbody id="userRatingRankingTableBody">
                </tbody>
            </table>
        </section>
        </div>
    </section>

    <!-- お問い合わせ・通報分析 -->
    <section class="admin-inquiry-report-analysis">
        <h2 class="admin-section-title">お問い合わせ・通報分析</h2>

        <div class="admin-widget-grid">
            <!-- 月別お問い合わせ件数（折れ線グラフ） -->
            <section class="admin-widget">
                <h2 class="admin-widget-title">月別お問い合わせ件数</h2>
                <div class="admin-chart-container" style="position: relative; height: 300px;">
                    <canvas id="inquiryMonthlyChart"></canvas>
                </div>

                <!-- 数値サマリー -->
                <div class="inquiry-monthly-summary-grid">
                    <div class="inquiry-monthly-summary-card">
                        <h3 class="inquiry-monthly-summary-card-title">お問い合わせ総数</h3>
                        <p id="inquiry-monthly-summary-total" class="inquiry-monthly-summary-card-value placeholder">―件</p>
                    </div>
                    <div class="inquiry-monthly-summary-card">
                        <h3 class="inquiry-monthly-summary-card-title">月平均お問い合わせ数</h3>
                        <p id="inquiry-monthly-summary-average" class="inquiry-monthly-summary-card-value placeholder">―件</p>
                    </div>
                    <div class="inquiry-monthly-summary-card">
                        <h3 class="inquiry-monthly-summary-card-title">最高お問い合わせ月</h3>
                        <p id="inquiry-monthly-summary-max-month" class="inquiry-monthly-summary-card-value placeholder">―</p>
                        <p id="inquiry-monthly-summary-max-count" class="inquiry-monthly-summary-card-amount placeholder">0件</p>
                    </div>
                    <div class="inquiry-monthly-summary-card">
                        <h3 class="inquiry-monthly-summary-card-title">最低お問い合わせ月</h3>
                        <p id="inquiry-monthly-summary-min-month" class="inquiry-monthly-summary-card-value placeholder">―</p>
                        <p id="inquiry-monthly-summary-min-count" class="inquiry-monthly-summary-card-amount placeholder">0件</p>
                    </div>
                    <div class="inquiry-monthly-summary-card">
                        <h3 class="inquiry-monthly-summary-card-title">対象月数</h3>
                        <p id="inquiry-monthly-summary-months" class="inquiry-monthly-summary-card-value placeholder">―か月</p>
                    </div>
                </div>
            </section>

            <!-- お問い合わせ対応状況（ドーナツグラフ） -->
            <section class="admin-widget">
                <h2 class="admin-widget-title">お問い合わせ対応状況</h2>
                <div class="admin-chart-container" style="position: relative; height: 300px;">
                    <canvas id="inquiryStatusChart"></canvas>
                </div>

                <!-- 数値サマリー -->
                <div class="inquiry-status-summary-grid">
                    <div class="inquiry-status-summary-card">
                        <h3 class="inquiry-status-summary-card-title">お問い合わせ総数</h3>
                        <p id="inquiry-status-summary-total" class="inquiry-status-summary-card-value placeholder">―件</p>
                    </div>
                    <div class="inquiry-status-summary-card">
                        <h3 class="inquiry-status-summary-card-title">未対応件数</h3>
                        <p id="inquiry-status-summary-pending" class="inquiry-status-summary-card-value placeholder">―件</p>
                    </div>
                    <div class="inquiry-status-summary-card">
                        <h3 class="inquiry-status-summary-card-title">対応済み件数</h3>
                        <p id="inquiry-status-summary-resolved" class="inquiry-status-summary-card-value placeholder">―件</p>
                    </div>
                    <div class="inquiry-status-summary-card">
                        <h3 class="inquiry-status-summary-card-title">未対応率</h3>
                        <p id="inquiry-status-summary-rate" class="inquiry-status-summary-card-value placeholder">―%</p>
                    </div>
                </div>
            </section>

            <!-- 月別通報件数（折れ線グラフ） -->
            <section class="admin-widget">
                <h2 class="admin-widget-title">月別通報件数</h2>
                <div class="admin-chart-container" style="position: relative; height: 300px;">
                    <canvas id="reportMonthlyChart"></canvas>
                </div>

                <!-- 数値サマリー -->
                <div class="report-monthly-summary-grid">
                    <div class="report-monthly-summary-card">
                        <h3 class="report-monthly-summary-card-title">通報総数</h3>
                        <p id="report-monthly-summary-total" class="report-monthly-summary-card-value placeholder">―件</p>
                    </div>
                    <div class="report-monthly-summary-card">
                        <h3 class="report-monthly-summary-card-title">月平均通報数</h3>
                        <p id="report-monthly-summary-average" class="report-monthly-summary-card-value placeholder">―件</p>
                    </div>
                    <div class="report-monthly-summary-card">
                        <h3 class="report-monthly-summary-card-title">最高通報月</h3>
                        <p id="report-monthly-summary-max-month" class="report-monthly-summary-card-value placeholder">―</p>
                        <p id="report-monthly-summary-max-count" class="report-monthly-summary-card-amount placeholder">0件</p>
                    </div>
                    <div class="report-monthly-summary-card">
                        <h3 class="report-monthly-summary-card-title">最低通報月</h3>
                        <p id="report-monthly-summary-min-month" class="report-monthly-summary-card-value placeholder">―</p>
                        <p id="report-monthly-summary-min-count" class="report-monthly-summary-card-amount placeholder">0件</p>
                    </div>
                    <div class="report-monthly-summary-card">
                        <h3 class="report-monthly-summary-card-title">対象月数</h3>
                        <p id="report-monthly-summary-months" class="report-monthly-summary-card-value placeholder">―か月</p>
                    </div>
                </div>
            </section>

            <!-- 通報対応状況（ドーナツグラフ） -->
            <section class="admin-widget">
                <h2 class="admin-widget-title">通報対応状況</h2>
                <div class="admin-chart-container" style="position: relative; height: 300px;">
                    <canvas id="reportStatusChart"></canvas>
                </div>

                <!-- 数値サマリー -->
                <div class="report-status-summary-grid">
                    <div class="report-status-summary-card">
                        <h3 class="report-status-summary-card-title">通報総数</h3>
                        <p id="report-status-summary-total" class="report-status-summary-card-value placeholder">―件</p>
                    </div>
                    <div class="report-status-summary-card">
                        <h3 class="report-status-summary-card-title">未対応件数</h3>
                        <p id="report-status-summary-pending" class="report-status-summary-card-value placeholder">―件</p>
                    </div>
                    <div class="report-status-summary-card">
                        <h3 class="report-status-summary-card-title">対応済み件数</h3>
                        <p id="report-status-summary-resolved" class="report-status-summary-card-value placeholder">―件</p>
                    </div>
                    <div class="report-status-summary-card">
                        <h3 class="report-status-summary-card-title">却下件数</h3>
                        <p id="report-status-summary-rejected" class="report-status-summary-card-value placeholder">―件</p>
                    </div>
                    <div class="report-status-summary-card">
                        <h3 class="report-status-summary-card-title">未対応率</h3>
                        <p id="report-status-summary-rate" class="report-status-summary-card-value placeholder">―%</p>
                    </div>
                </div>
            </section>
        </div>

        <!-- 通報理由ランキング TOP10（横棒グラフ） -->
        <section class="admin-widget admin-report-reasons">
            <h2 class="admin-widget-title">通報理由ランキング TOP10</h2>
            <div class="admin-chart-container" style="position: relative; height: 400px;">
                <canvas id="reportReasonChart"></canvas>
            </div>

            <!-- 数値サマリー -->
            <div class="report-reason-summary-grid">
                <div class="report-reason-summary-card">
                    <h3 class="report-reason-summary-card-title">通報総数（TOP10合計）</h3>
                    <p id="report-reason-summary-total" class="report-reason-summary-card-value placeholder">―件</p>
                </div>
                <div class="report-reason-summary-card">
                    <h3 class="report-reason-summary-card-title">最多通報理由</h3>
                    <p id="report-reason-summary-top-reason" class="report-reason-summary-card-value placeholder">―</p>
                    <p id="report-reason-summary-top-count" class="report-reason-summary-card-amount placeholder">0件</p>
                </div>
            </div>
        </section>
    </section>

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
    const PURPLE = '#6b21a8';
    const PURPLE_LIGHT = 'rgba(107, 33, 168, 0.1)';
    const ORANGE = '#d97706';
    const ORANGE_LIGHT = 'rgba(217, 119, 6, 0.1)';
    const INDIGO = '#4f46e5';
    const INDIGO_LIGHT = 'rgba(79, 70, 229, 0.1)';
    const ROSE = '#e11d48';
    const ROSE_LIGHT = 'rgba(225, 29, 72, 0.1)';
    const AMBER = '#d97706';
    const AMBER_LIGHT = 'rgba(217, 119, 6, 0.1)';
    const TEAL = '#0d9488';
    const TEAL_LIGHT = 'rgba(13, 148, 136, 0.1)';

    // Chart.js インスタンス保存用
    let purchaseChart = null;
    let completedChart = null;
    let salesChart = null;
    let categoryListingChart = null;
    let salesStatusChart = null;
    let productRankingChart = null;
    let categorySalesChart = null;
    let userRegistrationChart = null;
    let userPurchaseRankingChart = null;
    let userListingRankingChart = null;
    let loginActivityChart = null;
    let userRatingRankingChart = null;
    let inquiryMonthlyChart = null;
    let inquiryStatusChart = null;
    let reportMonthlyChart = null;
    let reportStatusChart = null;
    let reportReasonChart = null;

    // API URL
    const API_URL = './api/analysis-data.php';

    // 自動更新制御
    let isFetching = false;
    let refreshTimer = null;
    const REFRESH_INTERVAL = 10000; // 10秒

    // 折れ線グラフ：月別購入件数
    function drawPurchaseCountChart(labels, data) {
        const ctx = document.getElementById('purchaseCountChart');
        if (!ctx) {
            return;
        }

        if (purchaseChart) {
            purchaseChart.destroy();
        }

        purchaseChart = new Chart(ctx, {
            type: 'line',
            data: {
                labels: labels,
                datasets: [{
                    label: '購入件数',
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

    // 折れ線グラフ：月別取引完了件数
    function drawCompletedCountChart(labels, data) {
        const ctx = document.getElementById('completedCountChart');
        if (!ctx) {
            return;
        }

        if (completedChart) {
            completedChart.destroy();
        }

        completedChart = new Chart(ctx, {
            type: 'line',
            data: {
                labels: labels,
                datasets: [{
                    label: '取引完了件数',
                    data: data,
                    borderColor: GREEN,
                    backgroundColor: GREEN_LIGHT,
                    borderWidth: 2,
                    pointBackgroundColor: GREEN,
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

    // 棒グラフ：月別売上金額
    function drawSalesAmountChart(labels, data) {
        const ctx = document.getElementById('salesAmountChart');
        if (!ctx) {
            return;
        }

        if (salesChart) {
            salesChart.destroy();
        }

        salesChart = new Chart(ctx, {
            type: 'bar',
            data: {
                labels: labels,
                datasets: [{
                    label: '売上金額（円）',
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
                        intersect: false,
                        callbacks: {
                            label: function (context) {
                                return context.parsed.y.toLocaleString() + '円';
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

    // 円グラフ：カテゴリー別出品数
    function drawCategoryListingChart(labels, data) {
        const ctx = document.getElementById('categoryListingChart');
        if (!ctx) {
            return;
        }

        if (categoryListingChart) {
            categoryListingChart.destroy();
        }

        categoryListingChart = new Chart(ctx, {
            type: 'doughnut',
            data: {
                labels: labels,
                datasets: [{
                    label: '出品数',
                    data: data,
                    backgroundColor: [
                        PURPLE, '#8b5cf6', '#a855f7', '#c084fc', '#d8b4fe',
                        '#e9d5ff', '#f0abfc', '#fae8ff', '#fce7f3', '#fce7f3'
                    ],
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
                        labels: { font: { size: 11 } }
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

    // ドーナツグラフ：商品の販売状況
    function drawSalesStatusChart(labels, data) {
        const ctx = document.getElementById('salesStatusChart');
        if (!ctx) {
            return;
        }

        if (salesStatusChart) {
            salesStatusChart.destroy();
        }

        salesStatusChart = new Chart(ctx, {
            type: 'doughnut',
            data: {
                labels: labels,
                datasets: [{
                    label: '販売状況',
                    data: data,
                    backgroundColor: [GREEN, '#f59e0b', '#6b7280'],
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

    // 横棒グラフ：商品別売上ランキング TOP10
    function drawProductRankingChart(labels, data) {
        const ctx = document.getElementById('productRankingChart');
        if (!ctx) {
            return;
        }

        if (productRankingChart) {
            productRankingChart.destroy();
        }

        productRankingChart = new Chart(ctx, {
            type: 'bar',
            data: {
                labels: labels,
                datasets: [{
                    label: '売上金額（円）',
                    data: data,
                    backgroundColor: ORANGE,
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
                                return context.parsed.x.toLocaleString() + '円';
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

    // 横棒グラフ：カテゴリー別売上金額
    function drawCategorySalesChart(labels, data) {
        const ctx = document.getElementById('categorySalesChart');
        if (!ctx) {
            return;
        }

        if (categorySalesChart) {
            categorySalesChart.destroy();
        }

        categorySalesChart = new Chart(ctx, {
            type: 'bar',
            data: {
                labels: labels,
                datasets: [{
                    label: '売上金額（円）',
                    data: data,
                    backgroundColor: INDIGO,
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
                                return context.parsed.x.toLocaleString() + '円';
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

    // 折れ線グラフ：月別ユーザー登録推移（一般ユーザー）
    function drawUserRegistrationCountChart(labels, data) {
        const ctx = document.getElementById('userRegistrationCountChart');
        if (!ctx) {
            return;
        }

        if (userRegistrationChart) {
            userRegistrationChart.destroy();
        }

        userRegistrationChart = new Chart(ctx, {
            type: 'line',
            data: {
                labels: labels,
                datasets: [{
                    label: '新規ユーザー登録数（一般）',
                    data: data,
                    borderColor: ROSE,
                    backgroundColor: ROSE_LIGHT,
                    borderWidth: 2,
                    pointBackgroundColor: ROSE,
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
                                return context.parsed.y + '人';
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

    // 横棒グラフ：ユーザー別購入回数ランキング TOP10
    function drawUserPurchaseRankingChart(labels, data) {
        const ctx = document.getElementById('userPurchaseRankingChart');
        if (!ctx) {
            return;
        }

        if (userPurchaseRankingChart) {
            userPurchaseRankingChart.destroy();
        }

        userPurchaseRankingChart = new Chart(ctx, {
            type: 'bar',
            data: {
                labels: labels,
                datasets: [{
                    label: '購入件数',
                    data: data,
                    backgroundColor: TEAL,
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
                                return context.parsed.x + '件';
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

    // 横棒グラフ：ユーザー別出品数ランキング TOP10
    function drawUserListingRankingChart(labels, data) {
        const ctx = document.getElementById('userListingRankingChart');
        if (!ctx) {
            return;
        }

        if (userListingRankingChart) {
            userListingRankingChart.destroy();
        }

        userListingRankingChart = new Chart(ctx, {
            type: 'bar',
            data: {
                labels: labels,
                datasets: [{
                    label: '出品件数（合計）',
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
                                return context.parsed.x + '件';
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

    // 折れ線グラフ：月別ログイン活動状況（成功・失敗2系列）
    function drawLoginActivityChart(labels, successData, failData) {
        const ctx = document.getElementById('loginActivityChart');
        if (!ctx) {
            return;
        }

        if (loginActivityChart) {
            loginActivityChart.destroy();
        }

        loginActivityChart = new Chart(ctx, {
            type: 'line',
            data: {
                labels: labels,
                datasets: [{
                    label: 'ログイン成功',
                    data: successData,
                    borderColor: GREEN,
                    backgroundColor: GREEN_LIGHT,
                    borderWidth: 2,
                    pointBackgroundColor: GREEN,
                    pointBorderColor: '#ffffff',
                    pointBorderWidth: 2,
                    pointRadius: 4,
                    fill: false,
                    tension: 0.3
                }, {
                    label: 'ログイン失敗',
                    data: failData,
                    borderColor: ROSE,
                    backgroundColor: ROSE_LIGHT,
                    borderWidth: 2,
                    pointBackgroundColor: ROSE,
                    pointBorderColor: '#ffffff',
                    pointBorderWidth: 2,
                    pointRadius: 4,
                    fill: false,
                    tension: 0.3
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: { font: { size: 12 } }
                    },
                    tooltip: {
                        mode: 'index',
                        intersect: false,
                        callbacks: {
                            label: function (context) {
                                return context.dataset.label + ': ' + context.parsed.y + '回';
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

    // 横棒グラフ：ユーザー別平均評価ランキング TOP10
    function drawUserRatingRankingChart(labels, data) {
        const ctx = document.getElementById('userRatingRankingChart');
        if (!ctx) {
            return;
        }

        if (userRatingRankingChart) {
            userRatingRankingChart.destroy();
        }

        userRatingRankingChart = new Chart(ctx, {
            type: 'bar',
            data: {
                labels: labels,
                datasets: [{
                    label: '平均評価',
                    data: data,
                    backgroundColor: INDIGO,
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
                                return context.parsed.x.toFixed(2) + '点';
                            }
                        }
                    }
                },
                scales: {
                    x: {
                        beginAtZero: true,
                        max: 5,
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

    // 折れ線グラフ：月別お問い合わせ件数
    function drawInquiryMonthlyChart(labels, data) {
        const ctx = document.getElementById('inquiryMonthlyChart');
        if (!ctx) {
            return;
        }

        if (inquiryMonthlyChart) {
            inquiryMonthlyChart.destroy();
        }

        inquiryMonthlyChart = new Chart(ctx, {
            type: 'line',
            data: {
                labels: labels,
                datasets: [{
                    label: 'お問い合わせ件数',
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

    // ドーナツグラフ：お問い合わせ対応状況
    function drawInquiryStatusChart(labels, data) {
        const ctx = document.getElementById('inquiryStatusChart');
        if (!ctx) {
            return;
        }

        if (inquiryStatusChart) {
            inquiryStatusChart.destroy();
        }

        inquiryStatusChart = new Chart(ctx, {
            type: 'doughnut',
            data: {
                labels: labels,
                datasets: [{
                    label: '対応状況',
                    data: data,
                    backgroundColor: [GREEN, ROSE, PURPLE, ORANGE, INDIGO],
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

    // 折れ線グラフ：月別通報件数
    function drawReportMonthlyChart(labels, data) {
        const ctx = document.getElementById('reportMonthlyChart');
        if (!ctx) {
            return;
        }

        if (reportMonthlyChart) {
            reportMonthlyChart.destroy();
        }

        reportMonthlyChart = new Chart(ctx, {
            type: 'line',
            data: {
                labels: labels,
                datasets: [{
                    label: '通報件数',
                    data: data,
                    borderColor: TEAL,
                    backgroundColor: TEAL_LIGHT,
                    borderWidth: 2,
                    pointBackgroundColor: TEAL,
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

    // ドーナツグラフ：通報対応状況
    function drawReportStatusChart(labels, data) {
        const ctx = document.getElementById('reportStatusChart');
        if (!ctx) {
            return;
        }

        if (reportStatusChart) {
            reportStatusChart.destroy();
        }

        reportStatusChart = new Chart(ctx, {
            type: 'doughnut',
            data: {
                labels: labels,
                datasets: [{
                    label: '対応状況',
                    data: data,
                    backgroundColor: [TEAL, GREEN, ROSE],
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

    // 横棒グラフ：通報理由ランキング TOP10
    function drawReportReasonChart(labels, data) {
        const ctx = document.getElementById('reportReasonChart');
        if (!ctx) {
            return;
        }

        if (reportReasonChart) {
            reportReasonChart.destroy();
        }

        reportReasonChart = new Chart(ctx, {
            type: 'bar',
            data: {
                labels: labels,
                datasets: [{
                    label: '通報件数',
                    data: data,
                    backgroundColor: ROSE,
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
                                return context.parsed.x + '件';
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

    // お問い合わせ対応状況の数値サマリー更新
    function updateInquiryStatusSummary(data) {
        const statusData = data || [];

        const totalEl = document.getElementById('inquiry-status-summary-total');
        const pendingEl = document.getElementById('inquiry-status-summary-pending');
        const resolvedEl = document.getElementById('inquiry-status-summary-resolved');
        const rateEl = document.getElementById('inquiry-status-summary-rate');

        if (!totalEl || !pendingEl || !resolvedEl || !rateEl) {
            return;
        }

        if (!statusData || statusData.length === 0) {
            totalEl.textContent = '0件';
            totalEl.className = 'inquiry-status-summary-card-value';
            pendingEl.textContent = '0件';
            pendingEl.className = 'inquiry-status-summary-card-value';
            resolvedEl.textContent = '0件';
            resolvedEl.className = 'inquiry-status-summary-card-value';
            rateEl.textContent = '0%';
            rateEl.className = 'inquiry-status-summary-card-value';
            return;
        }

        const counts = statusData.map(function (item) { return item.count; });
        const total = counts.reduce(function (sum, c) { return sum + c; }, 0);

        const pendingItem = statusData.find(function (item) { return item.label === '未対応'; });
        const resolvedItem = statusData.find(function (item) { return item.label === '対応済み'; });
        const pendingCount = pendingItem ? pendingItem.count : 0;
        const resolvedCount = resolvedItem ? resolvedItem.count : 0;

        const rate = total > 0 ? Math.round(pendingCount / total * 100) : 0;

        totalEl.textContent = total + '件';
        totalEl.className = 'inquiry-status-summary-card-value';
        pendingEl.textContent = pendingCount + '件';
        pendingEl.className = 'inquiry-status-summary-card-value';
        resolvedEl.textContent = resolvedCount + '件';
        resolvedEl.className = 'inquiry-status-summary-card-value';
        rateEl.textContent = rate + '%';
        rateEl.className = 'inquiry-status-summary-card-value';
    }

    // 通報対応状況の数値サマリー更新
    function updateReportStatusSummary(data) {
        const statusData = data || [];

        const totalEl = document.getElementById('report-status-summary-total');
        const pendingEl = document.getElementById('report-status-summary-pending');
        const resolvedEl = document.getElementById('report-status-summary-resolved');
        const rejectedEl = document.getElementById('report-status-summary-rejected');
        const rateEl = document.getElementById('report-status-summary-rate');

        if (!totalEl || !pendingEl || !resolvedEl || !rejectedEl || !rateEl) {
            return;
        }

        if (!statusData || statusData.length === 0) {
            totalEl.textContent = '0件';
            totalEl.className = 'report-status-summary-card-value';
            pendingEl.textContent = '0件';
            pendingEl.className = 'report-status-summary-card-value';
            resolvedEl.textContent = '0件';
            resolvedEl.className = 'report-status-summary-card-value';
            rejectedEl.textContent = '0件';
            rejectedEl.className = 'report-status-summary-card-value';
            rateEl.textContent = '0%';
            rateEl.className = 'report-status-summary-card-value';
            return;
        }

        const counts = statusData.map(function (item) { return item.count; });
        const total = counts.reduce(function (sum, c) { return sum + c; }, 0);

        const pendingItem = statusData.find(function (item) { return item.label === '未対応'; });
        const resolvedItem = statusData.find(function (item) { return item.label === '対応済み'; });
        const rejectedItem = statusData.find(function (item) { return item.label === '却下'; });
        const pendingCount = pendingItem ? pendingItem.count : 0;
        const resolvedCount = resolvedItem ? resolvedItem.count : 0;
        const rejectedCount = rejectedItem ? rejectedItem.count : 0;

        const rate = total > 0 ? Math.round(pendingCount / total * 100) : 0;

        totalEl.textContent = total + '件';
        totalEl.className = 'report-status-summary-card-value';
        pendingEl.textContent = pendingCount + '件';
        pendingEl.className = 'report-status-summary-card-value';
        resolvedEl.textContent = resolvedCount + '件';
        resolvedEl.className = 'report-status-summary-card-value';
        rejectedEl.textContent = rejectedCount + '件';
        rejectedEl.className = 'report-status-summary-card-value';
        rateEl.textContent = rate + '%';
        rateEl.className = 'report-status-summary-card-value';
    }

    // 通報理由ランキングの数値サマリー更新
    function updateReportReasonSummary(data) {
        const reasonData = data || [];

        const totalEl = document.getElementById('report-reason-summary-total');
        const topReasonEl = document.getElementById('report-reason-summary-top-reason');
        const topCountEl = document.getElementById('report-reason-summary-top-count');

        if (!totalEl || !topReasonEl || !topCountEl) {
            return;
        }

        if (!reasonData || reasonData.length === 0) {
            totalEl.textContent = '0件';
            totalEl.className = 'report-reason-summary-card-value';
            topReasonEl.textContent = '―';
            topReasonEl.className = 'report-reason-summary-card-value placeholder';
            topCountEl.textContent = '0件';
            topCountEl.className = 'report-reason-summary-card-amount placeholder';
            return;
        }

        const counts = reasonData.map(function (item) { return item.count; });
        const total = counts.reduce(function (sum, c) { return sum + c; }, 0);

        const maxCount = Math.max.apply(null, counts);
        const maxIdx = counts.indexOf(maxCount);

        totalEl.textContent = total + '件';
        totalEl.className = 'report-reason-summary-card-value';

        if (maxIdx >= 0) {
            topReasonEl.textContent = reasonData[maxIdx].label;
            topReasonEl.className = 'report-reason-summary-card-value';
            topCountEl.textContent = maxCount + '件';
            topCountEl.className = 'report-reason-summary-card-amount';
        }
    }

    // カテゴリー別売上金額の数値サマリー更新
    function updateCategorySalesSummary(data) {
        const catSalesData = data || [];

        const totalEl = document.getElementById('category-sales-summary-total');
        const topCategoryEl = document.getElementById('category-sales-summary-top-category');
        const topAmountEl = document.getElementById('category-sales-summary-top-amount');

        if (!totalEl || !topCategoryEl || !topAmountEl) {
            return;
        }

        if (!catSalesData || catSalesData.length === 0) {
            totalEl.textContent = '0円';
            totalEl.className = 'category-sales-summary-card-value';
            topCategoryEl.textContent = 'データなし';
            topCategoryEl.className = 'category-sales-summary-card-value placeholder';
            topAmountEl.textContent = '0円';
            topAmountEl.className = 'category-sales-summary-card-amount placeholder';
            return;
        }

        const amounts = catSalesData.map(function (item) { return item.amount; });
        const total = amounts.reduce(function (sum, a) { return sum + a; }, 0);

        const maxAmount = Math.max.apply(null, amounts);
        const maxIdx = amounts.indexOf(maxAmount);

        totalEl.textContent = total.toLocaleString() + '円';
        totalEl.className = 'category-sales-summary-card-value';

        if (maxIdx >= 0) {
            topCategoryEl.textContent = catSalesData[maxIdx].label;
            topCategoryEl.className = 'category-sales-summary-card-value';
            topAmountEl.textContent = maxAmount.toLocaleString() + '円';
            topAmountEl.className = 'category-sales-summary-card-amount';
        }
    }

    // カテゴリー別出品数の数値サマリー更新
    function updateCategoryListingSummary(data) {
        const listingData = data || [];

        const totalEl = document.getElementById('category-listing-summary-total');
        const topCategoryEl = document.getElementById('category-listing-summary-top-category');
        const topCountEl = document.getElementById('category-listing-summary-top-count');
        const countEl = document.getElementById('category-listing-summary-count');

        if (!totalEl || !countEl) {
            return;
        }

        if (!listingData || listingData.length === 0) {
            totalEl.textContent = '0点';
            totalEl.className = 'category-listing-summary-card-value';
            topCategoryEl.textContent = '―';
            topCategoryEl.className = 'category-listing-summary-card-value placeholder';
            topCountEl.textContent = '0点';
            topCountEl.className = 'category-listing-summary-card-amount placeholder';
            countEl.textContent = '0カテゴリ';
            countEl.className = 'category-listing-summary-card-value';
            return;
        }

        const counts = listingData.map(function (item) { return item.count; });
        const total = counts.reduce(function (sum, c) { return sum + c; }, 0);

        const maxCount = Math.max.apply(null, counts);
        const maxIdx = counts.indexOf(maxCount);

        totalEl.textContent = total + '点';
        totalEl.className = 'category-listing-summary-card-value';

        if (maxIdx >= 0) {
            topCategoryEl.textContent = listingData[maxIdx].label;
            topCategoryEl.className = 'category-listing-summary-card-value';
            topCountEl.textContent = maxCount + '点';
            topCountEl.className = 'category-listing-summary-card-amount';
        }

        countEl.textContent = listingData.length + 'カテゴリ';
        countEl.className = 'category-listing-summary-card-value';
    }

    // 商品の販売状況の数値サマリー更新
    function updateSalesStatusSummary(data) {
        const statusData = data || [];

        const totalEl = document.getElementById('sales-status-summary-total');
        const activeEl = document.getElementById('sales-status-summary-active');
        const inactiveEl = document.getElementById('sales-status-summary-inactive');
        const soldEl = document.getElementById('sales-status-summary-sold');
        const itemsEl = document.getElementById('sales-status-summary-items');

        if (!totalEl || !itemsEl) {
            return;
        }

        if (!statusData || statusData.length === 0) {
            totalEl.textContent = '0点';
            totalEl.className = 'sales-status-summary-card-value';
            activeEl.textContent = '0点';
            activeEl.className = 'sales-status-summary-card-value placeholder';
            inactiveEl.textContent = '0点';
            inactiveEl.className = 'sales-status-summary-card-value placeholder';
            soldEl.textContent = '0点';
            soldEl.className = 'sales-status-summary-card-value placeholder';
            itemsEl.textContent = '0状態';
            itemsEl.className = 'sales-status-summary-card-value';
            return;
        }

        const counts = statusData.map(function (item) { return item.count; });
        const total = counts.reduce(function (sum, c) { return sum + c; }, 0);

        totalEl.textContent = total.toLocaleString() + '点';
        totalEl.className = 'sales-status-summary-card-value';

        statusData.forEach(function (item) {
            if (item.label === '販売中') {
                activeEl.textContent = item.count + '点';
                activeEl.className = 'sales-status-summary-card-value';
            }
            if (item.label === '出品停止') {
                inactiveEl.textContent = item.count + '点';
                inactiveEl.className = 'sales-status-summary-card-value';
            }
            if (item.label === '売却済み') {
                soldEl.textContent = item.count + '点';
                soldEl.className = 'sales-status-summary-card-value';
            }
        });

        itemsEl.textContent = statusData.length + '状態';
        itemsEl.className = 'sales-status-summary-card-value';
    }

    // 商品別売上ランキング TOP10 の数値サマリー更新
    function updateProductRankingSummary(data) {
        const rankingData = data || [];

        const totalEl = document.getElementById('product-ranking-summary-total');
        const topProductEl = document.getElementById('product-ranking-summary-top-product');
        const topAmountEl = document.getElementById('product-ranking-summary-top-amount');
        const countEl = document.getElementById('product-ranking-summary-count');

        if (!totalEl || !countEl) {
            return;
        }

        if (!rankingData || rankingData.length === 0) {
            totalEl.textContent = '0円';
            totalEl.className = 'product-ranking-summary-card-value';
            topProductEl.textContent = '―';
            topProductEl.className = 'product-ranking-summary-card-value placeholder';
            topAmountEl.textContent = '0円';
            topAmountEl.className = 'product-ranking-summary-card-amount placeholder';
            countEl.textContent = '0件';
            countEl.className = 'product-ranking-summary-card-value';
            return;
        }

        const amounts = rankingData.map(function (item) { return item.total_sales; });
        const total = amounts.reduce(function (sum, a) { return sum + a; }, 0);

        const maxAmount = Math.max.apply(null, amounts);
        const maxIdx = amounts.indexOf(maxAmount);

        totalEl.textContent = total.toLocaleString() + '円';
        totalEl.className = 'product-ranking-summary-card-value';

        if (maxIdx >= 0) {
            topProductEl.textContent = rankingData[maxIdx].goods_name;
            topProductEl.className = 'product-ranking-summary-card-value';
            topAmountEl.textContent = maxAmount.toLocaleString() + '円';
            topAmountEl.className = 'product-ranking-summary-card-amount';
        }

        countEl.textContent = rankingData.length + '件';
        countEl.className = 'product-ranking-summary-card-value';
    }

    // 月別ユーザー登録推移の数値サマリー更新
    function updateUserRegistrationSummary(data) {
        const regData = data || [];

        const totalEl = document.getElementById('user-registration-summary-total');
        const averageEl = document.getElementById('user-registration-summary-average');
        const maxMonthEl = document.getElementById('user-registration-summary-max-month');
        const maxCountEl = document.getElementById('user-registration-summary-max-count');
        const monthsEl = document.getElementById('user-registration-summary-months');

        if (!totalEl || !averageEl || !monthsEl) {
            return;
        }

        if (!regData || regData.length === 0) {
            totalEl.textContent = '0人';
            totalEl.className = 'user-registration-summary-card-value';
            averageEl.textContent = '0人';
            averageEl.className = 'user-registration-summary-card-value';
            maxMonthEl.textContent = '―';
            maxMonthEl.className = 'user-registration-summary-card-value placeholder';
            maxCountEl.textContent = '0人';
            maxCountEl.className = 'user-registration-summary-card-amount placeholder';
            monthsEl.textContent = '0か月';
            monthsEl.className = 'user-registration-summary-card-value';
            return;
        }

        const counts = regData.map(function (item) { return item.count; });
        const total = counts.reduce(function (sum, c) { return sum + c; }, 0);
        const average = regData.length > 0 ? Math.round(total / regData.length) : 0;

        const maxCount = Math.max.apply(null, counts);
        const maxIdx = counts.indexOf(maxCount);

        totalEl.textContent = total.toLocaleString() + '人';
        totalEl.className = 'user-registration-summary-card-value';
        averageEl.textContent = average.toLocaleString() + '人';
        averageEl.className = 'user-registration-summary-card-value';

        if (maxIdx >= 0) {
            maxMonthEl.textContent = regData[maxIdx].month;
            maxMonthEl.className = 'user-registration-summary-card-value';
            maxCountEl.textContent = maxCount.toLocaleString() + '人';
            maxCountEl.className = 'user-registration-summary-card-amount';
        }

        monthsEl.textContent = regData.length + 'か月';
        monthsEl.className = 'user-registration-summary-card-value';
    }

    // 月別ログイン活動状況の数値サマリー更新
    function updateLoginActivitySummary(data) {
        const loginData = data || [];

        const successEl = document.getElementById('login-activity-summary-success');
        const failEl = document.getElementById('login-activity-summary-fail');
        const rateEl = document.getElementById('login-activity-summary-rate');
        const monthsEl = document.getElementById('login-activity-summary-months');

        if (!successEl || !failEl || !rateEl || !monthsEl) {
            return;
        }

        if (!loginData || loginData.length === 0) {
            successEl.textContent = '0回';
            successEl.className = 'login-activity-summary-card-value';
            failEl.textContent = '0回';
            failEl.className = 'login-activity-summary-card-value';
            rateEl.textContent = '―％';
            rateEl.className = 'login-activity-summary-card-value';
            monthsEl.textContent = '0か月';
            monthsEl.className = 'login-activity-summary-card-value';
            return;
        }

        const successCounts = loginData.map(function (item) { return item.success_count; });
        const failCounts = loginData.map(function (item) { return item.fail_count; });
        const totalSuccess = successCounts.reduce(function (sum, c) { return sum + c; }, 0);
        const totalFail = failCounts.reduce(function (sum, c) { return sum + c; }, 0);
        const totalAttempts = totalSuccess + totalFail;

        const rate = totalAttempts > 0 ? Math.round(totalSuccess / totalAttempts * 100) : null;

        successEl.textContent = totalSuccess.toLocaleString() + '回';
        successEl.className = 'login-activity-summary-card-value';
        failEl.textContent = totalFail.toLocaleString() + '回';
        failEl.className = 'login-activity-summary-card-value';

        if (rate !== null) {
            rateEl.textContent = rate + '％';
            rateEl.className = 'login-activity-summary-card-value';
        } else {
            rateEl.textContent = '―％';
            rateEl.className = 'login-activity-summary-card-value';
        }

        monthsEl.textContent = loginData.length + 'か月';
        monthsEl.className = 'login-activity-summary-card-value';
    }

    // ユーザー別購入回数ランキング TOP10 の数値サマリー更新
    function updateUserPurchaseSummary(data) {
        const purData = data || [];

        const totalEl = document.getElementById('user-purchase-summary-total');
        const topUserEl = document.getElementById('user-purchase-summary-top-user');
        const topCountEl = document.getElementById('user-purchase-summary-top-count');
        const countEl = document.getElementById('user-purchase-summary-count');

        if (!totalEl || !countEl) {
            return;
        }

        if (!purData || purData.length === 0) {
            totalEl.textContent = '0件';
            totalEl.className = 'user-purchase-summary-card-value';
            topUserEl.textContent = '―';
            topUserEl.className = 'user-purchase-summary-card-value placeholder';
            topCountEl.textContent = '0件';
            topCountEl.className = 'user-purchase-summary-card-amount placeholder';
            countEl.textContent = '0人';
            countEl.className = 'user-purchase-summary-card-value';
            return;
        }

        const counts = purData.map(function (item) { return item.purchase_count; });
        const total = counts.reduce(function (sum, c) { return sum + c; }, 0);

        const maxCount = Math.max.apply(null, counts);
        const maxIdx = counts.indexOf(maxCount);

        totalEl.textContent = total.toLocaleString() + '件';
        totalEl.className = 'user-purchase-summary-card-value';

        if (maxIdx >= 0) {
            topUserEl.textContent = purData[maxIdx].user_name;
            topUserEl.className = 'user-purchase-summary-card-value';
            topCountEl.textContent = maxCount.toLocaleString() + '件';
            topCountEl.className = 'user-purchase-summary-card-amount';
        }

        countEl.textContent = purData.length + '人';
        countEl.className = 'user-purchase-summary-card-value';
    }

    // ユーザー別出品数ランキング TOP10 の数値サマリー更新
    function updateUserListingSummary(data) {
        const listData = data || [];

        const totalEl = document.getElementById('user-listing-summary-total');
        const topUserEl = document.getElementById('user-listing-summary-top-user');
        const topCountEl = document.getElementById('user-listing-summary-top-count');
        const countEl = document.getElementById('user-listing-summary-count');

        if (!totalEl || !countEl) {
            return;
        }

        if (!listData || listData.length === 0) {
            totalEl.textContent = '0点';
            totalEl.className = 'user-listing-summary-card-value';
            topUserEl.textContent = '―';
            topUserEl.className = 'user-listing-summary-card-value placeholder';
            topCountEl.textContent = '0点';
            topCountEl.className = 'user-listing-summary-card-amount placeholder';
            countEl.textContent = '0人';
            countEl.className = 'user-listing-summary-card-value';
            return;
        }

        const counts = listData.map(function (item) { return item.listing_count; });
        const total = counts.reduce(function (sum, c) { return sum + c; }, 0);

        const maxCount = Math.max.apply(null, counts);
        const maxIdx = counts.indexOf(maxCount);

        totalEl.textContent = total.toLocaleString() + '点';
        totalEl.className = 'user-listing-summary-card-value';

        if (maxIdx >= 0) {
            topUserEl.textContent = listData[maxIdx].user_name;
            topUserEl.className = 'user-listing-summary-card-value';
            topCountEl.textContent = maxCount.toLocaleString() + '点';
            topCountEl.className = 'user-listing-summary-card-amount';
        }

        countEl.textContent = listData.length + '人';
        countEl.className = 'user-listing-summary-card-value';
    }

    // ユーザー別平均評価ランキング TOP10 の数値サマリー更新
    function updateUserRatingSummary(data) {
        const ratingData = data || [];

        const totalEl = document.getElementById('user-rating-summary-total');
        const topUserEl = document.getElementById('user-rating-summary-top-user');
        const topRatingEl = document.getElementById('user-rating-summary-top-rating');
        const countEl = document.getElementById('user-rating-summary-count');

        if (!totalEl || !topUserEl || !topRatingEl || !countEl) {
            return;
        }

        if (!ratingData || ratingData.length === 0) {
            totalEl.textContent = '0件';
            totalEl.className = 'user-rating-summary-card-value';
            topUserEl.textContent = '―';
            topUserEl.className = 'user-rating-summary-card-value placeholder';
            topRatingEl.textContent = '0点';
            topRatingEl.className = 'user-rating-summary-card-value placeholder';
            countEl.textContent = '0人';
            countEl.className = 'user-rating-summary-card-value';
            return;
        }

        const counts = ratingData.map(function (item) { return item.review_count; });
        const total = counts.reduce(function (sum, c) { return sum + c; }, 0);

        const ratings = ratingData.map(function (item) { return item.avg_rating; });
        const maxRating = Math.max.apply(null, ratings);
        const maxIdx = ratings.indexOf(maxRating);

        totalEl.textContent = total.toLocaleString() + '件';
        totalEl.className = 'user-rating-summary-card-value';

        if (maxIdx >= 0) {
            topUserEl.textContent = ratingData[maxIdx].user_name;
            topUserEl.className = 'user-rating-summary-card-value';
            topRatingEl.textContent = maxRating.toFixed(2) + '点';
            topRatingEl.className = 'user-rating-summary-card-value';
        }

        countEl.textContent = ratingData.length + '人';
        countEl.className = 'user-rating-summary-card-value';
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

            // 月ラベル
            const labels = data.monthLabels || [];

            // 購入件数グラフ更新
            if (Array.isArray(data.purchaseCounts)) {
                const purchaseLabels = data.purchaseCounts.map((item) => item.month);
                const purchaseValues = data.purchaseCounts.map((item) => item.count);
                if (purchaseChart) {
                    purchaseChart.data.labels = purchaseLabels;
                    purchaseChart.data.datasets[0].data = purchaseValues;
                    purchaseChart.update();
                } else {
                    drawPurchaseCountChart(purchaseLabels, purchaseValues);
                }

                // 月別購入件数の数値サマリー更新
                updatePurchaseSummary(data.purchaseCounts);
            }

            // 取引完了件数グラフ更新
            if (Array.isArray(data.completedCounts)) {
                const completedLabels = data.completedCounts.map((item) => item.month);
                const completedValues = data.completedCounts.map((item) => item.count);
                if (completedChart) {
                    completedChart.data.labels = completedLabels;
                    completedChart.data.datasets[0].data = completedValues;
                    completedChart.update();
                } else {
                    drawCompletedCountChart(completedLabels, completedValues);
                }

                // 月別取引完了件数の数値サマリー更新
                updateCompletedSummary(data.completedCounts);
            }

            // 売上金額グラフ更新
            if (Array.isArray(data.salesAmounts)) {
                const salesLabels = data.salesAmounts.map((item) => item.month);
                const salesValues = data.salesAmounts.map((item) => item.amount);
                if (salesChart) {
                    salesChart.data.labels = salesLabels;
                    salesChart.data.datasets[0].data = salesValues;
                    salesChart.update();
                } else {
                    drawSalesAmountChart(salesLabels, salesValues);
                }

                // 月別売上金額の数値サマリー更新
                updateSalesAmountSummary(data.salesAmounts);
            }

            // カテゴリー別出品数グラフ更新
            if (Array.isArray(data.categoryListingData)) {
                const catLabels = data.categoryListingData.map((item) => item.label);
                const catValues = data.categoryListingData.map((item) => item.count);
                if (categoryListingChart) {
                    categoryListingChart.data.labels = catLabels;
                    categoryListingChart.data.datasets[0].data = catValues;
                    categoryListingChart.update();
                } else {
                    drawCategoryListingChart(catLabels, catValues);
                }

                // カテゴリー別出品数の数値サマリー更新
                updateCategoryListingSummary(data.categoryListingData);
            }

            // 商品の販売状況グラフ更新
            if (Array.isArray(data.salesStatusData)) {
                const statusLabels = data.salesStatusData.map((item) => item.label);
                const statusValues = data.salesStatusData.map((item) => item.count);
                if (salesStatusChart) {
                    salesStatusChart.data.labels = statusLabels;
                    salesStatusChart.data.datasets[0].data = statusValues;
                    salesStatusChart.update();
                } else {
                    drawSalesStatusChart(statusLabels, statusValues);
                }

                // 商品の販売状況の数値サマリー更新
                updateSalesStatusSummary(data.salesStatusData);
            }

            // 商品別売上ランキング更新
            if (Array.isArray(data.productRankingData)) {
                const rankingLabels = data.productRankingData.map((item) => item.goods_name);
                const rankingValues = data.productRankingData.map((item) => item.total_sales);
                if (productRankingChart) {
                    productRankingChart.data.labels = rankingLabels;
                    productRankingChart.data.datasets[0].data = rankingValues;
                    productRankingChart.update();
                } else {
                    drawProductRankingChart(rankingLabels, rankingValues);
                }

                // ランキング一覧テーブル更新
                const tbody = document.getElementById('productRankingTableBody');
                if (tbody) {
                    tbody.innerHTML = '';
                    data.productRankingData.forEach((item, index) => {
                        const tr = document.createElement('tr');
                        tr.innerHTML =
                            '<td>' + (index + 1) + '</td>' +
                            '<td>' + escapeHtml(item.goods_name) + '</td>' +
                            '<td>' + escapeHtml(item.category_name) + '</td>' +
                            '<td>' + item.purchase_count.toLocaleString() + '</td>' +
                            '<td>' + item.total_sales.toLocaleString() + '円</td>';
                        tbody.appendChild(tr);
                    });
                }

                // 商品別売上ランキング TOP10 の数値サマリー更新
                updateProductRankingSummary(data.productRankingData);
            }

            // カテゴリー別売上金額グラフ更新
            if (Array.isArray(data.categorySalesData)) {
                const catSalesLabels = data.categorySalesData.map((item) => item.label);
                const catSalesValues = data.categorySalesData.map((item) => item.amount);
                if (categorySalesChart) {
                    categorySalesChart.data.labels = catSalesLabels;
                    categorySalesChart.data.datasets[0].data = catSalesValues;
                    categorySalesChart.update();
                } else {
                    drawCategorySalesChart(catSalesLabels, catSalesValues);
                }

                // カテゴリー別売上金額の数値サマリー更新
                updateCategorySalesSummary(data.categorySalesData);
            }

            // 月別ユーザー登録推移グラフ更新
            if (Array.isArray(data.userRegistrationData)) {
                const regLabels = data.userRegistrationData.map((item) => item.month);
                const regValues = data.userRegistrationData.map((item) => item.count);
                if (userRegistrationChart) {
                    userRegistrationChart.data.labels = regLabels;
                    userRegistrationChart.data.datasets[0].data = regValues;
                    userRegistrationChart.update();
                } else {
                    drawUserRegistrationCountChart(regLabels, regValues);
                }

                // 月別ユーザー登録推移の数値サマリー更新
                updateUserRegistrationSummary(data.userRegistrationData);
            }

            // ユーザー別購入回数ランキング更新
            if (Array.isArray(data.userPurchaseRankingData)) {
                const purLabels = data.userPurchaseRankingData.map((item) => item.user_name);
                const purValues = data.userPurchaseRankingData.map((item) => item.purchase_count);
                if (userPurchaseRankingChart) {
                    userPurchaseRankingChart.data.labels = purLabels;
                    userPurchaseRankingChart.data.datasets[0].data = purValues;
                    userPurchaseRankingChart.update();
                } else {
                    drawUserPurchaseRankingChart(purLabels, purValues);
                }

                const tbody = document.getElementById('userPurchaseRankingTableBody');
                if (tbody) {
                    tbody.innerHTML = '';
                    data.userPurchaseRankingData.forEach((item, index) => {
                        const tr = document.createElement('tr');
                        tr.innerHTML =
                            '<td>' + (index + 1) + '</td>' +
                            '<td>' + escapeHtml(item.user_name) + '</td>' +
                            '<td>' + item.purchase_count.toLocaleString() + '</td>';
                        tbody.appendChild(tr);
                    });
                }

                // ユーザー別購入回数ランキング TOP10 の数値サマリー更新
                updateUserPurchaseSummary(data.userPurchaseRankingData);
            }

            // ユーザー別出品数ランキング更新
            if (Array.isArray(data.userListingRankingData)) {
                const listLabels = data.userListingRankingData.map((item) => item.user_name);
                const listValues = data.userListingRankingData.map((item) => item.listing_count);
                if (userListingRankingChart) {
                    userListingRankingChart.data.labels = listLabels;
                    userListingRankingChart.data.datasets[0].data = listValues;
                    userListingRankingChart.update();
                } else {
                    drawUserListingRankingChart(listLabels, listValues);
                }

                const tbody = document.getElementById('userListingRankingTableBody');
                if (tbody) {
                    tbody.innerHTML = '';
                    data.userListingRankingData.forEach((item, index) => {
                        const tr = document.createElement('tr');
                        tr.innerHTML =
                            '<td>' + (index + 1) + '</td>' +
                            '<td>' + escapeHtml(item.user_name) + '</td>' +
                            '<td>' + item.listing_count.toLocaleString() + '</td>' +
                            '<td>' + item.active_count.toLocaleString() + '</td>' +
                            '<td>' + item.inactive_count.toLocaleString() + '</td>' +
                            '<td>' + item.sold_count.toLocaleString() + '</td>';
                        tbody.appendChild(tr);
                    });
                }

                // ユーザー別出品数ランキング TOP10 の数値サマリー更新
                updateUserListingSummary(data.userListingRankingData);
            }

            // ユーザー別平均評価ランキング更新
            if (Array.isArray(data.userRatingRankingData)) {
                const rateLabels = data.userRatingRankingData.map((item) => item.user_name);
                const rateValues = data.userRatingRankingData.map((item) => item.avg_rating);
                if (userRatingRankingChart) {
                    userRatingRankingChart.data.labels = rateLabels;
                    userRatingRankingChart.data.datasets[0].data = rateValues;
                    userRatingRankingChart.update();
                } else {
                    drawUserRatingRankingChart(rateLabels, rateValues);
                }

                const tbody = document.getElementById('userRatingRankingTableBody');
                if (tbody) {
                    tbody.innerHTML = '';
                    data.userRatingRankingData.forEach((item, index) => {
                        const tr = document.createElement('tr');
                        tr.innerHTML =
                            '<td>' + (index + 1) + '</td>' +
                            '<td>' + escapeHtml(item.user_name) + '</td>' +
                            '<td>' + item.review_count.toLocaleString() + '</td>' +
                            '<td>' + item.avg_rating.toFixed(2) + '</td>';
                        tbody.appendChild(tr);
                    });
                }

                // ユーザー別平均評価ランキング TOP10 の数値サマリー更新
                updateUserRatingSummary(data.userRatingRankingData);
            }

            // 月別ログイン活動状況グラフ更新
            if (Array.isArray(data.loginActivityData)) {
                const loginLabels = data.loginActivityData.map((item) => item.month);
                const successValues = data.loginActivityData.map((item) => item.success_count);
                const failValues = data.loginActivityData.map((item) => item.fail_count);
                if (loginActivityChart) {
                    loginActivityChart.data.labels = loginLabels;
                    loginActivityChart.data.datasets[0].data = successValues;
                    loginActivityChart.data.datasets[1].data = failValues;
                    loginActivityChart.update();
                } else {
                    drawLoginActivityChart(loginLabels, successValues, failValues);
                }

                // 月別ログイン活動状況の数値サマリー更新
                updateLoginActivitySummary(data.loginActivityData);
            }

            // 月別お問い合わせ件数グラフ更新
            if (Array.isArray(data.inquiryMonthlyData)) {
                const inqMonthlyLabels = data.inquiryMonthlyData.map((item) => item.month);
                const inqMonthlyValues = data.inquiryMonthlyData.map((item) => item.count);
                if (inquiryMonthlyChart) {
                    inquiryMonthlyChart.data.labels = inqMonthlyLabels;
                    inquiryMonthlyChart.data.datasets[0].data = inqMonthlyValues;
                    inquiryMonthlyChart.update();
                } else {
                    drawInquiryMonthlyChart(inqMonthlyLabels, inqMonthlyValues);
                }
            }

            // 月別お問い合わせ件数の数値サマリー更新
            updateInquiryMonthlySummary(data.inquiryMonthlyData);

            // お問い合わせ対応状況グラフ更新
            if (Array.isArray(data.inquiryStatusData)) {
                const inqStatusLabels = data.inquiryStatusData.map((item) => item.label);
                const inqStatusValues = data.inquiryStatusData.map((item) => item.count);
                if (inquiryStatusChart) {
                    inquiryStatusChart.data.labels = inqStatusLabels;
                    inquiryStatusChart.data.datasets[0].data = inqStatusValues;
                    inquiryStatusChart.update();
                } else {
                    drawInquiryStatusChart(inqStatusLabels, inqStatusValues);
                }

                // お問い合わせ対応状況の数値サマリー更新
                updateInquiryStatusSummary(data.inquiryStatusData);
            }

            // 月別通報件数グラフ更新
            if (Array.isArray(data.reportMonthlyData)) {
                const repMonthlyLabels = data.reportMonthlyData.map((item) => item.month);
                const repMonthlyValues = data.reportMonthlyData.map((item) => item.count);
                if (reportMonthlyChart) {
                    reportMonthlyChart.data.labels = repMonthlyLabels;
                    reportMonthlyChart.data.datasets[0].data = repMonthlyValues;
                    reportMonthlyChart.update();
                } else {
                    drawReportMonthlyChart(repMonthlyLabels, repMonthlyValues);
                }
            }

            // 月別通報件数の数値サマリー更新
            updateReportMonthlySummary(data.reportMonthlyData);

            // 通報対応状況グラフ更新
            if (Array.isArray(data.reportStatusData)) {
                const statusMap = { 'pending': '未対応', 'resolved': '対応済み', 'rejected': '却下' };
                const repStatusLabels = data.reportStatusData.map((item) => statusMap[item.label] || item.label);
                const repStatusValues = data.reportStatusData.map((item) => item.count);
                if (reportStatusChart) {
                    reportStatusChart.data.labels = repStatusLabels;
                    reportStatusChart.data.datasets[0].data = repStatusValues;
                    reportStatusChart.update();
                } else {
                    drawReportStatusChart(repStatusLabels, repStatusValues);
                }

                // 通報対応状況の数値サマリー更新
                updateReportStatusSummary(data.reportStatusData);
            }

            // 通報理由ランキンググラフ更新
            if (Array.isArray(data.reportReasonData)) {
                const repReasonLabels = data.reportReasonData.map((item) => item.label);
                const repReasonValues = data.reportReasonData.map((item) => item.count);
                if (reportReasonChart) {
                    reportReasonChart.data.labels = repReasonLabels;
                    reportReasonChart.data.datasets[0].data = repReasonValues;
                    reportReasonChart.update();
                } else {
                    drawReportReasonChart(repReasonLabels, repReasonValues);
                }

                // 通報理由ランキングの数値サマリー更新
                updateReportReasonSummary(data.reportReasonData);
            }

        } catch (error) {
            console.error('分析データ取得エラー:', error);
        } finally {
            isFetching = false;
        }
    }

    // HTMLエスケープ
    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }

    // 月別お問い合わせ件数の数値サマリー更新
    function updateInquiryMonthlySummary(data) {
        const monthlyData = data || [];

        const totalEl = document.getElementById('inquiry-monthly-summary-total');
        const averageEl = document.getElementById('inquiry-monthly-summary-average');
        const maxMonthEl = document.getElementById('inquiry-monthly-summary-max-month');
        const maxCountEl = document.getElementById('inquiry-monthly-summary-max-count');
        const minMonthEl = document.getElementById('inquiry-monthly-summary-min-month');
        const minCountEl = document.getElementById('inquiry-monthly-summary-min-count');
        const monthsEl = document.getElementById('inquiry-monthly-summary-months');

        if (!totalEl || !averageEl || !monthsEl) {
            return;
        }

        // データがない場合はゼロ・プレースホルダーで表示
        if (!monthlyData || monthlyData.length === 0) {
            totalEl.textContent = '0件';
            totalEl.className = 'inquiry-monthly-summary-card-value';
            averageEl.textContent = '0件';
            averageEl.className = 'inquiry-monthly-summary-card-value';
            maxMonthEl.textContent = '―';
            maxMonthEl.className = 'inquiry-monthly-summary-card-value placeholder';
            maxCountEl.textContent = '0件';
            maxCountEl.className = 'inquiry-monthly-summary-card-amount placeholder';
            minMonthEl.textContent = '―';
            minMonthEl.className = 'inquiry-monthly-summary-card-value placeholder';
            minCountEl.textContent = '0件';
            minCountEl.className = 'inquiry-monthly-summary-card-amount placeholder';
            monthsEl.textContent = '0か月';
            monthsEl.className = 'inquiry-monthly-summary-card-value';
            return;
        }

        const counts = monthlyData.map(function (m) { return m.count; });
        const total = counts.reduce(function (sum, c) { return sum + c; }, 0);
        const average = monthlyData.length > 0 ? Math.round(total / monthlyData.length) : 0;

        const maxCount = Math.max.apply(null, counts);
        const minCount = Math.min.apply(null, counts);
        const maxIdx = counts.indexOf(maxCount);
        const minIdx = counts.indexOf(minCount);

        totalEl.textContent = total + '件';
        totalEl.className = 'inquiry-monthly-summary-card-value';
        averageEl.textContent = average + '件';
        averageEl.className = 'inquiry-monthly-summary-card-value';

        if (maxIdx >= 0) {
            maxMonthEl.textContent = monthlyData[maxIdx].month;
            maxMonthEl.className = 'inquiry-monthly-summary-card-value';
            maxCountEl.textContent = maxCount + '件';
            maxCountEl.className = 'inquiry-monthly-summary-card-amount';
        }

        if (minIdx >= 0) {
            minMonthEl.textContent = monthlyData[minIdx].month;
            minMonthEl.className = 'inquiry-monthly-summary-card-value';
            minCountEl.textContent = minCount + '件';
            minCountEl.className = 'inquiry-monthly-summary-card-amount';
        }

        monthsEl.textContent = monthlyData.length + 'か月';
        monthsEl.className = 'inquiry-monthly-summary-card-value';
    }

    // 月別通報件数の数値サマリー更新
    function updateReportMonthlySummary(data) {
        const monthlyData = data || [];

        const totalEl = document.getElementById('report-monthly-summary-total');
        const averageEl = document.getElementById('report-monthly-summary-average');
        const maxMonthEl = document.getElementById('report-monthly-summary-max-month');
        const maxCountEl = document.getElementById('report-monthly-summary-max-count');
        const minMonthEl = document.getElementById('report-monthly-summary-min-month');
        const minCountEl = document.getElementById('report-monthly-summary-min-count');
        const monthsEl = document.getElementById('report-monthly-summary-months');

        if (!totalEl || !averageEl || !monthsEl) {
            return;
        }

        // データがない場合はゼロ・プレースホルダーで表示
        if (!monthlyData || monthlyData.length === 0) {
            totalEl.textContent = '0件';
            totalEl.className = 'report-monthly-summary-card-value';
            averageEl.textContent = '0件';
            averageEl.className = 'report-monthly-summary-card-value';
            maxMonthEl.textContent = '―';
            maxMonthEl.className = 'report-monthly-summary-card-value placeholder';
            maxCountEl.textContent = '0件';
            maxCountEl.className = 'report-monthly-summary-card-amount placeholder';
            minMonthEl.textContent = '―';
            minMonthEl.className = 'report-monthly-summary-card-value placeholder';
            minCountEl.textContent = '0件';
            minCountEl.className = 'report-monthly-summary-card-amount placeholder';
            monthsEl.textContent = '0か月';
            monthsEl.className = 'report-monthly-summary-card-value';
            return;
        }

        const counts = monthlyData.map(function (m) { return m.count; });
        const total = counts.reduce(function (sum, c) { return sum + c; }, 0);
        const average = monthlyData.length > 0 ? Math.round(total / monthlyData.length) : 0;

        const maxCount = Math.max.apply(null, counts);
        const minCount = Math.min.apply(null, counts);
        const maxIdx = counts.indexOf(maxCount);
        const minIdx = counts.indexOf(minCount);

        totalEl.textContent = total + '件';
        totalEl.className = 'report-monthly-summary-card-value';
        averageEl.textContent = average + '件';
        averageEl.className = 'report-monthly-summary-card-value';

        if (maxIdx >= 0) {
            maxMonthEl.textContent = monthlyData[maxIdx].month;
            maxMonthEl.className = 'report-monthly-summary-card-value';
            maxCountEl.textContent = maxCount + '件';
            maxCountEl.className = 'report-monthly-summary-card-amount';
        }

        if (minIdx >= 0) {
            minMonthEl.textContent = monthlyData[minIdx].month;
            minMonthEl.className = 'report-monthly-summary-card-value';
            minCountEl.textContent = minCount + '件';
            minCountEl.className = 'report-monthly-summary-card-amount';
        }

        monthsEl.textContent = monthlyData.length + 'か月';
        monthsEl.className = 'report-monthly-summary-card-value';
    }

    // 月別購入件数の数値サマリー更新
    function updatePurchaseSummary(data) {
        const monthlyData = data || [];

        const totalEl = document.getElementById('purchase-count-summary-total');
        const averageEl = document.getElementById('purchase-count-summary-average');
        const maxMonthEl = document.getElementById('purchase-count-summary-max-month');
        const maxCountEl = document.getElementById('purchase-count-summary-max-count');

        if (!totalEl || !averageEl || !maxMonthEl || !maxCountEl) {
            return;
        }

        // データがない場合はゼロ・プレースホルダーで表示
        if (!monthlyData || monthlyData.length === 0) {
            totalEl.textContent = '0件';
            totalEl.className = 'purchase-count-summary-card-value';
            averageEl.textContent = '0件';
            averageEl.className = 'purchase-count-summary-card-value';
            maxMonthEl.textContent = 'データなし';
            maxMonthEl.className = 'purchase-count-summary-card-value placeholder';
            maxCountEl.textContent = '0件';
            maxCountEl.className = 'purchase-count-summary-card-amount placeholder';
            return;
        }

        const counts = monthlyData.map(function (m) { return m.count; });
        const total = counts.reduce(function (sum, c) { return sum + c; }, 0);
        const average = monthlyData.length > 0 ? Math.round(total / monthlyData.length) : 0;

        const maxCount = Math.max.apply(null, counts);
        const maxIdx = counts.indexOf(maxCount);

        totalEl.textContent = total.toLocaleString() + '件';
        totalEl.className = 'purchase-count-summary-card-value';
        averageEl.textContent = average.toLocaleString() + '件';
        averageEl.className = 'purchase-count-summary-card-value';

        if (maxIdx >= 0) {
            maxMonthEl.textContent = monthlyData[maxIdx].month;
            maxMonthEl.className = 'purchase-count-summary-card-value';
            maxCountEl.textContent = maxCount.toLocaleString() + '件';
            maxCountEl.className = 'purchase-count-summary-card-amount';
        }
    }

    // 月別取引完了件数の数値サマリー更新
    function updateCompletedSummary(data) {
        const monthlyData = data || [];

        const totalEl = document.getElementById('completed-count-summary-total');
        const averageEl = document.getElementById('completed-count-summary-average');
        const maxMonthEl = document.getElementById('completed-count-summary-max-month');
        const maxCountEl = document.getElementById('completed-count-summary-max-count');

        if (!totalEl || !averageEl || !maxMonthEl || !maxCountEl) {
            return;
        }

        // データがない場合はゼロ・プレースホルダーで表示
        if (!monthlyData || monthlyData.length === 0) {
            totalEl.textContent = '0件';
            totalEl.className = 'completed-count-summary-card-value';
            averageEl.textContent = '0件';
            averageEl.className = 'completed-count-summary-card-value';
            maxMonthEl.textContent = 'データなし';
            maxMonthEl.className = 'completed-count-summary-card-value placeholder';
            maxCountEl.textContent = '0件';
            maxCountEl.className = 'completed-count-summary-card-amount placeholder';
            return;
        }

        const counts = monthlyData.map(function (m) { return m.count; });
        const total = counts.reduce(function (sum, c) { return sum + c; }, 0);
        const average = monthlyData.length > 0 ? Math.round(total / monthlyData.length) : 0;

        const maxCount = Math.max.apply(null, counts);
        const maxIdx = counts.indexOf(maxCount);

        totalEl.textContent = total.toLocaleString() + '件';
        totalEl.className = 'completed-count-summary-card-value';
        averageEl.textContent = average.toLocaleString() + '件';
        averageEl.className = 'completed-count-summary-card-value';

        if (maxIdx >= 0) {
            maxMonthEl.textContent = monthlyData[maxIdx].month;
            maxMonthEl.className = 'completed-count-summary-card-value';
            maxCountEl.textContent = maxCount.toLocaleString() + '件';
            maxCountEl.className = 'completed-count-summary-card-amount';
        }
    }

    // 月別売上金額の数値サマリー更新
    function updateSalesAmountSummary(data) {
        const monthlyData = data || [];

        const totalEl = document.getElementById('sales-amount-summary-total');
        const averageEl = document.getElementById('sales-amount-summary-average');
        const maxMonthEl = document.getElementById('sales-amount-summary-max-month');
        const maxCountEl = document.getElementById('sales-amount-summary-max-amount');

        if (!totalEl || !averageEl || !maxMonthEl || !maxCountEl) {
            return;
        }

        // データがない場合はゼロ・プレースホルダーで表示
        if (!monthlyData || monthlyData.length === 0) {
            totalEl.textContent = '0円';
            totalEl.className = 'sales-amount-summary-card-value';
            averageEl.textContent = '0円';
            averageEl.className = 'sales-amount-summary-card-value';
            maxMonthEl.textContent = 'データなし';
            maxMonthEl.className = 'sales-amount-summary-card-value placeholder';
            maxCountEl.textContent = '0円';
            maxCountEl.className = 'sales-amount-summary-card-amount placeholder';
            return;
        }

        const amounts = monthlyData.map(function (m) { return m.amount; });
        const total = amounts.reduce(function (sum, a) { return sum + a; }, 0);
        const average = monthlyData.length > 0 ? Math.round(total / monthlyData.length) : 0;

        const maxAmount = Math.max.apply(null, amounts);
        const maxIdx = amounts.indexOf(maxAmount);

        totalEl.textContent = total.toLocaleString() + '円';
        totalEl.className = 'sales-amount-summary-card-value';
        averageEl.textContent = average.toLocaleString() + '円';
        averageEl.className = 'sales-amount-summary-card-value';

        if (maxIdx >= 0) {
            maxMonthEl.textContent = monthlyData[maxIdx].month;
            maxMonthEl.className = 'sales-amount-summary-card-value';
            maxCountEl.textContent = maxAmount.toLocaleString() + '円';
            maxCountEl.className = 'sales-amount-summary-card-amount';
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
