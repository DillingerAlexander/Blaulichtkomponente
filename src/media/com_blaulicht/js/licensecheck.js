document.addEventListener('click', function (e) {
    var btn = e.target.closest('[data-licensecheck]');
    if (!btn) return;

    var inputId  = btn.dataset.fieldid;
    var resultId = btn.dataset.resultid;
    var url      = btn.dataset.url;
    var input    = document.getElementById(inputId);
    var result   = document.getElementById(resultId);
    var key      = input ? input.value.trim() : '';

    if (!key) {
        show(result, 'warning', 'Bitte einen Lizenzschlüssel eingeben.');
        return;
    }

    btn.disabled = true;
    btn.textContent = 'Prüfe…';
    if (result) result.style.display = 'none';

    fetch(url + '&key=' + encodeURIComponent(key))
        .then(function (r) { return r.json(); })
        .then(function (data) {
            if (data.network_error) {
                show(result, 'warning', 'Verbindung zu blaulichtkomponente.de fehlgeschlagen.');
            } else if (data.valid) {
                var info = data.license_holder || '';
                if (data.domain)     info += (info ? ' · ' : '') + 'Domain: ' + data.domain;
                if (data.expires_at) info += (info ? ' · ' : '') + 'Gültig bis: ' + data.expires_at.substring(0, 10);
                show(result, 'success', '✓ Gültige Lizenz' + (info ? ' — ' + info : ''));
            } else {
                show(result, 'danger', '✗ ' + (data.message || 'Ungültiger Schlüssel'));
            }
        })
        .catch(function () { show(result, 'warning', 'Fehler bei der Anfrage.'); })
        .finally(function () { btn.disabled = false; btn.textContent = 'Schlüssel prüfen'; });
});

function show(el, type, msg) {
    if (!el) return;
    el.className = 'alert alert-' + type + ' py-2 mt-2';
    el.textContent = msg;
    el.style.display = 'block';
}
