{{-- Loading Screen Terpadu SITAMA (Login, Portal, Admin, & Semua Modul) --}}
<style>
    .sitama-loading-overlay {
        position: fixed;
        inset: 0;
        background:
            linear-gradient(145deg, rgba(247, 251, 250, 0.88) 0%, rgba(228, 241, 239, 0.82) 50%, rgba(244, 249, 248, 0.90) 100%),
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
        width: 108px;
        height: 108px;
        display: flex;
        justify-content: center;
        align-items: center;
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

        window.sitamaShowLoading = function () {
            overlay.classList.remove('is-hidden');
        };
        window.sitamaHideLoading = function () {
            overlay.classList.add('is-hidden');
        };

        window.addEventListener('load', window.sitamaHideLoading);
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

        // Pengaman: jangan sampai tertahan jika event load lambat
        setTimeout(window.sitamaHideLoading, 4000);
    })();
</script>
