(function () {
    'use strict';
    // Auto-dismiss flash messages after a few seconds.
    setTimeout(function () {
        document.querySelectorAll('.flash-success, .flash-info').forEach(function (el) {
            el.style.transition = 'opacity .4s';
            el.style.opacity = '0';
            setTimeout(function () { el.remove(); }, 400);
        });
    }, 4500);

    // Smooth scroll for in-page anchors.
    document.querySelectorAll('a[href*="#"]').forEach(function (a) {
        a.addEventListener('click', function (e) {
            var hash = a.getAttribute('href').split('#')[1];
            if (!hash) { return; }
            var target = document.getElementById(hash);
            if (target) { e.preventDefault(); target.scrollIntoView({ behavior: 'smooth' }); }
        });
    });
})();
