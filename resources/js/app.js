//

/**
 * Echo exposes an expressive API for subscribing to channels and listening
 * for events that are broadcast by Laravel. Echo and event broadcasting
 * allow your team to quickly build robust real-time web applications.
 */

import './echo';

// Links use wire:navigate, so Livewire swaps the page in without a full reload
// (like a single page app). The browser doesn't move focus when that happens, so
// I move it to the main content myself - otherwise keyboard and screen reader users
// stay focused on the link they clicked on the old page. Skipped on the first load.
let firstLoad = true;
document.addEventListener('livewire:navigated', () => {
    if (firstLoad) {
        firstLoad = false;
        return;
    }
    // a link to #comment-5 etc. should still scroll there, so only focus when there's no hash
    if (!window.location.hash) {
        document.getElementById('main')?.focus({ preventScroll: true });
    }
});
