document.querySelectorAll('.goods-detail-gallery').forEach((gallery) => {
    const mainImage = gallery.querySelector('.goods-gallery-main-image');
    const thumbnails = gallery.querySelectorAll('.goods-gallery-thumb');

    if (!mainImage || thumbnails.length === 0) {
        return;
    }

    thumbnails.forEach((thumbnail) => {
        thumbnail.addEventListener('click', () => {
            mainImage.src = thumbnail.dataset.imageSrc;
            mainImage.alt = thumbnail.dataset.imageAlt;

            thumbnails.forEach((item) => {
                item.setAttribute('aria-pressed', item === thumbnail ? 'true' : 'false');
            });
        });
    });
});
