(function () {
    'use strict';
    var body = document.body;
    var attemptId = body.getAttribute('data-attempt');
    var remaining = parseInt(body.getAttribute('data-remaining'), 10) || 0;
    var maxWarnings = parseInt(body.getAttribute('data-max-warnings'), 10) || 3;
    var logUrl = body.getAttribute('data-log-url');

    var form = document.getElementById('exam-form');
    var timerEl = document.getElementById('exam-timer');
    var overlay = document.getElementById('cheat-overlay');
    var cheatCountEl = document.getElementById('cheat-count');
    var cheatMsgEl = document.getElementById('cheat-message');
    var resumeBtn = document.getElementById('cheat-resume');

    var submitted = false;
    var lastEvent = 0;
    var warnings = 0;

    // ---------------- Timer ----------------
    function fmt(sec) {
        var m = Math.floor(sec / 60);
        var s = sec % 60;
        return (m < 10 ? '0' : '') + m + ':' + (s < 10 ? '0' : '') + s;
    }
    function tick() {
        if (submitted) { return; }
        if (remaining <= 0) {
            timerEl.textContent = '00:00';
            autoSubmit('time_up');
            return;
        }
        timerEl.textContent = fmt(remaining);
        timerEl.classList.toggle('warning', remaining <= 60 && remaining > 20);
        timerEl.classList.toggle('danger', remaining <= 20);
        remaining--;
    }
    tick();
    setInterval(tick, 1000);

    // ---------------- Submission ----------------
    function doSubmit() {
        if (submitted) { return; }
        submitted = true;
        window.removeEventListener('beforeunload', beforeUnload);
        form.submit();
    }
    function autoSubmit(reason) {
        logEvent(reason || 'auto_submit', 'Exam auto-submitted', true);
        doSubmit();
    }
    if (form) {
        form.addEventListener('submit', function () {
            submitted = true;
            window.removeEventListener('beforeunload', beforeUnload);
        });
    }

    // ---------------- Anti-cheat logging ----------------
    function logEvent(type, detail, sync) {
        if (!logUrl || !attemptId) { return; }
        var data = 'attempt_id=' + encodeURIComponent(attemptId) +
                   '&event_type=' + encodeURIComponent(type) +
                   '&detail=' + encodeURIComponent(detail || '');
        if (sync && navigator.sendBeacon) {
            var blob = new Blob([data], { type: 'application/x-www-form-urlencoded' });
            navigator.sendBeacon(logUrl, blob);
            return;
        }
        fetch(logUrl, {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: data,
            credentials: 'same-origin'
        }).then(function (r) { return r.json(); }).then(function (res) {
            if (!res || !res.ok) { return; }
            warnings = res.warnings;
            if (res.terminate) {
                showOverlay('Too many violations were detected. Your exam is being submitted.');
                setTimeout(doSubmit, 1500);
            } else if (isCheat(type)) {
                showOverlay();
            }
        }).catch(function () {});
    }

    function isCheat(type) {
        return ['tab_switch', 'window_blur', 'fullscreen_exit', 'copy_attempt', 'paste_attempt', 'context_menu'].indexOf(type) !== -1;
    }

    function flagCheat(type, detail) {
        var now = Date.now();
        if (now - lastEvent < 800) { return; } // debounce overlapping events
        lastEvent = now;
        logEvent(type, detail, false);
    }

    function showOverlay(msg) {
        if (!overlay) { return; }
        if (msg && cheatMsgEl) { cheatMsgEl.textContent = msg; }
        if (cheatCountEl) { cheatCountEl.textContent = warnings; }
        overlay.hidden = false;
    }
    if (resumeBtn) {
        resumeBtn.addEventListener('click', function () {
            overlay.hidden = true;
            requestFullscreen();
        });
    }

    // ---------------- Fullscreen ----------------
    function requestFullscreen() {
        var el = document.documentElement;
        var fn = el.requestFullscreen || el.webkitRequestFullscreen || el.msRequestFullscreen;
        if (fn) { try { fn.call(el); } catch (e) {} }
    }
    document.addEventListener('fullscreenchange', function () {
        if (!document.fullscreenElement && !submitted) {
            flagCheat('fullscreen_exit', 'Left fullscreen mode');
        }
    });

    // ---------------- Visibility / focus ----------------
    document.addEventListener('visibilitychange', function () {
        if (document.hidden && !submitted) {
            flagCheat('tab_switch', 'Switched tab or minimised window');
        }
    });
    window.addEventListener('blur', function () {
        if (!submitted) { flagCheat('window_blur', 'Window lost focus'); }
    });

    // ---------------- Disable copy / paste / context menu ----------------
    ['contextmenu'].forEach(function (ev) {
        document.addEventListener(ev, function (e) { e.preventDefault(); flagCheat('context_menu', 'Right-click blocked'); });
    });
    document.addEventListener('copy', function (e) { e.preventDefault(); flagCheat('copy_attempt', 'Copy blocked'); });
    document.addEventListener('cut', function (e) { e.preventDefault(); flagCheat('copy_attempt', 'Cut blocked'); });
    document.addEventListener('paste', function (e) { e.preventDefault(); flagCheat('paste_attempt', 'Paste blocked'); });
    document.addEventListener('selectstart', function (e) {
        if (e.target && /INPUT|TEXTAREA/.test(e.target.tagName)) { return; }
        e.preventDefault();
    });

    // ---------------- Block risky shortcuts ----------------
    document.addEventListener('keydown', function (e) {
        var k = e.key;
        if (k === 'F12') { e.preventDefault(); flagCheat('context_menu', 'DevTools shortcut blocked'); return; }
        if ((e.ctrlKey || e.metaKey) && e.shiftKey && /^[IJC]$/i.test(k)) { e.preventDefault(); flagCheat('context_menu', 'DevTools shortcut blocked'); return; }
        if ((e.ctrlKey || e.metaKey) && /^[uUsSpP]$/.test(k)) { e.preventDefault(); }
        if ((e.ctrlKey || e.metaKey) && /^[cCxXvV]$/.test(k)) { e.preventDefault(); flagCheat('copy_attempt', 'Clipboard shortcut blocked'); }
    });

    // ---------------- Warn before leaving ----------------
    function beforeUnload(e) {
        if (submitted) { return; }
        e.preventDefault();
        e.returnValue = '';
        return '';
    }
    window.addEventListener('beforeunload', beforeUnload);

    // Try to enter fullscreen on the first interaction.
    document.addEventListener('click', function once() {
        requestFullscreen();
        document.removeEventListener('click', once);
    });
})();
