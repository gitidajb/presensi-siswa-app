{{--
    Sidebar admin: state awal (class pada <html>) SEBELUM halaman dirender, agar tidak berkedip.
    CSS-nya ada di public/assets/css/admin-theme.css.
    - Desktop (>= 768px) : toggle "mini sidebar", disimpan di localStorage (key: sidebar-mini).
    - Mobile  (< 768px)  : sidebar menjadi drawer yang bisa dibuka/ditutup.
    Di-include di <head> supaya class state terpasang SEBELUM halaman dirender (tanpa kedip saat reload).
--}}
<script>
    (function() {
        try {
            var saved = localStorage.getItem('sidebar-mini');
            // Belum pernah memilih: ikuti perilaku bawaan template (mini di bawah 1280px).
            var mini = saved === null ? window.innerWidth < 1280 : saved === '1';
            if (mini) document.documentElement.classList.add('sidebar-mini');
        } catch (e) {}
    })();
</script>

