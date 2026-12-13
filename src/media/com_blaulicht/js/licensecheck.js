/**
 * Live-Prüfung des Lizenzschlüssels in den Komponenten-Optionen.
 * Texte kommen aus den Sprachdateien (Joomla.Text, siehe LicensekeyField).
 */
(function () {
    'use strict';

    function t(key) {
        return (window.Joomla && Joomla.Text) ? Joomla.Text._(key) : key;
    }

    function show(el, type, msg) {
        if (!el) return;
        el.className = 'alert alert-' + type + ' py-2 mt-2';
        el.textContent = msg;
    }

    document.addEventListener('click', function (e) {
        var btn = e.target.closest('[data-licensecheck]');
        if (!btn) return;

        var input  = document.getElementById(btn.dataset.fieldid);
        var result = document.getElementById(btn.dataset.resultid);
        var key    = input ? input.value.trim() : '';

        if (!key) {
            show(result, 'warning', t('COM_BLAULICHT_LICENSE_CHECK_EMPTY'));
            return;
        }

        btn.disabled = true;
        btn.textContent = t('COM_BLAULICHT_LICENSE_CHECK_RUNNING');
        if (result) result.className = 'mt-2 d-none';

        fetch(btn.dataset.url + '&key=' + encodeURIComponent(key))
            .then(function (r) { return r.json(); })
            .then(function (data) {
                if (data.network_error) {
                    show(result, 'warning', t('COM_BLAULICHT_LICENSE_CHECK_NETWORK'));
                } else if (data.valid) {
                    var info = data.license_holder || '';
                    if (data.domain) {
                        info += (info ? ' · ' : '') + t('COM_BLAULICHT_LICENSE_CHECK_DOMAIN') + ': ' + data.domain;
                    }
                    if (data.expires_at) {
                        info += (info ? ' · ' : '') + t('COM_BLAULICHT_LICENSE_CHECK_VALID_UNTIL') + ': ' + data.expires_at.substring(0, 10);
                    }
                    show(result, 'success', '✓ ' + t('COM_BLAULICHT_LICENSE_CHECK_VALID') + (info ? ' — ' + info : ''));
                } else {
                    show(result, 'danger', '✗ ' + (data.message || t('COM_BLAULICHT_LICENSE_CHECK_INVALID')));
                }
            })
            .catch(function () { show(result, 'warning', t('COM_BLAULICHT_LICENSE_CHECK_REQUEST_ERROR')); })
            .finally(function () {
                btn.disabled = false;
                btn.textContent = t('COM_BLAULICHT_LICENSE_CHECK_BTN');
            });
    });
})();
