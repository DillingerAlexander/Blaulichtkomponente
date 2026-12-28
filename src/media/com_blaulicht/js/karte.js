/**
 * 2-Klick-Lösung für die Einsatzkarte: Die Karte (OpenStreetMap bzw. Google
 * Maps) wird erst nach Klick geladen, vorher wird keine Verbindung zum
 * Anbieter aufgebaut. Optional merkt sich der Browser die Zustimmung
 * (localStorage, kein Cookie).
 */
(function () {
    'use strict';

    var SPEICHER = 'blaulicht.karte.zustimmung';

    function gemerkt() {
        try { return window.localStorage.getItem(SPEICHER) === '1'; } catch (e) { return false; }
    }

    function merken() {
        try { window.localStorage.setItem(SPEICHER, '1'); } catch (e) { /* privater Modus */ }
    }

    function laden(box) {
        var iframe = document.createElement('iframe');
        iframe.src = box.dataset.src;
        iframe.title = box.dataset.title || '';
        iframe.className = 'blaulicht-karte__frame';
        iframe.loading = 'lazy';
        iframe.referrerPolicy = 'no-referrer-when-downgrade';
        box.replaceWith(iframe);
    }

    function init() {
        var boxen = document.querySelectorAll('[data-blaulicht-karte]');

        boxen.forEach(function (box) {
            if (gemerkt()) {
                laden(box);
                return;
            }

            var btn = box.querySelector('[data-blaulicht-karte-laden]');
            if (!btn) return;

            btn.addEventListener('click', function () {
                var check = box.querySelector('[data-blaulicht-karte-merken]');
                if (check && check.checked) merken();
                laden(box);
            });
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
