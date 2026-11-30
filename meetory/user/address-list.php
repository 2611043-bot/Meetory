<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
require_once '../../meetory-functions.php';
$pdo = getPDO();
if (
    !isset($_SESSION['user_id']) ||
    filter_var($_SESSION['user_id'], FILTER_VALIDATE_INT) === false ||
    (int) $_SESSION['user_id'] <= 0
) {
    header('Location: login.php');
    exit;
}
$user_id = (int) $_SESSION['user_id'];
if (!isset($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token']) || $_SESSION['csrf_token'] === '') {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrf_token = $_SESSION['csrf_token'];
$stmt = $pdo->prepare('SELECT * FROM user_addresses WHERE user_id = ? ORDER BY is_default DESC, address_id DESC');
$stmt->execute([$user_id]);
$addresses = $stmt->fetchAll(PDO::FETCH_ASSOC);
require '../../meetory-header.php';
?>
<link rel="stylesheet" href="/Meetory/meetory/assets/css/address-list.css?v=<?= filemtime(__DIR__ . '/../assets/css/address-list.css') ?>">

<h1>住所管理</h1>
<?php if (isset($_SESSION['flash_success'])): ?>
<p class="success-msg"><?= htmlspecialchars($_SESSION['flash_success'], ENT_QUOTES, 'UTF-8') ?></p>
<?php unset($_SESSION['flash_success']); endif; ?>
<?php if (isset($_SESSION['flash_error'])): ?>
<p class="error-msg"><?= htmlspecialchars($_SESSION['flash_error'], ENT_QUOTES, 'UTF-8') ?></p>
<?php unset($_SESSION['flash_error']); endif; ?>
<p><a href="address-register.php">新しい住所を登録する</a></p>
<?php if (empty($addresses)): ?>
<p>登録された住所はありません。</p>
<?php else: ?>
<?php foreach ($addresses as $a): ?>
<div class="address-card">
    <p><?= htmlspecialchars($a['recipient_name'], ENT_QUOTES, 'UTF-8') ?>
        <?php if ($a['is_default']): ?><strong>（デフォルト）</strong><?php endif; ?></p>
    <p>〒<?= htmlspecialchars($a['postal_code'], ENT_QUOTES, 'UTF-8') ?></p>
    <p><?= htmlspecialchars($a['prefecture'] . $a['city'] . $a['address_line'], ENT_QUOTES, 'UTF-8') ?></p>
    <p><?= htmlspecialchars($a['building'], ENT_QUOTES, 'UTF-8') ?></p>
    <p>TEL: <?= htmlspecialchars($a['phone'], ENT_QUOTES, 'UTF-8') ?></p>
    <p>
        <a href="address-edit.php?address_id=<?= (int)$a['address_id'] ?>">編集</a>
        <button
            type="button"
            class="address-delete-trigger"
            data-address-id="<?= (int)$a['address_id'] ?>"
            data-recipient="<?= htmlspecialchars($a['recipient_name'], ENT_QUOTES, 'UTF-8') ?>"
            data-postal-code="<?= htmlspecialchars($a['postal_code'], ENT_QUOTES, 'UTF-8') ?>"
            data-address="<?= htmlspecialchars($a['prefecture'] . $a['city'] . $a['address_line'], ENT_QUOTES, 'UTF-8') ?>"
            data-building="<?= htmlspecialchars((string)($a['building'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
            data-phone="<?= htmlspecialchars($a['phone'], ENT_QUOTES, 'UTF-8') ?>"
            data-is-default="<?= (int)$a['is_default'] ?>"
        >削除</button>
        <?php if (!$a['is_default']): ?>
        <form method="post" action="address-default-process.php" style="display:inline">
            <input type="hidden" name="address_id" value="<?= (int)$a['address_id'] ?>">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8') ?>">
            <button type="submit">デフォルトに設定</button>
        </form>
        <?php endif; ?>
    </p>
</div>
<?php endforeach; ?>
<?php endif; ?>

<div class="delete-account-modal-overlay" id="addressDeleteOverlay" aria-hidden="true"></div>
<div
    class="delete-account-modal address-delete-modal"
    id="addressDeleteModal"
    role="dialog"
    aria-modal="true"
    aria-labelledby="addressDeleteTitle"
    aria-hidden="true"
    tabindex="-1"
>
    <div class="delete-account-modal-content">
        <h2 class="delete-account-modal-title" id="addressDeleteTitle">この住所を削除しますか？</h2>
        <p class="delete-account-modal-warning">削除した住所は元に戻せません。</p>
        <dl class="address-delete-modal-details">
            <div>
                <dt>お届け先</dt>
                <dd id="addressDeleteRecipient"></dd>
            </div>
            <div>
                <dt>郵便番号</dt>
                <dd id="addressDeletePostalCode"></dd>
            </div>
            <div>
                <dt>住所</dt>
                <dd id="addressDeleteAddress"></dd>
            </div>
            <div id="addressDeleteBuildingRow" hidden>
                <dt>建物名</dt>
                <dd id="addressDeleteBuilding"></dd>
            </div>
            <div>
                <dt>電話番号</dt>
                <dd id="addressDeletePhone"></dd>
            </div>
        </dl>
        <p class="address-delete-modal-note" id="addressDeleteDefaultNote" hidden>
            ほかの住所が登録されている場合は、削除後に別の住所がデフォルトに設定されます。
        </p>
        <form method="post" action="address-delete-process.php">
            <input type="hidden" name="address_id" id="addressDeleteId" value="">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8') ?>">
            <div class="delete-account-modal-actions address-delete-modal-actions">
                <button
                    type="button"
                    class="delete-account-modal-btn delete-account-modal-cancel"
                    id="addressDeleteCancel"
                >キャンセル</button>
                <button
                    type="submit"
                    class="delete-account-modal-btn delete-account-modal-confirm"
                >削除する</button>
            </div>
        </form>
    </div>
</div>

<script>
(function () {
    var overlay = document.getElementById('addressDeleteOverlay');
    var modal = document.getElementById('addressDeleteModal');
    var cancelButton = document.getElementById('addressDeleteCancel');
    var deleteId = document.getElementById('addressDeleteId');
    var buildingRow = document.getElementById('addressDeleteBuildingRow');
    var defaultNote = document.getElementById('addressDeleteDefaultNote');
    var activeTrigger = null;
    var previousBodyOverflow = '';

    if (!overlay || !modal || !cancelButton || !deleteId || !buildingRow || !defaultNote) {
        return;
    }

    function setText(id, value) {
        document.getElementById(id).textContent = value || '';
    }

    function openModal(trigger) {
        activeTrigger = trigger;
        deleteId.value = trigger.dataset.addressId;
        setText('addressDeleteRecipient', trigger.dataset.recipient);
        setText('addressDeletePostalCode', '〒' + trigger.dataset.postalCode);
        setText('addressDeleteAddress', trigger.dataset.address);
        setText('addressDeleteBuilding', trigger.dataset.building);
        setText('addressDeletePhone', trigger.dataset.phone);
        buildingRow.hidden = !trigger.dataset.building;
        defaultNote.hidden = trigger.dataset.isDefault !== '1';

        previousBodyOverflow = document.body.style.overflow;
        document.body.style.overflow = 'hidden';
        overlay.classList.add('open');
        modal.classList.add('open');
        overlay.setAttribute('aria-hidden', 'false');
        modal.setAttribute('aria-hidden', 'false');
        cancelButton.focus();
    }

    function closeModal() {
        overlay.classList.remove('open');
        modal.classList.remove('open');
        overlay.setAttribute('aria-hidden', 'true');
        modal.setAttribute('aria-hidden', 'true');
        document.body.style.overflow = previousBodyOverflow;

        if (activeTrigger) {
            activeTrigger.focus();
            activeTrigger = null;
        }
    }

    document.querySelectorAll('.address-delete-trigger').forEach(function (trigger) {
        trigger.addEventListener('click', function () {
            openModal(trigger);
        });
    });

    cancelButton.addEventListener('click', closeModal);
    overlay.addEventListener('click', function (event) {
        if (event.target === overlay) {
            closeModal();
        }
    });
    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && modal.classList.contains('open')) {
            closeModal();
        }
    });
})();
</script>

<?php require '../../meetory-footer.php'; ?>
