<?php

// 管理者認証を共通化
require_once __DIR__ . '/includes/admin-auth.php';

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
$input_is_published = '';

// notice_idの取得・検証
$notice_id = filter_input(INPUT_GET, 'notice_id', FILTER_VALIDATE_INT);
if (
    $notice_id === false ||
    $notice_id === null ||
    $notice_id <= 0
) {
    header('Location: notice-list.php');
    exit;
}

// 対象お知らせを取得
$stmt = $pdo->prepare(
    'SELECT title, content, is_published, published_at, expires_at, created_by, created_at AS notice_created_at, updated_at
    FROM notices
    WHERE notice_id = ?'
);
$stmt->execute([$notice_id]);
$notice = $stmt->fetch(PDO::FETCH_ASSOC);

// 対象が存在しない場合は一覧へ戻す
if (!$notice) {
    header('Location: notice-list.php');
    exit;
}

// 初期入力値を設定
$input_title = $notice['title'] ?? '';
$input_content = $notice['content'] ?? '';
$input_published_at = $notice['published_at'] ?? '';
$input_expires_at = $notice['expires_at'] ?? '';
$input_is_published = (int) ($notice['is_published'] ?? 0);

// POST処理（更新）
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
        header('Location: notice-edit.php?notice_id=' . $notice_id);
        exit;
    }

    // 入力値を取得
    $input_title = $_POST['title'] ?? '';
    $input_content = $_POST['content'] ?? '';
    $input_published_at = $_POST['published_at'] ?? '';
    $input_expires_at = $_POST['expires_at'] ?? '';
    $input_is_published = $_POST['is_published'] ?? '';

    $input_title = is_string($input_title) ? trim($input_title) : '';
    $input_content = is_string($input_content) ? trim($input_content) : '';
    $input_published_at = is_string($input_published_at) ? trim($input_published_at) : '';
    $input_expires_at = is_string($input_expires_at) ? trim($input_expires_at) : '';
    $input_is_published = is_string($input_is_published) ? trim($input_is_published) : '';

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

    // バリデーション：公開状態
    if ($input_is_published !== '0' && $input_is_published !== '1') {
        $errors[] = '公開状態を選択してください。';
    }

    // エラーがない場合は更新
    if (empty($errors)) {
        $admin_id = (int) $_SESSION['user_id'];
        $is_published = (int) $input_is_published;

        try {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare("
                UPDATE notices
                SET title = :title,
                    content = :content,
                    is_published = :is_published,
                    published_at = :published_at,
                    expires_at = :expires_at,
                    updated_at = CURRENT_TIMESTAMP
                WHERE notice_id = :notice_id
            ");
            $stmt->execute([
                ':title'        => $input_title,
                ':content'      => $input_content,
                ':is_published' => $is_published,
                ':published_at' => $published_at,
                ':expires_at'   => $expires_at,
                ':notice_id'    => $notice_id,
            ]);

            if ($stmt->rowCount() !== 1) {
                throw new RuntimeException('お知らせを更新できませんでした。');
            }

            // コミット
            $pdo->commit();

            // 管理者操作ログを記録
            $publishLabel = $is_published === 1 ? '公開' : '非公開';
            createAdminOperationLog(
                $admin_id,
                'notice_update',
                'notice',
                $notice_id,
                'お知らせID ' . $notice_id . ' を更新（' . $publishLabel . '）: ' . $escape($input_title)
            );

            // フラッシュメッセージを設定
            $_SESSION['notice_flash_message'] = 'お知らせを更新しました。';
            $_SESSION['notice_flash_type'] = 'success';

            header('Location: notice-list.php');
            exit;

        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('notice-edit-process: ' . $e->getMessage());
            $errors[] = 'お知らせの更新に失敗しました。時間をおいて再度お試しください。';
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
/* お知らせ管理編集：レイアウト */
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

/* お知らせ削除ボタン */
.admin-notice-form-btn-delete {
    background-color: #ffffff;
    color: #dc2626;
    border: 1px solid #fca5a5;
}

.admin-notice-form-btn-delete:hover {
    background-color: #fef2f2;
    border-color: #b91c1c;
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

/* 削除確認モーダル */
.admin-notice-modal-overlay {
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

.admin-notice-modal-container {
    width: 100%;
    max-width: 480px;
    background-color: #ffffff;
    border-radius: 16px;
    box-shadow: 0 20px 25px -5px rgba(15, 41, 66, 0.1), 0 10px 10px -5px rgba(15, 41, 66, 0.04);
    padding: 24px;
    box-sizing: border-box;
    animation: adminNoticeModalFadeIn 0.2s ease-out;
}

@keyframes adminNoticeModalFadeIn {
    from {
        opacity: 0;
        transform: translateY(-8px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.admin-notice-modal-title {
    margin: 0 0 12px;
    font-size: 18px;
    font-weight: 800;
    color: #0f2942;
}

.admin-notice-modal-desc {
    margin: 0 0 24px;
    font-size: 14px;
    color: #475569;
    line-height: 1.5;
}

.admin-notice-modal-actions {
    display: flex;
    gap: 10px;
    justify-content: flex-end;
}

.admin-notice-modal-btn {
    height: 40px;
    padding: 0 20px;
    border: none;
    border-radius: 8px;
    font-size: 13px;
    font-weight: 700;
    cursor: pointer;
    transition: background-color 0.15s, opacity 0.15s;
}

.admin-notice-modal-btn-cancel {
    background-color: #f1f5f9;
    color: #334155;
    border: 1px solid #cbd5e1;
}

.admin-notice-modal-btn-cancel:hover {
    background-color: #e2e8f0;
}

.admin-notice-modal-btn-delete {
    background-color: #dc2626;
    color: #ffffff;
}

.admin-notice-modal-btn-delete:hover {
    background-color: #b91c1c;
}
</style>

<main class="main-container admin-container">
    <div class="admin-layout">
        <?php require __DIR__ . '/includes/admin-sidebar.php'; ?>
        <div class="admin-main-content">

    <h1 class="admin-page-title">お知らせ編集</h1>

    <nav class="admin-breadcrumb">
        <a href="index.php">ホーム</a>
        <span class="admin-breadcrumb-separator">›</span>
        <a href="notice-list.php">お知らせ管理</a>
        <span class="admin-breadcrumb-separator">›</span>
        <span>お知らせ編集</span>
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
            <form id="notice-edit-form" action="notice-edit.php?notice_id=<?= (int) $notice_id ?>" method="post">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="notice_id" value="<?= (int) $notice_id ?>">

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

                <div class="admin-notice-form-group">
                    <label for="is_published">公開状態</label>
                    <select name="is_published" id="is_published">
                        <option value="1" <?= $input_is_published === '1' ? 'selected' : '' ?>>公開</option>
                        <option value="0" <?= $input_is_published === '0' ? 'selected' : '' ?>>非公開</option>
                    </select>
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
                        決定
                    </button>

                    <button
                        type="button"
                        class="admin-notice-form-btn admin-notice-form-btn-delete"
                        onclick="openNoticeDeleteModal()"
                    >
                        お知らせを削除
                    </button>
                </div>
            </form>

            <!-- 削除フォーム（モーダルから送信） -->
            <form id="notice-delete-form" action="notice-delete-process.php" method="post" style="display: none;">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="notice_id" value="<?= (int) $notice_id ?>">
            </form>
        </div>
    </div>

        </div>
    </div>
</main>

<!-- 削除確認モーダル -->
<div id="noticeDeleteModal" class="admin-notice-modal-overlay" role="dialog" aria-modal="true" aria-labelledby="noticeDeleteModalTitle" aria-describedby="noticeDeleteModalDesc" style="display: none;">
    <div class="admin-notice-modal-container">
        <h2 id="noticeDeleteModalTitle" class="admin-notice-modal-title">お知らせを削除しますか？</h2>
        <p id="noticeDeleteModalDesc" class="admin-notice-modal-desc">この操作は取り消せません。お知らせと関連する通知が削除されます。</p>
        <div class="admin-notice-modal-actions">
            <button type="button" class="admin-notice-modal-btn admin-notice-modal-btn-cancel" onclick="closeNoticeDeleteModal()">キャンセル</button>
            <button type="button" class="admin-notice-modal-btn admin-notice-modal-btn-delete" onclick="confirmNoticeDelete()">削除する</button>
        </div>
    </div>
</div>

<?php require '../../meetory-footer.php'; ?>

<script>
(function () {
    'use strict';

    var noticeDeleteModal = document.getElementById('noticeDeleteModal');
    var isSubmitting = false;

    function openNoticeDeleteModal() {
        if (noticeDeleteModal) {
            noticeDeleteModal.style.display = 'flex';
            var cancelBtn = noticeDeleteModal.querySelector('.admin-notice-modal-btn-cancel');
            if (cancelBtn) {
                cancelBtn.focus();
            }
        }
    }

    function closeNoticeDeleteModal() {
        if (noticeDeleteModal) {
            noticeDeleteModal.style.display = 'none';
        }
    }

    function confirmNoticeDelete() {
        if (isSubmitting) {
            return;
        }
        isSubmitting = true;
        var form = document.getElementById('notice-delete-form');
        if (form) {
            form.submit();
        }
    }

    // グローバルスコープに公開（HTMLのonclick属性から呼び出すため）
    window.openNoticeDeleteModal = openNoticeDeleteModal;
    window.closeNoticeDeleteModal = closeNoticeDeleteModal;
    window.confirmNoticeDelete = confirmNoticeDelete;

    // オーバーレイ部分のクリックで閉じる
    if (noticeDeleteModal) {
        noticeDeleteModal.addEventListener('click', function (event) {
            if (event.target === noticeDeleteModal) {
                closeNoticeDeleteModal();
            }
        });
    }

    // Escキーで閉じる
    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && noticeDeleteModal && noticeDeleteModal.style.display === 'flex') {
            closeNoticeDeleteModal();
        }
    });

    // 成功フラッシュメッセージ：3秒後にフェードアウトして非表示にする
    (function () {
        'use strict';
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