
/* =============================================
   商品画像プレビュー（最大3枚）
============================================= */

const goodsImage = document.getElementById('goods_image');
const previewGallery = document.getElementById('preview-gallery');

if (goodsImage && previewGallery) {
    let previewUrls = [];

    goodsImage.addEventListener('change', function() {

        // 前のプレビューURLを破棄
        previewUrls.forEach(function(url) {
            URL.revokeObjectURL(url);
        });

        previewUrls = [];
        previewGallery.innerHTML = '';

        const files = Array.from(this.files || []);

        if (files.length > 3) {
            alert('商品画像は最大3枚まで選択できます。');
            this.value = '';
            return;
        }

        files.forEach(function(file, index) {

            const previewUrl = URL.createObjectURL(file);
            previewUrls.push(previewUrl);

            const wrapper = document.createElement('div');
            wrapper.classList.add('preview-image-item');

            const image = document.createElement('img');
            image.src = previewUrl;
            image.alt = '商品画像' + (index + 1);
            image.classList.add('preview-image');

            const caption = document.createElement('span');
            caption.textContent = index === 0
                ? 'メイン画像'
                : '補足画像 ' + index;

            wrapper.appendChild(image);
            wrapper.appendChild(caption);
            previewGallery.appendChild(wrapper);

            setupDragItem(wrapper, index);
        });

        buildOrderInputs();
    });

    /* =============================================
        ドラッグ＆ドロップによる画像順序変更（横方向のみ）
       ============================================= */

    let draggedItem = null;
    let startX = 0;

    function setupDragItem(item, originalIndex) {
        item.dataset.originalIndex = String(originalIndex);

        item.addEventListener('pointerdown', function(e) {
            draggedItem = item;
            startX = e.clientX;
            item.classList.add('is-dragging');
            item.style.pointerEvents = 'none';
            item.style.touchAction = 'none';
            previewGallery.classList.add('is-dragging');
        });
    }

    function onPointerMove(e) {
        if (!draggedItem) return;
        e.preventDefault();

        const dx = e.clientX - startX;
        draggedItem.style.transform = `translateX(${dx}px)`;

        const rect = draggedItem.getBoundingClientRect();
        const target = document.elementFromPoint(e.clientX, rect.top + rect.height / 2);
        const targetItem = target?.closest('.preview-image-item');
        if (!targetItem || targetItem === draggedItem) return;

        // ドラッグオーバーハイライト
        previewGallery.querySelectorAll('.preview-image-item').forEach(function(el) {
            el.classList.toggle('drag-over', el === targetItem);
        });

        const items = Array.from(previewGallery.children);
        const from = items.indexOf(draggedItem);
        const to = items.indexOf(targetItem);
        if (from === to) return;

        if (to < from) {
            previewGallery.insertBefore(draggedItem, targetItem);
        } else {
            previewGallery.insertBefore(draggedItem, targetItem.nextSibling);
        }

        draggedItem.style.transform = '';
        startX = e.clientX;
    }

    function onPointerUp() {
        if (!draggedItem) return;
        draggedItem.style.transform = '';
        draggedItem.style.pointerEvents = '';
        draggedItem.style.touchAction = '';
        draggedItem.classList.remove('is-dragging');
        previewGallery.querySelectorAll('.preview-image-item').forEach(function(el) {
            el.classList.remove('drag-over');
        });
        previewGallery.classList.remove('is-dragging');
        draggedItem = null;

        updateCaptions();
        buildOrderInputs();
    }

    // グローバルポインターリスナー（マウス・タッチ統一）
    document.addEventListener('pointermove', onPointerMove);
    document.addEventListener('pointerup', onPointerUp);
    document.addEventListener('pointercancel', onPointerUp);

    function updateCaptions() {
        const items = Array.from(previewGallery.querySelectorAll('.preview-image-item'));
        items.forEach(function(wrapper, i) {
            const caption = wrapper.querySelector('span');
            if (caption) {
                caption.textContent = i === 0 ? 'メイン画像' : '補足画像 ' + i;
            }
        });
    }

    function buildOrderInputs() {
        const container = document.getElementById('image-order-inputs');
        if (!container) return;
        container.innerHTML = '';
        const items = Array.from(previewGallery.querySelectorAll('.preview-image-item'));
        items.forEach(function(wrapper) {
            const originalIndex = Number(wrapper.dataset.originalIndex || '0');
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = 'goods_image_order[]';
            input.value = String(originalIndex);
            container.appendChild(input);
        });
    }

    /* =============================================
       既存画像プレビューの削除ボタン
       ============================================= */

    function addRemoveButtonHandlers() {
        previewGallery.querySelectorAll('.preview-remove').forEach(function(btn) {
            btn.addEventListener('click', function() {
                var item = btn.closest('.preview-image-item');
                var fileName = btn.getAttribute('data-file-name');

                // 削除済みリストに追加
                var removedInput = document.getElementById('removed-images-input');
                var removed = removedInput.value ? JSON.parse(removedInput.value) : [];
                if (!removed.includes(fileName)) {
                    removed.push(fileName);
                    removedInput.value = JSON.stringify(removed);
                }

                // DOMから削除
                item.remove();

                // キャプション更新
                updateCaptions();
                buildOrderInputs();
            });
        });
    }

    addRemoveButtonHandlers();
}


