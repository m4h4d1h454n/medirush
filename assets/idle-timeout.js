/**
 * MediRush.BD — Idle timeout
 * Logs the user out automatically after 5 minutes of no mouse/keyboard/touch activity.
 * Keep this in sync with SESSION_TIMEOUT_SECONDS in auth.php (server-side backstop).
 */
(function () {
    var TIMEOUT_MS = 30 * 60 * 1000; // 5 minutes
    var timer = null;

    function goToLogout() {
        window.location.href = 'logout.php?timeout=1';
    }

    function resetTimer() {
        if (timer) {
            clearTimeout(timer);
        }
        timer = setTimeout(goToLogout, TIMEOUT_MS);
    }

    ['mousemove', 'mousedown', 'keydown', 'scroll', 'touchstart'].forEach(function (evt) {
        document.addEventListener(evt, resetTimer, { passive: true });
    });

    resetTimer();
})();
