// ほしいものリスト追加/解除ボタンの処理
document.addEventListener('DOMContentLoaded', function () {
    const goodsCards = document.querySelectorAll('.goods-item[data-detail-url]');

    goodsCards.forEach(function (card) {
        card.addEventListener('click', function (event) {
            if (event.target.closest('a, button, form, input, select, textarea, label')) {
                return;
            }

            window.location.href = card.dataset.detailUrl;
        });
    });

    const favoriteButtons = document.querySelectorAll('.js-favorite-btn');

    favoriteButtons.forEach(function (button) {
        button.addEventListener('click', async function (event) {
            event.preventDefault();

            const isLoggedIn = button.dataset.isLoggedIn === '1';
            const addUrl = '/Meetory/meetory/goods/goods-favorite-add.php';
            const deleteUrl = '/Meetory/meetory/goods/goods-favorite-delete.php';
            const currentUrl = window.location.pathname + window.location.search;
            const csrfToken = button.dataset.csrfToken || '';

            // 未ログイン時はログイン画面へ誘導（元のページURLを保持）
            if (!isLoggedIn) {
                const loginUrl = '/Meetory/meetory/user/login.php?return_url=' + encodeURIComponent(currentUrl);
                window.location.href = loginUrl;
                return;
            }

            if (!csrfToken) {
                alert('認証情報が確認できません。ページを再読み込みしてください。');
                return;
            }

            const form = button.closest('form');
            if (!form) {
                alert('ほしいものリストを更新できませんでした。ページを再読み込みしてください。');
                return;
            }

            button.disabled = true;
            button.setAttribute('aria-busy', 'true');

            try {
                const response = await fetch(form.action, {
                    method: 'POST',
                    body: new FormData(form),
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                });

                let result;
                try {
                    result = await response.json();
                } catch {
                    throw new Error('ほしいものリストの更新結果を確認できませんでした。時間をおいて再度お試しください。');
                }

                if (response.status === 401) {
                    const loginUrl = '/Meetory/meetory/user/login.php?return_url=' + encodeURIComponent(currentUrl);
                    window.location.href = loginUrl;
                    return;
                }

                if (
                    !response.ok ||
                    !result ||
                    result.success !== true ||
                    typeof result.is_favorited !== 'boolean'
                ) {
                    const message = result && typeof result.message === 'string'
                        ? result.message
                        : 'ほしいものリストを更新できませんでした。';
                    throw new Error(message);
                }

                button.classList.toggle('is-favorited', result.is_favorited);
                button.setAttribute('aria-pressed', result.is_favorited ? 'true' : 'false');
                button.setAttribute(
                    'aria-label',
                    result.is_favorited ? 'ほしいものリストから削除' : 'ほしいものリストに追加'
                );

                const icon = button.querySelector('i');
                if (icon) {
                    icon.className = result.is_favorited
                        ? 'fa-solid fa-heart'
                        : 'fa-regular fa-heart';
                }

                const label = button.querySelector('.favorite-button-label');
                if (label) {
                    label.textContent = result.is_favorited
                        ? 'ほしいものリストから解除'
                        : 'ほしいものリストに追加';
                }

                form.action = result.is_favorited ? deleteUrl : addUrl;
            } catch (error) {
                console.error('Favorite update failed:', error);
                alert(error instanceof Error ? error.message : 'ほしいものリストを更新できませんでした。');
            } finally {
                button.disabled = false;
                button.removeAttribute('aria-busy');
            }
        });
    });
});
