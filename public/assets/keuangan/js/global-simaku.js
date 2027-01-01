/**
 * Global SIMAKU JavaScript Logic
 */

// Otomatis sisipkan X-CSRF-Token pada seluruh request POST same-origin via fetch()
(function () {
    const origFetch = window.fetch;
    if (typeof origFetch !== 'function') return;
    window.fetch = function (resource, init = {}) {
        const method = (init && init.method ? String(init.method) : 'GET').toUpperCase();
        if (method === 'POST') {
            const csrfMeta = document.querySelector('meta[name="csrf-token"]');
            const token = csrfMeta ? csrfMeta.getAttribute('content') : '';
            if (token) {
                const headers = new Headers(init.headers || {});
                if (!headers.has('X-CSRF-Token')) {
                    headers.set('X-CSRF-Token', token);
                }
                init = Object.assign({}, init, { headers });
            }
        }
        return origFetch.call(this, resource, init);
    };
})();

// --- 1. CORE UTILITIES ---

function getBaseUrl() {
    return window.BASE_URL || '/';
}

function apiStandardCall(endpoint, options = {}) {
    const {
        method = 'GET',
        body = null,
        confirm = null,
        successMsg = 'Proses berhasil.',
        onSuccess = null
    } = options;

    const exec = () => {
        showLoading();
        fetch(getBaseUrl() + 'index.php?url=' + endpoint, {
            method: method,
            body: body
        })
            .then(async res => {
                const isJson = res.headers.get('content-type')?.includes('application/json');
                const data = isJson ? await res.json() : null;

                if (!res.ok) {
                    throw new Error(data?.message || 'Terjadi kesalahan pada server.');
                }
                return data;
            })
            .then(res => {
                hideLoading();
                if (res && res.success) {
                    showAlert('Sukses', res.message || successMsg, 'success');
                    if (onSuccess) onSuccess(res);
                } else {
                    showAlert('Gagal', res?.message || 'Proses gagal dilakukan.', 'error');
                }
            })
            .catch(err => {
                hideLoading();
                console.error(err);
                showAlert('Error', err.message || 'Terjadi kesalahan sistem.', 'error');
            });
    };

    if (confirm) {
        showConfirm(confirm.title, confirm.message, exec, confirm.type || 'primary');
    } else {
        exec();
    }
}

// --- 2. CLOCK & DATE ---
function updateClock() {
    const clockEl = document.getElementById('digital-clock');
    if (clockEl) {
        const now = new Date();
        const options = { hour: '2-digit', minute: '2-digit', second: '2-digit', hour12: false };
        const timeString = now.toLocaleTimeString('id-ID', options).replace(/\./g, ':');
        clockEl.innerText = timeString;
    }
}

