(function () {
    var box = document.getElementById('traffic-counter');
    if (!box) return;
    var nf = new Intl.NumberFormat('en-AU');

    function pulse() {
        if (document.hidden) return;
        fetch(box.dataset.url, { headers: { Accept: 'application/json' }, credentials: 'same-origin', cache: 'no-store' })
            .then(function (r) { return r.ok ? r.json() : null; })
            .then(function (d) {
                if (!d) return;
                Object.keys(d).forEach(function (k) {
                    var el = box.querySelector('[data-traffic="' + k + '"]');
                    if (el) el.textContent = nf.format(d[k]);
                });
            })
            .catch(function () {});
    }

    pulse();
    setInterval(pulse, 30000);
    document.addEventListener('visibilitychange', function () { if (!document.hidden) pulse(); });
})();
