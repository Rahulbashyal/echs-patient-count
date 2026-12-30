document.querySelectorAll('[data-haptic]').forEach((el) => {
    el.addEventListener('click', () => {
        if (typeof navigator.vibrate === 'function') {
            navigator.vibrate(8);
        }
    });
});
