{{-- Loading Screen Terpadu SITAMA (Login, Portal, Admin, & Semua Modul) --}}
<style>
    .sitama-loading-overlay {
        position: fixed;
        inset: 0;
        background:
            linear-gradient(145deg, rgba(10, 46, 44, 0.80) 0%, rgba(20, 84, 79, 0.72) 50%, rgba(13, 59, 56, 0.84) 100%),
            url("{{ asset('images/background-2.jpg') }}") center center / cover no-repeat;
        backdrop-filter: blur(4px);
        -webkit-backdrop-filter: blur(4px);
        display: flex;
        justify-content: center;
        align-items: center;
        z-index: 10000;
        opacity: 1;
        visibility: visible;
        transition: opacity 0.45s ease, visibility 0.45s ease;
        animation: sitama-fade-in 0.35s ease;
    }
    @keyframes sitama-fade-in {
        from { opacity: 0; }
        to { opacity: 1; }
    }
    .sitama-loading-overlay.is-hidden {
        opacity: 0;
        visibility: hidden;
        pointer-events: none;
    }
    .sitama-loading-box {
        position: relative;
        width: 132px;
        height: 132px;
        border-radius: 50%;
        background: #ffffff;
        box-shadow: 0 18px 46px rgba(4, 24, 23, 0.35);
        display: flex;
        justify-content: center;
        align-items: center;
        animation: sitama-breathe 1.6s ease-in-out infinite;
    }
    @keyframes sitama-breathe {
        0%, 100% { transform: scale(0.95); }
        50% { transform: scale(1.04); }
    }
    .sitama-loading-ring {
        width: 108px;
        height: 108px;
        border: 2px solid #d9eae7;
        border-top: 2px solid #14544f;
        border-radius: 50%;
        animation: sitama-spin 0.8s linear infinite;
    }
    .sitama-loading-logo {
        position: absolute;
        width: 64px;
        height: 64px;
        object-fit: contain;
    }
    @keyframes sitama-spin {
        from { transform: rotate(0deg); }
        to { transform: rotate(360deg); }
    }
</style>

<div id="sitama-loading-screen" class="sitama-loading-overlay" aria-hidden="true">
    <div class="sitama-loading-box">
        <div class="sitama-loading-ring"></div>
        <img src="{{ asset('assets/sdm/img/logo.png') }}" class="sitama-loading-logo" alt="Logo STITMA">
    </div>
</div>

<script>
    (function () {
        const overlay = document.getElementById('sitama-loading-screen');
        if (!overlay) return;

        let hideTimer = null;

        window.sitamaShowLoading = function () {
            if (hideTimer) {
                clearTimeout(hideTimer);
                hideTimer = null;
            }
            overlay.classList.remove('is-hidden');
        };
        window.sitamaHideLoading = function () {
            if (hideTimer) {
                clearTimeout(hideTimer);
                hideTimer = null;
            }
            overlay.classList.add('is-hidden');
        };

        window.addEventListener('load', window.sitamaHideLoading);
        window.addEventListener('beforeunload', window.sitamaShowLoading);
        window.addEventListener('pageshow', function (e) {
            if (e.persisted) window.sitamaHideLoading();
        });

        document.addEventListener('submit', function (e) {
            if (!e.defaultPrevented) {
                window.sitamaShowLoading();
            }
        });

        document.addEventListener('click', function (e) {
            const link = e.target.closest('a[href]');
            if (!link) return;
            if (e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
            if (link.target === '_blank' || link.hasAttribute('download')) return;

            const href = link.getAttribute('href') || '';
            if (href === '' || href.startsWith('#') || href.startsWith('javascript:') || href.startsWith('mailto:') || href.startsWith('tel:')) {
                return;
            }

            try {
                const url = new URL(link.href, window.location.origin);
                if (url.origin === window.location.origin && url.href !== window.location.href) {
                    window.sitamaShowLoading();
                }
            } catch (_) {}
        });

        // Pengaman hanya untuk load awal halaman (dibatalkan saat navigasi baru dimulai)
        hideTimer = setTimeout(window.sitamaHideLoading, 15000);
    })();
</script>
