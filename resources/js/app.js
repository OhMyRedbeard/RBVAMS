import 'bootstrap/dist/js/bootstrap.bundle.min.js';

// Small, dependency-free helpers used by the public and admin interfaces.
document.addEventListener('DOMContentLoaded', () => {
    // Auto-dismiss flash messages after a short pause.
    document.querySelectorAll('[data-autodismiss]').forEach((element) => {
        window.setTimeout(() => {
            if (window.bootstrap && bootstrap.Alert) {
                bootstrap.Alert.getOrCreateInstance(element).close();
            }
        }, 6000);
    });
});
