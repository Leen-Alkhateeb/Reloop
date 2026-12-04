const initializeImage = (container) => {
    if (container.dataset.marketplaceImageInitialized) return;
    container.dataset.marketplaceImageInitialized = 'true';

    const image = container.querySelector('.marketplace-product-photo');
    const retryButton = container.querySelector('[data-image-retry]');
    const errorMessage = container.querySelector('.marketplace-image-error');
    if (!image || !retryButton || !errorMessage) return;

    const markLoaded = () => {
        container.classList.remove('has-image-error');
        container.classList.add('has-loaded-image');
        errorMessage.hidden = true;
        retryButton.hidden = true;
    };
    const markFailed = () => {
        container.classList.remove('has-loaded-image');
        container.classList.add('has-image-error');
        errorMessage.hidden = false;
        retryButton.hidden = false;
    };

    image.addEventListener('load', markLoaded);
    image.addEventListener('error', markFailed);
    if (image.complete) image.naturalWidth > 0 ? markLoaded() : markFailed();

    retryButton.addEventListener('click', () => {
        container.classList.remove('has-image-error', 'has-loaded-image');
        errorMessage.hidden = true;
        retryButton.hidden = true;
        image.src = image.dataset.originalSrc;
    });
};

const initializeImages = (scope = document) => {
    if (scope.matches?.('[data-marketplace-image]')) initializeImage(scope);
    scope.querySelectorAll?.('[data-marketplace-image]').forEach(initializeImage);
};

initializeImages();

if ('MutationObserver' in window) {
    new MutationObserver((records) => {
        records.forEach((record) => record.addedNodes.forEach((node) => {
            if (node instanceof Element) initializeImages(node);
        }));
    }).observe(document.body, { childList: true, subtree: true });
}