// =============================================
// 出品タイプ切り替え
// =============================================

(function() {
    const normalFields = document.querySelector('.normal-fields');
    const auctionFields = document.querySelector('.auction-fields');

    function toggleFields() {
        const checked = document.querySelector(
            'input[name="listing_type"]:checked'
        );

        if (!checked || !normalFields || !auctionFields) return;

        if (checked.value === 'normal') {
            normalFields.classList.remove('is-hidden');
            auctionFields.classList.add('is-hidden');

            auctionFields.querySelectorAll('[required]').forEach(function(el) {
                el.removeAttribute('required');
            });

            const price = normalFields.querySelector('input[name="price"]');

            if (price) {
                price.setAttribute('required', '');
            }

        } else {
            auctionFields.classList.remove('is-hidden');
            normalFields.classList.add('is-hidden');

            normalFields.querySelectorAll('[required]').forEach(function(el) {
                el.removeAttribute('required');
            });

            auctionFields.querySelectorAll(
                'input[name="start_price"], input[name="end_at"], select[name="auto_extend"]'
            ).forEach(function(el) {
                el.setAttribute('required', '');
            });
        }
    }

    document.querySelectorAll('input[name="listing_type"]').forEach(function(radio) {
        radio.addEventListener('change', toggleFields);
    });

    toggleFields();
})();


// =============================================
// AIアシスト表示切り替え（利用確認ポップアップ付き）
// =============================================

(function() {
    const aiModeRadios = document.querySelectorAll(
        'input[name="listing_assist_mode"]'
    );

    const aiPanel = document.getElementById('ai-assist-panel');
    const confirmModal = document.getElementById('ai-confirm-modal');
    const confirmOverlay = document.getElementById('ai-confirm-overlay');
    const confirmAccept = document.getElementById('ai-confirm-accept');
    const confirmCancel = document.getElementById('ai-confirm-cancel');

    const chatInput = document.getElementById('ai-chat-input');
    const sendButton = document.getElementById('ai-chat-send');

    if (!aiPanel) return;

    let aiConfirmed = false;

    function disableChat() {
        if (chatInput) chatInput.disabled = true;
        if (sendButton) sendButton.disabled = true;
    }

    function enableChat() {
        if (chatInput) chatInput.disabled = false;
        if (sendButton) sendButton.disabled = false;
    }

    function closePopup(revertToNormal) {
        if (confirmModal) {
            confirmModal.classList.remove('open');
        }
        if (confirmOverlay) {
            confirmOverlay.classList.remove('open');
        }
        if (revertToNormal) {
            const normalRadio = document.querySelector(
                'input[name="listing_assist_mode"][value="normal"]'
            );
            if (normalRadio) {
                normalRadio.checked = true;
            }
            aiConfirmed = false;
        }
        toggleAiPanel();
    }

    function openPopup() {
        if (confirmModal) {
            confirmModal.classList.add('open');
        }
        if (confirmOverlay) {
            confirmOverlay.classList.add('open');
        }
        aiPanel.classList.add('is-hidden');
        disableChat();
    }

    function toggleAiPanel() {
        const checked = document.querySelector(
            'input[name="listing_assist_mode"]:checked'
        );

        if (checked && checked.value === 'ai') {
            if (!aiConfirmed) {
                openPopup();
            } else {
                aiPanel.classList.remove('is-hidden');
                enableChat();
            }
        } else {
            aiPanel.classList.add('is-hidden');
            disableChat();
        }
    }

    aiModeRadios.forEach(function(radio) {
        radio.addEventListener('change', toggleAiPanel);
    });

    if (confirmAccept) {
        confirmAccept.addEventListener('click', function() {
            aiConfirmed = true;
            if (confirmModal) {
                confirmModal.classList.remove('open');
            }
            if (confirmOverlay) {
                confirmOverlay.classList.remove('open');
            }
            aiPanel.classList.remove('is-hidden');
            enableChat();
        });
    }

    if (confirmCancel) {
        confirmCancel.addEventListener('click', function() {
            closePopup(true);
        });
    }

    if (confirmOverlay) {
        confirmOverlay.addEventListener('click', function() {
            closePopup(true);
        });
    }

    document.addEventListener('keydown', function(event) {
        if (
            event.key === 'Escape' &&
            confirmModal &&
            confirmModal.classList.contains('open')
        ) {
            closePopup(true);
        }
    });

    toggleAiPanel();
    disableChat();
})();


