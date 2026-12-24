{{-- Jalur Notifikasi Terpadu (Floating Toast dengan Animasi Fade) — Core & Seluruh Modul --}}
<style>
    .sitama-toast-stack {
        position: fixed;
        top: 20px;
        right: 20px;
        z-index: 99999;
        display: flex;
        flex-direction: column;
        gap: 10px;
        max-width: 380px;
        width: calc(100vw - 32px);
        pointer-events: none;
    }
    .sitama-toast {
        pointer-events: auto;
        display: flex;
        align-items: flex-start;
        gap: 12px;
        padding: 13px 15px;
        border-radius: 14px;
        background: #ffffff;
        border: 1px solid #dfece9;
        box-shadow: 0 14px 34px rgba(9, 103, 129, 0.16);
        font-family: 'Poppins', sans-serif;
        font-size: 0.82rem;
        line-height: 1.45;
        color: #143836;
        position: relative;
        overflow: hidden;
        opacity: 0;
        transform: translateY(-10px) scale(0.98);
        animation: sitamaToastIn 0.28s cubic-bezier(.22, .61, .36, 1) forwards;
    }
    .sitama-toast::before {
        content: '';
        position: absolute;
        left: 0;
        top: 0;
        bottom: 0;
        width: 4px;
        background: linear-gradient(180deg, #008B5E 0%, #096781 100%);
    }
    .sitama-toast.toast-error::before {
        background: #c62828;
    }
    .sitama-toast.toast-info::before {
        background: #096781;
    }
    .sitama-toast-ico {
        width: 28px;
        height: 28px;
        border-radius: 8px;
        background: #e6f6f2;
        color: #008B5E;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 0.9rem;
        flex-shrink: 0;
        margin-top: 1px;
    }
    .sitama-toast.toast-error .sitama-toast-ico {
        background: #fdecec;
        color: #c62828;
    }
    .sitama-toast.toast-info .sitama-toast-ico {
        background: #e6f3f7;
        color: #096781;
    }
    .sitama-toast-msg {
        flex: 1;
        font-weight: 500;
        padding-top: 2px;
    }
    .sitama-toast-close {
        background: none;
        border: none;
        color: #6c8280;
        font-size: 1.05rem;
        line-height: 1;
        cursor: pointer;
        padding: 2px 4px;
        border-radius: 6px;
        flex-shrink: 0;
    }
    .sitama-toast-close:hover {
        background: #f2f8f7;
        color: #143836;
    }
    .sitama-toast.toast-leaving {
        animation: sitamaToastOut 0.32s ease forwards;
    }
    @keyframes sitamaToastIn {
        from { opacity: 0; transform: translateY(-12px) scale(0.97); }
        to { opacity: 1; transform: translateY(0) scale(1); }
    }
    @keyframes sitamaToastOut {
        from { opacity: 1; transform: translateY(0) scale(1); }
        to { opacity: 0; transform: translateY(-8px) scale(0.97); }
    }
</style>

<div id="sitamaToastStack" class="sitama-toast-stack" aria-live="polite" aria-atomic="true"></div>

<script>
    (function () {
        if (window.sitamaToast) return;

        window.sitamaToast = function (message, type = 'success', duration = 4200) {
            const stack = document.getElementById('sitamaToastStack');
            if (!stack || !message) return;

            const iconMap = {
                success: 'fa-circle-check',
                error: 'fa-circle-exclamation',
                info: 'fa-circle-info',
            };

            const el = document.createElement('div');
            el.className = `sitama-toast toast-${type}`;
            el.innerHTML = `
                <div class="sitama-toast-ico"><i class="fas ${iconMap[type] || iconMap.success}"></i></div>
                <div class="sitama-toast-msg"></div>
                <button type="button" class="sitama-toast-close" aria-label="Tutup">&times;</button>
            `;
            el.querySelector('.sitama-toast-msg').textContent = message;

            const dismiss = () => {
                if (el.classList.contains('toast-leaving')) return;
                el.classList.add('toast-leaving');
                setTimeout(() => el.remove(), 320);
            };

            el.querySelector('.sitama-toast-close').addEventListener('click', dismiss);
            stack.appendChild(el);

            if (duration > 0) {
                setTimeout(dismiss, duration);
            }
        };

        @php
            $initialToasts = array_values(array_filter([
                session('ok') ? ['msg' => session('ok'), 'type' => 'success'] : null,
                session('success') ? ['msg' => session('success'), 'type' => 'success'] : null,
                session('status') ? ['msg' => session('status'), 'type' => 'info'] : null,
                session('error') ? ['msg' => session('error'), 'type' => 'error'] : null,
                (isset($errors) && $errors->any()) ? ['msg' => $errors->first(), 'type' => 'error'] : null,
            ]));
        @endphp
        document.addEventListener('DOMContentLoaded', function () {
            const initialToasts = @json($initialToasts);
            initialToasts.forEach(t => window.sitamaToast(t.msg, t.type));
        });
    })();
</script>
