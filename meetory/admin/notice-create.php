<?php

// 管理者認証を共通化
require_once __DIR__ . '/includes/admin-auth.php';

// 通知生成関数を読み込む
require_once __DIR__ . '/../notifications/create-notification.php';

$pdo = getPDO();

// CSRFトークンを作成（共通パターンに合わせる）
if (
    !isset($_SESSION['csrf_token']) ||
    !is_string($_SESSION['csrf_token']) ||
    $_SESSION['csrf_token'] === ''
) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrf_token = $_SESSION['csrf_token'];

$escape = static function ($value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
};

// エラーメッセージ
$errors = [];
$flash_message = '';
$flash_type = '';

// 入力値の保持用
$input_title = '';
$input_content = '';
$input_published_at = '';
$input_expires_at = '';

// POST処理
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // CSRFトークンを検証
    $post_csrf = $_POST['csrf_token'] ?? '';
    if (
        !is_string($post_csrf) ||
        empty($_SESSION['csrf_token']) ||
        !is_string($_SESSION['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $post_csrf)
    ) {
        http_response_code(400);
        $_SESSION['notice_flash_message'] = '不正なリクエストです。画面を開き直してください。';
        $_SESSION['notice_flash_type'] = 'error';
        header('Location: notice-create.php');
        exit;
    }

    // 入力値を取得
    $input_title = $_POST['title'] ?? '';
    $input_content = $_POST['content'] ?? '';
    $input_published_at = $_POST['published_at'] ?? '';
    $input_expires_at = $_POST['expires_at'] ?? '';

    $input_title = is_string($input_title) ? trim($input_title) : '';
    $input_content = is_string($input_content) ? trim($input_content) : '';
    $input_published_at = is_string($input_published_at) ? trim($input_published_at) : '';
    $input_expires_at = is_string($input_expires_at) ? trim($input_expires_at) : '';

    // バリデーション：タイトル
    if ($input_title === '') {
        $errors[] = 'タイトルを入力してください。';
    } elseif (mb_strlen($input_title, 'UTF-8') > 255) {
        $errors[] = 'タイトルは255文字以内で入力してください。';
    }

    // バリデーション：本文
    if ($input_content === '') {
        $errors[] = '本文を入力してください。';
    }

    // バリデーション：公開開始日時
    $published_at = null;
    if ($input_published_at !== '') {
        $dt = DateTime::createFromFormat('Y-m-d\TH:i', $input_published_at);
        if ($dt === false) {
            $errors[] = '公開開始日時が不正です。';
        } else {
            $published_at = $dt->format('Y-m-d H:i:s');
        }
    }

    // バリデーション：掲載終了日時
    $expires_at = null;
    if ($input_expires_at !== '') {
        $dt = DateTime::createFromFormat('Y-m-d\TH:i', $input_expires_at);
        if ($dt === false) {
            $errors[] = '掲載終了日時が不正です。';
        } else {
            $expires_at = $dt->format('Y-m-d H:i:s');
        }
    }

    // 公開開始日時と掲載終了日時の整合性チェック
    if ($published_at !== null && $expires_at !== null && $published_at >= $expires_at) {
        $errors[] = '掲載終了日時は公開開始日時より後の日時を指定してください。';
    }

    // エラーがない場合は保存
    if (empty($errors)) {
        $admin_id = (int) $_SESSION['user_id'];

        // is_published の決定：公開ボタンなら1、下書きボタンなら0
        $is_published = isset($_POST['action_publish']) && $_POST['action_publish'] === '1' ? 1 : 0;

        try {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare("
                INSERT INTO notices
                (title, content, is_published, published_at, expires_at, created_by, created_at, updated_at)
                VALUES
                (:title, :content, :is_published, :published_at, :expires_at, :created_by, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)
            ");
            $stmt->execute([
                ':title'        => $input_title,
                ':content'      => $input_content,
                ':is_published' => $is_published,
                ':published_at' => $published_at,
                ':expires_at'   => $expires_at,
                ':created_by'   => $admin_id,
            ]);

            $notice_id = (int) $pdo->lastInsertId();

            // コミット
            $pdo->commit();

            // 即時公開の場合のみ通知を送信（下書き・予約公開・掲載期限切れは送信しない）
            $now = date('Y-m-d H:i:s');
            $shouldSendNotification = (
                $is_published === 1
                && ($published_at === null || $published_at <= $now)
                && ($expires_at === null || $expires_at > $now)
            );

            if ($shouldSendNotification) {
                try {
                    // 通知対象ユーザーを取得（users と notification_settings を LEFT JOIN）
                    $stmtUsers = $pdo->prepare("
                        SELECT u.user_id
                        FROM users AS u
                        LEFT JOIN notification_settings AS ns
                            ON u.user_id = ns.user_id
                        WHERE COALESCE(ns.enabled, 1) = 1
                          AND COALESCE(ns.type_admin, 1) = 1
                    ");
                    $stmtUsers->execute();
                    $targetUserIds = $stmtUsers->fetchAll(PDO::FETCH_COLUMN);

                    // 既に同じ notice_id の通知があるか確認してから送信
                    $stmtCheck = $pdo->prepare("
                        SELECT COUNT(*)
                        FROM notifications
                        WHERE type = :type
                          AND related_id = :related_id
                          AND user_id = :user_id
                    ");

                    foreach ($targetUserIds as $targetUserId) {
                        // 重複チェック
                        $stmtCheck->execute([
                            ':type'      => 'admin',
                            ':related_id' => $notice_id,
                            ':user_id'   => $targetUserId,
                        ]);
                        $existingCount = (int) $stmtCheck->fetchColumn();

                        if ($existingCount > 0) {
                            continue;
                        }

                        // 通知を作成
                        $result = createNotification(
                            $pdo,
                            $targetUserId,
                            'admin',
                            $input_title,
                            $input_content,
                            $notice_id
                        );

                        if ($result === false) {
                            error_log('notice-create: 通知送信失敗 user_id=' . $targetUserId . ' notice_id=' . $notice_id);
                        }
                    }
                } catch (Throwable $e) {
                    // 通知送信の失敗はお知らせ保存に影響させない
                    error_log('notice-create: 通知送信エラー notice_id=' . $notice_id . ' ' . $e->getMessage());
                }
            }

            // 管理者操作ログを記録
            $actionLabel = $is_published === 1 ? '公開' : '下書き保存';
            createAdminOperationLog(
                $admin_id,
                'notice_create',
                'notice',
                $notice_id,
                'お知らせID ' . $notice_id . ' を作成（' . $actionLabel . '）: ' . $escape($input_title)
            );

            // フラッシュメッセージを設定
            $_SESSION['notice_flash_message'] = 'お知らせを' . $actionLabel . 'しました。';
            $_SESSION['notice_flash_type'] = 'success';

            header('Location: notice-list.php');
            exit;

        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('notice-create-process: ' . $e->getMessage());
            $errors[] = 'お知らせの保存に失敗しました。時間をおいて再度お試しください。';
        }
    }
}

// フラッシュメッセージを取得
if (isset($_SESSION['notice_flash_message'])) {
    $flash_message = $_SESSION['notice_flash_message'];
    $flash_type = $_SESSION['notice_flash_type'] ?? 'info';
    unset($_SESSION['notice_flash_message'], $_SESSION['notice_flash_type']);
}

// 日時入力用フォーマット変換（Y-m-d H:i:s → Y-m-d\TH:i）
$format_datetime_for_input = static function (?string $datetime): string {
    if ($datetime === null || $datetime === '') {
        return '';
    }
    $dt = DateTime::createFromFormat('Y-m-d H:i:s', $datetime);
    if ($dt === false) {
        return '';
    }
    return $dt->format('Y-m-d\TH:i');
};

require '../../meetory-header.php';
?>

<link rel="stylesheet" href="../assets/css/admin.css?v=<?= filemtime(__DIR__ . '/../assets/css/admin.css') ?>">
<style>
/* お知らせ管理作成：レイアウト */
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

/* フォームカード */
.admin-notice-form-card {
    border: 1px solid #e2ebf5;
    border-radius: 16px;
    background-color: #ffffff;
    box-shadow: 0 4px 14px rgba(15, 41, 66, 0.04);
    box-sizing: border-box;
    margin: 0 0 24px;
    overflow: hidden;
}

.admin-notice-form-card h2 {
    margin: 0;
    padding: 16px 20px;
    font-size: 16px;
    font-weight: 800;
    color: #0f2942;
    border-bottom: 1px solid #e2ebf5;
}

.admin-notice-form-body {
    padding: 24px;
}

/* フォームグループ */
.admin-notice-form-group {
    margin: 0 0 20px;
}

.admin-notice-form-group label {
    display: block;
    margin: 0 0 6px;
    font-size: 13px;
    font-weight: 700;
    color: #334155;
}

.admin-notice-form-group input,
.admin-notice-form-group textarea {
    width: 100%;
    height: 42px;
    padding: 0 14px;
    border: 1px solid #e2ebf5;
    border-radius: 8px;
    background-color: #f8fbff;
    font-size: 14px;
    font-family: inherit;
    color: #1e293b;
    box-sizing: border-box;
    outline: none;
    transition: border-color 0.15s, background-color 0.15s;
    resize: vertical;
}

.admin-notice-form-group textarea {
    height: 200px;
    padding: 12px 14px;
}

.admin-notice-form-group input:focus,
.admin-notice-form-group textarea:focus {
    border-color: #1976d2;
    background-color: #ffffff;
}

.admin-notice-form-group input[type="datetime-local"] {
    width: auto;
    max-width: 220px;
}

/* エラーメッセージ */
.admin-notice-form-error {
    margin: 4px 0 0;
    font-size: 12px;
    color: #dc2626;
}

.admin-notice-form-hint {
    margin: 4px 0 0;
    font-size: 12px;
    color: #64748b;
}

/* フラッシュメッセージ */
.admin-notice-flash {
    margin: 0 0 20px;
    padding: 12px 16px;
    border-radius: 8px;
    font-size: 13px;
    font-weight: 700;
    transition: opacity 0.4s ease;
}

.admin-notice-flash-fade-out {
    opacity: 0;
}

.admin-notice-flash-success {
    background-color: #dcfce7;
    color: #166534;
    border: 1px solid #bbf7d0;
}

.admin-notice-flash-error {
    background-color: #fee2e2;
    color: #991b1b;
    border: 1px solid #fecaca;
}

/* アクションボタン群 */
.admin-notice-form-actions {
    display: flex;
    align-items: center;
    gap: 12px;
    margin-top: 24px;
    flex-wrap: wrap;
}

.admin-notice-form-btn {
    height: 42px;
    padding: 0 24px;
    border: none;
    border-radius: 8px;
    font-size: 13px;
    font-weight: 700;
    font-family: inherit;
    cursor: pointer;
    transition: background-color 0.15s, border-color 0.15s;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    justify-content: center;
}

.admin-notice-form-btn-draft {
    background-color: #ffffff;
    color: #334155;
    border: 1px solid #cbd5e1;
}

.admin-notice-form-btn-draft:hover {
    background-color: #f1f5f9;
    border-color: #94a3b8;
}

.admin-notice-form-btn-publish {
    background-color: #1976d2;
    color: #ffffff;
}

.admin-notice-form-btn-publish:hover {
    background-color: #1565c0;
}

/* 戻るリンク */
.admin-notice-back-link {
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

.admin-notice-back-link:hover {
    background-color: #eef6fd;
}

/* レスポンシブ */
@media (max-width: 768px) {
    .main-container.admin-container {
        padding: 14px 10px 100px;
    }

    .main-container.admin-container .admin-main-content {
        padding: 20px 16px;
    }

    .admin-notice-form-actions {
        flex-direction: column;
        align-items: stretch;
    }

    .admin-notice-form-btn {
        width: 100%;
        justify-content: center;
    }

    .admin-notice-back-link {
        width: 100%;
        justify-content: center;
    }
}
</style>

<main class="main-container admin-container">
    <div class="admin-layout">
        <?php require __DIR__ . '/includes/admin-sidebar.php'; ?>
        <div class="admin-main-content">

    <h1 class="admin-page-title">お知らせ作成</h1>

    <nav class="admin-breadcrumb">
        <a href="index.php">ホーム</a>
        <span class="admin-breadcrumb-separator">›</span>
        <a href="notice-list.php">お知らせ管理</a>
        <span class="admin-breadcrumb-separator">›</span>
        <span>お知らせ作成</span>
    </nav>

    <?php if ($flash_message !== ''): ?>
        <p id="admin-notice-flash" class="admin-notice-flash admin-notice-flash-<?= $escape($flash_type) ?>"><?= $escape($flash_message) ?></p>
    <?php endif; ?>

    <?php if (!empty($errors)): ?>
        <div class="admin-notice-flash admin-notice-flash-error">
            <?php foreach ($errors as $err): ?>
                <p><?= $escape($err) ?></p>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <div class="admin-notice-form-card">
        <h2>お知らせ内容</h2>
        <div class="admin-notice-form-body">
            <form id="notice-create-form" action="notice-create.php" method="post">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8') ?>">

                <div class="admin-notice-form-group">
                    <label for="title">タイトル <span style="color: #dc2626;">※必須</span></label>
                    <input
                        type="text"
                        name="title"
                        id="title"
                        maxlength="255"
                        value="<?= $escape($input_title) ?>"
                        placeholder="タイトルを入力してください"
                    >
                    <?php if (in_array('タイトルを入力してください。', $errors, true) || in_array('タイトルは255文字以内で入力してください。', $errors, true)): ?>
                        <p class="admin-notice-form-error"><?= $escape(in_array('タイトルを入力してください。', $errors, true) ? 'タイトルを入力してください。' : 'タイトルは255文字以内で入力してください。') ?></p>
                    <?php endif; ?>
                </div>

                <div class="admin-notice-form-group">
                    <label for="content">本文 <span style="color: #dc2626;">※必須</span></label>
                    <textarea name="content" id="content" placeholder="本文を入力してください"><?= $escape($input_content) ?></textarea>
                    <?php if (in_array('本文を入力してください。', $errors, true)): ?>
                        <p class="admin-notice-form-error">本文を入力してください。</p>
                    <?php endif; ?>
                </div>

                <div class="admin-notice-form-group">
                    <label for="published_at">公開開始日時</label>
                    <input
                        type="datetime-local"
                        name="published_at"
                        id="published_at"
                        value="<?= $escape($format_datetime_for_input($input_published_at)) ?>"
                    >
                    <p class="admin-notice-form-hint">未入力の場合は即時公開可能な状態になります。</p>
                </div>

                <div class="admin-notice-form-group">
                    <label for="expires_at">掲載終了日時</label>
                    <input
                        type="datetime-local"
                        name="expires_at"
                        id="expires_at"
                        value="<?= $escape($format_datetime_for_input($input_expires_at)) ?>"
                    >
                    <p class="admin-notice-form-hint">未入力の場合は無期限になります。</p>
                </div>

                <div class="admin-notice-form-actions">
                    <a href="notice-list.php" class="admin-notice-back-link">一覧へ戻る</a>

                    <button
                        type="submit"
                        name="action_publish"
                        value="0"
                        class="admin-notice-form-btn admin-notice-form-btn-draft"
                    >
                        下書き保存
                    </button>

                    <button
                        type="submit"
                        name="action_publish"
                        value="1"
                        class="admin-notice-form-btn admin-notice-form-btn-publish"
                    >
                        公開
                    </button>
                </div>
            </form>
        </div>
    </div>

        </div>
    </div>
</main>

<?php require '../../meetory-footer.php'; ?>

<script>
(function () {
    'use strict';

    // 成功フラッシュメッセージ：3秒後にフェードアウトして非表示にする
    (function () {
        var flash = document.getElementById('admin-notice-flash');
        if (!flash) {
            return;
        }
        if (flash.classList.contains('admin-notice-flash-success')) {
            setTimeout(function () {
                flash.classList.add('admin-notice-flash-fade-out');
                flash.addEventListener('transitionend', function () {
                    flash.style.display = 'none';
                }, { once: true });
            }, 3000);
        }
    })();
})();
</script>
