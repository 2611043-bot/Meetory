<?php

// ログイン状態を確認するためSESSIONを開始
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// CSRFトークンを生成
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// ログインしていない場合
if (!isset($_SESSION['user_id'])) {
    header('Location: ../user/login.php');
    exit;
}

// 共通処理を読み込む
require_once '../../meetory-functions.php';

// DB接続
$pdo = getPDO();

// 出品制限の確認
if (!canListGoods($pdo, (int) $_SESSION['user_id'])) {
    $restriction = getActiveRestrictionByType(
        $pdo,
        (int) $_SESSION['user_id'],
        'listing'
    );

    $suspension = isAccountSuspended(
        $pdo,
        (int) $_SESSION['user_id']
    );

    if ($suspension !== null) {
        exit('アカウント停止中のため商品を出品できません。');
    }

    $reason = $restriction !== null
        ? htmlspecialchars($restriction['reason'], ENT_QUOTES, 'UTF-8')
        : '';

    $ends = $restriction !== null && $restriction['ends_at'] !== null
        ? date('Y/m/d H:i', strtotime($restriction['ends_at']))
        : '無期限';

    exit(
        '出品制限が適用されているため商品を出品できません。理由：'
        . $reason
        . '（終了日時：'
        . $ends
        . '）'
    );
}

// カテゴリーを取得
$sql = "SELECT category_id, category_name FROM categories ORDER BY category_id";
$stmt = $pdo->query($sql);

// 取得したカテゴリーを配列にする
$categories = $stmt->fetchAll(PDO::FETCH_ASSOC);

// 一時保存済み画像（確認画面からの修正時に保持）
$temp_images = $_SESSION['goods_images'] ?? [];

// 入力エラーと保持値を取得
$errors = $_SESSION['goods_register_errors'] ?? [];
$old = $_SESSION['goods_register_old'] ?? [];

// 編集モードフラグ（確認画面からの「修正する」でセットされる）
$is_edit_mode = !empty($_SESSION['goods_register_edit_mode']);

if (!$is_edit_mode) {
    // 通常の画面読み込み時のみクリア
    unset($_SESSION['goods_register_errors']);
    unset($_SESSION['goods_register_old']);
}

// 編集モードフラグを消費
unset($_SESSION['goods_register_edit_mode']);

// 保持値のデフォルト
$old_goods_name = $old['goods_name'] ?? '';
$old_description = $old['description'] ?? '';
$old_price = $old['price'] ?? '';
$old_goods_condition = $old['goods_condition'] ?? '';
$old_category_id = $old['category_id'] ?? '';
$old_listing_type = $old['listing_type'] ?? 'normal';
$old_start_price = $old['start_price'] ?? '';
$old_buyout_price = $old['buyout_price'] ?? '';
$old_end_at = $old['end_at'] ?? '';
$old_auto_extend = $old['auto_extend'] ?? '1';

// ページ固有CSS
$page_css = '/Meetory/meetory/assets/css/goods-register.css?v='
    . filemtime(__DIR__ . '/../assets/css/goods-register.css');

?>

<link rel="stylesheet" href="<?= htmlspecialchars($page_css, ENT_QUOTES, 'UTF-8') ?>">
<style>
.ai-chat-disclaimer {
    white-space: normal !important;
}
.ai-chat-disclaimer strong {
    display: block;
    margin-bottom: 8px;
}
.ai-chat-disclaimer ul {
    margin: 0;
    padding-left: 1.2em;
}
.ai-chat-disclaimer li {
    margin-bottom: 4px;
    line-height: 1.5;
}
.ai-chat-disclaimer li:last-child {
    margin-bottom: 0;
}
</style>

<?php require_once '../../meetory-header.php'; ?>

