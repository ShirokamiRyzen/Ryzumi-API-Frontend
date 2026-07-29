@if(app()->environment('production') && !config('app.debug'))
<script data-anti-debugger>
(function () {
    'use strict';
    if (window.__antiDebuggerStarted) return;
    window.__antiDebuggerStarted = true;

    // 1. Disable keyboard shortcuts for DevTools, Source Viewing, and Saving
    document.addEventListener('keydown', function (e) {
        var key = e.key ? e.key.toLowerCase() : '';
        var keyCode = e.keyCode || e.which;

        // F12 key
        if (key === 'f12' || keyCode === 123) {
            e.preventDefault();
            e.stopPropagation();
            return false;
        }

        // Ctrl+Shift+I, Ctrl+Shift+J, Ctrl+Shift+C, Ctrl+Shift+K, Ctrl+Shift+E (Cmd on Mac)
        if ((e.ctrlKey || e.metaKey) && e.shiftKey && 
            (key === 'i' || key === 'j' || key === 'c' || key === 'k' || key === 'e' ||
             keyCode === 73 || keyCode === 74 || keyCode === 67 || keyCode === 75 || keyCode === 69)) {
            e.preventDefault();
            e.stopPropagation();
            return false;
        }

        // Ctrl+U (View Source) and Ctrl+S (Save Page)
        if ((e.ctrlKey || e.metaKey) && 
            (key === 'u' || key === 's' || keyCode === 85 || keyCode === 83)) {
            e.preventDefault();
            e.stopPropagation();
            return false;
        }
    }, true);

    // 2. Disable Right-Click Context Menu
    document.addEventListener('contextmenu', function (e) {
        e.preventDefault();
        return false;
    }, true);

    // 3. Neutralize Console outputs in production
    (function () {
        var noop = function () {};
        var methods = ['log', 'debug', 'info', 'warn', 'error', 'table', 'trace', 'dir', 'clear', 'exception', 'group', 'groupCollapsed', 'groupEnd'];
        for (var i = 0; i < methods.length; i++) {
            try {
                if (window.console && window.console[methods[i]]) {
                    window.console[methods[i]] = noop;
                }
            } catch (err) {}
        }
    })();

    // 4. Continuous Anti-Debugger Trap
    function antiDebugLoop() {
        function check(n) {
            if (("" + n / n)["length"] !== 1 || n % 20 === 0) {
                (function () {})["constructor"]("debugger")();
            } else {
                (function () {})["constructor"]("debugger")();
            }
            check(++n);
        }
        try {
            check(0);
        } catch (err) {}
    }

    setInterval(function () {
        antiDebugLoop();
    }, 500);

    // 5. DevTools open detection
    setInterval(function () {
        var widthDiff = window.outerWidth - window.innerWidth > 160;
        var heightDiff = window.outerHeight - window.innerHeight > 160;
        if (widthDiff || heightDiff) {
            try {
                window.console.clear();
            } catch (e) {}
        }
    }, 1000);
})();
</script>
@endif