const dateOptions = { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' };
function initDate() {
    const dateEl = document.getElementById('current-date');
    if (dateEl) {
        dateEl.innerText = new Date().toLocaleDateString('id-ID', dateOptions);
    }
}

// --- 3. LAYOUT & NAVIGATION ---
function toggleProfileMenu() {
    const menu = document.getElementById('profile-menu');
    if (menu) menu.classList.toggle('show');
}

function toggleSidebar() {
    const sidebar = document.querySelector('.sidebar');
    const overlay = document.getElementById('sidebar-overlay');
    if (sidebar && overlay) {
        sidebar.classList.toggle('active');
        overlay.classList.toggle('active');
    }
}

// Close dropdown or sidebar when clicked outside
window.onclick = function (event) {
    if (!event.target.closest('.user-area')) {
        const menu = document.getElementById('profile-menu');
        if (menu) menu.classList.remove('show');
    }
}

function confirmLogout(event) {
    if (event) event.preventDefault();
    const doLogout = () => {
        const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
        const form = document.createElement('form');
        form.method = 'POST';
        form.action = '/logout';
        const inp = document.createElement('input');
        inp.type = 'hidden';
        inp.name = '_token';
        inp.value = token;
        form.appendChild(inp);
        document.body.appendChild(form);
        form.submit();
    };

    if (typeof showConfirm === 'function') {
        showConfirm(
            'Konfirmasi Keluar',
            'Apakah Anda yakin ingin keluar dari sistem?',
            doLogout,
            'danger'
        );
    } else if (confirm('Apakah Anda yakin ingin keluar dari sistem?')) {
        doLogout();
    }
}

function toggleSubmenu(element) {
    element.classList.toggle('expanded');
    const submenu = element.nextElementSibling;
    if (submenu && submenu.classList.contains('nav-submenu')) {
        submenu.classList.toggle('show');
    }
}

function switchPage(pageId, navElement) {
    if (!pageId) return;
    console.log('Switching to page:', pageId);
    showLoading();

    // Update URL Hash without jumping
    window.location.hash = pageId;

    // Close sidebar on mobile
    if (window.innerWidth <= 992) {
        const sidebar = document.querySelector('.sidebar');
        if (sidebar && sidebar.classList.contains('active')) {
            toggleSidebar();
        }
    }

    // Persist active page
    sessionStorage.setItem('activePage', pageId);

    setTimeout(() => {
        // Hide all sections
        const sections = document.querySelectorAll('.view-section');
        sections.forEach(el => el.style.display = 'none');

        // Show target section
        const target = document.getElementById('section-' + pageId);
        if (target) {
            target.style.display = 'block';
            console.log('Section shown:', 'section-' + pageId);
        } else {
            console.warn('Section NOT found:', 'section-' + pageId);
        }

        // Update active state in sidebar
        document.querySelectorAll('.nav-item').forEach(el => el.classList.remove('active'));
        if (navElement) {
            navElement.classList.add('active');
        } else {
            // Find by pageId if navElement not provided
            const nav = document.getElementById('nav-' + pageId);
            if (nav) {
                nav.classList.add('active');
            } else {
                const navFallback = document.querySelector(`.nav-item[onclick*="switchPage('${pageId}')"]`);
                if (navFallback) navFallback.classList.add('active');
            }
        }

        hideLoading();
    }, 400);
}

// --- 4. TAB MANAGERS ---
function switchTab(tabId, btnElement) {
    const parent = btnElement.closest('.modal-content') || btnElement.closest('.card');
    if (!parent) return;

    // Hide contents only within this parent
    parent.querySelectorAll('.tab-content').forEach(el => el.style.display = 'none');

    const target = document.getElementById('tab-' + tabId);
    if (target) target.style.display = 'block';

    // Update active button
    if (btnElement.parentElement) {
        btnElement.parentElement.querySelectorAll('.tab-btn').forEach(el => el.classList.remove('active'));
    }
    btnElement.classList.add('active');
}

// --- 5. NOTIFICATIONS & TOASTS ---
function notify(message, type = 'info', title = '') {
    const container = document.getElementById('global-toast-container');
    if (!container) return;

    const toast = document.createElement('div');
    toast.className = `toast toast-${type}`;

    const icons = {
        success: '<i class="fas fa-circle-check"></i>',
        error: '<i class="fas fa-circle-exclamation"></i>',
        info: '<i class="fas fa-circle-info"></i>',
        warning: '<i class="fas fa-triangle-exclamation"></i>'
    };

    const titleHTML = title ? `<strong style="display:block; margin-bottom: 2px;">${title}</strong>` : '';

    toast.innerHTML = `
        <div class="toast-icon" style="font-size: 1.2rem;">${icons[type] || icons.info}</div>
        <div class="toast-content" style="flex: 1;">
            ${titleHTML}
            <div class="toast-message" style="font-size: 0.75rem; opacity: 1;">${message}</div>
        </div>
    `;

    container.appendChild(toast);

    setTimeout(() => {
        toast.style.animation = 'toastFadeOut 0.5s ease-in forwards';
        setTimeout(() => toast.remove(), 500);
    }, 4500);
}

function showAlert(arg1, arg2 = 'success', arg3 = 'success') {
    if (typeof arg2 === 'string' && (arg2 === 'success' || arg2 === 'error' || arg2 === 'info' || arg2 === 'danger' || arg2 === 'warning')) {
        notify(arg1, arg2 === 'danger' ? 'error' : arg2);
    } else if (arg3) {
        notify(arg2, arg3 === 'danger' ? 'error' : arg3, arg1);
    } else {
        notify(arg1, 'success');
    }
}

function showConfirm(title, message, callback = null, type = 'info') {
    const modal = document.getElementById('confirmModal');
    if (!modal) return;

    modal.className = 'modal-overlay ' + (type === 'danger' ? 'modal-danger' : 'modal-info');
    modal.style.zIndex = '9999';
    document.getElementById('confirmTitle').innerText = title;

    const iconLarge = type === 'danger' ?
        '<i class="fas fa-circle-exclamation" style="font-size: 3rem; color: #ef5350; margin-bottom: 15px; display: block;"></i>' :
        '<i class="fas fa-circle-question" style="font-size: 3rem; color: var(--primary); margin-bottom: 15px; display: block;"></i>';
    document.getElementById('confirmMessage').innerHTML = iconLarge + message;

    const btnOk = document.getElementById('btnConfirmOk');
    const btnCancel = document.getElementById('btnConfirmCancel');

    if (callback) {
        btnOk.innerText = type === 'danger' ? 'Ya, Lanjutkan' : 'Lanjutkan';
        btnOk.style.display = 'block';
        btnCancel.innerText = 'Batal';
        btnOk.onclick = () => {
            callback();
            closeConfirm();
        };
    } else {
        btnOk.style.display = 'none';
        btnCancel.innerText = 'Tutup';
    }

    modal.style.display = 'flex';
}

function closeConfirm() {
    const modal = document.getElementById('confirmModal');
    if (modal) modal.style.display = 'none';
}

// --- 6. LOADING SCREEN ---
function showLoading() {
    const loader = document.getElementById('loading-screen');
    if (loader) {
        loader.style.display = 'flex';
        loader.style.opacity = '1';
    }
}

function hideLoading() {
    const loader = document.getElementById('loading-screen');
    if (loader) {
        loader.style.opacity = '0';
        setTimeout(() => {
            loader.style.display = 'none';
        }, 500);
    }
}

// --- 7. INITIALIZATION ---
document.addEventListener('DOMContentLoaded', () => {
    initDate();
    updateClock();
    setInterval(updateClock, 1000);

    // Auto load last active page or default to dashboard
    const activePage = sessionStorage.getItem('activePage') || window.location.hash.substring(1) || 'dashboard';
    const activeNav = document.getElementById('nav-' + activePage);

    // Switch to page (if layout sections exist)
    if (document.getElementById('section-' + activePage)) {
        switchPage(activePage, activeNav);
    } else {
        // Fallback if no matching section yet
        const firstSection = document.querySelector('.view-section');
        if (firstSection) {
            const pageId = firstSection.id.replace('section-', '');
            switchPage(pageId, document.getElementById('nav-' + pageId));
        }
    }
});

function eHTML(str) {
    if (!str) return '';
    return String(str)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
}
