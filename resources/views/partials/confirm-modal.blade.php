{{-- Jalur Pop-Up Konfirmasi Terpadu (Melayang dengan Animasi Fade) — Core & Seluruh Modul --}}
<style>
    .sitama-confirm-backdrop {
        position: fixed;
        inset: 0;
        z-index: 100000;
        background: rgba(7, 36, 42, 0.48);
        backdrop-filter: blur(4px);
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 18px;
        opacity: 0;
        pointer-events: none;
        transition: opacity 0.24s ease;
    }
    .sitama-confirm-backdrop.is-open {
        opacity: 1;
        pointer-events: auto;
    }
    .sitama-confirm-card {
        width: 100%;
        max-width: 410px;
        background: #ffffff;
        border-radius: 16px;
        border: 1px solid #dfece9;
        box-shadow: 0 24px 60px rgba(7, 36, 42, 0.28);
        padding: 0;
        overflow: hidden;
        text-align: center;
        font-family: 'Poppins', sans-serif;
        transform: translateY(-10px) scale(0.96);
        transition: transform 0.24s cubic-bezier(.22, .61, .36, 1);
    }
    .sitama-confirm-backdrop.is-open .sitama-confirm-card {
        transform: translateY(0) scale(1);
    }
    .sitama-confirm-head {
        background: linear-gradient(90deg, #096781 0%, #008B5E 100%);
        color: #ffffff;
        padding: 15px 20px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        text-align: left;
    }
    .sitama-confirm-title {
        margin: 0;
        font-size: 0.96rem;
        font-weight: 700;
        color: #ffffff;
    }
    .sitama-confirm-close {
        background: none;
        border: none;
        color: rgba(255, 255, 255, 0.9);
        font-size: 1.25rem;
        line-height: 1;
        cursor: pointer;
        padding: 2px 4px;
    }
    .sitama-confirm-close:hover { color: #ffffff; }
    .sitama-confirm-body {
        padding: 24px 22px 20px;
    }
    .sitama-confirm-icon {
        width: 56px;
        height: 56px;
        border-radius: 50%;
        margin: 0 auto 16px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.65rem;
        font-weight: 700;
        background: #008B5E;
        color: #ffffff;
    }
    .sitama-confirm-icon.is-danger {
        background: #ef4444;
        color: #ffffff;
    }
    .sitama-confirm-msg {
        margin: 0;
        font-size: 0.88rem;
        color: #3a5250;
        line-height: 1.55;
    }
    .sitama-confirm-actions {
        padding: 13px 20px;
        border-top: 1px solid #eef3f2;
        background: #fafcfb;
        display: flex;
        gap: 10px;
        justify-content: center;
    }
    .sitama-confirm-btn {
        height: 38px;
        padding: 0 20px;
        border-radius: 10px;
        font-size: 0.82rem;
        font-weight: 600;
        cursor: pointer;
        font-family: inherit;
        border: none;
        transition: opacity 0.15s ease, transform 0.15s ease;
    }
    .sitama-confirm-btn:hover { opacity: 0.92; }
    .sitama-confirm-btn-cancel {
        background: #f2f6f5;
        color: #096781;
        border: 1px solid #dce7e5;
    }
    .sitama-confirm-btn-ok {
        background: linear-gradient(180deg, #008B5E 0%, #096781 100%);
        color: #ffffff;
    }
</style>

<div id="sitamaConfirmBackdrop" class="sitama-confirm-backdrop" role="dialog" aria-modal="true" aria-labelledby="sitamaConfirmTitle">
    <div class="sitama-confirm-card">
        <div class="sitama-confirm-head">
            <h4 id="sitamaConfirmTitle" class="sitama-confirm-title">Konfirmasi</h4>
            <button type="button" id="sitamaConfirmClose" class="sitama-confirm-close" aria-label="Tutup">&times;</button>
        </div>
        <div class="sitama-confirm-body">
            <div id="sitamaConfirmIcon" class="sitama-confirm-icon">!</div>
            <p id="sitamaConfirmMsg" class="sitama-confirm-msg"></p>
        </div>
        <div class="sitama-confirm-actions">
            <button type="button" id="sitamaConfirmCancel" class="sitama-confirm-btn sitama-confirm-btn-cancel">Batal</button>
            <button type="button" id="sitamaConfirmOk" class="sitama-confirm-btn sitama-confirm-btn-ok">Ya, Lanjutkan</button>
        </div>
    </div>
</div>

<script>
    (function () {
        if (window.sitamaConfirm) return;

        let activeResolve = null;

        function closeConfirm(result) {
            const bd = document.getElementById('sitamaConfirmBackdrop');
            if (bd) bd.classList.remove('is-open');
            if (activeResolve) {
                const res = activeResolve;
                activeResolve = null;
                res(result);
            }
        }

        window.sitamaConfirm = function (options) {
            const opts = typeof options === 'string' ? { message: options } : (options || {});
            const bd = document.getElementById('sitamaConfirmBackdrop');
            const ico = document.getElementById('sitamaConfirmIcon');
            const title = document.getElementById('sitamaConfirmTitle');
            const msg = document.getElementById('sitamaConfirmMsg');
            const okBtn = document.getElementById('sitamaConfirmOk');
            const cancelBtn = document.getElementById('sitamaConfirmCancel');

            if (!bd) return Promise.resolve(false);

            const isDanger = Boolean(opts.danger);
            title.textContent = opts.title || (isDanger ? 'Konfirmasi Hapus' : 'Konfirmasi');
            msg.textContent = opts.message || 'Apakah Anda yakin ingin melanjutkan tindakan ini?';
            okBtn.textContent = opts.confirmText || 'Ya, Lanjutkan';
            cancelBtn.textContent = opts.cancelText || 'Batal';

            ico.classList.toggle('is-danger', isDanger);
            ico.textContent = isDanger ? '!' : '?';

            bd.classList.add('is-open');

            return new Promise((resolve) => {
                activeResolve = resolve;
            });
        };

        document.addEventListener('DOMContentLoaded', function () {
            const bd = document.getElementById('sitamaConfirmBackdrop');
            const okBtn = document.getElementById('sitamaConfirmOk');
            const cancelBtn = document.getElementById('sitamaConfirmCancel');
            const closeBtn = document.getElementById('sitamaConfirmClose');

            if (okBtn) okBtn.addEventListener('click', () => closeConfirm(true));
            if (cancelBtn) cancelBtn.addEventListener('click', () => closeConfirm(false));
            if (closeBtn) closeBtn.addEventListener('click', () => closeConfirm(false));
            if (bd) {
                bd.addEventListener('click', (e) => {
                    if (e.target === bd) closeConfirm(false);
                });
            }
            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape' && activeResolve) closeConfirm(false);
            });

            // Dukungan otomatis untuk form dengan atribut data-confirm="..."
            document.addEventListener('submit', function (e) {
                const form = e.target;
                if (!form || !form.dataset || !form.dataset.confirm || form.dataset.confirmed === '1') return;
                e.preventDefault();
                window.sitamaConfirm({
                    title: form.dataset.confirmTitle || 'Konfirmasi',
                    message: form.dataset.confirm,
                    confirmText: form.dataset.confirmOk || 'Ya, Lanjutkan',
                    danger: form.dataset.confirmDanger === '1',
                }).then((ok) => {
                    if (ok) {
                        form.dataset.confirmed = '1';
                        form.submit();
                    }
                });
            }, true);
        });
    })();
</script>
