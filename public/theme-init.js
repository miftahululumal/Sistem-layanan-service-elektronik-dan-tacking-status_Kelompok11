/* Dijalankan sinkron di <head> agar tema tidak berkedip (file eksternal => aman untuk CSP) */
(function () {
    try {
        var t = localStorage.getItem('theme');
        if (!t) t = window.matchMedia('(prefers-color-scheme: light)').matches ? 'light' : 'dark';
        document.documentElement.setAttribute('data-theme', t);
    } catch (e) { document.documentElement.setAttribute('data-theme', 'dark'); }
})();
