<?php
if (session_status() !== PHP_SESSION_ACTIVE) { session_start(); }
require_once '../../meetory-functions.php';
$pdo = getPDO();
if (!isset($_SESSION['user_id']) || filter_var($_SESSION['user_id'], FILTER_VALIDATE_INT) === false || (int)$_SESSION['user_id'] <= 0) { header('Location: login.php'); exit; }
$user_id = (int)$_SESSION['user_id'];
$address_id = filter_input(INPUT_GET, 'address_id', FILTER_VALIDATE_INT);
if (!$address_id || $address_id <= 0) { exit('不正なID'); }
$stmt = $pdo->prepare('SELECT * FROM user_addresses WHERE address_id = ? AND user_id = ?');
$stmt->execute([$address_id, $user_id]);
$addr = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$addr) { exit('住所が見つかりません。'); }
if (!isset($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token']) || $_SESSION['csrf_token'] === '') { $_SESSION['csrf_token'] = bin2hex(random_bytes(32)); }
require '../../meetory-header.php';
?>
<link rel="stylesheet" href="/Meetory/meetory/assets/css/address-delete-confirm.css?v=<?= filemtime(__DIR__ . '/../assets/css/address-delete-confirm.css') ?>">

<section class="address-delete-confirm-page" aria-labelledby="address-delete-confirm-title">
    <div class="address-delete-confirm-card">
        <h1 id="address-delete-confirm-title">住所削除の確認</h1>
        <p class="address-delete-confirm-warning">この住所を削除しますか？削除後は元に戻せません。</p>

        <dl class="address-delete-confirm-details">
            <div>
                <dt>お届け先</dt>
                <dd>
                    <?= htmlspecialchars($addr['recipient_name'], ENT_QUOTES, 'UTF-8') ?>
                    <?php if ((int)$addr['is_default'] === 1): ?>
                    <span class="address-delete-confirm-default">デフォルト</span>
                    <?php endif; ?>
                </dd>
            </div>
            <div>
                <dt>郵便番号</dt>
                <dd>〒<?= htmlspecialchars($addr['postal_code'], ENT_QUOTES, 'UTF-8') ?></dd>
            </div>
            <div>
                <dt>住所</dt>
                <dd><?= htmlspecialchars($addr['prefecture'] . $addr['city'] . $addr['address_line'], ENT_QUOTES, 'UTF-8') ?></dd>
            </div>
            <?php if (!empty($addr['building'])): ?>
            <div>
                <dt>建物名</dt>
                <dd><?= htmlspecialchars($addr['building'], ENT_QUOTES, 'UTF-8') ?></dd>
            </div>
            <?php endif; ?>
            <div>
                <dt>電話番号</dt>
                <dd><?= htmlspecialchars($addr['phone'], ENT_QUOTES, 'UTF-8') ?></dd>
            </div>
        </dl>

        <?php if ((int)$addr['is_default'] === 1): ?>
        <p class="address-delete-confirm-note">ほかの住所が登録されている場合は、削除後に別の住所がデフォルトに設定されます。</p>
        <?php endif; ?>

        <form class="address-delete-confirm-form" method="post" action="address-delete-process.php">
            <input type="hidden" name="address_id" value="<?= (int)$addr['address_id'] ?>">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
            <div class="address-delete-confirm-actions">
                <a class="address-delete-confirm-cancel" href="address-list.php">キャンセル</a>
                <button class="address-delete-confirm-submit" type="submit">削除する</button>
            </div>
        </form>
    </div>
</section>
<?php require '../../meetory-footer.php'; ?>
