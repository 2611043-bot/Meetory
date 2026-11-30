<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
require_once '../../meetory-functions.php';
$pdo = getPDO();

if (!isset($_SESSION['user_id']) || filter_var($_SESSION['user_id'], FILTER_VALIDATE_INT) === false || (int)$_SESSION['user_id'] <= 0) {
    header('Location: login.php');
    exit;
}

$user_id = (int)$_SESSION['user_id'];
$address_id = filter_input(INPUT_GET, 'address_id', FILTER_VALIDATE_INT);
if (!$address_id || $address_id <= 0) {
    exit('不正なID');
}

$stmt = $pdo->prepare('SELECT * FROM user_addresses WHERE address_id = ? AND user_id = ?');
$stmt->execute([$address_id, $user_id]);
$addr = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$addr) {
    exit('住所が見つかりません。');
}

if (!isset($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token']) || $_SESSION['csrf_token'] === '') {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$prefectures = ['北海道','青森県','岩手県','宮城県','秋田県','山形県','福島県','茨城県','栃木県','群馬県','埼玉県','千葉県','東京都','神奈川県','新潟県','富山県','石川県','福井県','山梨県','長野県','岐阜県','静岡県','愛知県','三重県','滋賀県','京都府','大阪府','兵庫県','奈良県','和歌山県','鳥取県','島根県','岡山県','広島県','山口県','徳島県','香川県','愛媛県','高知県','福岡県','佐賀県','長崎県','熊本県','大分県','宮崎県','鹿児島県','沖縄県'];

require '../../meetory-header.php';
?>

<link rel="stylesheet" href="../assets/css/address-edit.css?v=<?= is_file(__DIR__ . '/../assets/css/address-edit.css') ? filemtime(__DIR__ . '/../assets/css/address-edit.css') : time() ?>">

<main class="main-container address-edit-container">
    <div class="address-edit-card">
        <h1 class="address-edit-title">住所編集</h1>

        <form class="address-edit-form" method="post" action="address-edit-process.php">
            <input type="hidden" name="address_id" value="<?= (int)$addr['address_id'] ?>">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">

            <div class="form-group">
                <label for="recipient_name">氏名</label>
                <input type="text" id="recipient_name" name="recipient_name" required maxlength="100" value="<?= htmlspecialchars($addr['recipient_name'], ENT_QUOTES, 'UTF-8') ?>">
            </div>

            <div class="form-group">
                <label for="postal_code">郵便番号</label>
                <div class="postal-code-row">
                    <input type="text" id="postal_code" name="postal_code" required maxlength="8" value="<?= htmlspecialchars($addr['postal_code'], ENT_QUOTES, 'UTF-8') ?>">
                    <button type="button" id="zipSearchBtn" class="btn-sub">住所検索</button>
                    <button type="button" id="zipRevBtn" class="btn-sub">郵便番号検索</button>
                </div>
            </div>

            <div class="form-group">
                <label for="prefecture">都道府県</label>
                <select id="prefecture" name="prefecture" required>
                    <?php foreach ($prefectures as $p): ?>
                        <option value="<?= htmlspecialchars($p, ENT_QUOTES, 'UTF-8') ?>" <?= $p === $addr['prefecture'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($p, ENT_QUOTES, 'UTF-8') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="city">市区町村</label>
                <input type="text" id="city" name="city" required maxlength="100" value="<?= htmlspecialchars($addr['city'], ENT_QUOTES, 'UTF-8') ?>">
            </div>

            <div class="form-group">
                <label for="address_line">番地</label>
                <input type="text" id="address_line" name="address_line" required maxlength="255" value="<?= htmlspecialchars($addr['address_line'], ENT_QUOTES, 'UTF-8') ?>">
            </div>

            <div class="form-group">
                <label for="building">建物名</label>
                <input type="text" id="building" name="building" maxlength="255" value="<?= htmlspecialchars($addr['building'], ENT_QUOTES, 'UTF-8') ?>">
            </div>

            <div class="form-group">
                <label for="phone">電話番号</label>
                <input type="text" id="phone" name="phone" required maxlength="20" value="<?= htmlspecialchars($addr['phone'], ENT_QUOTES, 'UTF-8') ?>">
            </div>

            <div class="form-group checkbox-group">
                <label>
                    <input type="checkbox" name="is_default" value="1" <?= $addr['is_default'] ? 'checked' : '' ?>>
                    デフォルト住所にする
                </label>
            </div>

            <div class="form-actions">
                <a href="address-list.php" class="btn-sub">戻る</a>
                <button type="submit" class="btn-primary">更新</button>
            </div>
        </form>
    </div>
</main>

<script>
(function(){
  var btn = document.getElementById('zipRevBtn');
  if (!btn) return;
  btn.addEventListener('click', function(){
    var pref = document.querySelector('select[name="prefecture"]').value;
    var city = document.querySelector('input[name="city"]').value;
    var line = document.querySelector('input[name="address_line"]').value;
    var q = encodeURIComponent((pref + ' ' + city + ' ' + line).trim());
    if (!q) { alert('住所を入力してください'); return; }
    btn.disabled = true; btn.textContent = '検索中...';
    fetch('https://zipcoda.net/api?address=' + q)
      .then(function(r){ if (!r.ok) throw new Error('HTTP'); return r.json(); })
      .then(function(d){
        if (!d.items || !d.items.length) { alert('該当郵便番号が見つかりません'); return; }
        if (d.items.length === 1) { document.getElementById('postal_code').value = d.items[0].zipcode; return; }
        var oldSel = document.getElementById('zipCandidateSelect');
        if (oldSel) oldSel.remove();
        var sel = document.createElement('select');
        sel.id = 'zipCandidateSelect';
        d.items.slice(0, 20).forEach(function(it){
          var o = document.createElement('option');
          o.value = it.zipcode;
          o.textContent = it.zipcode + ' ' + it.address;
          sel.appendChild(o);
        });
        sel.onchange = function(){ document.getElementById('postal_code').value = sel.value; };
        btn.parentNode.parentNode.appendChild(sel);
      })
      .catch(function(){ alert('APIに接続できませんでした'); })
      .finally(function(){ btn.disabled = false; btn.textContent = '郵便番号検索'; });
  });
})();
</script>
<script>
(function(){
  var btn = document.getElementById('zipSearchBtn');
  if (!btn) return;
  btn.addEventListener('click', function(){
    var pc = document.getElementById('postal_code').value.replace(/[^0-9]/g, '');
    if (pc.length !== 7) { alert('郵便番号は7桁で入力してください'); return; }
    btn.disabled = true; btn.textContent = '検索中...';
    fetch('https://zipcloud.ibsnet.co.jp/api/search?zipcode=' + pc)
      .then(function(r){ if (!r.ok) throw new Error('HTTP'); return r.json(); })
      .then(function(d){
        if (!d.results || !d.results.length) { alert('該当住所が見つかりません'); return; }
        var r = d.results[0];
        var pref = document.querySelector('select[name="prefecture"]');
        if (pref) pref.value = r.address1;
        document.querySelector('input[name="city"]').value = r.address2 || '';
        document.querySelector('input[name="address_line"]').value = r.address3 || '';
      })
      .catch(function(){ alert('APIに接続できませんでした'); })
      .finally(function(){ btn.disabled = false; btn.textContent = '住所検索'; });
  });
})();
</script>

<?php require '../../meetory-footer.php'; ?>