<div class="goods-register-page">
    <div class="goods-register-container">

        <h1>商品出品</h1>

        <!-- AIアシスト利用選択 -->
        <fieldset class="ai-mode-panel">
            <legend>出品サポート</legend>

            <div class="ai-mode-options">
                <label class="ai-mode-option">
                    <input
                        type="radio"
                        name="listing_assist_mode"
                        value="normal"
                        checked
                    >
                    <span>通常入力</span>
                </label>

                <label class="ai-mode-option">
                    <input
                        type="radio"
                        name="listing_assist_mode"
                        value="ai"
                    >
                    <span>AIアシストを利用する</span>
                </label>
            </div>

            <p class="ai-mode-description">
                AIとの会話を通じて、商品名や商品説明文の作成をサポートします。
            </p>
        </fieldset>


        <!-- AIチャット欄 -->
        <section
            id="ai-assist-panel"
            class="ai-assist-panel is-hidden"
        >

            <h2>Meetory AI出品アシスタント</h2>

            <p class="ai-assist-intro">
                入力された商品情報をもとに、AIが不足している情報を質問します。
                回答を確認しながら、商品名と商品説明文を一緒に作成しましょう。
            </p>

            <p class="ai-short-notice">
                AIの生成内容には誤りが含まれる場合があります。出品前に必ずご確認ください。
            </p>

            <div
                id="ai-chat-messages"
                class="ai-chat-messages"
                aria-live="polite"
            >

                <div class="ai-chat-message model-message">こんにちは！MeetoryのAI出品アシスタントです。<br>商品情報を確認して、出品に必要な情報を一緒に整理していきましょう！</div>

            </div>

            <div class="ai-chat-input-area">
                <!-- 入力テンプレート（折りたたみ式） -->
                <div class="ai-template-section">
                    <button type="button" id="ai-template-toggle" class="ai-template-toggle" aria-expanded="false">
                        <span class="ai-template-title">入力テンプレート</span>
                        <span class="ai-template-arrow">▼</span>
                    </button>
                    <div id="ai-template-list" class="ai-template-list is-hidden">
                        <button type="button" class="ai-template-btn" data-template="この商品の説明文を一緒に考えてください。">説明文を一緒に考えてほしい</button>
                        <button type="button" class="ai-template-btn" data-template="商品の説明文には、どのような情報を書けばいいですか？">何を書けばいいか教えてほしい</button>
                        <button type="button" class="ai-template-btn" data-template="この商品の魅力が購入者に伝わるような説明文にしたいです。">商品の魅力を伝えたい</button>
                        <button type="button" class="ai-template-btn" data-template="説明文を作るために、足りない情報があれば質問してください。">足りない情報を質問してほしい</button>
                        <button type="button" class="ai-template-btn" data-template="自分で考えた説明文を、より分かりやすく自然な文章に整えてください。">説明文を添削してほしい</button>
                        <button type="button" class="ai-template-btn" data-template="初めて出品するので、商品説明文の書き方を教えてください。">説明文の書き方を相談したい</button>
                    </div>
                </div>

                <textarea
                    id="ai-chat-input"
                    placeholder="AIへのメッセージを入力してください"
                    rows="3"
                    maxlength="5000"
                ></textarea>

                <button type="button" id="ai-chat-send">
                    送信
                </button>
            </div>

            <p
                id="ai-chat-status"
                class="ai-chat-status"
                aria-live="polite"
            ></p>


            <!-- AI提案の商品名 -->
            <div id="ai-title-result" class="ai-suggestion is-hidden">
                <h3>AIが提案した商品名</h3>
                <p id="ai-suggested-title"></p>

                <button type="button" id="ai-apply-title">
                    商品名に反映する
                </button>
            </div>


            <!-- AI提案の商品説明文 -->
            <div id="ai-description-result" class="ai-suggestion is-hidden">
                <h3>AIが提案した商品説明文</h3>
                <p id="ai-suggested-description"></p>

                <button type="button" id="ai-apply-description">
                    商品説明文に反映する
                </button>
            </div>

        </section>

        <!-- AI利用確認ポップアップ -->
        <div id="ai-confirm-overlay" class="delete-account-modal-overlay"></div>
        <div id="ai-confirm-modal" class="delete-account-modal ai-confirm-modal" aria-modal="true">
            <div class="delete-account-modal-content">
                <h2 class="delete-account-modal-title">AIアシストを利用する前にご確認ください</h2>
                <div class="ai-confirm-content">
                    <ul>
                        <li>AIの回答や生成内容には誤りが含まれる場合があります。出品前に必ず確認・編集してください。</li>
                        <li>商品の状態、動作状況、付属品などは、ご自身で確認してください。</li>
                        <li>画像だけでは真贋、性能、型番、内部状態、故障の有無などを正確に判断できません。</li>
                        <li>住所、電話番号、メールアドレス、パスワード、クレジットカード番号、銀行口座情報などの個人情報・金融情報を入力しないでください。</li>
                        <li>第三者の個人情報も入力しないでください。</li>
                        <li>AIは最新の市場価格を調査していません。価格の目安は参考情報として扱ってください。</li>
                        <li>医療・法律など、商品出品に関係しない専門相談には対応していません。</li>
                    </ul>
                </div>
                <div class="delete-account-modal-actions ai-confirm-actions">
                    <button type="button" id="ai-confirm-cancel" class="delete-account-modal-btn delete-account-modal-cancel">キャンセル</button>
                    <button type="button" id="ai-confirm-accept" class="delete-account-modal-btn delete-account-modal-confirm">確認しました</button>
                </div>
            </div>
        </div>

        <?php if (!empty($errors)): ?>
            <div class="register-errors">
                <?php foreach ($errors as $error): ?>
                    <p><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <form
            action="goods-register-process.php"
            method="post"
            enctype="multipart/form-data"
            class="register-form"
        >

            <!-- CSRF対策：トークンを送信 -->
            <input
                type="hidden"
                name="csrf_token"
                value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>"
            >

            <!-- 共通入力項目 -->
            <fieldset class="common-fields">
                <legend>商品情報</legend>

                <p>
                    商品名
                    <input
                        type="text"
                        id="goods_name"
                        name="goods_name"
                        value="<?= htmlspecialchars($old_goods_name, ENT_QUOTES, 'UTF-8') ?>"
                        required
                    >
                </p>

                <p>
                    商品説明
                    <textarea
                        id="description"
                        name="description"
                        required
                    ><?= htmlspecialchars($old_description, ENT_QUOTES, 'UTF-8') ?></textarea>
                </p>

                <p>
                    商品状態
                    <select id="goods_condition" name="goods_condition" required>
                        <option value="">選択してください</option>
                        <option value="新品" <?= $old_goods_condition === '新品' ? 'selected' : '' ?>>新品</option>
                        <option value="未使用" <?= $old_goods_condition === '未使用' ? 'selected' : '' ?>>未使用</option>
                        <option value="目立った傷や汚れなし" <?= $old_goods_condition === '目立った傷や汚れなし' ? 'selected' : '' ?>>目立った傷や汚れなし</option>
                        <option value="やや傷や汚れあり" <?= $old_goods_condition === 'やや傷や汚れあり' ? 'selected' : '' ?>>やや傷や汚れあり</option>
                        <option value="傷や汚れあり" <?= $old_goods_condition === '傷や汚れあり' ? 'selected' : '' ?>>傷や汚れあり</option>
                    </select>
                </p>

                <p>
                    カテゴリ
                    <select id="category_id" name="category_id" required>
                        <option value="">選択してください</option>

                        <?php foreach ($categories as $category): ?>
                            <option
                                value="<?= htmlspecialchars($category['category_id'], ENT_QUOTES, 'UTF-8') ?>"
                                <?= $old_category_id == $category['category_id'] ? 'selected' : '' ?>
                            >
                                <?= htmlspecialchars($category['category_name'], ENT_QUOTES, 'UTF-8') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </p>

                <!-- 商品画像（最大3枚） -->
                <div class="image-upload-group">
                    <span class="field-label">商品画像（最大3枚）</span>

                    <input
                        type="file"
                        id="goods_image"
                        name="goods_images[]"
                        accept="image/jpeg,image/png,image/gif,image/webp"
                        class="hidden-file-input"
                        multiple
                    >

                    <label for="goods_image" class="image-upload-box">
                        <svg
                            class="camera-icon"
                            xmlns="http://www.w3.org/2000/svg"
                            viewBox="0 0 24 24"
                            width="34"
                            height="34"
                            fill="none"
                            stroke="#1976d2"
                            stroke-width="2"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                        >
                            <path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"></path>
                            <circle cx="12" cy="13" r="4"></circle>
                        </svg>

                        <span class="upload-main-text">写真を選択する</span>
                        <span class="upload-sub-text">最大3枚まで選択できます（1枚でも出品可能）</span>
                    </label>

                    <div id="preview-gallery" class="preview-gallery">
                        <?php if (!empty($temp_images)): ?>
                            <?php foreach ($temp_images as $idx => $image): ?>
                                <?php
                                $file_name = $image['file_name'] ?? '';
                                $image_path = $image['image_path'] ?? '';
                                if (!preg_match('/\A[a-f0-9]{32}\.(jpg|png|gif|webp)\z/i', $file_name)) continue;
                                if (!is_file(__DIR__ . '/../../' . $image_path)) continue;
                                ?>
                                <div class="preview-image-item" data-original-index="<?= (int) $idx ?>">
                                    <img
                                        src="/Meetory/<?= htmlspecialchars($image_path, ENT_QUOTES, 'UTF-8') ?>"
                                        alt="商品画像<?= (int) ($idx + 1) ?>"
                                        class="preview-image"
                                    >
                                    <span><?= $idx === 0 ? 'メイン画像' : '補足画像 ' . (int) $idx ?></span>
                                    <button
                                        type="button"
                                        class="preview-remove"
                                        data-index="<?= (int) $idx ?>"
                                        data-file-name="<?= htmlspecialchars($file_name, ENT_QUOTES, 'UTF-8') ?>"
                                    >
                                        削除
                                    </button>
                                    <input
                                        type="hidden"
                                        name="existing_images[]"
                                        value="<?= htmlspecialchars($file_name, ENT_QUOTES, 'UTF-8') ?>"
                                    >
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                    <input type="hidden" name="removed_images[]" id="removed-images-input" value="">
                    <div id="image-order-inputs">
                        <?php if (!empty($temp_images)): ?>
                            <?php foreach ($temp_images as $idx => $image): ?>
                                <?php
                                $file_name = $image['file_name'] ?? '';
                                if (!preg_match('/\A[a-f0-9]{32}\.(jpg|png|gif|webp)\z/i', $file_name)) continue;
                                ?>
                                <input type="hidden" name="goods_image_order[]" value="<?= (int) $idx ?>">
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </fieldset>


            <!-- 出品タイプ選択パネル -->
            <fieldset class="listing-type-panel">
                <legend>出品方法を選択</legend>

                <div class="listing-type-options">
                    <label class="listing-type-option">
                        <input
                            type="radio"
                            name="listing_type"
                            value="normal"
                            <?= $old_listing_type === 'normal' ? 'checked' : '' ?>
                        >
                        <span class="option-label">通常出品</span>
                    </label>

                    <label class="listing-type-option">
                        <input
                            type="radio"
                            name="listing_type"
                            value="auction"
                            <?= $old_listing_type === 'auction' ? 'checked' : '' ?>
                        >
                        <span class="option-label">オークション出品</span>
                    </label>
                </div>
            </fieldset>


            <!-- 通常出品入力欄 -->
            <fieldset
                class="listing-fields normal-fields<?= $old_listing_type === 'auction' ? ' is-hidden' : '' ?>"
                data-listing-type="normal"
            >
                <legend>通常出品情報</legend>

                <p>
                    販売価格
                    <input
                        type="number"
                        name="price"
                        min="1"
                        value="<?= htmlspecialchars($old_price, ENT_QUOTES, 'UTF-8') ?>"
                        required
                    >
                </p>
            </fieldset>


            <!-- オークション出品入力欄 -->
            <fieldset
                class="listing-fields auction-fields<?= $old_listing_type === 'normal' ? ' is-hidden' : '' ?>"
                data-listing-type="auction"
            >
                <legend>オークション出品情報</legend>

                <p>
                    開始価格
                    <input
                        type="number"
                        name="start_price"
                        min="1"
                        value="<?= htmlspecialchars($old_start_price, ENT_QUOTES, 'UTF-8') ?>"
                        required
                    >
                </p>

                <p>
                    即決価格（任意）
                    <input
                        type="number"
                        name="buyout_price"
                        min="1"
                        value="<?= htmlspecialchars($old_buyout_price, ENT_QUOTES, 'UTF-8') ?>"
                    >
                </p>

                <p>
                    終了日時
                    <input
                        type="datetime-local"
                        name="end_at"
                        value="<?= htmlspecialchars($old_end_at, ENT_QUOTES, 'UTF-8') ?>"
                        required
                    >
                </p>

                <p>
                    自動延長
                    <select name="auto_extend" required>
                        <option value="1" <?= $old_auto_extend === '1' ? 'selected' : '' ?>>ON</option>
                        <option value="0" <?= $old_auto_extend === '0' ? 'selected' : '' ?>>OFF</option>
                    </select>
                </p>
            </fieldset>


            <input type="submit" value="出品する">

        </form>


        <script src="/Meetory/meetory/assets/js/goods-register.js?v=<?= filemtime(__DIR__ . '/../assets/js/goods-register.js') ?>"></script>

    </div>
</div>

<?php require '../../meetory-footer.php'; ?>