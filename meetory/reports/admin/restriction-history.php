<?php

require_once __DIR__ . '/../../admin/includes/admin-auth.php';

$pdo = getPDO();

$target_user_id = filter_input(INPUT_GET, 'user_id', FILTER_VALIDATE_INT);
if ($target_user_id === false || $target_user_id === null || $target_user_id <= 0) {
    exit('ユーザーIDが正しくありません。');
}

$stmt = $pdo->prepare('SELECT user_id, user_name FROM users WHERE user_id = ? LIMIT 1');
$stmt->execute([$target_user_id]);
$target_user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$target_user) {
    exit('ユーザーが見つかりません。');
}

$history = getRestrictionHistory($pdo, $target_user_id);

require '../../../meetory-header.php';
?>

<link rel="stylesheet" href="../../assets/css/admin.css?v=<?= filemtime(__DIR__ . '/../../assets/css/admin.css') ?>">
<link rel="stylesheet" href="../../assets/css/reports.css">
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

/* 制限履歴テーブル */
.report-list {
    width: 100%;
    border-collapse: collapse;
    background-color: #ffffff;
    border: 1px solid #e2ebf5;
    border-radius: 12px;
    overflow: hidden;
    box-sizing: border-box;
}

.report-list thead th {
    padding: 12px 16px;
    border-bottom: 1px solid #f1f5f9;
    background-color: #f8fbff;
    font-size: 12px;
    font-weight: 700;
    color: #64748b;
    text-align: left;
    white-space: nowrap;
}

.report-list tbody td {
    padding: 12px 16px;
    border-bottom: 1px solid #f1f5f9;
    font-size: 13px;
    color: #1e293b;
    vertical-align: middle;
}

.report-list tbody tr:last-child td {
    border-bottom: none;
}

.report-list tbody tr:hover td {
    background-color: #f8fbff;
}

/* 戻るボタン（水色デザイン） */
.restriction-back-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    height: 38px;
    padding: 0 18px;
    margin-right: 10px;
    border: 1px solid #1976d2;
    border-radius: 8px;
    background-color: #ffffff;
    color: #1976d2;
    font-size: 13px;
    font-weight: 700;
    text-decoration: none;
    transition: background-color 0.15s;
}

.restriction-back-btn:hover {
    background-color: #eef6fd;
}
</style>

<main class="main-container admin-container">
    <div class="admin-layout">
        <?php require __DIR__ . '/../../admin/includes/admin-sidebar.php'; ?>
        <div class="admin-main-content">

    <h1 class="admin-page-title">制限履歴：<?= htmlspecialchars($target_user['user_name'], ENT_QUOTES, 'UTF-8') ?></h1>

    <nav class="admin-breadcrumb">
        <a href="index.php">ホーム</a>
        <span class="admin-breadcrumb-separator">›</span>
        <a href="users.php">ユーザー一覧</a>
        <span class="admin-breadcrumb-separator">›</span>
        <span>制限履歴</span>
    </nav>

    <p>
        <a href="restriction-form.php?user_id=<?= (int) $target_user_id ?>" class="restriction-back-btn">制限管理に戻る</a>
        <a href="users.php" class="restriction-back-btn">ユーザー一覧に戻る</a>
    </p>

    <?php if (empty($history)): ?>
        <p>履歴はありません。</p>
    <?php else: ?>
        <table class="report-list">
            <thead>
                <tr>
                    <th>日時</th>
                    <th>操作</th>
                    <th>種類</th>
                    <th>理由</th>
                    <th>管理者</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($history as $h): ?>
                    <?php
                    $adminName = '(不明)';
                    if (!empty($h['admin_id'])) {
                        $aStmt = $pdo->prepare('SELECT user_name FROM users WHERE user_id = ? LIMIT 1');
                        $aStmt->execute([(int) $h['admin_id']]);
                        $aRow = $aStmt->fetch(PDO::FETCH_ASSOC);
                        if ($aRow) {
                            $adminName = htmlspecialchars($aRow['user_name'], ENT_QUOTES, 'UTF-8');
                        }
                    }
                    $actionLabels = [
                        'created' => '設定',
                        'changed' => '変更',
                        'revoked' => '解除',
                        'expired' => '期限切れ',
                    ];
                    $actionLabel = $actionLabels[$h['action']] ?? $h['action'];
                    ?>
                    <tr>
                        <td><?= htmlspecialchars(date('Y/m/d H:i', strtotime($h['logged_at'])), ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($actionLabel, ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars(getRestrictionTypeLabel($h['restriction_type']), ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= $h['reason'] !== null ? nl2br(htmlspecialchars($h['reason'], ENT_QUOTES, 'UTF-8')) : '－' ?></td>
                        <td><?= $adminName ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>

        </div>
    </div>
</main>

<?php require '../../../meetory-footer.php'; ?>
