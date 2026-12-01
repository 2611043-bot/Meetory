/* =============================================
   おすすめ商品スクロールバー - JavaScript
   手動スクロール対応（タッチ・マウスドラッグ・矢印ボタン）
  ============================================= */

(function() {
    const track = document.getElementById('recommendedGoodsTrack');
    const btnPrev = document.querySelector('.recommended-goods-nav-prev');
    const btnNext = document.querySelector('.recommended-goods-nav-next');

    if (!track) return;

    // スクロール量（1回のクリックで進める距離）
    const scrollStep = 240;

    // ナビゲーションボタンの有効/無効を更新
    function updateNavButtons() {
        const maxScroll = track.scrollWidth - track.clientWidth;
        const currentScroll = track.scrollLeft;

        if (btnPrev) {
            btnPrev.disabled = currentScroll <= 0;
        }
        if (btnNext) {
            btnNext.disabled = currentScroll >= maxScroll - 1;
        }
    }

    // 矢印ボタンクリックでスクロール
    if (btnPrev) {
        btnPrev.addEventListener('click', function() {
            track.scrollBy({ left: -scrollStep, behavior: 'smooth' });
        });
    }

    if (btnNext) {
        btnNext.addEventListener('click', function() {
            track.scrollBy({ left: scrollStep, behavior: 'smooth' });
        });
    }

    // スクロールイベントでボタン状態を更新
    track.addEventListener('scroll', updateNavButtons);

    // 初期状態を設定
    updateNavButtons();

    // マウスドラッグでスクロール
    let isDown = false;
    let startX;
    let scrollLeft;

    track.addEventListener('mousedown', function(e) {
        isDown = true;
        track.classList.add('is-dragging');
        startX = e.pageX - track.offsetLeft;
        scrollLeft = track.scrollLeft;
    });

    track.addEventListener('mouseleave', function() {
        isDown = false;
        track.classList.remove('is-dragging');
    });

    track.addEventListener('mouseup', function() {
        isDown = false;
        track.classList.remove('is-dragging');
        updateNavButtons();
    });

    track.addEventListener('mousemove', function(e) {
        if (!isDown) return;
        e.preventDefault();
        const x = e.pageX - track.offsetLeft;
        const walk = (x - startX) * 2.0;
        track.scrollLeft = scrollLeft - walk;
    });

    // タッチデバイスではネイティブスクロールを使用（CSSの -webkit-overflow-scrolling: touch で対応）
})();
