{{-- Logika toggle sidebar (mobile drawer + desktop mini). Vanilla JS, tidak bergantung pada JS template. --}}
<div id="sidebar-backdrop" aria-hidden="true"></div>

<script>
    (function() {
        var root = document.documentElement;
        var KEY = 'sidebar-mini';
        var isMobile = function() {
            return window.innerWidth < 768;
        };

        function syncButtons() {
            var mini = root.classList.contains('sidebar-mini');
            var open = root.classList.contains('mobile-sidebar-open');
            document.querySelectorAll('[data-sidebar-desktop-toggle]').forEach(function(b) {
                b.setAttribute('aria-pressed', mini ? 'true' : 'false');
                b.setAttribute('title', mini ? 'Perlebar sidebar' : 'Perkecil sidebar');
            });
            document.querySelectorAll('.mobile-menu-toggler').forEach(function(b) {
                b.setAttribute('aria-expanded', open ? 'true' : 'false');
            });
        }

        function setMini(value) {
            root.classList.toggle('sidebar-mini', value);
            try {
                localStorage.setItem(KEY, value ? '1' : '0');
            } catch (e) {}
            syncButtons();
        }

        function setMobileOpen(value) {
            root.classList.toggle('mobile-sidebar-open', value);
            syncButtons();
        }

        // Toggle desktop (mini <-> expanded)
        document.addEventListener('click', function(e) {
            var btn = e.target.closest('[data-sidebar-desktop-toggle]');
            if (!btn) return;
            e.preventDefault();
            setMini(!root.classList.contains('sidebar-mini'));
        });

        // Toggle mobile: tombol Menu (bottom bar), hamburger, dan tombol tutup di drawer.
        // Capture phase + stopImmediatePropagation agar tidak bentrok dengan handler bawaan template.
        document.addEventListener('click', function(e) {
            var btn = e.target.closest('.mobile-menu-toggler');
            if (!btn || !isMobile()) return;
            e.preventDefault();
            e.stopImmediatePropagation();
            setMobileOpen(!root.classList.contains('mobile-sidebar-open'));
        }, true);

        // Klik backdrop = tutup
        document.getElementById('sidebar-backdrop').addEventListener('click', function() {
            setMobileOpen(false);
        });

        // Tombol Escape = tutup
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') setMobileOpen(false);
        });

        // Saat mini, klik menu group di sidebar desktop = lebarkan sidebar agar submenu terlihat
        document.addEventListener('click', function(e) {
            if (isMobile() || !root.classList.contains('sidebar-mini')) return;
            var link = e.target.closest('.side-nav a.side-menu');
            if (link && link.getAttribute('href') === 'javascript:;') setMini(false);
        });

        // Pindah ke ukuran desktop: pastikan drawer mobile tertutup
        window.addEventListener('resize', function() {
            if (!isMobile()) setMobileOpen(false);
        });

        syncButtons();
    })();
</script>
