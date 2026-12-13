'use strict';

(function () {
    function buildOsmUrl(lat, lng) {
        var d = 0.008;
        return 'https://www.openstreetmap.org/export/embed.html'
            + '?bbox=' + (lng - d) + ',' + (lat - d) + ',' + (lng + d) + ',' + (lat + d)
            + '&layer=mapnik&marker=' + lat + ',' + lng;
    }

    function updateMap(lat, lng) {
        var wrap  = document.getElementById('wache-map-wrap');
        var frame = document.getElementById('wache-map-frame');
        var ph    = document.getElementById('wache-map-placeholder');
        if (frame) { frame.src = buildOsmUrl(lat, lng); }
        if (wrap)  { wrap.style.display = ''; }
        if (ph)    { ph.style.display = 'none'; }
    }

    function geocode(address) {
        var status = document.getElementById('wache-geocode-status');
        var notFoundMsg  = document.getElementById('wache-map-wrap') && document.getElementById('wache-map-wrap').dataset.msgNotFound  || '';
        var geocodingMsg = document.getElementById('wache-map-wrap') && document.getElementById('wache-map-wrap').dataset.msgGeocoding || '';
        var errorMsg     = document.getElementById('wache-map-wrap') && document.getElementById('wache-map-wrap').dataset.msgError     || '';

        if (status) { status.textContent = geocodingMsg; }

        fetch('https://nominatim.openstreetmap.org/search?q='
            + encodeURIComponent(address)
            + '&format=json&limit=1&addressdetails=0',
            {headers: {'Accept-Language': 'de'}}
        )
        .then(function (r) { return r.json(); })
        .then(function (data) {
            if (!data || !data.length) {
                if (status) { status.textContent = notFoundMsg; }
                return;
            }
            var lat = parseFloat(data[0].lat);
            var lng = parseFloat(data[0].lon);

            var latField = document.getElementById('jform_lat');
            var lngField = document.getElementById('jform_lng');
            if (latField) { latField.value = lat.toFixed(7); }
            if (lngField) { lngField.value = lng.toFixed(7); }

            if (status) { status.textContent = lat.toFixed(5) + ', ' + lng.toFixed(5); }
            updateMap(lat, lng);
        })
        .catch(function () {
            if (status) { status.textContent = errorMsg; }
        });
    }

    document.addEventListener('DOMContentLoaded', function () {
        var latField = document.getElementById('jform_lat');
        var lngField = document.getElementById('jform_lng');
        if (latField && lngField) {
            var lat0 = parseFloat(latField.value || '0');
            var lng0 = parseFloat(lngField.value || '0');
            if (lat0 !== 0 && lng0 !== 0) {
                updateMap(lat0, lng0);
            }
        }

        var btn = document.getElementById('wache-geocode-btn');
        var searchField = document.getElementById('wache-address-search');
        if (btn && searchField) {
            btn.addEventListener('click', function () {
                var q = searchField.value.trim();
                if (q) { geocode(q); }
            });
            searchField.addEventListener('keydown', function (e) {
                if (e.key === 'Enter') { e.preventDefault(); btn.click(); }
            });
        }
    });
}());
