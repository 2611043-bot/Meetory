/* =============================================
   おすすめ商品カルーセル - JavaScript
   スライド切り替え（矢印ボタン・ドット・タッチドラッグ）
   自動切り替えは行わない
  ============================================= */

(function() {
    const slidesContainer = document.getElementById('recommendedGoodsSlides');
    const dotsContainer = document.getElementById('recommendedGoodsDots');
    const btnPrev = document.querySelector('.recommended-goods-nav-prev');
    const btnNext = document.querySelector('.recommended-goods-nav-next');
    const carousel = document.querySelector('.recommended-goods-carousel');

    if (!slidesContainer) return;

    const slides = slidesContainer.querySelectorAll('.recommended-goods-slide');
    const dots = dotsContainer ? dotsContainer.querySelectorAll('.recommended-goods-dot') : [];
    const slideCount = slides.length;

    // スライド枚数をデータ属性に設定（1枚のみの場合に矢印・ドットを非表示にするため）
    if (carousel) {
        carousel.setAttribute('data-slide-count', slideCount);
    }

    let currentIndex = 0;

    // スライド位置を更新（transform: translateX）
    function updateSlide(index) {
        if (slideCount <= 1) return;
        if (index < 0) index = slideCount - 1;
        if (index >= slideCount) index = 0;
        currentIndex = index;

        slidesContainer.style.transform = 'translateX(' + (-currentIndex * 100) + '%)';

        // スライドのアクティブ状態を更新
        slides.forEach(function(slide, i) {
            if (i === currentIndex) {
                slide.classList.add('is-active');
            } else {
                slide.classList.remove('is-active');
            }
        });

        // ドットのアクティブ状態を更新
        dots.forEach(function(dot, i) {
            if (i === currentIndex) {
                dot.classList.add('is-active');
                dot.setAttribute('aria-pressed', 'true');
            } else {
                dot.classList.remove('is-active');
                dot.setAttribute('aria-pressed', 'false');
            }
        });

        // 矢印ボタンの有効/無効を更新
        updateNavButtons();
    }

    // 矢印ボタンの有効/無効を更新（無限ループ対応）
    function updateNavButtons() {
        if (slideCount <= 1) {
            if (btnPrev) btnPrev.disabled = true;
            if (btnNext) btnNext.disabled = true;
            return;
        }
        // 無限ループのため常に有効
        if (btnPrev) btnPrev.disabled = false;
        if (btnNext) btnNext.disabled = false;
    }

    // 矢印ボタンクリック
    if (btnPrev) {
        btnPrev.addEventListener('click', function() {
            updateSlide(currentIndex - 1);
            resetAutoSlideTimer();
        });
    }

    if (btnNext) {
        btnNext.addEventListener('click', function() {
            updateSlide(currentIndex + 1);
            resetAutoSlideTimer();
        });
    }

    // ドットクリック
    dots.forEach(function(dot) {
        dot.addEventListener('click', function() {
            var index = parseInt(dot.getAttribute('data-index'), 10);
            if (!isNaN(index)) {
                updateSlide(index);
                resetAutoSlideTimer();
            }
        });
    });

    // キーボード操作（左右矢印キー）
    slidesContainer.addEventListener('keydown', function(e) {
        if (e.key === 'ArrowLeft') {
            updateSlide(currentIndex - 1);
            resetAutoSlideTimer();
        } else if (e.key === 'ArrowRight') {
            updateSlide(currentIndex + 1);
            resetAutoSlideTimer();
        }
    });

    // タッチドラッグ対応
    let isDown = false;
    let startX = 0;
    let currentTranslate = 0;

    slidesContainer.addEventListener('mousedown', function(e) {
        isDown = true;
        startX = e.pageX;
        currentTranslate = -currentIndex * 100;
        slidesContainer.style.transition = 'none';
        e.preventDefault();
    });

    window.addEventListener('mouseup', function() {
        if (!isDown) return;
        isDown = false;
        slidesContainer.style.transition = 'transform 0.5s ease';

        var endX = 0; // 代入不要だが参照のため保持
        // drag 量から次の/前のスライドへ判定
        // mousemove で finalX を記録しておく
        if (typeof window._dragFinalX !== 'undefined') {
            var diff = window._dragFinalX - startX;
            if (diff < -50) {
                updateSlide(currentIndex + 1);
            } else if (diff > 50) {
                updateSlide(currentIndex - 1);
            } else {
                updateSlide(currentIndex);
            }
            delete window._dragFinalX;
        } else {
            updateSlide(currentIndex);
        }
    });

    slidesContainer.addEventListener('mousemove', function(e) {
        if (!isDown) return;
        e.preventDefault();
        var x = e.pageX;
        var diff = x - startX;
        var translate = currentTranslate + (diff / slidesContainer.parentElement.offsetWidth) * 100;
        slidesContainer.style.transform = 'translateX(' + translate + '%)';
        window._dragFinalX = x;
    });

    // タッチイベント
    let touchStartX = 0;
    let touchCurrentTranslate = 0;

    slidesContainer.addEventListener('touchstart', function(e) {
        isDown = true;
        touchStartX = e.touches[0].pageX;
        touchCurrentTranslate = -currentIndex * 100;
        slidesContainer.style.transition = 'none';
    }, { passive: false });

    slidesContainer.addEventListener('touchmove', function(e) {
        if (!isDown) return;
        var x = e.touches[0].pageX;
        var diff = x - touchStartX;
        var translate = touchCurrentTranslate + (diff / slidesContainer.parentElement.offsetWidth) * 100;
        slidesContainer.style.transform = 'translateX(' + translate + '%)';
        window._touchFinalX = x;
    }, { passive: false });

    slidesContainer.addEventListener('touchend', function() {
        if (!isDown) return;
        isDown = false;
        slidesContainer.style.transition = 'transform 0.5s ease';

        if (typeof window._touchFinalX !== 'undefined') {
            var diff = window._touchFinalX - touchStartX;
            if (diff < -50) {
                updateSlide(currentIndex + 1);
            } else if (diff > 50) {
                updateSlide(currentIndex - 1);
            } else {
                updateSlide(currentIndex);
            }
            delete window._touchFinalX;
        } else {
            updateSlide(currentIndex);
        }
    }, { passive: false });

    // 画面端から60px以内では矢印を非表示にする制御（PC / ホバー可能デバイスのみ）
    const EDGE_THRESHOLD = 60;
    if (window.matchMedia('(hover: hover)').matches) {
        window.addEventListener('mousemove', function(e) {
            const isNearLeftEdge = e.clientX < EDGE_THRESHOLD;
            const isNearRightEdge = window.innerWidth - e.clientX < EDGE_THRESHOLD;

            if (btnPrev) {
                if (isNearLeftEdge) {
                    btnPrev.classList.add('is-edge-hidden');
                } else {
                    btnPrev.classList.remove('is-edge-hidden');
                }
            }
            if (btnNext) {
                if (isNearRightEdge) {
                    btnNext.classList.add('is-edge-hidden');
                } else {
                    btnNext.classList.remove('is-edge-hidden');
                }
            }
        });
    }

    // =============================================
    // 自動スライド機能（5秒間隔、無限ループ）
    // =============================================
    const AUTO_SLIDE_INTERVAL = 5000;
    let autoSlideTimer = null;

    function startAutoSlideTimer() {
        if (autoSlideTimer !== null) return;
        if (slideCount <= 1) return;
        autoSlideTimer = setInterval(function() {
            updateSlide(currentIndex + 1);
        }, AUTO_SLIDE_INTERVAL);
    }

    function stopAutoSlideTimer() {
        if (autoSlideTimer !== null) {
            clearInterval(autoSlideTimer);
            autoSlideTimer = null;
        }
    }

    function resetAutoSlideTimer() {
        stopAutoSlideTimer();
        startAutoSlideTimer();
    }

    // カルーセルエリアへのマウスカーソル接触で一時停止、離脱で再開
    if (carousel) {
        carousel.addEventListener('mouseenter', function() {
            stopAutoSlideTimer();
        });
        carousel.addEventListener('mouseleave', function() {
            startAutoSlideTimer();
        });
    }

    // タッチデバイスでは自動スライドを常時有効化（マウスなしでも5秒間隔で切り替え）
    if (!window.matchMedia('(hover: hover)').matches) {
        startAutoSlideTimer();
    }

    // ページ離脱時にタイマーを解除
    window.addEventListener('beforeunload', function() {
        stopAutoSlideTimer();
    });
    document.addEventListener('visibilitychange', function() {
        if (document.hidden) {
            stopAutoSlideTimer();
        } else {
            startAutoSlideTimer();
        }
    });

    // 初期状態を設定
    updateSlide(0);
    startAutoSlideTimer();
})();
