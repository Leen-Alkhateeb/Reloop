import './bootstrap';

// Keep the shared entry light. Feature code is downloaded only on pages that
// render its controls, so a marketplace visitor does not also pay for maps,
// admin tools, and community interactions.
import('./features/navigation-motion');
import('./features/infinite-scroll');
import('./features/lazy-media');

if (document.querySelector('[data-welcome-toast]')) {
    import('./features/welcome-toast');
}

if (document.querySelector('[data-home-comment-stack]')) {
    import('./features/home-comment-stack');
}

if (document.querySelector('[data-reveal]')) {
    import('./features/home-reveal');
}

if (document.querySelector('[data-hub-map-panel]')) {
    import('./features/hub-map');
}

if (document.querySelector('[data-marketplace-image]')) {
    import('./features/marketplace-images');
}

if (document.body.classList.contains('admin-area')) {
    import('./features/admin-prefetch');
    import('./features/admin-dashboard');
}

if (document.querySelector('[data-community-comment-form]')) {
    import('./features/community-comments');
}

if (document.querySelector('[data-safety-commission-form], [data-safety-ban-form]')) {
    import('./features/admin-community-safety');
}