// =============================================
// AIチャット機能
// =============================================

(function() {
    const chatMessages = document.getElementById('ai-chat-messages');
    const chatInput = document.getElementById('ai-chat-input');
    const sendButton = document.getElementById('ai-chat-send');
    const chatStatus = document.getElementById('ai-chat-status');

    const titleResult = document.getElementById('ai-title-result');
    const descriptionResult = document.getElementById('ai-description-result');

    const suggestedTitle = document.getElementById('ai-suggested-title');
    const suggestedDescription = document.getElementById('ai-suggested-description');

    const applyTitleButton = document.getElementById('ai-apply-title');
    const applyDescriptionButton = document.getElementById('ai-apply-description');

    if (!chatMessages || !chatInput || !sendButton) {
        return;
    }

    let aiDataId = null;

    let currentSuggestedTitle = null;
    let currentSuggestedDescription = null;

    let isSending = false;


    // -----------------------------------------
    // チャットメッセージを画面に追加
    // -----------------------------------------

    function addChatMessage(message, role) {
        const messageElement = document.createElement('div');

        messageElement.classList.add('ai-chat-message');

        if (role === 'user') {
            messageElement.classList.add('user-message');
        } else {
            messageElement.classList.add('model-message');
        }

        messageElement.textContent = message;

        chatMessages.appendChild(messageElement);
        chatMessages.scrollTop = chatMessages.scrollHeight;
    }


    // -----------------------------------------
    // 現在の商品情報を取得
    // -----------------------------------------

    function getProductInfo() {
        const goodsName = document.getElementById('goods_name');
        const description = document.getElementById('description');
        const goodsCondition = document.getElementById('goods_condition');
        const category = document.getElementById('category_id');

        return {
            goods_name: goodsName ? goodsName.value.trim() : '',
            description: description ? description.value.trim() : '',
            goods_condition: goodsCondition ? goodsCondition.value : '',
            category: category && category.selectedIndex >= 0
                ? category.options[category.selectedIndex].text
                : ''
        };
    }


    // -----------------------------------------
    // 古い提案をリセット
    // -----------------------------------------

    function clearSuggestions() {
        currentSuggestedTitle = null;
        currentSuggestedDescription = null;

        if (titleResult) {
            titleResult.classList.add('is-hidden');
        }

        if (descriptionResult) {
            descriptionResult.classList.add('is-hidden');
        }

        if (suggestedTitle) {
            suggestedTitle.textContent = '';
        }

        if (suggestedDescription) {
            suggestedDescription.textContent = '';
        }
    }


    // -----------------------------------------
    // エラー表示用メッセージ
    // -----------------------------------------

    function getErrorMessage(data, response) {
        if (data && typeof data.error === 'string' && data.error !== '') {
            return data.error;
        }

        if (response.status === 429) {
            return 'AIの利用回数または利用量の上限に達しました。しばらく時間をおいてください。';
        }

        if (response.status === 502 || response.status === 503) {
            return 'AI側で一時的な問題が発生しています。少し時間をおいて再度お試しください。';
        }

        if (response.status === 504) {
            return 'AIの応答に時間がかかっています。少し時間をおいて再度お試しください。';
        }

        if (response.status === 401) {
            return 'ログイン状態を確認してください。';
        }

        if (response.status === 403) {
            return 'ページを再読み込みしてから、もう一度お試しください。';
        }

        if (response.status >= 500) {
            return 'サーバーでエラーが発生しました。時間をおいて再度お試しください。';
        }

        return 'AIとの通信に失敗しました。入力内容を確認してください。';
    }


    // -----------------------------------------
    // AIにメッセージを送信
    // -----------------------------------------

    async function sendAiMessage() {
        if (isSending) return;

        const message = chatInput.value.trim();

        if (!message) {
            chatStatus.textContent = 'メッセージを入力してください。';
            return;
        }

        const csrfToken = document.querySelector(
            'input[name="csrf_token"]'
        )?.value;

        if (!csrfToken) {
            chatStatus.textContent = 'CSRFトークンを取得できませんでした。ページを再読み込みしてください。';
            return;
        }

        isSending = true;

        addChatMessage(message, 'user');

        chatInput.value = '';
        chatStatus.textContent = 'AIが回答を作成しています...';

        sendButton.disabled = true;
        chatInput.disabled = true;

        clearSuggestions();

        try {
            const formData = new FormData();

            formData.append('csrf_token', csrfToken);
            formData.append('ai_data_id', aiDataId ?? '');
            formData.append('message', message);
            formData.append(
                'product_info',
                JSON.stringify(getProductInfo())
            );

            // 画像選択状態をAI側に伝える
            formData.append('image_selection_present', '1');

            // 選択された画像をすべて送信
            const imageFiles = Array.from(goodsImage?.files || []);

            imageFiles.forEach(function(file) {
                formData.append('goods_images[]', file);
            });

            const response = await fetch(
                '/Meetory/meetory/goods/ai-listing-assist.php',
                {
                    method: 'POST',
                    body: formData
                }
            );

            let data;

            try {
                data = await response.json();
            } catch (jsonError) {
                throw new Error(
                    'サーバーから正しい応答を取得できませんでした。ページを再読み込みして再度お試しください。'
                );
            }

            if (!response.ok || !data.success) {
                throw new Error(getErrorMessage(data, response));
            }

            if (
                typeof data.message !== 'string' ||
                data.message.trim() === ''
            ) {
                throw new Error('AIから有効な返答を取得できませんでした。');
            }

            aiDataId = data.ai_data_id;

            addChatMessage(data.message, 'model');

            // 商品名の提案
            if (
                typeof data.suggested_title === 'string' &&
                data.suggested_title.trim() !== ''
            ) {
                currentSuggestedTitle = data.suggested_title;

                if (suggestedTitle && titleResult) {
                    suggestedTitle.textContent = currentSuggestedTitle;
                    titleResult.classList.remove('is-hidden');
                }
            }

            // 商品説明文の提案
            if (
                typeof data.suggested_description === 'string' &&
                data.suggested_description.trim() !== ''
            ) {
                currentSuggestedDescription = data.suggested_description;

                if (suggestedDescription && descriptionResult) {
                    suggestedDescription.textContent =
                        currentSuggestedDescription;

                    descriptionResult.classList.remove('is-hidden');
                }
            }

            chatStatus.textContent = '';

        } catch (error) {
            console.error('AIチャットエラー:', error);

            chatStatus.textContent =
                error.message || 'AIとの通信に失敗しました。';

        } finally {
            isSending = false;
            sendButton.disabled = false;
            chatInput.disabled = false;
            chatInput.focus();
        }
    }


    // -----------------------------------------
    // 送信ボタン
    // -----------------------------------------

    sendButton.addEventListener('click', sendAiMessage);

    chatInput.addEventListener('keydown', function(event) {
        if (event.key === 'Enter' && event.ctrlKey) {
            event.preventDefault();
            sendAiMessage();
        }
    });


    // -----------------------------------------
    // 商品名をフォームに反映
    // -----------------------------------------

    if (applyTitleButton) {
        applyTitleButton.addEventListener('click', function() {
            if (!currentSuggestedTitle) return;

            const goodsName = document.getElementById('goods_name');

            if (goodsName) {
                goodsName.value = currentSuggestedTitle;
                chatStatus.textContent =
                    'AIの提案した商品名を反映しました。';
            }
        });
    }


    // -----------------------------------------
    // 商品説明文をフォームに反映
    // -----------------------------------------

    if (applyDescriptionButton) {
        applyDescriptionButton.addEventListener('click', function() {
            if (!currentSuggestedDescription) return;

            const description = document.getElementById('description');

            if (description) {
                description.value = currentSuggestedDescription;
                chatStatus.textContent =
                    'AIの提案した商品説明文を反映しました。';
            }
        });
    }

})();


// =============================================
// AIチャット入力テンプレート
// =============================================

(function() {
    const toggleButton = document.getElementById('ai-template-toggle');
    const templateList = document.getElementById('ai-template-list');
    const templateButtons = document.querySelectorAll('.ai-template-btn');
    const chatInput = document.getElementById('ai-chat-input');

    if (!toggleButton || !templateList || !chatInput) return;

    let isExpanded = false;

    function setExpanded(expanded) {
        isExpanded = expanded;
        toggleButton.setAttribute('aria-expanded', String(expanded));
        if (expanded) {
            templateList.classList.remove('is-hidden');
        } else {
            templateList.classList.add('is-hidden');
        }
    }

    toggleButton.addEventListener('click', function() {
        setExpanded(!isExpanded);
    });

    templateButtons.forEach(function(btn) {
        btn.addEventListener('click', function() {
            const templateText = btn.getAttribute('data-template');
            if (!templateText) return;

            const currentValue = chatInput.value;
            const separator = currentValue.trim() === '' ? '' : '\n\n';
            chatInput.value = currentValue + separator + templateText;
            chatInput.focus();

            setExpanded(false);
        });
    });

    setExpanded(false);
})();
