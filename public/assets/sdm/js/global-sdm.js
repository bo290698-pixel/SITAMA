/**
 * Global SDM JavaScript Logic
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

// --- GLOBAL TABLE STANDARDS ---
/**
 * Helper to render a standardized table row for both Pendidikan & Jabatan
 */
function renderStandardRow(rowData) {
    const { label, subInfo, meta, attachments, actions } = rowData;

    return `
        <td style="font-weight: 700; border-bottom: 1px solid #eee; padding: 12px 10px; color: #333; vertical-align: middle;">
            ${label}
        </td>
        <td style="border-bottom: 1px solid #eee; padding: 12px 10px; vertical-align: middle;">
            <div style="font-weight: 500; color: #444;">${subInfo.title}</div>
            <div style="font-size: 0.75rem; color: #888; margin-top: 2px;">${subInfo.subtitle || ''}</div>
        </td>
        <td style="border-bottom: 1px solid #eee; padding: 12px 10px; color: #555; vertical-align: middle;">
            ${meta}
        </td>
        <td style="border-bottom: 1px solid #eee; padding: 12px 10px; vertical-align: middle;">
            <div style="display: flex; gap: 4px; justify-content: flex-start; flex-wrap: wrap;">
                ${attachments.map(att => {
        if (!att) return '';
        if (att.link) {
            return `
                            <a href="${att.link}" target="_blank" class="badge ${att.class || 'bg-blue'}" title="${att.title}" style="text-decoration:none;">
                                <i class="${att.icon}"></i> ${att.text}
                            </a>`;
        } else {
            return `
                            <span class="badge" style="background:#f5f5f5; color:#ccc; border: 1px dashed #ddd;" title="${att.text} Tidak Tersedia">
                                <i class="${att.icon}" style="opacity:0.5"></i> ${att.text}
                            </span>`;
        }
    }).join('')}
                ${attachments.length === 0 ? '<span class="badge" style="background:#eee;color:#999">Tanpa Dokumen</span>' : ''}
            </div>
        </td>
        <td style="border-bottom: 1px solid #eee; padding: 12px 10px; vertical-align: middle;">
            <div style="display: flex; gap: 5px; justify-content: flex-start;">
                ${actions.map(act => `
                    <button type="button" class="action-btn ${act.class}" onclick="${act.onclick}" title="${act.title}" style="${act.style || ''}">
                        <i class="${act.icon}"></i>
                    </button>
                `).join('')}
            </div>
        </td>
    `;
}

/**
 * Helper to render a standardized table row for Riwayat Jabatan (4 columns)
 */
function renderHistoryRow(rowData) {
    const { label, subInfo, meta, actions } = rowData;
    return `
        <td style="font-weight: 700; border-bottom: 1px solid #eee; padding: 12px 10px; color: #333; vertical-align: middle;">
            ${label}
        </td>
        <td style="border-bottom: 1px solid #eee; padding: 12px 10px; vertical-align: middle;">
            <div style="font-weight: 500; color: #444;">${subInfo.title}</div>
        </td>
        <td style="border-bottom: 1px solid #eee; padding: 12px 10px; color: #555; vertical-align: middle;">
            ${meta}
        </td>
        <td style="border-bottom: 1px solid #eee; padding: 12px 10px; vertical-align: middle;">
            <div style="display: flex; gap: 5px; justify-content: flex-start;">
                ${actions.map(act => `
                    <button type="button" class="action-btn ${act.class}" onclick="${act.onclick}" title="${act.title}" style="${act.style || ''}">
                        <i class="${act.icon}"></i>
                    </button>
                `).join('')}
            </div>
        </td>
    `;
}

/**
 * Global Helper for Standard API Calls (GET/POST)
 */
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
                    const errorMsg = data?.message || 'HTTP ' + res.status;
                    throw new Error(errorMsg);
                }
                return data;
            })
            .then(result => {
                hideLoading();
                if (result && result.success) {
                    if (successMsg) showAlert('Berhasil', successMsg, 'success');
                    if (onSuccess) onSuccess(result);
                } else {
                    showAlert('Gagal', result?.message || 'Terjadi kesalahan.', 'error');
                }
            })
            .catch(err => {
                hideLoading();
                console.error(err);
                showAlert('Error', 'Gagal menghubungi server: ' + err.message, 'error');
            });
    };

    if (confirm) {
        showConfirm(confirm.title, confirm.message, exec, confirm.type || 'primary');
    } else {
        exec();
    }
}

/**
 * Global Helper for Form Submissions
 */
function submitStandardForm(formId, endpoint, options = {}) {
    const form = document.getElementById(formId);
    if (!form) return;
    const formData = new FormData(form);

    if (options.extraData) {
        for (const [key, value] of Object.entries(options.extraData)) {
            if (Array.isArray(value)) {
                value.forEach(v => formData.append(key, v));
            } else {
                formData.set(key, value);
            }
        }
    }

    apiStandardCall(endpoint, {
        method: 'POST',
        body: formData,
        confirm: options.confirm,
        successMsg: options.successMsg,
        onSuccess: options.onSuccess
    });
}

/**
 * Standardized Refresh after SDM changes
 */
function refreshSDMDetail(targetTab = null) {
    const currentNip = document.getElementById('pegawai-nip-hidden').value;
    if (currentNip) {
        openDetailModal({ nip: currentNip }, targetTab);
    } else {
        if (targetTab) {
            sessionStorage.setItem('open-sdm-tab', targetTab);
        }
        setTimeout(() => window.location.reload(), 1000);
    }
}

/**
 * Form Change Tracking (Dirty Check)
 * Works for both Admin and User dashboards
 */
let isFormDirty = false;
let initialFormValuesSnapshot = {};

function updateMainSaveButtonState(isEditMode, btnId = 'btn-main-save') {
    const btn = document.getElementById(btnId);
    if (!btn) return;

    if (!isEditMode) {
        // Add Mode
        btn.disabled = false;
        btn.style.opacity = '1';
        btn.style.cursor = 'pointer';
    } else {
        // Edit Mode
        btn.disabled = !isFormDirty;
        btn.style.opacity = isFormDirty ? '1' : '0.5';
        btn.style.cursor = isFormDirty ? 'pointer' : 'not-allowed';
    }
}

/**
 * Initialize tracking for one or more forms
 * @param {Array} formIds - List of form IDs to track
 * @param {string} btnId - ID of the save button to toggle
 * @param {string} nipHiddenId - ID of hidden NIP field to determine edit mode
 */
function trackFormChanges(formIds = ['form-sdm-utama', 'form-sdm-akun'], btnId = 'btn-main-save', nipHiddenId = 'pegawai-nip-hidden') {
    const nipHidden = document.getElementById(nipHiddenId);
    const isEditMode = nipHidden && nipHidden.value;

    isFormDirty = false;
    initialFormValuesSnapshot = {};

    formIds.forEach(fId => {
        const form = document.getElementById(fId);
        if (!form) return;
        const inputs = form.querySelectorAll('input, select, textarea, .role-checkbox');
        inputs.forEach(input => {
            const id = input.id || input.name;
            if (!id) return;

            // Capture initial baseline
            if (input.type === 'checkbox') {
                initialFormValuesSnapshot[id] = input.checked;
            } else {
                initialFormValuesSnapshot[id] = input.value;
            }

            // Sync listeners
            input.removeEventListener('input', () => handleInputChange(formIds, btnId, nipHiddenId));
            input.removeEventListener('change', () => handleInputChange(formIds, btnId, nipHiddenId));
            input.addEventListener('input', () => handleInputChange(formIds, btnId, nipHiddenId));
            input.addEventListener('change', () => handleInputChange(formIds, btnId, nipHiddenId));
        });
    });

    updateMainSaveButtonState(isEditMode, btnId);
}

function handleInputChange(formIds, btnId, nipHiddenId) {
    const nipHidden = document.getElementById(nipHiddenId);
    const isEditMode = nipHidden && nipHidden.value;

    if (!isEditMode) {
        isFormDirty = true;
        updateMainSaveButtonState(false, btnId);
        return;
    }

    let dirtyFlag = false;
    formIds.forEach(fId => {
        const form = document.getElementById(fId);
        if (!form || dirtyFlag) return;
        const inputs = form.querySelectorAll('input, select, textarea, .role-checkbox');
        inputs.forEach(input => {
            if (dirtyFlag) return;
            const id = input.id || input.name;
            if (!id || !(id in initialFormValuesSnapshot)) return;

            const initial = initialFormValuesSnapshot[id];
            if (input.type === 'checkbox') {
                if (input.checked !== initial) dirtyFlag = true;
            } else {
                if (input.value !== initial) dirtyFlag = true;
            }
        });
    });

    isFormDirty = dirtyFlag;
    updateMainSaveButtonState(true, btnId);
}

// --- 1. CORE UTILITIES ---

/**
 * Helper to toggle modal visibility using 'active' class
 * @param {string} modalId - The ID of the modal element
 * @param {boolean} show - Whether to show or hide
 */
function toggleModal(modalId, show = true) {
    const modal = document.getElementById(modalId);
    if (!modal) return;

    if (show) {
        modal.classList.add('active');
        modal.style.display = 'flex';
    } else {
        modal.classList.remove('active');
        modal.style.display = 'none';
    }
}

/**
 * Generic Tab Switcher
 * @param {string} contentId - ID of the specific content to show
 * @param {HTMLElement} btnElement - The button element that was clicked
 * @param {string} contentClass - Class name shared by all tab content divs (to hide them)
 * @param {string} activeBtnClass - Class to add to the active button (default: 'active')
 */
function activateTab(contentId, btnElement, contentClass, activeBtnClass = 'active') {
    // 1. Hide all content with the specified class
    // We look in the whole document or closest container if possible, 
    // but for generic usage, document.querySelectorAll is safer unless we scope it.
    // To be safe and support multiple independent tab groups, we should scope to the parent container of the content if possible.
    // However, the original code mostly used document.querySelectorAll for specific classes.
    // We'll stick to document.querySelectorAll for simplicity unless scope is needed.

    // Find the container of the button to scope button states
    const btnContainer = btnElement ? btnElement.parentElement : null;

    // Hide all contents
    document.querySelectorAll('.' + contentClass).forEach(el => el.style.display = 'none');

    // Show target content
    const target = document.getElementById(contentId);
    if (target) {
        target.style.display = 'block';
    } else {
        console.warn(`Tab content not found: #${contentId}`);
    }

    // Update button states
    if (btnContainer) {
        // Remove active class from all potential tab buttons in the same container
        // We assume tab buttons are siblings or children of the container
        const siblings = btnContainer.children;
        for (let btn of siblings) {
            btn.classList.remove(activeBtnClass);
            // Remove inline styles if any were set by legacy code
            btn.style.color = '';
            btn.style.borderBottom = '';
        }

        // Activate clicked button
        if (btnElement) {
            btnElement.classList.add(activeBtnClass);
        }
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

const dateOptions = { weekday: 'long', year: 'numeric', month: 'short', day: 'numeric' };
function initDate() {
    const dateEl = document.getElementById('current-date');
    if (dateEl) {
        const now = new Date();
        const masehi = now.toLocaleDateString('id-ID', dateOptions);
        let hijri = '';
        try {
            const parts = new Intl.DateTimeFormat('id-ID-u-ca-islamic-umalqura', {
                day: 'numeric',
                month: 'long',
                year: 'numeric'
            }).formatToParts(now);
            const d = parts.find(p => p.type === 'day')?.value || '';
            const m = parts.find(p => p.type === 'month')?.value || '';
            const y = parts.find(p => p.type === 'year')?.value || '';
            if (d && m && y) hijri = `${d} ${m} ${y} H`;
        } catch (e) {
            hijri = '';
        }
        dateEl.innerText = hijri ? `${masehi}  \u00B7  ${hijri}` : masehi;
    }
}

// --- 3. LAYOUT & NAVIGATION ---
function toggleProfileMenu() {
    const notifPopup = document.getElementById('notif-popup');
    if (notifPopup) notifPopup.style.display = 'none';
    const menu = document.getElementById('profile-menu');
    if (menu) menu.classList.toggle('show');
}

function toggleNotifPopup(event, forceClose = false) {
    if (event) event.stopPropagation();
    const menu = document.getElementById('profile-menu');
    if (menu) menu.classList.remove('show');
    const popup = document.getElementById('notif-popup');
    if (!popup) return;
    if (forceClose) {
        popup.style.display = 'none';
    } else {
        const willOpen = popup.style.display !== 'block';
        popup.style.display = willOpen ? 'block' : 'none';
        if (willOpen) {
            const badge = document.getElementById('notif-badge');
            if (badge) {
                const cnt = parseInt(badge.getAttribute('data-count') || badge.innerText || '0', 10);
                sessionStorage.setItem('notifReadCount_' + (window.USER_ROLE || 'user'), String(cnt));
                badge.style.display = 'none';
            }
        }
    }
}

document.addEventListener('DOMContentLoaded', () => {
    const badge = document.getElementById('notif-badge');
    if (badge) {
        const cnt = parseInt(badge.getAttribute('data-count') || badge.innerText || '0', 10);
        const readCnt = parseInt(sessionStorage.getItem('notifReadCount_' + (window.USER_ROLE || 'user')) || '-1', 10);
        if (readCnt >= cnt) {
            badge.style.display = 'none';
        }
    }
    ['izin', 'cuti'].forEach(type => {
        const navBadge = document.getElementById('nav-badge-' + type);
        if (navBadge) {
            const cnt = parseInt(navBadge.getAttribute('data-count') || '0', 10);
            const readCnt = parseInt(sessionStorage.getItem('menuReadCount_' + type) || '-1', 10);
            if (cnt <= 0 || readCnt >= cnt) {
                navBadge.style.display = 'none';
            }
        }
    });
});

function markSidebarMenuRead(type) {
    const navBadge = document.getElementById('nav-badge-' + type);
    if (!navBadge) return;
    const cnt = parseInt(navBadge.getAttribute('data-count') || '0', 10);
    sessionStorage.setItem('menuReadCount_' + type, String(cnt));
    navBadge.style.display = 'none';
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
        const notifPopup = document.getElementById('notif-popup');
        if (notifPopup) notifPopup.style.display = 'none';
    }
}

function confirmLogout(event) {
    event.preventDefault();
    const logoutUrl = event.currentTarget.href;

    if (typeof window.sitamaConfirm === 'function') {
        window.sitamaConfirm({
            title: 'Konfirmasi Keluar',
            message: 'Apakah Anda yakin ingin keluar dari sistem?',
            confirmText: 'Ya, Lanjutkan',
            danger: true
        }).then((ok) => {
            if (ok) window.location.href = logoutUrl;
        });
        return;
    }

    showConfirm(
        'Konfirmasi Keluar',
        'Apakah Anda yakin ingin keluar dari sistem?',
        () => { window.location.href = logoutUrl; },
        'danger'
    );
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
            if (pageId === 'dashboard') refreshAdminDashboardStats();
            else if (pageId === 'izin') { markSidebarMenuRead('izin'); loadIzinList(); }
            else if (pageId === 'cuti') { markSidebarMenuRead('cuti'); loadAdminCutiList(); }
            else if (pageId === 'user-izin') loadUserIzinList();
            else if (pageId === 'user-cuti') loadUserCutiList();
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

// --- 4. TAB MANAGERS (Using Generic Helper) ---

function switchPenilaianTab(tabId, btnElement) {
    activateTab('penilaian-' + tabId, btnElement, 'penilaian-tab-content');
}

function switchTab(tabId, btnElement) {
    // This one is tricky because it relies on finding the parent modal/card
    // The original logic scoped to the closest parent.
    // We should keep that behavior.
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

    // Logic: Hide main save button for sub-data tabs (Family, Edu, Job)
    const mainSaveBtn = document.getElementById('btn-main-save');
    if (mainSaveBtn && (parent.parentElement && parent.parentElement.id === 'sdmDetailModal')) {
        if (['data-keluarga', 'data-pendidikan', 'data-jabatan'].includes(tabId)) {
            mainSaveBtn.style.display = 'none';
        } else {
            mainSaveBtn.style.display = 'inline-block';
        }
    }

    // Re-check dirty state for the new tab
    const nipHidden = document.getElementById('pegawai-nip-hidden');
    const isEditMode = nipHidden && nipHidden.value;
    updateMainSaveButtonState(isEditMode);
}

function switchEvalModalTab(tabId, btnElement) {
    // This previously used specific ID targeting within a modal
    // And set inline styles. Now we use .active class from CSS.
    // Scoping to modal is safer
    const modal = btnElement ? btnElement.closest('.modal-content') : document.getElementById('evaluationDetailModal');
    if (!modal) return;

    modal.querySelectorAll('.eval-modal-tab-content').forEach(el => el.style.display = 'none');

    // Note: The original ID was #eval-tab-{id} inside the modal
    const target = modal.querySelector('#eval-tab-' + tabId);
    if (target) target.style.display = 'block';

    // Update buttons
    if (btnElement && btnElement.parentElement) {
        btnElement.parentElement.querySelectorAll('.tab-item').forEach(el => {
            el.classList.remove('active');
            el.style.color = ''; // clear legacy inline styles
            el.style.borderBottom = '';
        });
        btnElement.classList.add('active');
    }
}

function switchKamusTab(tabId, btnElement) {
    const parentContainer = btnElement.closest('.card');
    if (!parentContainer) return;

    // Persist active kamus tab
    sessionStorage.setItem('activeKamusTab', tabId);

    parentContainer.querySelectorAll('.kamus-tab-content').forEach(el => el.style.display = 'none');

    const target = document.getElementById(tabId);
    if (target) target.style.display = 'block';

    btnElement.parentElement.querySelectorAll('.tab-btn').forEach(el => el.classList.remove('active'));
    btnElement.classList.add('active');
}


// --- 5. MODAL FUNCTIONS (Refactored) ---

function openEvaluationDetailModal(sessionName) {
    const title = document.getElementById('detail-session-name');
    if (title) title.innerText = sessionName;

    toggleModal('evaluationDetailModal', true);

    // Reset to first tab
    const modal = document.getElementById('evaluationDetailModal');
    const firstTab = modal.querySelector('.tab-item');
    if (firstTab) switchEvalModalTab('unit-akses', firstTab);
}

function closeEvaluationDetailModal() { toggleModal('evaluationDetailModal', false); }

function openSessionFormModal(sessionName = "") {
    const modal = document.getElementById('sessionFormModal');
    const title = document.getElementById('sessionModalTitle');
    if (modal) {
        if (sessionName) {
            title.innerHTML = '<i class="fas fa-edit"></i> Edit Sesi Penilaian';
        } else {
            title.innerHTML = '<i class="fas fa-calendar-plus"></i> Buka Sesi Penilaian Baru';
        }
        toggleModal('sessionFormModal', true);
    }
}

function closeSessionFormModal() { toggleModal('sessionFormModal', false); }

function toggleAllUnits(masterCheckbox) {
    const checkboxes = document.querySelectorAll('.unit-checkbox');
    checkboxes.forEach(cb => {
        cb.checked = masterCheckbox.checked;
    });
}

// --- Data SDM Modals ---
function getBaseUrl() {
    if (window.BASE_URL) return window.BASE_URL;
    let path = window.location.pathname;
    if (path.includes('.php')) {
        path = path.substring(0, path.lastIndexOf('/') + 1);
    } else if (!path.endsWith('/')) {
        path += '/';
    }
    return window.location.origin + path;
}

function openDetailModal(data = null, targetTab = null) {
    const modal = document.getElementById('sdmDetailModal');
    const title = document.getElementById('modalDetailTitle');
    const emailField = document.getElementById('pegawai-email-inst');
    const nipHidden = document.getElementById('pegawai-nip-hidden');
    const nipDisplay = document.getElementById('pegawai-nip');
    const namaField = document.getElementById('pegawai-nama');
    const genderField = document.getElementById('pegawai-gender');
    const statusField = document.getElementById('pegawai-status-kepegawaian');
    const kategoriField = document.getElementById('pegawai-kategori');
    const jamKerjaField = document.getElementById('pegawai-jam-kerja');
    const btnSubmit = document.getElementById('btn-main-save');

    const tabKeluarga = document.getElementById('btn-tab-keluarga');
    const tabPendidikan = document.getElementById('btn-tab-pendidikan');
    const tabJabatan = document.getElementById('btn-tab-jabatan');

    // Reset Forms & UI
    if (document.getElementById('form-sdm-akun')) document.getElementById('form-sdm-akun').reset();
    if (typeof validatePassword === 'function') validatePassword('');

    const passStar = document.getElementById('pass-req-star');
    const passInput = document.getElementById('acc-password');

    if (data && data.nip) {
        // Mode Edit: Ambil data riil dari backend
        if (tabKeluarga) tabKeluarga.style.display = 'inline-block';
        if (tabPendidikan) tabPendidikan.style.display = 'inline-block';
        if (tabJabatan) tabJabatan.style.display = 'inline-block';

        if (title) title.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Memuat Data...';

        fetch(getBaseUrl() + 'index.php?url=dashboard/get_pegawai/' + data.nip)
            .then(res => {
                if (!res.ok) throw new Error('Network response was not ok');
                return res.json();
            })
            .then(p => {
                if (title) title.innerHTML = '<i class="fas fa-user-edit"></i> Edit Profil: ' + p.nama_lengkap;
                if (nipHidden) nipHidden.value = p.nip;
                if (document.getElementById('pegawai-id-hidden')) document.getElementById('pegawai-id-hidden').value = p.id_pegawai;
                if (nipDisplay) { nipDisplay.value = p.nip; nipDisplay.readOnly = false; }
                if (namaField) namaField.value = p.nama_lengkap;

                // Identitas Utama
                if (document.getElementById('pegawai-nik')) document.getElementById('pegawai-nik').value = p.nik || '';
                if (document.getElementById('pegawai-gelar-depan')) document.getElementById('pegawai-gelar-depan').value = p.gelar_depan || '';
                if (document.getElementById('pegawai-gelar-belakang')) document.getElementById('pegawai-gelar-belakang').value = p.gelar_belakang || '';

                if (document.getElementById('pegawai-tempat-lahir')) document.getElementById('pegawai-tempat-lahir').value = p.tempat_lahir || '';
                if (document.getElementById('pegawai-tgl-lahir')) document.getElementById('pegawai-tgl-lahir').value = p.tgl_lahir || '';
                if (genderField) genderField.value = p.gender;
                if (statusField) statusField.value = p.status_pegawai;
                if (kategoriField) kategoriField.value = p.kategori_pegawai || 'Tendik';
                if (jamKerjaField) jamKerjaField.value = p.id_jam_kerja || '';

                // Data Sosial
                if (document.getElementById('pegawai-status-nikah')) document.getElementById('pegawai-status-nikah').value = p.status_nikah || 'Belum Kawin';
                if (document.getElementById('pegawai-gol-darah')) document.getElementById('pegawai-gol-darah').value = p.gol_darah || '-';

                if (emailField) emailField.value = p.email_institusi;
                if (document.getElementById('pegawai-wa')) document.getElementById('pegawai-wa').value = p.wa || '';
                if (document.getElementById('pegawai-link-ktp')) document.getElementById('pegawai-link-ktp').value = p.link_ktp || '';

                // Alamat
                if (document.getElementById('pegawai-alamat-ktp')) document.getElementById('pegawai-alamat-ktp').value = p.alamat_ktp || '';
                if (document.getElementById('pegawai-alamat-domisili')) document.getElementById('pegawai-alamat-domisili').value = p.alamat_domisili || '';

                // Keuangan
                if (document.getElementById('pegawai-npwp')) document.getElementById('pegawai-npwp').value = p.npwp || '';
                if (document.getElementById('pegawai-bank')) document.getElementById('pegawai-bank').value = p.bank_name || 'BSI';
                if (document.getElementById('pegawai-rekening')) document.getElementById('pegawai-rekening').value = p.no_rekening || '';
                if (document.getElementById('pegawai-bpjs-tk')) document.getElementById('pegawai-bpjs-tk').value = p.bpjs_tk || '';
                if (document.getElementById('pegawai-bpjs-kes')) document.getElementById('pegawai-bpjs-kes').value = p.bpjs_kes || '';

                if (btnSubmit) btnSubmit.innerHTML = 'Simpan Perubahan';

                // Populate Hidden IDs for Sub-Forms
                document.getElementById('edu-pegawai-id').value = p.id_pegawai;
                document.getElementById('job-pegawai-id').value = p.id_pegawai;
                document.getElementById('acc-id-pegawai').value = p.id_pegawai;
                if (document.getElementById('acc-pin-fingerspot')) document.getElementById('acc-pin-fingerspot').value = p.pin_fingerspot || '';

                // Populate Account Fields & Local Role
                document.getElementById('acc-status').value = p.is_active;
                document.getElementById('acc-email').value = p.email_institusi;
                const currentRole = p.role || 'user';
                if (document.getElementById('acc-role')) document.getElementById('acc-role').value = currentRole;
                document.querySelectorAll('#module-akses-box input[name="akses[sdm][]"]').forEach(cb => {
                    cb.checked = (cb.value === currentRole);
                });

                // Photo Handling
                const previewFoto = document.getElementById('preview-foto');
                const defaultIcon = document.getElementById('default-foto-icon');
                if (p.foto_profil) {
                    previewFoto.src = getPublicAssetUrl(p.foto_profil);
                    previewFoto.style.display = 'block';
                    if (defaultIcon) defaultIcon.style.display = 'none';
                } else {
                    previewFoto.src = '';
                    previewFoto.style.display = 'none';
                    if (defaultIcon) defaultIcon.style.display = 'block';
                }

                // Reset Roles (Old SSO check, removed)

                // Reset account sub-tabs to default (Informasi Akun)
                const firstSubTab = document.querySelector('.tabs-nav-internal .tab-item');
                if (firstSubTab) switchAccountSubTab('acc-sub-info', firstSubTab);

                // Populate Tables
                populateEduTable(p.pendidikan);
                populateJobTable(p.riwayat_jabatan);
                if (typeof populateFamilyTable === 'function') populateFamilyTable(p.keluarga || []);

                // Edit mode: required fields off
                if (passInput) passInput.required = false;
                if (passStar) passStar.style.display = 'none';
                if (nipDisplay) nipDisplay.required = false;
                if (namaField) namaField.required = false;
                var accEmail = document.getElementById('acc-email');
                if (accEmail) accEmail.required = false;
                // Hide asterisks
                ['nip-req-star', 'nama-req-star', 'email-req-star'].forEach(function (id) {
                    var el = document.getElementById(id); if (el) el.style.display = 'none';
                });
            });
    } else {
        // Mode Tambah
        if (tabKeluarga) tabKeluarga.style.display = 'none';
        if (tabPendidikan) tabPendidikan.style.display = 'none';
        if (tabJabatan) tabJabatan.style.display = 'none';

        if (title) title.innerHTML = '<i class="fas fa-user-plus"></i> Tambah Pegawai Baru';
        const mainForm = document.getElementById('form-sdm-utama');
        if (mainForm) mainForm.reset();
        if (nipHidden) nipHidden.value = '';
        if (nipDisplay) nipDisplay.readOnly = false;
        if (btnSubmit) btnSubmit.innerHTML = 'Daftarkan Pegawai';

        // Clear sub-tables
        document.getElementById('list-pegawai-pendidikan').innerHTML = '<tr><td colspan="5" class="text-center">Silakan simpan data utama terlebih dahulu.</td></tr>';
        document.getElementById('list-jabatan-aktif').innerHTML = '<tr><td colspan="5" class="text-center">Silakan simpan data utama terlebih dahulu.</td></tr>';
        if (document.getElementById('list-jabatan-riwayat')) {
            document.getElementById('list-jabatan-riwayat').innerHTML = '<tr><td colspan="4" class="text-center">Silakan simpan data utama terlebih dahulu.</td></tr>';
        }
        document.getElementById('list-pegawai-keluarga').innerHTML = '<tr><td colspan="5" class="text-center">Silakan simpan data utama terlebih dahulu.</td></tr>';

        // Reset Roles
        document.querySelectorAll('.role-checkbox').forEach(cb => cb.checked = false);
        const roleSdmUser = document.getElementById('role-sdm-user');
        if (roleSdmUser) roleSdmUser.checked = true; // Default
        const previewFoto = document.getElementById('preview-foto');
        const defaultIcon = document.getElementById('default-foto-icon');
        const uploadFoto = document.getElementById('upload-foto');
        if (previewFoto) { previewFoto.src = ''; previewFoto.style.display = 'none'; }
        if (defaultIcon) { defaultIcon.style.display = 'block'; }
        if (uploadFoto) { uploadFoto.value = ''; }
        if (jamKerjaField) jamKerjaField.value = '';

        // Add mode: NIP, Nama, Email, Password required
        if (nipDisplay) nipDisplay.required = true;
        if (namaField) namaField.required = true;
        var accEmail = document.getElementById('acc-email');
        if (accEmail) accEmail.required = true;
        if (passInput) passInput.required = true;
        if (passStar) passStar.style.display = 'inline';
        // Show asterisks
        ['nip-req-star', 'nama-req-star', 'email-req-star'].forEach(function (id) {
            var el = document.getElementById(id); if (el) el.style.display = 'inline';
        });
    }

    // Initialize Change Tracking
    setTimeout(trackFormChanges, 100);

    toggleModal('sdmDetailModal', true);

    // Switch to target tab or first tab
    if (modal) {
        if (targetTab) {
            const targetBtn = modal.querySelector(`.tab-btn[onclick*="${targetTab}"]`);
            if (targetBtn) switchTab(targetTab, targetBtn);
        } else {
            const activeTab = modal.querySelector('.tab-btn.active');
            if (!activeTab) {
                const firstTabBtn = modal.querySelector('.tab-btn');
                if (firstTabBtn) switchTab('data-profil', firstTabBtn);
            }
        }
    }
}

function populateEduTable(list) {
    const tbody = document.getElementById('list-pegawai-pendidikan');
    if (!tbody) return;
    tbody.innerHTML = '';
    if (!list || list.length === 0) {
        tbody.innerHTML = '<tr><td colspan="5" class="text-center">Belum ada riwayat pendidikan.</td></tr>';
        return;
    }
    list.forEach(edu => {
        const tr = document.createElement('tr');
        tr.innerHTML = renderStandardRow({
            label: edu.jenjang,
            subInfo: {
                title: edu.institusi,
                subtitle: edu.jurusan
            },
            meta: edu.tahun_lulus,
            attachments: [
                { link: edu.file_ijazah, text: 'Ijazah', icon: 'fas fa-file-pdf', title: 'Buka Ijazah', class: 'bg-blue' }
            ],
            actions: [
                { class: 'btn-edit', onclick: `openEduActionModal('edit', ${JSON.stringify(edu).replace(/"/g, '&quot;')})`, icon: 'fas fa-edit', title: 'Edit' },
                { class: 'btn-delete', onclick: `confirmDeleteEdu(${edu.id_pendidikan})`, icon: 'fas fa-trash', title: 'Hapus' }
            ]
        });
        tbody.appendChild(tr);
    });
}

function populateJobTable(list) {
    const tbodyAktif = document.getElementById('list-jabatan-aktif');
    const tbodyRiwayat = document.getElementById('list-jabatan-riwayat');
    if (!tbodyAktif || !tbodyRiwayat) return;

    tbodyAktif.innerHTML = '';
    tbodyRiwayat.innerHTML = '';

    const listAktif = list ? list.filter(j => j.status_aktif == 1) : [];
    const listRiwayat = list ? list.filter(j => j.status_aktif == 0) : [];

    // 1. Render JABATAN AKTIF
    if (listAktif.length === 0) {
        tbodyAktif.innerHTML = '<tr><td colspan="5" class="text-center">Belum ada jabatan aktif.</td></tr>';
    } else {
        listAktif.forEach(job => {
            const tr = document.createElement('tr');
            tr.innerHTML = renderStandardRow({
                label: `${job.nama_jabatan} ${job.is_utama == 1 ? '<span class="badge" style="background:var(--primary-light); color:var(--primary-dark); font-size:0.55rem">Utama</span>' : ''}`,
                subInfo: { title: job.nama_unit },
                meta: job.tgl_mulai,
                attachments: [
                    { link: job.link_sk, text: 'SK', icon: 'fas fa-file-contract', title: 'Buka SK', class: 'bg-blue' },
                    { link: job.link_jobdesk, text: 'JD', icon: 'fas fa-briefcase', title: 'Buka Jobdesk', class: 'bg-green' }
                ],
                actions: [
                    { class: 'btn-edit', onclick: `openJobActionModal('edit', ${JSON.stringify(job).replace(/"/g, '&quot;')})`, icon: 'fas fa-edit', title: 'Edit' },
                    { class: 'btn-delete', onclick: `confirmDeleteJob(${job.id_riwayat})`, icon: 'fas fa-trash', title: 'Hapus' },
                    { class: 'btn-delete', onclick: `openJobActionModal('stop', ${JSON.stringify(job).replace(/"/g, '&quot;')})`, icon: 'fas fa-power-off', title: 'Non-aktifkan', style: 'background: #5c6bc0;' }
                ]
            });
            tbodyAktif.appendChild(tr);
        });
    }

    // 2. Render RIWAYAT JABATAN (Inactive)
    if (listRiwayat.length === 0) {
        tbodyRiwayat.innerHTML = '<tr><td colspan="4" class="text-center">Belum ada riwayat jabatan sebelumnya.</td></tr>';
    } else {
        listRiwayat.forEach(job => {
            const tr = document.createElement('tr');
            const viewData = {
                unit: job.nama_unit,
                job: job.nama_jabatan,
                tgl_mulai: job.tgl_mulai,
                tgl_selesai: job.tgl_selesai,
                alasan_berhenti: job.alasan_berhenti,
                link_sk: job.link_sk,
                link_jobdesk: job.link_jobdesk
            };
            tr.innerHTML = renderHistoryRow({
                label: job.nama_jabatan,
                subInfo: { title: job.nama_unit },
                meta: `${job.tgl_mulai} s/d ${job.tgl_selesai || '-'}`,
                actions: [
                    { class: '', onclick: `openJobViewModal(${JSON.stringify(viewData).replace(/"/g, '&quot;')})`, icon: 'fas fa-eye', title: 'Lihat Detail', style: 'background:#f0f0f0; color:#555;' },
                    { class: 'btn-delete', onclick: `confirmDeleteJob(${job.id_riwayat})`, icon: 'fas fa-trash', title: 'Hapus' }
                ]
            });
            tbodyRiwayat.appendChild(tr);
        });
    }
}

function savePegawaiChanges() {
    const nipField = document.getElementById('pegawai-nip');
    const namaField = document.getElementById('pegawai-nama');
    const emailField = document.getElementById('acc-email');
    const passField = document.getElementById('acc-password');
    const nipHidden = document.getElementById('pegawai-nip-hidden');
    const isAddMode = !nipHidden || !nipHidden.value;

    // 1. Validasi Dasar
    if (isAddMode) {
        if (!nipField || !nipField.value.trim()) {
            showAlert('Gagal', 'NIP wajib diisi untuk pegawai baru!', 'error');
            nipField && nipField.focus(); return;
        }
        if (!namaField || !namaField.value.trim()) {
            showAlert('Gagal', 'Nama Lengkap wajib diisi untuk pegawai baru!', 'error');
            namaField && namaField.focus(); return;
        }
        if (!emailField || !emailField.value.trim()) {
            showAlert('Gagal', 'Email Institusi wajib diisi! Silakan isi di tab Manajemen Akun.', 'error');
            const akunTabBtn = document.querySelector('.tab-btn[onclick*="data-akun"]');
            if (akunTabBtn) switchTab('data-akun', akunTabBtn);
            setTimeout(() => emailField && emailField.focus(), 300); return;
        }
        if (!passField || !passField.value) {
            showAlert('Gagal', 'Password wajib diisi untuk pegawai baru! Silakan isi di tab Manajemen Akun.', 'error');
            const akunTabBtn = document.querySelector('.tab-btn[onclick*="data-akun"]');
            if (akunTabBtn) switchTab('data-akun', akunTabBtn);
            setTimeout(() => passField && passField.focus(), 300); return;
        }
    }

    const pinField = document.getElementById('acc-pin-fingerspot');
    if (!pinField || !pinField.value.trim()) {
        showAlert('Gagal', 'PIN Fingerspot wajib diisi! Silakan isi di tab Manajemen Akun.', 'error');
        const akunTabBtn = document.querySelector('.tab-btn[onclick*="data-akun"]');
        if (akunTabBtn) switchTab('data-akun', akunTabBtn);
        setTimeout(() => pinField && pinField.focus(), 300); return;
    }

    // 2. Koleksi Data Terpadu (Data Akun & Roles)
    const extra = {};
    if (emailField) extra.email_institusi = emailField.value;
    if (passField && passField.value) extra.new_password = passField.value;

    const fotoInput = document.getElementById('upload-foto');
    if (fotoInput && fotoInput.files && fotoInput.files[0]) {
        extra.foto_profil = fotoInput.files[0];
    }

    // Collect Local Role & PIN Fingerspot from form-sdm-akun
    const roleField = document.getElementById('acc-role');
    const checkedRoles = Array.from(document.querySelectorAll('#module-akses-box input[name="akses[sdm][]"]:checked')).map(cb => cb.value);
    if (checkedRoles.length > 0) {
        const primaryRole = checkedRoles.includes('admin') ? 'admin' : (checkedRoles.includes('viewer') ? 'viewer' : 'user');
        extra.role = primaryRole;
        if (roleField) roleField.value = primaryRole;
    } else if (roleField) {
        extra.role = roleField.value;
    }

    if (pinField) extra.pin_fingerspot = pinField.value;

    // 3. Eksekusi Simpan
    submitStandardForm('form-sdm-utama', 'dashboard/save_pegawai', {
        extraData: extra,
        confirm: {
            title: isAddMode ? 'Tambah Pegawai' : 'Simpan Perubahan',
            message: isAddMode ? 'Daftarkan pegawai baru ini ke sistem?' : 'Simpan seluruh perubahan profil dan hak akses pegawai ini?'
        },
        successMsg: isAddMode ? 'Pegawai baru berhasil didaftarkan.' : 'Data pegawai dan hak akses berhasil diperbarui.',
        onSuccess: (res) => {
            // Selalu reload website setelah simpan (baik tambah maupun edit)
            // agar seluruh data dashboard & tabel utama ter-update sempurna.
            setTimeout(() => window.location.reload(), 800);
        }
    });
}

function saveAccountChanges() {
    var isAddMode = !document.getElementById('pegawai-nip-hidden').value;
    var emailField = document.getElementById('acc-email');
    var passField = document.getElementById('acc-password');

    if (isAddMode) {
        if (!emailField || !emailField.value.trim()) {
            showAlert('Gagal', 'Email Institusi wajib diisi untuk pengguna baru!', 'error');
            emailField && emailField.focus();
            return;
        }
        if (!passField || !passField.value) {
            showAlert('Gagal', 'Password wajib diisi untuk pengguna baru!', 'error');
            passField && passField.focus();
            return;
        }
    }

    submitStandardForm('form-sdm-akun', 'dashboard/save_pegawai_account', {
        confirm: { title: 'Update Akun', message: 'Simpan pengaturan akun pegawai ini?' },
        successMsg: 'Pengaturan akun telah diperbarui.',
        onSuccess: () => {
            if (isAddMode) {
                setTimeout(() => window.location.reload(), 1000);
            } else {
                const nip = document.getElementById('pegawai-nip-hidden') ? document.getElementById('pegawai-nip-hidden').value : null;
                if (nip) {
                    openDetailModal({ nip: nip }, 'data-akun');
                    isFormDirty = false;
                    updateMainSaveButtonState(true);
                }
            }
        }
    });
}

function confirmDeletePegawai(nip, nama) {
    const modal = document.getElementById('deletePegawaiChoiceModal');
    if (!modal) return;

    document.getElementById('deleteChoiceMessage').innerHTML = `Bagaimana Anda ingin menghapus data <strong>${nama}</strong> (NIP: ${nip})?`;

    const btnSoft = document.getElementById('btnSoftDelete');
    const btnHard = document.getElementById('btnHardDelete');

    btnSoft.onclick = () => {
        closeDeleteChoice();
        apiStandardCall('dashboard/archive_pegawai/' + nip, {
            method: 'POST',
            successMsg: 'Data profil berhasil dihapus (riwayat tetap tersimpan).',
            onSuccess: () => setTimeout(() => window.location.reload(), 1000)
        });
    };

    btnHard.onclick = () => {
        closeDeleteChoice();
        apiStandardCall('dashboard/delete_pegawai/' + nip, {
            method: 'POST',
            confirm: {
                title: 'Konfirmasi Hapus Permanen',
                message: `PERINGATAN: Anda akan menghapus data <strong>${nama}</strong> beserta SELURUH riwayat absensinya secara permanen. Tindakan ini tidak dapat dibatalkan. Lanjutkan?`,
                type: 'danger'
            },
            successMsg: 'Seluruh data pegawai berhasil dihapus permanen.',
            onSuccess: () => setTimeout(() => window.location.reload(), 1000)
        });
    };

    modal.style.display = 'flex';
}

function closeDeleteChoice() {
    const modal = document.getElementById('deletePegawaiChoiceModal');
    if (modal) modal.style.display = 'none';
}

function checkUniqueness(type, value) {
    if (!value || value.trim() === '') return;

    // Skip check if it's the current NIP/Email (for Edit Mode)
    const hiddenNip = document.getElementById('pegawai-nip-hidden') ? document.getElementById('pegawai-nip-hidden').value : '';
    const isEdit = hiddenNip !== '';

    const params = new URLSearchParams();
    params.append('type', type);
    params.append('value', value);
    if (isEdit) params.append('exclude_nip', hiddenNip);

    fetch(getBaseUrl() + 'index.php?url=dashboard/check_uniqueness&' + params.toString())
        .then(res => res.json())
        .then(res => {
            if (!res.success) {
                showAlert('Peringatan Duplikasi', res.message, 'warning');

                let fieldId = '';
                if (type === 'nip') fieldId = 'pegawai-nip';
                else if (type === 'email') fieldId = 'acc-email';
                else if (type === 'pin_fingerspot') fieldId = 'acc-pin-fingerspot';

                const field = document.getElementById(fieldId);
                if (field) {
                    field.style.borderColor = '#ef4444';
                    field.style.backgroundColor = '#fef2f2';
                }
            } else {
                let fieldId = '';
                if (type === 'nip') fieldId = 'pegawai-nip';
                else if (type === 'email') fieldId = 'acc-email';
                else if (type === 'pin_fingerspot') fieldId = 'acc-pin-fingerspot';

                const field = document.getElementById(fieldId);
                if (field) {
                    field.style.borderColor = '#cbd5e1';
                    field.style.backgroundColor = '';
                }
            }
        })
        .catch(err => console.error('Error checking uniqueness:', err));
}

function closeDetailModal() { toggleModal('sdmDetailModal', false); }

function togglePasswordVisibility() {
    const passField = document.getElementById('acc-password');
    const icon = document.getElementById('togglePasswordIcon');
    if (passField && icon) {
        const isPass = passField.type === 'password';
        passField.type = isPass ? 'text' : 'password';
        icon.classList.replace(isPass ? 'fa-eye' : 'fa-eye-slash', isPass ? 'fa-eye-slash' : 'fa-eye');
    }
}

function toggleUserPasswordVisibility() {
    const passField = document.getElementById('user-acc-password');
    const icon = document.getElementById('toggleUserPasswordIcon');
    if (passField && icon) {
        const isPass = passField.type === 'password';
        passField.type = isPass ? 'text' : 'password';
        icon.classList.replace(isPass ? 'fa-eye' : 'fa-eye-slash', isPass ? 'fa-eye-slash' : 'fa-eye');
    }
}

/**
 * Validates password strength and updates UI feedback
 * @param {string} pass - The password to validate
 * @param {string} msgBoxId - ID of the container for rules (optional, default: 'password-validation-msg')
 * @param {string} ruleIdPrefix - Prefix for rule element IDs (optional, default: 'rule-')
 */
function validatePassword(pass, msgBoxId = 'password-validation-msg', ruleIdPrefix = 'rule-') {
    const msgBox = document.getElementById(msgBoxId);
    if (!pass) {
        if (msgBox) msgBox.querySelectorAll('div').forEach(el => el.style.color = '#888');
        return;
    }
    const rules = {
        length: pass.length >= 8,
        upper: /[A-Z]/.test(pass) && /[a-z]/.test(pass),
        number: /[0-9]/.test(pass),
        symbol: /[^A-Za-z0-9]/.test(pass)
    };
    Object.keys(rules).forEach(rule => {
        const el = document.getElementById(ruleIdPrefix + rule);
        if (el) {
            const icon = el.querySelector('i');
            const ok = rules[rule];
            el.style.color = ok ? '#14544f' : '#e57373';
            if (icon) icon.className = ok ? 'fas fa-circle-check' : 'fas fa-circle-xmark';
        }
    });
    return Object.values(rules).every(r => r === true);
}

/**
 * Unified Save for User (Employee) Self-Profile
 * Hit endpoint dashboard/save_pegawai but tailored for user context
 */
function saveUserProfileChanges() {
    const formUtama = document.getElementById('form-user-profil-utama');
    const formAkun = document.getElementById('form-user-akun');
    const passField = document.getElementById('user-acc-password');
    const nipHidden = document.getElementById('pegawai-nip-hidden');

    if (!nipHidden || !nipHidden.value) {
        showAlert('Error', 'Sesi tidak valid. Silakan login kembali.', 'error');
        return;
    }

    const extra = {
        nip: nipHidden.value,
        nip_hidden: nipHidden.value
    };

    if (passField && passField.value) {
        if (!validatePassword(passField.value, 'user-password-validation-msg', 'user-rule-')) {
            showAlert('Peringatan', 'Password Anda belum memenuhi standar keamanan.', 'warning');
            passField.focus();
            return;
        }
        extra.new_password = passField.value;
    }

    // Koleksi data dari form-user-akun (jika ada field lain)
    if (formAkun) {
        const formDataAkun = new FormData(formAkun);
        formDataAkun.forEach((val, key) => {
            if (key !== 'new_password') extra[key] = val;
        });
    }

    submitStandardForm('form-user-profil-utama', 'dashboard/save_pegawai', {
        extraData: extra,
        confirm: {
            title: 'Simpan Profil',
            message: 'Simpan seluruh perubahan pada profil saya? Perubahan password akan langsung disinkronkan ke SSO.'
        },
        successMsg: 'Profil Anda berhasil diperbarui.',
        onSuccess: () => {
            setTimeout(() => window.location.reload(), 1000);
        }
    });
}

function openJobViewModal(data) {
    const mapping = {
        'view-job-unit': data.unit,
        'view-job-name': data.job,
        'view-job-start': data.tgl_mulai,
        'view-job-end': data.tgl_selesai || '-',
        'view-job-reason': data.alasan_berhenti || '-',
        'view-job-sk': data.nomor_sk || '-',
        'view-job-link': data.link_sk || ''
    };
    Object.keys(mapping).forEach(id => {
        const el = document.getElementById(id);
        if (el) el.value = mapping[id];
    });
    toggleModal('jobViewModal', true);
}

function closeJobViewModal() { toggleModal('jobViewModal', false); }

function openJobActionModal(type, jobData = null) {
    const modal = document.getElementById('jobActionModal');
    const title = document.getElementById('jobActionTitle');
    const header = document.getElementById('jobActionHeader');
    const btnSave = document.getElementById('btnSaveJobAction');
    const fieldsAdd = document.getElementById('fields-tambah-jabatan');
    const fieldsStop = document.getElementById('fields-berhenti-jabatan');
    const actionType = document.getElementById('job-action-type');

    // Reset Form
    const jobPegawaiId = document.getElementById('job-pegawai-id') ? document.getElementById('job-pegawai-id').value : '';
    document.getElementById('form-job-action').reset();
    if (document.getElementById('job-pegawai-id')) document.getElementById('job-pegawai-id').value = jobPegawaiId;
    document.getElementById('job-id').value = '';

    // Default Header Style
    header.style.background = '';
    header.style.color = '';

    if (type === 'add') {
        title.innerHTML = '<i class="fas fa-plus-circle"></i> Tambah Jabatan Baru';
        btnSave.innerHTML = 'Simpan Jabatan';
        btnSave.className = 'btn-save';
        fieldsAdd.style.display = 'block';
        fieldsStop.style.display = 'none';
        actionType.value = 'add';

        document.getElementById('job-link-sk').value = '';
        document.getElementById('job-link-jobdesk').value = '';

    } else if (type === 'edit') {
        title.innerHTML = '<i class="fas fa-edit"></i> Edit Data Jabatan';
        btnSave.innerHTML = 'Simpan Perubahan';
        btnSave.className = 'btn-save';
        fieldsAdd.style.display = 'block';
        fieldsStop.style.display = 'none';
        actionType.value = 'edit';

        if (jobData) {
            document.getElementById('job-id').value = jobData.id_riwayat;
            document.getElementById('job-id-jabatan').value = jobData.id_jabatan;
            document.getElementById('job-id-unit').value = jobData.id_unit;
            document.getElementById('job-is-utama').value = jobData.is_utama;
            document.getElementById('job-start-date').value = jobData.tgl_mulai;
            document.getElementById('job-link-sk').value = jobData.link_sk || '';
            document.getElementById('job-link-jobdesk').value = jobData.link_jobdesk || '';
        }

    } else if (type === 'stop') {
        title.innerHTML = '<i class="fas fa-power-off"></i> Berhentikan Jabatan';
        header.style.background = '#ffebee';
        header.style.color = '#c62828';
        btnSave.innerHTML = 'Konfirmasi Berhenti';
        btnSave.className = 'btn-save'; // Bisa di styling merah via CSS jika perlu
        btnSave.style.backgroundColor = '#d32f2f';
        fieldsAdd.style.display = 'none';
        fieldsStop.style.display = 'block';
        actionType.value = 'stop';

        if (jobData) {
            document.getElementById('job-id').value = jobData.id_riwayat;
            document.getElementById('stop-job-name').innerText = jobData.nama_jabatan + ' - ' + jobData.nama_unit;

            // Populate hidden fields so UPDATE query doesn't fail due to missing data
            document.getElementById('job-id-jabatan').value = jobData.id_jabatan;
            document.getElementById('job-id-unit').value = jobData.id_unit;
            document.getElementById('job-is-utama').value = jobData.is_utama;
            document.getElementById('job-start-date').value = jobData.tgl_mulai;
            document.getElementById('job-link-sk').value = jobData.link_sk || '';
            document.getElementById('job-link-jobdesk').value = jobData.link_jobdesk || '';
        }
    }

    toggleModal('jobActionModal', true);
}

function saveJobChanges() {
    const type = document.getElementById('job-action-type').value;
    const form = document.getElementById('form-job-action');

    // Kolom yang wajib diisi berdasarkan tipe aksi
    let requiredFields = [];
    if (type === 'add' || type === 'edit') {
        requiredFields = ['job-id-jabatan', 'job-id-unit', 'job-start-date'];
    } else if (type === 'stop') {
        requiredFields = ['job-end-date', 'job-reason'];
    }

    // Validasi Sederhana
    let isMissing = false;
    requiredFields.forEach(id => {
        const el = document.getElementById(id);
        if (el && !el.value) isMissing = true;
    });

    if (isMissing) {
        showAlert('Peringatan', 'Mohon lengkapi semua baris yang wajib diisi!', 'warning');
        return;
    }

    const extra = (type === 'stop') ? { status_aktif: '0' } : {};

    let confirmTitle = 'Simpan Jabatan';
    let confirmMsg = 'Simpan perubahan data jabatan ini?';
    if (type === 'stop') {
        confirmTitle = 'Berhentikan Jabatan';
        confirmMsg = 'Apakah Anda yakin ingin menonaktifkan jabatan ini?';
    }

    submitStandardForm('form-job-action', 'dashboard/save_pegawai_job', {
        extraData: extra,
        confirm: { title: confirmTitle, message: confirmMsg, type: type === 'stop' ? 'danger' : 'primary' },
        successMsg: type === 'stop' ? 'Jabatan telah dinonaktifkan.' : 'Data jabatan telah diperbarui.',
        onSuccess: () => {
            closeJobActionModal();
            refreshSDMDetail('data-jabatan');
        }
    });
}

function closeJobActionModal() { toggleModal('jobActionModal', false); }

function openEduActionModal(mode, data = null) {
    const modal = document.getElementById('eduActionModal');
    const title = document.getElementById('eduActionTitle');
    const form = document.getElementById('form-edu-action');

    if (modal) {
        const eduPegawaiId = document.getElementById('edu-pegawai-id') ? document.getElementById('edu-pegawai-id').value : '';
        form.reset();
        if (document.getElementById('edu-pegawai-id')) document.getElementById('edu-pegawai-id').value = eduPegawaiId;
        if (mode === 'edit' && data) {
            title.innerText = 'Edit Riwayat Pendidikan';
            document.getElementById('edu-id').value = data.id_pendidikan;
            document.getElementById('edu-jenjang').value = data.jenjang;
            document.getElementById('edu-tahun').value = data.tahun_lulus;
            document.getElementById('edu-institusi').value = data.institusi;
            document.getElementById('edu-jurusan').value = data.jurusan;
            document.getElementById('edu-file').value = data.file_ijazah || '';
        } else {
            title.innerText = 'Tambah Riwayat Pendidikan';
            document.getElementById('edu-id').value = '';
            document.getElementById('edu-file').value = '';
        }
        toggleModal('eduActionModal', true);
    }
}

function saveEduChanges() {
    submitStandardForm('form-edu-action', 'dashboard/save_pegawai_edu', {
        confirm: { title: 'Simpan Pendidikan', message: 'Simpan perubahan data riwayat pendidikan ini?' },
        successMsg: 'Data pendidikan telah disimpan.',
        onSuccess: () => {
            closeEduActionModal();
            if (document.getElementById('sdmDetailModal')) {
                refreshSDMDetail('data-pendidikan');
            } else {
                location.reload();
            }
        }
    });
}

function confirmDeleteEdu(id) {
    apiStandardCall('dashboard/delete_pegawai_edu/' + id, {
        method: 'POST',
        confirm: { title: 'Hapus Pendidikan', message: 'Apakah Anda yakin ingin menghapus data pendidikan ini?', type: 'danger' },
        successMsg: 'Data pendidikan telah dihapus.',
        onSuccess: () => refreshSDMDetail('data-pendidikan')
    });
}

function confirmDeleteJob(id) {
    apiStandardCall('dashboard/delete_pegawai_job/' + id, {
        method: 'POST',
        confirm: { title: 'Hapus Riwayat Jabatan', message: 'Apakah Anda yakin ingin menghapus data riwayat jabatan ini?', type: 'danger' },
        successMsg: 'Riwayat jabatan telah dihapus.',
        onSuccess: () => refreshSDMDetail()
    });
}

function closeEduActionModal() { toggleModal('eduActionModal', false); }

// --- Presence Modals ---
function sendWANudge(name, unit, phone) {
    if (!phone || phone.trim() === '') {
        showAlert('Data Kosong', 'Nomor WhatsApp pegawai tidak ditemukan di database.', 'warning');
        return;
    }

    // Normalisasi nomor telepon (Contoh: 0812 -> 62812)
    let cleanPhone = phone.replace(/[^0-9]/g, '');
    if (cleanPhone.startsWith('0')) {
        cleanPhone = '62' + cleanPhone.substring(1);
    } else if (!cleanPhone.startsWith('62')) {
        // Jika tidak diawali 0 atau 62, asumsikan butuh prefix 62
        cleanPhone = '62' + cleanPhone;
    }

    const now = new Date();
    const dateStr = now.toLocaleDateString('id-ID', { day: 'numeric', month: 'long', year: 'numeric' });
    const timeStr = now.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' });

    const message = `_Assalamu'alaikum Warahmatullahi Wabarakatuh_ .%0A%0AYth. *${name}* (${unit}).%0A%0AKami dari *Bagian SDM STITMA* menginformasikan bahwa hingga pukul ${timeStr} WIB, Bapak/Ibu belum tercatat melakukan presensi masuk pada hari ini, ${dateStr}.%0A%0AMohon segera melakukan presensi melalui sistem atau menghubungi Admin SDM jika terdapat kendala teknis. Terima kasih.%0A%0A_Pesan otomatis via Sistem SDM Terpadu_`;

    const waUrl = `https://wa.me/${cleanPhone}?text=${message}`;
    window.open(waUrl, '_blank');
    notify(`Link WhatsApp untuk ${name} telah dibuka`, 'success');
}

function handlePresenceStatusChange(status) {
    const hint = document.getElementById('pres-status-hint');
    if (!hint) return;

    if (status === 'Cuti') {
        hint.style.display = 'block';
        hint.innerHTML = '<i class="fas fa-info-circle"></i> Status <strong>Cuti</strong> otomatis membuat entri cuti resmi (Approved) dan memotong 1 hari saldo cuti pegawai.';
    } else if (status === 'Izin') {
        hint.style.display = 'block';
        hint.innerHTML = '<i class="fas fa-info-circle"></i> Status <strong>Izin</strong> otomatis tercatat di riwayat pengajuan izin pegawai.';
    } else if (window.lastPresenceStatus === 'Cuti' && status !== 'Cuti') {
        hint.style.display = 'block';
        hint.innerHTML = '<i class="fas fa-exclamation-triangle" style="color: #f57c00;"></i> Mengubah dari <strong>Cuti</strong> akan membatalkan cuti pada tanggal ini dan mengembalikan 1 hari saldo cuti pegawai.';
    } else {
        hint.style.display = 'none';
        hint.innerHTML = '';
    }
}

function openPresenceModal(data) {
    const nameLabel = document.getElementById('presence-pegawai-name');
    if (nameLabel) nameLabel.innerText = data.nama_lengkap;

    document.getElementById('pres-id-pegawai').value = data.id_pegawai;
    document.getElementById('pres-tgl').value = data.tgl_presensi || new Date().toISOString().split('T')[0];

    // Set current values if exists
    if (data.jam_masuk) {
        // format H:i from H:i:s
        document.getElementById('pres-masuk').value = data.jam_masuk.substring(0, 5);
    } else {
        document.getElementById('pres-masuk').value = '';
    }
    if (data.jam_pulang && data.jam_pulang !== '-- : -- : --') {
        document.getElementById('pres-pulang').value = data.jam_pulang.substring(0, 5);
    } else {
        document.getElementById('pres-pulang').value = '';
    }

    if (data.status_kehadiran) {
        document.getElementById('pres-status').value = data.status_kehadiran;
    } else {
        // Logika 2 Jam: Jika sekarang sudah lewat 2 jam dari jam masuk seharusnya, default menjadi Alpha
        let defStatus = 'Hadir';
        const tglInput = document.getElementById('pres-tgl').value;
        const now = new Date();
        const todayStr = now.toISOString().split('T')[0];

        if (tglInput === todayStr && data.jam_masuk_std) {
            const [h, m, s] = data.jam_masuk_std.split(':');
            const limit = new Date();
            limit.setHours(parseInt(h) + 2, parseInt(m), parseInt(s));
            if (now > limit) defStatus = 'Alpha';
        }
        document.getElementById('pres-status').value = defStatus;
    }

    window.lastPresenceStatus = data.status_kehadiran || '';
    handlePresenceStatusChange(document.getElementById('pres-status').value);

    toggleModal('presenceModal', true);
}

function closePresenceModal() { toggleModal('presenceModal', false); }

function deletePresence(idPresensi, nama) {
    if (!idPresensi) return;
    showConfirm('Hapus Kehadiran', `Apakah Anda yakin ingin menghapus data kehadiran <strong>${nama}</strong>? Status akan kembali menjadi belum hadir.`, () => {
        apiStandardCall('dashboard/delete_presence/' + idPresensi, {
            method: 'POST',
            successMsg: 'Data kehadiran berhasil dihapus.',
            onSuccess: () => setTimeout(() => window.location.reload(), 1000)
        });
    }, 'danger');
}

// Handle Presence Correction Submit
document.addEventListener('DOMContentLoaded', () => {
    const formPres = document.getElementById('form-koreksi-presensi');
    if (formPres) {
        formPres.onsubmit = function (e) {
            e.preventDefault();
            const formData = new FormData(this);

            showLoading();
            fetch(getBaseUrl() + 'index.php?url=dashboard/save_presence_correction', {
                method: 'POST',
                body: formData
            })
                .then(async res => {
                    const text = await res.text();
                    try {
                        return JSON.parse(text);
                    } catch (e) {
                        throw new Error('Server returned invalid JSON: ' + text.substring(0, 500));
                    }
                })
                .then(result => {
                    hideLoading();
                    if (result.success) {
                        showAlert('Berhasil', result.message, 'success');
                        closePresenceModal();
                        setTimeout(() => window.location.reload(), 1000);
                    } else {
                        showAlert('Gagal', result.message || 'Terjadi kesalahan pada server.', 'error');
                    }
                })
                .catch(err => {
                    hideLoading();
                    console.error('AJAX Error:', err);
                    showAlert('Error', 'Detail: ' + err.message, 'error');
                });
        };
    }
});

// --- Jabatan Modals ---
function openJabatanModal(data = null) {
    const modal = document.getElementById('jabatanModal');
    const title = document.getElementById('jabatanModalTitle');
    const form = document.getElementById('form-jabatan');

    if (form) form.reset();
    const jabId = document.getElementById('jab-id');
    if (jabId) jabId.value = '';

    if (data && typeof data === 'object') {
        if (title) title.innerHTML = '<i class="fas fa-edit"></i> Edit Kategori Jabatan';
        if (jabId) jabId.value = data.id_jabatan || '';
        const jName = document.getElementById('jab-name');
        if (jName) jName.value = data.nama_jabatan || '';
        const jLv = document.getElementById('jab-lv');
        if (jLv) jLv.value = data.level_hirarki || 5;
        const jTupoksi = document.getElementById('jab-tupoksi');
        if (jTupoksi) jTupoksi.value = data.tupoksi_template || '';
    } else {
        if (title) title.innerHTML = '<i class="fas fa-plus"></i> Tambah Kategori Jabatan';
    }

    if (modal) {
        modal.style.display = 'flex';
        modal.style.alignItems = 'center';
        modal.style.justifyContent = 'center';
    }
}

function closeJabatanModal() { toggleModal('jabatanModal', false); }

// --- Unit Modal ---
function openUnitModal(data = null) {
    const modal = document.getElementById('unitModal');
    const form = document.getElementById('form-unit');
    if (form) form.reset();
    const unitId = document.getElementById('unit-id');
    if (unitId) unitId.value = '';

    if (data && typeof data === 'object') {
        if (unitId) unitId.value = data.id_unit || '';
        const uKode = document.getElementById('unit-kode');
        if (uKode) uKode.value = data.kode_unit || '';
        const uNama = document.getElementById('unit-nama');
        if (uNama) uNama.value = data.nama_unit || '';
        const uLv = document.getElementById('unit-lv');
        if (uLv) uLv.value = data.level_unit || 'Unit Kerja';
        const uParent = document.getElementById('unit-parent');
        if (uParent) uParent.value = data.parent_id || '';
    }

    if (modal) {
        modal.style.display = 'flex';
        modal.style.alignItems = 'center';
        modal.style.justifyContent = 'center';
    }
}

function closeUnitModal() { toggleModal('unitModal', false); }

// --- Setting Presensi: Geolokasi & Map Calibration ---
let calibrationMap = null;
let calibrationMarker = null;
let calibrationCircle = null;

function initOrUpdateCalibrationMap(lat, lng, radius) {
    const defaultLat = parseFloat(lat) || -7.801194;
    const defaultLng = parseFloat(lng) || 110.364917;
    const defaultRad = parseFloat(radius) || 100;

    const mapContainer = document.getElementById('calibration-map');
    if (!mapContainer || typeof L === 'undefined') return;

    if (!calibrationMap) {
        // Inisialisasi Map Leaflet dengan OpenStreetMap tiles
        calibrationMap = L.map('calibration-map').setView([defaultLat, defaultLng], 16);

        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; OpenStreetMap contributors'
        }).addTo(calibrationMap);

        // Marker draggable untuk kalibrasi titik pusat
        calibrationMarker = L.marker([defaultLat, defaultLng], {
            draggable: true
        }).addTo(calibrationMap);

        // Lingkaran visualisasi batas radius toleransi
        calibrationCircle = L.circle([defaultLat, defaultLng], {
            color: '#0d3b38',
            fillColor: '#80cbc4',
            fillOpacity: 0.35,
            radius: defaultRad
        }).addTo(calibrationMap);

        // Event: Ketika marker diseret (drag)
        calibrationMarker.on('dragend', function (e) {
            const pos = e.target.getLatLng();
            applyCoordsToInputs(pos.lat, pos.lng);
            calibrationCircle.setLatLng(pos);
        });

        // Event: Ketika peta diklik di titik mana pun
        calibrationMap.on('click', function (e) {
            const pos = e.latlng;
            calibrationMarker.setLatLng(pos);
            calibrationCircle.setLatLng(pos);
            applyCoordsToInputs(pos.lat, pos.lng);
        });
    } else {
        // Update koordinat map, marker, dan lingkaran radius jika map sudah ada
        const newLatLng = new L.LatLng(defaultLat, defaultLng);
        calibrationMap.setView(newLatLng, 16);
        calibrationMarker.setLatLng(newLatLng);
        calibrationCircle.setLatLng(newLatLng);
        calibrationCircle.setRadius(defaultRad);
        calibrationMap.invalidateSize();
    }
}

function applyCoordsToInputs(lat, lng) {
    const latInput = document.getElementById('loc-lat');
    const longInput = document.getElementById('loc-long');
    if (latInput) latInput.value = parseFloat(lat).toFixed(6);
    if (longInput) longInput.value = parseFloat(lng).toFixed(6);
}

function updateMapFromInputs() {
    const latVal = parseFloat(document.getElementById('loc-lat')?.value);
    const lngVal = parseFloat(document.getElementById('loc-long')?.value);
    const radVal = parseFloat(document.getElementById('loc-rad')?.value) || 100;

    if (!isNaN(latVal) && !isNaN(lngVal) && calibrationMap && calibrationMarker && calibrationCircle) {
        const newLatLng = new L.LatLng(latVal, lngVal);
        calibrationMarker.setLatLng(newLatLng);
        calibrationCircle.setLatLng(newLatLng);
        calibrationCircle.setRadius(radVal);
        calibrationMap.panTo(newLatLng);
    }
}

function openLocationModal(data = null) {
    const title = document.getElementById('locModalTitle');
    const idInput = document.getElementById('loc-id');
    const nameInput = document.getElementById('loc-name');
    const alamatInput = document.getElementById('loc-alamat');
    const latInput = document.getElementById('loc-lat');
    const longInput = document.getElementById('loc-long');
    const radInput = document.getElementById('loc-rad');
    const statusInput = document.getElementById('loc-status');

    let initLat = -7.801194;
    let initLng = 110.364917;
    let initRad = 150;

    if (data) {
        if (title) title.innerHTML = '<i class="fas fa-edit"></i> Edit Lokasi Presensi';
        if (idInput) idInput.value = data.id || '';
        if (nameInput) nameInput.value = data.name || '';
        if (alamatInput) alamatInput.value = data.alamat || '';
        if (latInput) latInput.value = data.lat || '';
        if (longInput) longInput.value = data.long || '';
        if (radInput) radInput.value = data.rad || 150;
        if (statusInput) statusInput.value = (data.is_aktif !== undefined) ? data.is_aktif : '1';

        initLat = parseFloat(data.lat) || initLat;
        initLng = parseFloat(data.long) || initLng;
        initRad = parseFloat(data.rad) || initRad;
    } else {
        if (title) title.innerHTML = '<i class="fas fa-map-location-dot"></i> Tambah Lokasi Presensi';
        if (idInput) idInput.value = '';
        if (nameInput) nameInput.value = '';
        if (alamatInput) alamatInput.value = '';
        if (latInput) latInput.value = initLat;
        if (longInput) longInput.value = initLng;
        if (radInput) radInput.value = initRad;
        if (statusInput) statusInput.value = '1';
    }

    toggleModal('locationModal', true);

    // Leaflet butuh invalidateSize setelah modal ditampilkan agar tiles ter-render sempurna
    setTimeout(() => {
        initOrUpdateCalibrationMap(initLat, initLng, initRad);
        if (calibrationMap) calibrationMap.invalidateSize();
    }, 250);
}

function closeLocationModal() {
    toggleModal('locationModal', false);
}

function getCurrentGpsCoordinates() {
    if (!navigator.geolocation) {
        showAlert('Tidak Didukung', 'Browser Anda tidak mendukung Geolocation API.', 'warning');
        return;
    }

    showLoading();
    navigator.geolocation.getCurrentPosition(
        (position) => {
            hideLoading();
            const lat = position.coords.latitude.toFixed(6);
            const long = position.coords.longitude.toFixed(6);

            applyCoordsToInputs(lat, long);
            updateMapFromInputs();

            showAlert('Koordinat Terdeteksi', `Latitude: ${lat}, Longitude: ${long}`, 'success');
        },
        (error) => {
            hideLoading();
            let msg = 'Gagal mendeteksi lokasi GPS.';
            if (error.code === error.PERMISSION_DENIED) {
                msg = 'Izin akses lokasi ditolak oleh browser/perangkat.';
            } else if (error.code === error.POSITION_UNAVAILABLE) {
                msg = 'Informasi lokasi tidak tersedia saat ini.';
            } else if (error.code === error.TIMEOUT) {
                msg = 'Waktu permintaan lokasi habis (timeout).';
            }
            showAlert('GPS Error', msg, 'error');
        },
        { enableHighAccuracy: true, timeout: 10000, maximumAge: 0 }
    );
}

function saveLocationChanges() {
    const id = document.getElementById('loc-id')?.value?.trim();
    const name = document.getElementById('loc-name')?.value?.trim();
    const alamat = document.getElementById('loc-alamat')?.value?.trim() || '';
    const lat = document.getElementById('loc-lat')?.value?.trim();
    const long = document.getElementById('loc-long')?.value?.trim();
    const rad = document.getElementById('loc-rad')?.value?.trim() || 100;
    const isAktif = document.getElementById('loc-status')?.value ?? '1';

    if (!name || !lat || !long) {
        showAlert('Form Belum Lengkap', 'Nama Lokasi, Latitude, dan Longitude wajib diisi.', 'warning');
        return;
    }

    const formData = new FormData();
    if (id) formData.append('id_lokasi', id);
    formData.append('nama_lokasi', name);
    formData.append('alamat', alamat);
    formData.append('latitude', lat);
    formData.append('longitude', long);
    formData.append('radius_meter', rad);
    formData.append('is_aktif', isAktif);

    apiStandardCall('dashboard/save_lokasi_presensi', {
        method: 'POST',
        body: formData,
        successMsg: `Titik lokasi "${name}" berhasil disimpan ke sistem.`,
        onSuccess: () => {
            closeLocationModal();
            setTimeout(() => window.location.reload(), 1200);
        }
    });
}

function deleteLocation(id, name) {
    showConfirm('Hapus Lokasi Presensi', `Apakah Anda yakin ingin menghapus titik lokasi "${name}"?`, () => {
        apiStandardCall('dashboard/delete_lokasi_presensi/' + id, {
            method: 'POST',
            successMsg: `Titik lokasi "${name}" berhasil dihapus.`,
            onSuccess: () => {
                setTimeout(() => window.location.reload(), 1000);
            }
        });
    }, 'danger');
}

function toggleLokasiStatus(id, name, currentStatus) {
    const isCurrentlyActive = (currentStatus == 1);
    const actionText = isCurrentlyActive ? 'menonaktifkan' : 'mengaktifkan';
    const noteText = isCurrentlyActive
        ? 'Kawasan ini akan disembunyikan dan TIDAK BISA digunakan presensi oleh pegawai.'
        : 'Kawasan ini akan langsung AKTIF dan muncul pada peta presensi pegawai.';

    showConfirm(
        (isCurrentlyActive ? 'Nonaktifkan' : 'Aktifkan') + ' Lokasi Presensi',
        `Apakah Anda yakin ingin ${actionText} kawasan presensi "<b>${name}</b>"?<br><small style="color: #666;">${noteText}</small>`,
        () => {
            apiStandardCall('dashboard/toggle_lokasi_status/' + id, {
                method: 'POST',
                successMsg: `Status kawasan "${name}" berhasil diubah.`,
                onSuccess: () => {
                    setTimeout(() => window.location.reload(), 800);
                }
            });
        },
        isCurrentlyActive ? 'warning' : 'primary'
    );
}

// --- Setting Presensi: Mesin Fingerspot ---
function openMesinModal(data = null) {
    const title = document.getElementById('mesinModalTitle');
    const idInput = document.getElementById('mesin-id');
    const namaInput = document.getElementById('mesin-nama');
    const cloudInput = document.getElementById('mesin-cloud');

    if (data) {
        title.innerText = 'Edit Mesin Fingerspot';
        if (idInput) idInput.value = data.id || '';
        if (namaInput) namaInput.value = data.nama || '';
        if (cloudInput) cloudInput.value = data.cloud || '';
    } else {
        title.innerText = 'Tambah Mesin Fingerspot';
        if (idInput) idInput.value = '';
        if (namaInput) namaInput.value = '';
        if (cloudInput) cloudInput.value = '';
    }
    toggleModal('mesinModal', true);
}

function closeMesinModal() { toggleModal('mesinModal', false); }

function saveMesinChanges() {
    const id = document.getElementById('mesin-id').value;
    const cloud = document.getElementById('mesin-cloud').value;

    if (!cloud) {
        showAlert('Peringatan', 'Cloud ID wajib diisi!', 'warning');
        return;
    }

    const formData = new FormData();
    formData.append('id_mesin', id);
    formData.append('cloud_id', cloud);

    apiStandardCall('dashboard/save_mesin', {
        method: 'POST',
        body: formData,
        onSuccess: () => {
            closeMesinModal();
            setTimeout(() => window.location.reload(), 1500);
        }
    });
}

function confirmDeleteMesin(id, name) {
    showConfirm('Hapus Mesin', `Apakah Anda yakin ingin menghapus mesin "${name}"?`, () => {
        apiStandardCall('dashboard/delete_mesin/' + id, {
            onSuccess: () => setTimeout(() => window.location.reload(), 1000)
        });
    }, 'danger');
}

// --- Import functions ---
function openImportModal() { toggleModal('importExcelModal', true); }

function closeImportModal() {
    toggleModal('importExcelModal', false);
    // Reset form
    document.getElementById('importFile').value = '';
    document.getElementById('fileNameDisplay').innerHTML = 'Klik untuk pilih file atau seret ke sini';
    document.getElementById('importProgress').style.display = 'none';
    document.getElementById('btnImportAction').disabled = true;
}

function handleFileSelect(input) {
    const fileNameDisplay = document.getElementById('fileNameDisplay');
    const btnImport = document.getElementById('btnImportAction');

    if (input.files.length > 0) {
        const file = input.files[0];
        fileNameDisplay.innerHTML = `<i class="fas fa-file-csv" style="color: #14544f;"></i> <strong>${file.name}</strong><br><small style="color: #888;">${(file.size / 1024).toFixed(2)} KB</small>`;
        btnImport.disabled = false;
    } else {
        fileNameDisplay.innerHTML = 'Klik untuk pilih file atau seret ke sini';
        btnImport.disabled = true;
    }
}

function processImport() {
    const fileInput = document.getElementById('importFile');
    if (!fileInput || !fileInput.files || fileInput.files.length === 0) {
        showAlert('Peringatan', 'Silakan pilih file terlebih dahulu!', 'warning');
        return;
    }

    const progressSection = document.getElementById('importProgress');
    const progressBar = document.getElementById('progressBar');
    const progressStatus = document.getElementById('progressStatus');
    const btnImport = document.getElementById('btnImportAction');
    const btnCancel = document.querySelector('#importExcelModal .btn-cancel');

    progressSection.style.display = 'block';
    btnImport.disabled = true;
    btnCancel.disabled = true;

    progressBar.style.width = '30%';
    progressStatus.innerText = 'Mengupload & Memproses data... (Mohon tunggu)';

    const formData = new FormData();
    formData.append('import_file', fileInput.files[0]);

    fetch(getBaseUrl() + 'index.php?url=dashboard/processImportExcel', {
        method: 'POST',
        body: formData
    })
        .then(res => res.json())
        .then(data => {
            progressBar.style.width = '100%';
            closeImportModal();
            showImportSummary(data);
        })
        .catch(error => {
            console.error('Import Error:', error);
            progressBar.style.background = '#e53935';
            progressStatus.innerText = 'Terjadi kesalahan sistem.';
            setTimeout(() => {
                showAlert('Error', 'Gagal memproses file import. Pastikan file valid Excel dan koneksi stabil.', 'error');
                progressSection.style.display = 'none';
                btnImport.disabled = false;
                btnCancel.disabled = false;
            }, 500);
        });
}

function showImportSummary(data) {
    const modal = document.getElementById('importSummaryModal');
    const successCount = document.getElementById('summarySuccessCount');
    const failCount = document.getElementById('summaryFailCount');
    const errorContainer = document.getElementById('errorContainer');
    const detailsList = document.getElementById('summaryDetailsList');
    const header = document.getElementById('summaryHeader');

    successCount.innerText = data.count ? data.count.success : (data.success ? 'Berhasil' : '0');
    failCount.innerText = data.count ? data.count.fail : (data.success ? '0' : 'Gagal');

    if (data.details && data.details.length > 0) {
        detailsList.style.display = 'block';
        errorContainer.innerHTML = data.details.map(err =>
            `<div style="font-size: 0.75rem; color: #c62828; margin-bottom: 5px; padding-bottom: 5px; border-bottom: 1px solid #f0f0f0;">
                <i class="fas fa-times-circle"></i> ${err}
            </div>`
        ).join('');
    } else {
        detailsList.style.display = 'none';
    }

    if (!data.success && (!data.count || data.count.success === 0)) {
        header.style.background = '#f44336';
        document.getElementById('summaryIcon').innerHTML = '<i class="fas fa-times-circle"></i>';
        document.getElementById('summarySubtitle').innerText = 'Proses gagal atau seluruh data bermasalah';
    } else {
        header.style.background = '#4caf50';
        document.getElementById('summaryIcon').innerHTML = '<i class="fas fa-check-circle"></i>';
        document.getElementById('summarySubtitle').innerText = 'Data telah diproses oleh sistem';
    }

    modal.style.display = 'flex';
}

function closeImportSummary(reload = false) {
    document.getElementById('importSummaryModal').style.display = 'none';
    if (reload) {
        showLoading();
        window.location.reload();
    }
}


/**
 * Family/Dependents Management
 */
function populateFamilyTable(list) {
    const tbody = document.getElementById('list-pegawai-keluarga');
    if (!tbody) return;
    tbody.innerHTML = '';
    if (!list || list.length === 0) {
        tbody.innerHTML = '<tr><td colspan="5" class="text-center">Belum ada data keluarga.</td></tr>';
        return;
    }
    list.forEach(fam => {
        const tr = document.createElement('tr');
        tr.innerHTML = `
            <td style="font-weight: 700; border-bottom: 1px solid #eee; padding: 12px 10px; color: #333;">
                ${fam.nama}
            </td>
            <td style="border-bottom: 1px solid #eee; padding: 12px 10px; color: #555;">
                <span class="badge ${fam.hubungan === 'Anak' ? 'bg-blue' : 'bg-green'}" style="font-size: 0.65rem;">${fam.hubungan}</span>
            </td>
            <td style="border-bottom: 1px solid #eee; padding: 12px 10px;">
                <div style="display: flex; gap: 5px; justify-content: flex-start;">
                    <button type="button" class="action-btn btn-edit" onclick='openFamilyActionModal("edit", ${JSON.stringify(fam).replace(/'/g, "&apos;")})' title="Edit">
                        <i class="fas fa-edit"></i>
                    </button>
                    <button type="button" class="action-btn btn-delete" onclick="confirmDeleteFamily(${fam.id_keluarga})" title="Hapus">
                        <i class="fas fa-trash"></i>
                    </button>
                </div>
            </td>
        `;
        tbody.appendChild(tr);
    });
}

function openFamilyActionModal(type, data = null) {
    const modal = document.getElementById('familyActionModal');
    if (!modal) {
        console.error('[Family Modal] Element #familyActionModal tidak ditemukan di halaman ini.');
        return;
    }

    const title = document.getElementById('familyActionTitle');
    const form = document.getElementById('form-family-action');

    // Reset form
    if (form) form.reset();

    if (type === 'add') {
        if (title) title.innerHTML = '<i class="fas fa-plus-circle"></i> Tambah Anggota Keluarga';
        const famId = document.getElementById('fam-id');
        if (famId) famId.value = '';
    } else {
        if (title) title.innerHTML = '<i class="fas fa-user-pen"></i> Edit Anggota Keluarga';
        if (data) {
            const set = (id, val) => { const el = document.getElementById(id); if (el) el.value = val || ''; };
            set('fam-id', data.id_keluarga);
            set('fam-nama', data.nama);
            set('fam-hubungan', data.hubungan);
            set('fam-gender', data.gender);
            set('fam-tempat-lahir', data.tempat_lahir);
            set('fam-tgl-lahir', data.tanggal_lahir);
        }
    }

    // Isi id pegawai (pilih hidden field yang menyimpan id_pegawai, bukan NIP)
    const idPegawaiField = document.getElementById('acc-id-pegawai') || document.getElementById('edu-pegawai-id') || document.getElementById('job-pegawai-id');
    const famPegawaiId = document.getElementById('fam-pegawai-id');
    if (famPegawaiId && idPegawaiField) {
        famPegawaiId.value = idPegawaiField.value;
    }

    // Tampilkan modal Ã¢â‚¬â€ gunakan style.display langsung sebagai fallback
    modal.classList.add('active');
    modal.style.display = 'flex';
}

function closeFamilyActionModal() {
    const modal = document.getElementById('familyActionModal');
    if (!modal) return;
    modal.classList.remove('active');
    modal.style.display = 'none';
}

function saveFamilyChanges() {
    submitStandardForm('form-family-action', 'dashboard/save_family', {
        confirm: { title: 'Simpan Data', message: 'Simpan perubahan data keluarga ini?' },
        successMsg: 'Data keluarga berhasil disimpan.',
        onSuccess: () => {
            closeFamilyActionModal();
            if (document.getElementById('sdmDetailModal')) {
                refreshSDMDetail();
            } else {
                location.reload();
            }
        }
    });
}

function confirmDeleteFamily(id) {
    apiStandardCall('dashboard/delete_family/' + id, {
        method: 'POST',
        confirm: { title: 'Hapus Data', message: 'Yakin ingin menghapus data anggota keluarga ini?', type: 'danger' },
        successMsg: 'Data dihapus.',
        onSuccess: () => refreshSDMDetail('data-keluarga')
    });
}

// --- 6. NOTIFICATION & ALERTS ---

function notify(message, type = 'success', title = '') {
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

function showConfirm(title, message, callback = null, type = 'info') {
    const modal = document.getElementById('confirmModal');
    if (!modal) return;

    modal.className = 'modal-overlay ' + (type === 'danger' ? 'modal-danger' : 'modal-info');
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

function showAlert(arg1, arg2 = 'success', arg3 = 'success') {
    if (typeof arg2 === 'string' && (arg2 === 'success' || arg2 === 'error' || arg2 === 'info' || arg2 === 'danger' || arg2 === 'warning')) {
        notify(arg1, arg2 === 'danger' ? 'error' : arg2);
    } else if (arg3) {
        notify(arg2, arg3 === 'danger' ? 'error' : arg3, arg1);
    } else {
        notify(arg1, 'success');
    }
}

function closeConfirm() {
    const modal = document.getElementById('confirmModal');
    if (modal) modal.style.display = 'none';
}

// --- Statistics Detail Modal ---
function openStatDetail(title, dataDescription = '', typeKey = '') {
    document.getElementById('statDetailTitle').innerText = title;
    const listContainer = document.getElementById('statDetailList');
    listContainer.innerHTML = '<div style="padding: 20px; text-align: center;"><i class="fas fa-spinner fa-spin"></i> Memuat Data...</div>';

    toggleModal('statDetailModal', true);

    if (!typeKey) {
        listContainer.innerHTML = '<div style="padding: 20px; text-align: center; color: #888;">Data tidak tersedia untuk kategori ini.</div>';
        return;
    }

    fetch(getBaseUrl() + 'index.php?url=dashboard/get_stat_list&type=' + typeKey)
        .then(res => res.json())
        .then(list => {
            listContainer.innerHTML = '';
            if (!list || list.length === 0) {
                listContainer.innerHTML = '<div style="padding: 20px; text-align: center; color: #888;">Belum ada data pegawai.</div>';
                return;
            }
            list.forEach(p => {
                const item = document.createElement('div');
                item.style.padding = '12px 15px';
                item.style.borderBottom = '1px solid #f0f0f0';
                item.style.display = 'flex';
                item.style.alignItems = 'center';
                item.style.gap = '12px';
                item.style.fontSize = '0.8rem';
                item.style.cursor = 'pointer';
                item.onclick = () => { closeStatDetail(); openDetailModal({ nip: p.nip }); };

                const initial = p.nama_lengkap ? p.nama_lengkap.substring(0, 1).toUpperCase() : '?';
                const avatar = p.foto_profil
                    ? `<img src="${getPublicAssetUrl(p.foto_profil)}" style="width: 32px; height: 32px; border-radius: 50%; object-fit: cover;">`
                    : `<div style="width: 32px; height: 32px; border-radius: 50%; background: var(--primary-light); color: white; display:flex; align-items:center; justify-content:center; font-weight:700; font-size:0.7rem;">${initial}</div>`;

                item.innerHTML = `
                    ${avatar}
                    <div style="flex:1;">
                        <div style="font-weight: 600; color: #333;">${p.nama_lengkap}</div>
                        <div style="font-size: 0.65rem; color: #888;">NIP: ${p.nip} | ${p.kategori_pegawai || 'Tendik'}</div>
                    </div>
                    <i class="fas fa-chevron-right" style="color: #ccc; font-size: 0.6rem;"></i>
                `;
                listContainer.appendChild(item);
            });
        })
        .catch(err => {
            console.error('Stat Detail Error:', err);
            listContainer.innerHTML = '<div style="padding: 20px; text-align: center; color: #e53935;">Gagal memuat data.</div>';
        });
}

function closeStatDetail() { toggleModal('statDetailModal', false); }

// --- Loading Screen ---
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

    // Handle Hash Navigation on Load
    const currentHash = window.location.hash.replace('#', '');
    if (currentHash) {
        switchPage(currentHash);
    } else {
        // Check for pending modal restoration
        const pendingTab = sessionStorage.getItem('open-sdm-tab');
        if (pendingTab) {
            sessionStorage.removeItem('open-sdm-tab');
            // We need the NIP, but currently refreshSDMDetail reload doesn't store it.
            // If we want it to work after reload, we'd need to store NIP too.
            // For now, this handles partial refreshes.
        }
        setTimeout(hideLoading, 800);
    }

    // Chart init
    const chartEl = document.getElementById('attendanceChart');
    if (chartEl) {
        fetch(getBaseUrl() + 'index.php?url=dashboard/get_trend_attendance')
            .then(res => res.json())
            .then(result => {
                if (!result.success) return;
                const trend = result.data;
                const ctx = chartEl.getContext('2d');
                new Chart(ctx, {
                    type: 'line',
                    data: {
                        labels: trend.labels,
                        datasets: [{
                            label: 'Hadir',
                            data: trend.hadir,
                            borderColor: '#14544f',
                            backgroundColor: 'rgba(20, 84, 79, 0.12)',
                            borderWidth: 2.5,
                            pointRadius: 3.5,
                            pointHoverRadius: 5,
                            pointBackgroundColor: '#14544f',
                            fill: true,
                            tension: 0.4
                        }, {
                            label: 'Izin',
                            data: trend.izin,
                            borderColor: '#8ca5a2',
                            backgroundColor: 'transparent',
                            borderWidth: 2,
                            borderDash: [4, 4],
                            pointRadius: 3,
                            pointHoverRadius: 4.5,
                            pointBackgroundColor: '#8ca5a2',
                            fill: false,
                            tension: 0.4
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: {
                                position: 'top',
                                align: 'end',
                                labels: {
                                    usePointStyle: true,
                                    pointStyle: 'circle',
                                    boxWidth: 8,
                                    boxHeight: 8,
                                    padding: 16,
                                    color: '#5b7371',
                                    font: { family: 'Poppins', size: 12, weight: '500' }
                                }
                            }
                        },
                        scales: {
                            x: {
                                grid: { display: false },
                                border: { display: false },
                                ticks: { color: '#6c8280', font: { family: 'Poppins', size: 11 } }
                            },
                            y: {
                                beginAtZero: true,
                                suggestedMax: 5,
                                border: { display: false },
                                grid: { color: '#edf3f2' },
                                ticks: {
                                    stepSize: 1,
                                    color: '#6c8280',
                                    font: { family: 'Poppins', size: 11 }
                                }
                            }
                        }
                    }
                });
            })
            .catch(err => console.error('Error loading trend chart:', err));
    }

    // Number Animation - count up to real PHP value (pertahankan suffix teks seperti ' Hari')
    setTimeout(() => {
        ['count-hadir', 'count-izin', 'count-pegawai'].forEach(id => {
            const el = document.getElementById(id);
            if (!el) return;
            const rawText = el.innerText.trim();
            if (rawText.includes('/')) return; // Jangan animasikan format rasio seperti '12/12 Hari'
            const match = rawText.match(/^(\d+)(.*)$/);
            if (!match) return;
            const target = parseInt(match[1], 10) || 0;
            const suffix = match[2] || '';
            if (target === 0) return;
            let current = 0;
            const step = Math.max(1, Math.floor(target / 15));
            const timer = setInterval(() => {
                current += step;
                if (current >= target) { current = target; clearInterval(timer); }
                el.innerText = current + suffix;
            }, 30);
        });
    }, 300);

    // Sinkronkan stat counter admin secara real-time saat halaman dimuat
    if (document.getElementById('section-dashboard')) {
        refreshAdminDashboardStats();
    }
});
/**
 * Switch logic for internal sub-tabs in Account Management
 */
function switchAccountSubTab(targetId, btn) {
    // Hide all sub-contents
    document.querySelectorAll('.account-sub-content').forEach(content => {
        content.style.display = 'none';
    });

    // Remove active class from all sibling tab items
    const parent = btn.parentElement;
    parent.querySelectorAll('.tab-item').forEach(item => {
        item.classList.remove('active');
    });

    // Show target content and activate button
    const target = document.getElementById(targetId);
    if (target) target.style.display = 'block';
    btn.classList.add('active');
}

/**
 * Filter Pegawai List
 */
let pegawaiCurrentPage = 1;
let pegawaiPageSize = 10;
let pegawaiSortCol = null;
let pegawaiSortDir = 'asc';

function getPegawaiRows() {
    const tbody = document.getElementById('employee-list');
    if (!tbody) return [];
    return Array.from(tbody.querySelectorAll('tr')).filter(tr => tr.children.length >= 6 && tr.id !== 'row-not-found');
}

function renderPegawaiTable() {
    const input = document.getElementById('searchPegawaiInput');
    const katSelect = document.getElementById('filterKategoriPegawai');
    const tbody = document.getElementById('employee-list');
    if (!tbody) return;

    const filter = input ? input.value.toLowerCase().trim() : '';
    const kategoriFilter = katSelect ? katSelect.value.toLowerCase().trim() : '';

    const existingNotFound = document.getElementById('row-not-found');
    if (existingNotFound) existingNotFound.remove();

    const rows = getPegawaiRows();
    const matched = rows.filter(tr => {
        const txtNip = (tr.cells[1]?.textContent || '').toLowerCase();
        const txtNama = (tr.cells[2]?.textContent || '').toLowerCase();
        const txtKat = (tr.cells[3]?.textContent || '').toLowerCase();
        const matchSearch = filter === '' || txtNip.includes(filter) || txtNama.includes(filter);
        const matchKat = kategoriFilter === '' || txtKat.includes(kategoriFilter);
        return matchSearch && matchKat;
    });

    const total = matched.length;
    const size = pegawaiPageSize === 'all' ? Math.max(total, 1) : parseInt(pegawaiPageSize, 10) || 10;
    const totalPages = Math.max(1, Math.ceil(total / size));
    if (pegawaiCurrentPage > totalPages) pegawaiCurrentPage = totalPages;
    if (pegawaiCurrentPage < 1) pegawaiCurrentPage = 1;

    const start = (pegawaiCurrentPage - 1) * size;
    const end = start + size;

    rows.forEach(tr => { tr.style.display = 'none'; });
    matched.slice(start, end).forEach(tr => { tr.style.display = ''; });

    if (total === 0 && (filter !== '' || kategoriFilter !== '')) {
        const newRow = document.createElement('tr');
        newRow.id = 'row-not-found';
        newRow.innerHTML = `<td colspan="7" class="text-center" style="padding: 20px; color: #a32929; font-weight: 500;">
            Data tidak ditemukan di dalam sistem.
        </td>`;
        tbody.appendChild(newRow);
    }

    const info = document.getElementById('pegawaiPageInfo');
    if (info) {
        info.textContent = total === 0
            ? 'Menampilkan 0 dari 0 data'
            : `Menampilkan ${start + 1}-${Math.min(end, total)} dari ${total} data`;
    }

    const btnWrap = document.getElementById('pegawaiPageButtons');
    if (btnWrap) {
        let html = '';
        html += `<button type="button" ${pegawaiCurrentPage === 1 ? 'disabled' : ''} onclick="goPegawaiPage(${pegawaiCurrentPage - 1})" style="padding:4px 10px;background:#fff;cursor:pointer;">&laquo;</button>`;
        for (let p = 1; p <= totalPages; p++) {
            const active = p === pegawaiCurrentPage ? 'active' : '';
            html += `<button type="button" class="${active}" onclick="goPegawaiPage(${p})" style="padding:4px 10px;background:#fff;cursor:pointer;">${p}</button>`;
        }
        html += `<button type="button" ${pegawaiCurrentPage === totalPages ? 'disabled' : ''} onclick="goPegawaiPage(${pegawaiCurrentPage + 1})" style="padding:4px 10px;background:#fff;cursor:pointer;">&raquo;</button>`;
        btnWrap.innerHTML = html;
    }

    updateBulkDeleteState();
}

function filterPegawaiTable() {
    pegawaiCurrentPage = 1;
    renderPegawaiTable();
}

function changePegawaiPageSize() {
    const sel = document.getElementById('pegawaiPageSize');
    pegawaiPageSize = sel ? sel.value : '10';
    pegawaiCurrentPage = 1;
    renderPegawaiTable();
}

function goPegawaiPage(page) {
    pegawaiCurrentPage = page;
    renderPegawaiTable();
}

function sortPegawaiTable(colIdx) {
    const tbody = document.getElementById('employee-list');
    if (!tbody) return;
    if (pegawaiSortCol === colIdx) {
        pegawaiSortDir = pegawaiSortDir === 'asc' ? 'desc' : 'asc';
    } else {
        pegawaiSortCol = colIdx;
        pegawaiSortDir = 'asc';
    }

    const rows = getPegawaiRows();
    rows.sort((a, b) => {
        const av = (a.cells[colIdx]?.textContent || '').trim().toLowerCase();
        const bv = (b.cells[colIdx]?.textContent || '').trim().toLowerCase();
        return pegawaiSortDir === 'asc'
            ? av.localeCompare(bv, 'id')
            : bv.localeCompare(av, 'id');
    });
    rows.forEach(tr => tbody.appendChild(tr));

    document.querySelectorAll('#pegawaiTable .sort-icon').forEach(icon => {
        const c = parseInt(icon.dataset.col, 10);
        if (c === colIdx) {
            icon.className = pegawaiSortDir === 'asc'
                ? 'fas fa-sort-up sort-icon'
                : 'fas fa-sort-down sort-icon';
            icon.style.opacity = '1';
        } else {
            icon.className = 'fas fa-sort sort-icon';
            icon.style.opacity = '0.45';
        }
    });

    pegawaiCurrentPage = 1;
    renderPegawaiTable();
}

function toggleSelectAllPegawai(master) {
    getPegawaiRows().forEach(tr => {
        if (tr.style.display !== 'none') {
            const cb = tr.querySelector('.pegawai-row-check');
            if (cb) cb.checked = master.checked;
        }
    });
    updateBulkDeleteState();
}

let pegawaiBulkMode = false;

function enterBulkDeleteMode() {
    pegawaiBulkMode = true;
    document.querySelectorAll('.pegawai-check-col').forEach(el => { el.style.display = ''; });
    const cancelBtn = document.getElementById('btnCancelBulkDelete');
    if (cancelBtn) cancelBtn.style.display = 'inline-flex';
    updateBulkDeleteState();
}

function exitBulkDeleteMode() {
    pegawaiBulkMode = false;
    document.querySelectorAll('.pegawai-check-col').forEach(el => { el.style.display = 'none'; });
    document.querySelectorAll('.pegawai-row-check').forEach(cb => { cb.checked = false; });
    const master = document.getElementById('checkAllPegawai');
    if (master) master.checked = false;
    const cancelBtn = document.getElementById('btnCancelBulkDelete');
    if (cancelBtn) cancelBtn.style.display = 'none';
    const label = document.getElementById('bulkDeleteLabel');
    if (label) label.textContent = 'Hapus';
    const btn = document.getElementById('btnBulkDeletePegawai');
    if (btn) { btn.style.opacity = '1'; btn.style.cursor = 'pointer'; }
}

function handleBulkDeleteClick() {
    if (!pegawaiBulkMode) {
        enterBulkDeleteMode();
        return;
    }
    const selected = Array.from(document.querySelectorAll('.pegawai-row-check:checked'));
    if (selected.length === 0) {
        if (typeof showToast === 'function') showToast('Pilih minimal satu pegawai terlebih dahulu.', 'warning');
        return;
    }
    confirmBulkDeletePegawai();
}

function updateBulkDeleteState() {
    const checks = Array.from(document.querySelectorAll('.pegawai-row-check:checked'));
    const btn = document.getElementById('btnBulkDeletePegawai');
    const label = document.getElementById('bulkDeleteLabel');
    if (btn && label) {
        const count = checks.length;
        if (pegawaiBulkMode) {
            btn.style.opacity = count === 0 ? '0.65' : '1';
            btn.style.cursor = 'pointer';
            label.textContent = count > 0 ? `Hapus (${count})` : 'Hapus Terpilih';
        } else {
            btn.style.opacity = '1';
            btn.style.cursor = 'pointer';
            label.textContent = 'Hapus';
        }
    }
    const master = document.getElementById('checkAllPegawai');
    if (master) {
        const visibleChecks = getPegawaiRows()
            .filter(tr => tr.style.display !== 'none')
            .map(tr => tr.querySelector('.pegawai-row-check'))
            .filter(Boolean);
        master.checked = visibleChecks.length > 0 && visibleChecks.every(cb => cb.checked);
    }
}

function confirmBulkDeletePegawai() {
    const selected = Array.from(document.querySelectorAll('.pegawai-row-check:checked')).map(cb => cb.value);
    if (selected.length === 0) return;

    const modal = document.getElementById('deletePegawaiChoiceModal');
    if (!modal) return;

    document.getElementById('deleteChoiceMessage').innerHTML =
        `Anda memilih <strong>${selected.length} pegawai</strong>. Pilih metode penghapusan:`;

    const runBulk = async (endpoint, successMsg) => {
        closeDeleteChoice();
        for (const nip of selected) {
            await new Promise(resolve => {
                apiStandardCall(endpoint + nip, {
                    method: 'POST',
                    onSuccess: () => resolve(),
                    onError: () => resolve()
                });
            });
        }
        if (typeof showToast === 'function') showToast(successMsg, 'success');
        setTimeout(() => window.location.reload(), 900);
    };

    document.getElementById('btnSoftDelete').onclick = () =>
        runBulk('dashboard/archive_pegawai/', `${selected.length} data pegawai berhasil diarsipkan.`);
    document.getElementById('btnHardDelete').onclick = () =>
        runBulk('dashboard/delete_pegawai/', `${selected.length} data pegawai berhasil dihapus permanen.`);

    modal.style.display = 'flex';
}

document.addEventListener('DOMContentLoaded', () => {
    if (document.getElementById('employee-list')) {
        renderPegawaiTable();
    }
});

// Placeholder filterPegawaiTable Lama Diganti Di Atas
function _unusedFilterPegawaiMarker() {
    if (false) {
        const newRow = document.createElement("tr");
        newRow.id = "row-not-found";
        newRow.innerHTML = `<td colspan="6" class="text-center" style="padding: 20px; color: #ef5350; font-weight: 500;">
            <div style="font-size: 1.5rem; margin-bottom: 10px;"><i class="fas fa-search-minus"></i></div>
            Data dengan kata kunci <b>"${input.value}"</b> tidak ditemukan di dalam sistem.
        </td>`;
        tbody.appendChild(newRow);
    }
}

/**
 * Preview profile photo before upload
 */
function previewFoto(input, imgId, iconId) {
    if (input.files && input.files[0]) {
        const file = input.files[0];

        // Validate file type
        const allowedTypes = ['image/jpeg', 'image/png', 'image/jpg'];
        if (!allowedTypes.includes(file.type)) {
            showAlert('Gagal', 'Format file tidak didukung. Harap pilih gambar JPEG atau PNG.', 'warning');
            input.value = '';
            return;
        }

        // Validate file size (max 2MB)
        if (file.size > 2 * 1024 * 1024) {
            showAlert('Gagal', 'Ukuran gambar terlalu besar. Maksimal 2MB.', 'warning');
            input.value = '';
            return;
        }

        const reader = new FileReader();
        reader.onload = function (e) {
            const imgElement = document.getElementById(imgId);
            const iconElement = document.getElementById(iconId);

            if (imgElement) {
                imgElement.src = e.target.result;
                imgElement.style.display = 'block';
            }
            if (iconElement) {
                iconElement.style.display = 'none';
            }
        }
        reader.readAsDataURL(file);
    }
}

/**
 * Sync Presence data from Fingerspot API
 */
function syncFingerspot() {
    const btn = document.querySelector('button[onclick="syncFingerspot()"]');
    const icon = document.getElementById('sync-icon');

    if (btn) btn.disabled = true;
    if (icon) icon.classList.add('fa-spin');

    apiStandardCall('dashboard/fetch_fingerspot_attlog', {
        successMsg: 'Sinkronisasi data absen berhasil.',
        onSuccess: (res) => {
            if (icon) icon.classList.remove('fa-spin');
            setTimeout(() => window.location.reload(), 1500);
        },
        onError: () => {
            if (btn) btn.disabled = false;
            if (icon) icon.classList.remove('fa-spin');
        }
    });
}


/**
 * Copy text element content to clipboard
 */
function copyToClipboard(elementId) {
    const element = document.getElementById(elementId);
    if (!element) return;

    const text = element.innerText || element.textContent;
    navigator.clipboard.writeText(text).then(() => {
        showAlert('Salin Berhasil', 'Teks berhasil disalin ke clipboard!', 'success');
    }).catch(err => {
        showAlert('Gagal Menyalin', 'Tidak dapat menyalin teks secara otomatis.', 'danger');
    });
}

/**
 * Filter Presence Table (Sudah & Belum)
 */
function filterPresenceTable() {
    const searchInput = document.getElementById("searchPresenceInput");
    const statusSelect = document.getElementById("filter-presence-status");

    const filterSearch = searchInput ? searchInput.value.toLowerCase().trim() : "";
    const filterStatus = statusSelect ? statusSelect.value.toLowerCase().trim() : "";

    // 1. Filter Unified Table (#tab-presensi-all)
    const allRows = document.querySelectorAll('#tab-presensi-all tbody tr');
    allRows.forEach(row => {
        if (row.cells.length < 2) return; // Skip empty/no-data rows

        // Check Search Match
        const tdName = row.getElementsByTagName("td")[0];
        let nameMatch = true;
        if (tdName) {
            const txt = tdName.textContent || tdName.innerText;
            nameMatch = txt.toLowerCase().indexOf(filterSearch) > -1;
        }

        // Check Status Match
        let statusMatch = true;
        if (filterStatus !== "") {
            const statusCell = row.querySelector('.badge');
            const statusText = statusCell ? statusCell.innerText.toLowerCase().trim() : '';
            statusMatch = statusText.indexOf(filterStatus) > -1;
        }

        // Apply display style
        if (nameMatch && statusMatch) {
            row.classList.remove("d-none-important");
            row.style.display = "";
        } else {
            row.classList.add("d-none-important");
            row.style.display = "none";
        }
    });

    // 2. Filter Sudah Absen Table (legacy support if page uses old tabs)
    const sudahTable = document.querySelector('#tab-presensi-sudah table tbody');
    if (sudahTable) {
        const trSudah = sudahTable.getElementsByTagName("tr");
        for (let i = 0; i < trSudah.length; i++) {
            const tdName = trSudah[i].getElementsByTagName("td")[0];
            if (tdName) {
                const txt = tdName.textContent || tdName.innerText;
                if (txt.toLowerCase().indexOf(filterSearch) > -1) {
                    trSudah[i].classList.remove("d-none-important");
                } else {
                    trSudah[i].classList.add("d-none-important");
                }
            }
        }
    }

    // 3. Filter Belum Absen Table (legacy support if page uses old tabs)
    const belumTable = document.querySelector('#tab-presensi-belum table tbody');
    if (belumTable) {
        const trBelum = belumTable.getElementsByTagName("tr");
        for (let i = 0; i < trBelum.length; i++) {
            const tdName = trBelum[i].getElementsByTagName("td")[0];
            if (tdName) {
                const txt = tdName.textContent || tdName.innerText;
                if (txt.toLowerCase().indexOf(filterSearch) > -1) {
                    trBelum[i].classList.remove("d-none-important");
                } else {
                    trBelum[i].classList.add("d-none-important");
                }
            }
        }
    }
}

/**
 * Change Presence Date (Redirect)
 */
function changePresenceDate(date) {
    showLoading();
    const currentUrl = new URL(window.location.href);
    currentUrl.searchParams.set('date', date);
    window.location.href = currentUrl.toString();
}

function updatePresenceTables(sudah, belum, working_hours = null) {
    const sudahTable = document.querySelector('#tab-presensi-sudah table tbody');
    const belumTable = document.querySelector('#tab-presensi-belum table tbody');

    if (sudahTable) {
        if (sudah.length === 0) {
            sudahTable.innerHTML = '<tr><td colspan="6" class="text-center">Belum ada pegawai yang presensi hari ini.</td></tr>';
        } else {
            sudahTable.innerHTML = sudah.map(p => renderPresenceSudahRow(p, working_hours)).join('');
        }
    }

    if (belumTable) {
        if (belum.length === 0) {
            belumTable.innerHTML = '<tr><td colspan="5" class="text-center">Semua pegawai sudah absen hari ini.</td></tr>';
        } else {
            belumTable.innerHTML = belum.map(p => renderPresenceBelumRow(p)).join('');
        }
    }
}

function renderPresenceSudahRow(p, working_hours = null) {
    const initial = p.nama_lengkap.substring(0, 2).toUpperCase();
    const sch_m = (p.sch_masuk || (working_hours ? working_hours.jam_masuk : '08:00')).substring(0, 5);
    const sch_p = (p.sch_pulang || (working_hours ? working_hours.jam_pulang : '16:00')).substring(0, 5);

    let badgeClass = 'bg-green';
    const statusLower = p.status_kehadiran.toLowerCase();
    if (statusLower.includes('terlambat')) badgeClass = 'bg-red';
    if (statusLower.includes('dinas')) badgeClass = 'bg-blue';

    return `
        <tr>
            <td>
                <div style="display: flex; align-items: center; gap: 10px;">
                    <div class="avatar-circle" style="width: 30px; height: 30px; font-size: 0.7rem; background: #e4f1ef; color: #14544f;">
                        ${initial}
                    </div>
                    <div style="line-height: 1.2;">
                        <div style="font-weight: 600; font-size: 0.8rem;">${p.nama_lengkap}</div>
                        <div style="font-size: 0.65rem; color: #888;">${p.kategori_jam_kantor || 'Jam Reguler'} - ${p.unit_utama || ''}</div>
                    </div>
                </div>
            </td>
            <td data-label="Jam Masuk">${p.jam_masuk}<br><small style="color: #888;">Sch: ${sch_m}</small></td>
            <td data-label="Jam Pulang">${p.jam_pulang || '-- : -- : --'}<br><small style="color: #888;">Sch: ${sch_p}</small></td>
            <td class="hide-mobile" data-label="Mesin / Lokasi">
                <div style="font-size: 0.75rem;">
                    <div><i class="fas fa-sign-in-alt" style="color: #4caf50; width: 14px;"></i> ${p.mesin_masuk || (p.is_koreksi == '1' ? 'Manual (Koreksi)' : 'Mesin Fingerspot')}</div>
                    <div style="margin-top: 3px; color: #888;"><i class="fas fa-sign-out-alt" style="color: #f44336; width: 14px;"></i> ${p.mesin_pulang || (p.is_koreksi == '1' ? 'Manual (Koreksi)' : (p.jam_pulang ? 'Mesin Fingerspot' : '-'))}</div>
                </div>
            </td>
            <td class="text-center hide-mobile" data-label="Status">
                <span class="badge ${badgeClass}">${p.status_kehadiran}</span>
            </td>
            <td class="text-center" data-label="Aksi Koreksi">
                <div style="display: flex; gap: 5px; justify-content: center;">
                    ${window.USER_ROLE !== 'viewer' ? `
                    <button class="action-btn btn-edit" title="Koreksi Manual" onclick="openPresenceModal(${JSON.stringify(p).replace(/"/g, '&quot;')})"><i class="fas fa-pencil-square"></i></button>
                    <button class="action-btn btn-delete" style="background: #ffebee; color: #ef5350;" title="Hapus Kehadiran" onclick="deletePresence(${p.id_presensi}, '${p.nama_lengkap}')">
                        <i class="fas fa-trash-alt"></i>
                    </button>
                    ` : '<span style="color:#bbb;font-size:0.75rem;">-</span>'}
                </div>
            </td>
        </tr>
    `;
}

function renderPresenceBelumRow(p) {
    const initial = p.nama_lengkap.substring(0, 2).toUpperCase();
    return `
        <tr>
            <td>
                <div style="display: flex; align-items: center; gap: 10px;">
                    <div class="avatar-circle" style="width: 30px; height: 30px; font-size: 0.7rem; background: #f5f5f5; color: #999;">
                        ${initial}
                    </div>
                    <div style="line-height: 1.2;">
                        <div style="font-weight: 600; font-size: 0.8rem;">${p.nama_lengkap}</div>
                        <div style="font-size: 0.65rem; color: #888;">NIP: ${p.nip}</div>
                    </div>
                </div>
            </td>
            <td class="hide-mobile" data-label="Unit Kerja">${p.unit_utama || 'Unit'}</td>
            <td class="hide-mobile" data-label="Kategori Jam">${p.nama_jam_kerja || '-'}</td>
            <td data-label="Status Hari Ini"><span class="badge" style="background: #f5f5f5; color: #999;">Belum Masuk</span></td>
            <td class="text-center" data-label="Kirim Pengingat">
                <div style="display: flex; gap: 5px; justify-content: flex-start;">
                    ${window.USER_ROLE !== 'viewer' ? `
                    <button class="action-btn" style="background: #e4f1ef; color: #14544f;" title="Kirim WA Pengingat" onclick="sendWANudge('${p.nama_lengkap}', '${p.unit_utama || 'Unit'}', '${p.wa || ''}')"><i class="fab fa-whatsapp"></i></button>
                    <button class="action-btn btn-edit" title="Input Manual" onclick="openPresenceModal(${JSON.stringify(p).replace(/"/g, '&quot;')})"><i class="fas fa-plus"></i></button>
                    ` : '<span style="color:#bbb;font-size:0.75rem;">-</span>'}
                </div>
            </td>
        </tr>
    `;
}
function updateRowStyle(checkbox, id) {
    const row = checkbox.closest('tr');
    const inputs = row.querySelectorAll('input[type=time]');
    const label = document.getElementById('label-libur-' + id);

    if (checkbox.checked) {
        row.style.background = '#fff9f9';
        inputs.forEach(i => i.disabled = true);
        if (label) label.innerHTML = '<span style="color:#e53935">Libur</span>';
    } else {
        row.style.background = '';
        inputs.forEach(i => i.disabled = false);
        if (label) label.innerHTML = '<span style="color:#43a047">Masuk</span>';
    }
}

function savePresensiSettings() {
    const form = document.getElementById('form-presensi-setting');
    const formData = new FormData(form);

    showLoading();
    fetch(getBaseUrl() + 'index.php?url=dashboard/save_presensi_settings', {
        method: 'POST',
        body: formData
    })
        .then(res => res.json())
        .then(res => {
            hideLoading();
            if (res.success) {
                showAlert('Berhasil', res.message, 'success');
            } else {
                showAlert('Gagal', res.message || 'Gagal menyimpan pengaturan.', 'error');
            }
        })
        .catch(err => {
            hideLoading();
            console.error('Save settings error:', err);
            showAlert('Error', 'Terjadi kesalahan sistem.', 'error');
        });
}

// ============================================================
// IZIN & CUTI LOGIC (AUTO-GENERATED)
// ============================================================

function loadIzinList() {
    // Collect Admin/Operator Filters
    const start = document.getElementById('filter-izin-start')?.value || '';
    const end = document.getElementById('filter-izin-end')?.value || '';
    const statusAdmin = document.getElementById('filter-izin-status')?.value || '';
    const jenisAdmin = document.getElementById('filter-izin-jenis')?.value || '';
    const search = document.getElementById('filter-izin-search')?.value || '';

    // Collect User specific filters (if exists)
    const statusUser = document.getElementById('user-filter-izin-status')?.value || '';
    const jenisUser = document.getElementById('user-filter-izin-jenis')?.value || '';

    // Final Status: prefer User filter if we're on user page, else Admin filter
    const status = statusUser || statusAdmin;
    const jenisParam = document.getElementById('user-filter-izin-jenis') ? jenisUser : jenisAdmin;

    const query = `&start_date=${start}&end_date=${end}&status=${status}&search=${encodeURIComponent(search)}&jenis_izin=${encodeURIComponent(jenisParam)}`;

    fetch(getBaseUrl() + 'index.php?url=dashboard/get_izin_list' + query)
        .then(res => res.json())
        .then(res => {
            if (res.success && res.data) {
                const tbodyAdmin = document.getElementById('tbody-izin-admin');
                const tbodyUser = document.getElementById('tbody-user-izin');

                if (tbodyAdmin) renderIzinTable(res.data);
                if (tbodyUser) renderUserIzinTable(res.data);
            }
        });
}

function loadAdminCutiList() {
    const start = document.getElementById('filter-cuti-start')?.value || '';
    const end = document.getElementById('filter-cuti-end')?.value || '';
    const status = document.getElementById('filter-cuti-status')?.value || '';
    const search = document.getElementById('filter-cuti-search')?.value || '';

    const query = `&start_date=${start}&end_date=${end}&status=${status}&search=${search}&jenis_izin=Cuti`;

    fetch(getBaseUrl() + 'index.php?url=dashboard/get_izin_list' + query)
        .then(res => res.json())
        .then(res => {
            if (res.success && res.data) {
                renderAdminCutiTable(res.data);
            }
        });
}

function renderAdminCutiTable(data) {
    const tbody = document.getElementById('tbody-cuti-admin');
    if (!tbody) return;

    if (!window.izinDataMap) window.izinDataMap = {};

    if (data.length === 0) {
        tbody.innerHTML = '<tr><td colspan="5" class="text-center" style="padding: 20px; color: #999;">Belum ada pengajuan cuti pegawai.</td></tr>';
        return;
    }

    tbody.innerHTML = data.map(item => {
        window.izinDataMap[item.id_izin] = item;

        let statusBadge = 'bg-yellow';
        if (item.status === 'Approved') statusBadge = 'bg-green';
        if (item.status === 'Rejected') statusBadge = 'bg-red';

        let diffDays = '-';
        let numDays = 0;
        if (item.tgl_mulai && item.tgl_selesai) {
            const d1 = new Date(item.tgl_mulai);
            const d2 = new Date(item.tgl_selesai);
            numDays = Math.ceil(Math.abs(d2 - d1) / (1000 * 60 * 60 * 24)) + 1;
            diffDays = numDays + ' Hari';
        }

        const currentSaldo = item.sisa_cuti !== undefined ? parseInt(item.sisa_cuti) : 12;
        let saldoNote = '';

        if (item.status === 'Approved') {
            saldoNote = `<div style="font-size: 0.68rem; color: #14544f; font-weight: 600; margin-top: 3px;"><i class="fas fa-check-circle"></i> Berkurang ${numDays} Hari</div>`;
        } else if (item.status === 'Pending') {
            const afterApprove = Math.max(0, currentSaldo - numDays);
            saldoNote = `<div style="font-size: 0.68rem; color: #e65100; font-weight: 600; margin-top: 3px;"><i class="fas fa-arrow-down"></i> Sisa jadi ${afterApprove} Hari jika disetujui</div>`;
        } else {
            saldoNote = `<div style="font-size: 0.68rem; color: #888; margin-top: 3px;">(Saldo tidak berkurang)</div>`;
        }

        return `
            <tr>
                <td>
                    <div style="display: flex; align-items: center; gap: 10px;">
                        <div class="avatar-circle" style="width: 32px; height: 32px; font-size: 0.75rem; background: #f3e5f5; color: #7b1fa2; font-weight: bold; display: flex; align-items: center; justify-content: center; border-radius: 50%;">
                            ${(item.nama_lengkap || '??').substring(0, 2).toUpperCase()}
                        </div>
                        <div style="line-height: 1.2;">
                            <div style="font-weight: 600; font-size: 0.82rem; color: #333;">${item.nama_lengkap}</div>
                            <div style="font-size: 0.7rem; color: #888;">NIP: ${item.nip || '-'}</div>
                        </div>
                    </div>
                </td>
                <td>
                    <div style="font-weight: 600; font-size: 0.8rem; color: #333;">${item.tgl_mulai} s/d ${item.tgl_selesai}</div>
                    <div style="font-size: 0.7rem; color: #7b1fa2; font-weight: 600;"><i class="fas fa-calendar-day"></i> ${diffDays}</div>
                </td>
                <td class="text-center">
                    <span style="font-size: 0.85rem; font-weight: 700; color: #0d3b38;">${currentSaldo}</span> <span style="font-size: 0.72rem; color: #888;">/ 12 Hari</span>
                    ${saldoNote}
                </td>
                <td class="text-center"><span class="badge ${statusBadge}">${item.status}</span></td>
                <td class="text-center">
                    <div style="display: flex; gap: 5px; justify-content: center; align-items: center;">
                        <button type="button" class="action-btn" style="background: #f3e5f5; color: #7b1fa2; border: 1px solid #e1bee7;" title="Lihat Detail" onclick="openIzinDetailModal(${item.id_izin}, 'cuti', window.USER_ROLE === 'viewer')">
                            <i class="fas fa-eye"></i>
                        </button>
                        ${item.status === 'Approved' ? `
                        <button type="button" class="action-btn" style="background: #e4f1ef; color: #14544f; border: 1px solid #c8e6c9;" title="Generate Surat Cuti" onclick="openGenerateSurat(${item.id_izin})">
                            <i class="fas fa-print"></i>
                        </button>
                        ` : ''}
                        ${window.USER_ROLE !== 'viewer' ? `
                        <button type="button" class="action-btn btn-edit" title="Edit Pengajuan Cuti" onclick="openAdminEditIzinModal(${item.id_izin})">
                            <i class="fas fa-edit"></i>
                        </button>
                        <button type="button" class="action-btn btn-delete" style="background: #ffebee; color: #ef5350;" title="Hapus Pengajuan Cuti" onclick="deleteIzinAdmin(${item.id_izin}, 'cuti')">
                            <i class="fas fa-trash-alt"></i>
                        </button>
                        ` : ''}
                    </div>
                </td>
            </tr>
        `;
    }).join('');
}

function renderIzinTable(data) {
    const tbody = document.getElementById('tbody-izin-admin');
    if (!tbody) return;

    if (data.length === 0) {
        tbody.innerHTML = '<tr><td colspan="5" class="text-center">Belum ada pengajuan izin atau cuti.</td></tr>';
        return;
    }

    // Cache data pengajuan izin ke memori agar mudah diakses pop up
    if (!window.izinDataMap) window.izinDataMap = {};
    data.forEach(item => {
        window.izinDataMap[item.id_izin] = item;
    });

    tbody.innerHTML = data.map(item => {
        let statusBadge = 'bg-yellow';
        if (item.status === 'Approved') statusBadge = 'bg-green';
        if (item.status === 'Rejected') statusBadge = 'bg-red';

        const isCuti = (item.jenis_izin || '').toLowerCase().includes('cuti');
        const jenisLabel = isCuti ? 'Cuti' : 'Izin';
        const jenisStyle = isCuti
            ? 'background: #f3e8ff; color: #7e22ce; border: 1px solid #e9d5ff;'
            : 'background: #dbeafe; color: #0369a1; border: 1px solid #bfdbfe;';

        return `
            <tr>
                <td>
                    <div style="display: flex; align-items: center; gap: 10px;">
                        <div class="avatar-circle" style="width: 30px; height: 30px; font-size: 0.7rem;">${(item.nama_lengkap || '??').substring(0, 2).toUpperCase()}</div>
                        <div style="line-height: 1.2;">
                            <div style="font-weight: 600; font-size: 0.8rem;">${item.nama_lengkap}</div>
                            <div style="font-size: 0.65rem; color: #888;">NIP: ${item.nip}</div>
                        </div>
                    </div>
                </td>
                <td class="text-center" data-label="Jenis Pengajuan">
                    <span class="badge" style="${jenisStyle}">${jenisLabel}</span>
                </td>
                <td>
                    <div style="font-weight: 600; font-size: 0.8rem;">${item.tgl_mulai} s/d ${item.tgl_selesai}</div>
                </td>
                <td class="text-center"><span class="badge ${statusBadge}">${item.status}</span></td>
                <td class="text-center">
                    <div style="display: flex; gap: 5px; justify-content: center; align-items: center;">
                        <button type="button" class="action-btn" style="background: #e4f1ef; color: #14544f; border: 1px solid #bbdefb;" title="Lihat Detail" onclick="openIzinDetailModal(${item.id_izin}, 'izin', window.USER_ROLE === 'viewer')">
                            <i class="fas fa-eye"></i>
                        </button>
                        ${item.status === 'Approved' ? `
                        <button type="button" class="action-btn" style="background: #e4f1ef; color: #14544f; border: 1px solid #c8e6c9;" title="Generate Surat Izin" onclick="openGenerateSurat(${item.id_izin})">
                            <i class="fas fa-print"></i>
                        </button>
                        ` : ''}
                        ${window.USER_ROLE !== 'viewer' ? `
                        <button type="button" class="action-btn btn-edit" title="Edit Pengajuan Izin" onclick="openAdminEditIzinModal(${item.id_izin})">
                            <i class="fas fa-edit"></i>
                        </button>
                        <button type="button" class="action-btn btn-delete" style="background: #ffebee; color: #ef5350;" title="Hapus Pengajuan Izin" onclick="deleteIzinAdmin(${item.id_izin}, 'izin')">
                            <i class="fas fa-trash-alt"></i>
                        </button>
                        ` : ''}
                    </div>
                </td>
            </tr>
        `;
    }).join('');
}

function getPublicAssetUrl(relativePath) {
    if (!relativePath) return '#';
    if (/^https?:\/\//i.test(relativePath)) return encodeURI(relativePath);
    let base = getBaseUrl();
    let cleanPath = String(relativePath).replace(/^\/+/, '');
    if (base.endsWith('/public/') || cleanPath.startsWith('public/')) {
        return encodeURI(base + cleanPath);
    }
    return encodeURI(base + 'public/' + cleanPath);
}

function switchIzinModalPage(page) {
    ['diajukan', 'atasan', 'ketua'].forEach(p => {
        const pageEl = document.getElementById('izin-page-' + p);
        const tabEl = document.getElementById('izin-tab-' + p);
        const isActive = (p === page);
        if (pageEl) pageEl.style.display = isActive ? 'block' : 'none';
        if (tabEl) {
            tabEl.style.background = isActive ? '#ffffff' : 'transparent';
            tabEl.style.boxShadow = isActive ? '0 3px 10px rgba(13,59,56,0.10)' : 'none';
            tabEl.style.borderRadius = '9px';
            tabEl.style.transform = isActive ? 'translateY(-1px)' : 'none';
        }
    });
}

function openIzinDetailModal(idIzin, listType = 'izin', isUser = false, initialPage = null) {
    if (!window.izinDataMap || !window.izinDataMap[idIzin]) return;
    const item = window.izinDataMap[idIzin];

    const isCuti = listType === 'cuti' || (item.jenis_izin && item.jenis_izin.toLowerCase().indexOf('cuti') > -1);
    const isUserView = isUser || window.USER_ROLE === 'viewer' || !document.getElementById('tbody-izin-admin');

    // Dynamic Header Title & Color
    const modalHeader = document.querySelector('#izinViewModal .modal-header');
    if (modalHeader) {
        if (isCuti) {
            modalHeader.style.background = 'linear-gradient(135deg, #ab47bc 0%, #7b1fa2 100%)';
            modalHeader.querySelector('h4').innerHTML = isUserView
                ? '<i class="fas fa-umbrella-beach"></i> Detail Pengajuan Cuti Anda'
                : '<i class="fas fa-umbrella-beach"></i> Detail Validasi Pengajuan Cuti';
        } else {
            modalHeader.style.background = 'linear-gradient(135deg, #14544f 0%, #0d3b38 100%)';
            modalHeader.querySelector('h4').innerHTML = isUserView
                ? '<i class="fas fa-file-signature"></i> Detail Pengajuan Izin Anda'
                : '<i class="fas fa-file-signature"></i> Detail Validasi Pengajuan Izin';
        }
    }

    // 1. Avatar, Nama & NIP (sembunyikan di role user agar ringkas)
    const avatar = document.getElementById('view-izin-avatar');
    const nama = document.getElementById('view-izin-nama');
    const nip = document.getElementById('view-izin-nip');
    const userHeaderRow = avatar ? avatar.parentElement : null;
    const userRow = document.getElementById('view-izin-user-row');
    if (isUserView) {
        if (userRow) userRow.style.display = 'none';
    } else {
        if (userRow) userRow.style.display = 'flex';
        if (avatar) { avatar.style.display = 'flex'; avatar.innerText = (item.nama_lengkap || '??').substring(0, 2).toUpperCase(); }
        if (nama) { nama.style.display = 'block'; nama.innerText = item.nama_lengkap || '-'; }
        if (nip) {
            nip.style.display = 'block';
            let nipText = 'NIP: ' + (item.nip || '-');
            if (isCuti && item.sisa_cuti !== undefined) {
                nipText += ` &bull; Sisa Saldo: <strong>${item.sisa_cuti}</strong> / 12 Hari`;
            }
            nip.innerHTML = nipText;
        }
        if (userHeaderRow) userHeaderRow.style.justifyContent = 'flex-start';
    }

    // 2. Status Badge & 3-Page Workflow Tabs
    const statusContainer = document.getElementById('view-izin-status-badge');
    if (statusContainer) {
        let badgeClass = 'bg-yellow';
        if (item.status === 'Approved') badgeClass = 'bg-green';
        if (item.status === 'Rejected') badgeClass = 'bg-red';
        statusContainer.innerHTML = `<span class="badge ${badgeClass}" style="font-size: 0.75rem; padding: 4px 10px;">${item.status}</span>`;
    }

    const step = parseInt(item.approval_step || 1);
    const isDone = item.status === 'Approved';
    const isRej = item.status === 'Rejected';
    const atasanName = (window.izinApprovers && window.izinApprovers.atasan) ? window.izinApprovers.atasan : 'Atasan Langsung';
    const ketuaName = (window.izinApprovers && window.izinApprovers.ketua) ? window.izinApprovers.ketua : 'Ketua';

    const s1Bg = '#0d3b38';
    const s2Bg = isDone || step >= 2 ? '#0d3b38' : (isRej ? '#c62828' : '#e4f1ef');
    const s2Col = (isDone || step >= 2 || isRej) ? '#fff' : '#0d3b38';
    const s3Bg = isDone ? '#0d3b38' : (isRej && step >= 2 ? '#c62828' : '#e4f1ef');
    const s3Col = (isDone || (isRej && step >= 2)) ? '#fff' : '#0d3b38';

    const wfEl = document.getElementById('view-izin-workflow');
    if (wfEl) {
        wfEl.style.display = 'grid';
        wfEl.style.gridTemplateColumns = 'repeat(3, 1fr)';
        wfEl.style.gap = '6px';
        wfEl.innerHTML = `
            <button type="button" id="izin-tab-diajukan" onclick="switchIzinModalPage('diajukan')" style="border:none;cursor:pointer;text-align:center;padding:6px 4px;background:transparent;">
                <div style="width:20px;height:20px;border-radius:50%;background:${s1Bg};color:#fff;font-size:0.65rem;font-weight:700;display:inline-flex;align-items:center;justify-content:center;"><i class="fas fa-check"></i></div>
                <div style="font-size:0.68rem;font-weight:700;color:#0d3b38;margin-top:3px;">Diajukan</div>
            </button>
            <button type="button" id="izin-tab-atasan" onclick="switchIzinModalPage('atasan')" style="border:none;cursor:pointer;text-align:center;padding:6px 4px;background:transparent;">
                <div style="width:20px;height:20px;border-radius:50%;background:${s2Bg};color:${s2Col};font-size:0.65rem;font-weight:700;display:inline-flex;align-items:center;justify-content:center;">${(isDone || step >= 2) ? '<i class="fas fa-check"></i>' : '2'}</div>
                <div style="font-size:0.68rem;font-weight:700;color:#334;margin-top:3px;">Atasan</div>
            </button>
            <button type="button" id="izin-tab-ketua" onclick="switchIzinModalPage('ketua')" style="border:none;cursor:pointer;text-align:center;padding:6px 4px;background:transparent;">
                <div style="width:20px;height:20px;border-radius:50%;background:${s3Bg};color:${s3Col};font-size:0.65rem;font-weight:700;display:inline-flex;align-items:center;justify-content:center;">${isDone ? '<i class="fas fa-check"></i>' : '3'}</div>
                <div style="font-size:0.68rem;font-weight:700;color:#334;margin-top:3px;">Ketua</div>
            </button>
        `;
    }

    const renderStagePage = (roleTitle, personName, stageStatus, statusTone, iconCls) => {
        const toneMap = {
            done: { bg: '#dcf5e6', color: '#146c43', border: '#bbf7d0', icon: 'fa-circle-check' },
            wait: { bg: '#fef3c7', color: '#b45309', border: '#fde68a', icon: 'fa-clock' },
            rej:  { bg: '#fee2e2', color: '#b91c1c', border: '#fecaca', icon: 'fa-circle-xmark' },
            idle: { bg: '#f1f5f9', color: '#64748b', border: '#e2e8f0', icon: 'fa-hourglass-start' }
        };
        const t = toneMap[statusTone] || toneMap.idle;
        return `
        <div style="display:flex;flex-direction:column;gap:12px;">
            <div style="background:linear-gradient(135deg,#f4fbf9 0%,#ffffff 100%);padding:14px;border-radius:12px;border:1px solid #d9ebe6;display:flex;align-items:center;gap:12px;">
                <div style="width:42px;height:42px;border-radius:11px;background:#0d3b38;color:#fff;display:flex;align-items:center;justify-content:center;font-size:1rem;flex-shrink:0;">
                    <i class="fas ${iconCls}"></i>
                </div>
                <div style="min-width:0;flex:1;">
                    <div style="color:#5f7a76;font-size:0.7rem;font-weight:600;margin-bottom:2px;">${roleTitle}</div>
                    <div style="font-weight:700;font-size:0.95rem;color:#0d3b38;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">${personName}</div>
                </div>
            </div>

            <div style="background:#f8fbfa;padding:13px 14px;border-radius:12px;border:1px solid #e6efed;">
                <div style="color:#6b7b79;font-size:0.7rem;font-weight:600;margin-bottom:4px;">Info Perizinan</div>
                <div style="font-weight:700;font-size:0.88rem;color:#14544f;">${item.jenis_izin || '-'}</div>
                <div style="font-size:0.78rem;color:#546e6a;margin-top:4px;display:flex;align-items:center;gap:6px;">
                    <i class="fas fa-calendar-day" style="color:#14544f;"></i>
                    <span>${item.tgl_mulai || '-'} s/d ${item.tgl_selesai || '-'}</span>
                </div>
            </div>

            <div style="background:#fff;padding:13px 14px;border-radius:12px;border:1px solid #e6efed;display:flex;justify-content:space-between;align-items:center;gap:10px;">
                <span style="color:#6b7b79;font-size:0.76rem;font-weight:600;">Status</span>
                <span style="display:inline-flex;align-items:center;gap:6px;background:${t.bg};color:${t.color};border:1px solid ${t.border};padding:5px 12px;border-radius:999px;font-size:0.76rem;font-weight:700;">
                    <i class="fas ${t.icon}"></i> ${stageStatus}
                </span>
            </div>
        </div>
        `;
    };

    const atasanStatusText = isDone || step >= 2 ? 'Disetujui' : (isRej ? 'Ditolak' : 'Menunggu Persetujuan');
    const atasanTone = (isDone || step >= 2) ? 'done' : (isRej ? 'rej' : 'wait');

    const ketuaStatusText = isDone ? 'Disetujui' : (isRej && step >= 2 ? 'Ditolak' : (step >= 2 ? 'Menunggu Persetujuan' : 'Menunggu Atasan'));
    const ketuaTone = isDone ? 'done' : ((isRej && step >= 2) ? 'rej' : (step >= 2 ? 'wait' : 'idle'));

    const pageAtasan = document.getElementById('izin-page-atasan');
    if (pageAtasan) pageAtasan.innerHTML = renderStagePage('Atasan Langsung', item.approved_atasan_by || atasanName, atasanStatusText, atasanTone, 'fa-user-tie');

    const pageKetua = document.getElementById('izin-page-ketua');
    if (pageKetua) pageKetua.innerHTML = renderStagePage('Ketua STITMA', item.approved_ketua_by || ketuaName, ketuaStatusText, ketuaTone, 'fa-user-shield');

    const defaultNextPage = isDone ? 'ketua' : (step >= 2 ? 'ketua' : 'atasan');
    switchIzinModalPage(initialPage || defaultNextPage);

    // 3. Jenis Izin
    const jenis = document.getElementById('view-izin-jenis');
    if (jenis) jenis.innerText = item.jenis_izin || '-';

    // 4. Rentang Tanggal & Durasi Hari
    const rentang = document.getElementById('view-izin-rentang');
    if (rentang) rentang.innerText = `${item.tgl_mulai} s/d ${item.tgl_selesai}`;

    const durasiHari = document.getElementById('view-izin-durasi-hari');
    let diffDaysNum = 0;
    if (durasiHari) {
        if (item.tgl_mulai && item.tgl_selesai) {
            const d1 = new Date(item.tgl_mulai);
            const d2 = new Date(item.tgl_selesai);
            const diffTime = Math.abs(d2 - d1);
            diffDaysNum = Math.ceil(diffTime / (1000 * 60 * 60 * 24)) + 1;
            durasiHari.innerText = `${diffDaysNum} Hari Kalender`;
        } else {
            durasiHari.innerText = '-';
        }
    }

    // Tampilkan Informasi Saldo Cuti di Modal (Khusus Pengajuan Cuti)
    const cutiSaldoBox = document.getElementById('view-cuti-saldo-box');
    if (cutiSaldoBox) {
        if (isCuti && item.sisa_cuti !== undefined) {
            const currentSaldo = parseInt(item.sisa_cuti);
            const afterApprove = Math.max(0, currentSaldo - diffDaysNum);

            cutiSaldoBox.style.display = 'block';
            if (item.status === 'Pending') {
                cutiSaldoBox.innerHTML = `
                    <div style="background: #f3e5f5; border: 1px solid #e1bee7; border-radius: 8px; padding: 10px 14px;">
                        <div style="display: flex; justify-content: space-between; align-items: center; font-size: 0.82rem; margin-bottom: 6px;">
                            <span style="color: #6a1b9a; font-weight: 600;"><i class="fas fa-umbrella-beach"></i> Saldo Cuti Saat Ini:</span>
                            <strong style="color: #6a1b9a; font-size: 0.95rem;">${currentSaldo} / 12 Hari</strong>
                        </div>
                        <div style="display: flex; justify-content: space-between; align-items: center; font-size: 0.8rem; color: #14544f; border-top: 1px dashed #ce93d8; padding-top: 6px;">
                            <span><i class="fas fa-arrow-down"></i> Saldo Jika Disetujui (-${diffDaysNum} Hari):</span>
                            <strong style="font-size: 0.95rem; color: #14544f;">${afterApprove} / 12 Hari</strong>
                        </div>
                    </div>
                `;
            } else if (item.status === 'Approved') {
                cutiSaldoBox.innerHTML = `
                    <div style="background: #e4f1ef; border: 1px solid #c8e6c9; border-radius: 8px; padding: 10px 14px;">
                        <div style="display: flex; justify-content: space-between; align-items: center; font-size: 0.82rem;">
                            <span style="color: #14544f; font-weight: 600;"><i class="fas fa-check-circle"></i> Sisa Saldo Cuti Pegawai:</span>
                            <strong style="color: #14544f; font-size: 0.95rem;">${currentSaldo} / 12 Hari</strong>
                        </div>
                        <div style="font-size: 0.72rem; color: #555; margin-top: 4px;">
                            *Pengajuan cuti ${diffDaysNum} hari ini telah disetujui dan saldo cuti pegawai berkurang.
                        </div>
                    </div>
                `;
            } else {
                cutiSaldoBox.innerHTML = `
                    <div style="background: #fafafa; border: 1px solid #eee; border-radius: 8px; padding: 10px 14px;">
                        <div style="display: flex; justify-content: space-between; align-items: center; font-size: 0.82rem;">
                            <span style="color: #666; font-weight: 600;"><i class="fas fa-times-circle"></i> Sisa Saldo Cuti Pegawai:</span>
                            <strong style="color: #444; font-size: 0.95rem;">${currentSaldo} / 12 Hari</strong>
                        </div>
                        <div style="font-size: 0.72rem; color: #888; margin-top: 4px;">
                            *Pengajuan cuti ditolak sehingga saldo cuti tidak berkurang.
                        </div>
                    </div>
                `;
            }
        } else {
            cutiSaldoBox.style.display = 'none';
        }
    }

    // 5. Keterangan
    const ket = document.getElementById('view-izin-keterangan');
    if (ket) {
        ket.innerHTML = item.keterangan ? item.keterangan : '<em style="color: #999;">Tidak ada catatan/keterangan tambahan.</em>';
    }

    // 6. Berkas Lampiran
    const lampContainer = document.getElementById('view-izin-lampiran-container');
    if (lampContainer) {
        if (item.file_lampiran) {
            const fileUrl = getPublicAssetUrl(item.file_lampiran);
            const fileName = item.file_lampiran.split('/').pop();
            const isImg = /\.(jpg|jpeg|png|gif|webp)$/i.test(fileName);
            const iconClass = isImg ? 'fa-file-image' : 'fa-file-pdf';
            const iconColor = isImg ? '#14544f' : '#e53935';
            const imgPreview = isImg ? `<div style="margin-top: 10px; text-align: center; background: #fff; padding: 6px; border: 1px solid #e0e0e0; border-radius: 6px;"><a href="${fileUrl}" target="_blank" rel="noopener noreferrer"><img src="${fileUrl}" alt="Preview Lampiran" style="max-width: 100%; max-height: 220px; border-radius: 4px; object-fit: contain;" onerror="this.parentElement.parentElement.style.display='none'"></a></div>` : '';

            lampContainer.innerHTML = `
                <div style="display: flex; align-items: center; justify-content: space-between; gap: 10px;">
                    <span style="font-size: 0.75rem; color: #444; word-break: break-all;">
                        <i class="fas ${iconClass}" style="color: ${iconColor}; margin-right: 6px; font-size: 0.85rem;"></i> ${fileName}
                    </span>
                    <a href="${fileUrl}" target="_blank" rel="noopener noreferrer" class="btn-save" style="background: #14544f; color: #fff; padding: 5px 12px; font-size: 0.75rem; border-radius: 4px; text-decoration: none; display: inline-flex; align-items: center; gap: 5px; white-space: nowrap;">
                        <i class="fas fa-external-link-alt"></i> Buka Berkas
                    </a>
                </div>
                ${imgPreview}
            `;
        } else {
            lampContainer.innerHTML = '<span style="font-size: 0.75rem; color: #999; font-style: italic;">Tidak ada berkas lampiran yang diunggah.</span>';
        }
    }

    // 7. Aksi Validasi (Approve / Reject)
    const actionBtns = document.getElementById('view-izin-action-buttons');
    if (actionBtns) {
        if (isUserView) {
            actionBtns.style.display = 'none';
            actionBtns.innerHTML = '';
        } else {
            actionBtns.style.display = 'flex';
            const typeParam = isCuti ? 'cuti' : 'izin';
            if (item.status === 'Pending') {
                actionBtns.innerHTML = `
                    <button type="button" class="btn-save" style="background: #c62828; color: #fff; padding: 7px 15px; font-size: 0.8rem; border-radius: 6px; border: none; cursor: pointer; display: flex; align-items: center; gap: 5px;" onclick="handleIzinAction(${item.id_izin}, 'Rejected', '${typeParam}')">
                        <i class="fas fa-times"></i> Tolak
                    </button>
                    <button type="button" class="btn-save" style="background: #14544f; color: #fff; padding: 7px 15px; font-size: 0.8rem; border-radius: 6px; border: none; cursor: pointer; display: flex; align-items: center; gap: 5px;" onclick="handleIzinAction(${item.id_izin}, 'Approved', '${typeParam}')">
                        <i class="fas fa-check"></i> Setujui (Approve)
                    </button>
                `;
            } else if (item.status === 'Approved') {
                actionBtns.innerHTML = `
                    <button type="button" class="btn-save" style="background: #fff; color: #c62828; border: 1px solid #c62828; padding: 6px 12px; font-size: 0.75rem; border-radius: 6px; cursor: pointer;" title="Batalkan Persetujuan dan Ubah ke Tolak" onclick="handleIzinAction(${item.id_izin}, 'Rejected', '${typeParam}')">
                        <i class="fas fa-times"></i> Batalkan & Tolak
                    </button>
                `;
            } else {
                actionBtns.innerHTML = `
                    <button type="button" class="btn-save" style="background: #fff; color: #14544f; border: 1px solid #14544f; padding: 6px 12px; font-size: 0.75rem; border-radius: 6px; cursor: pointer;" title="Ubah Status ke Setujui" onclick="handleIzinAction(${item.id_izin}, 'Approved', '${typeParam}')">
                        <i class="fas fa-check"></i> Ubah ke Setujui
                    </button>
                `;
            }
        }
    }

    const modal = document.getElementById('izinViewModal');
    if (modal) modal.style.display = 'flex';
}

function closeIzinDetailModal() {
    const modal = document.getElementById('izinViewModal');
    if (modal) modal.style.display = 'none';
}

function handleIzinAction(idIzin, status, listType = 'izin') {
    closeIzinDetailModal();
    updateIzinStatus(idIzin, status, listType);
}

function updateIzinFormPendingState() {
    const alertBox = document.getElementById('izin-pending-alert');
    const bannerBox = document.getElementById('user-izin-pending-banner');
    const btnSubmit = document.getElementById('btn-submit-izin');
    const btnTambah = document.getElementById('btn-tambah-izin');

    const hasPendingIzin = Boolean(window.hasPendingIzin);
    const reason = hasPendingIzin ? 'Anda masih memiliki pengajuan izin yang menunggu keputusan (Pending).' : '';

    if (bannerBox) bannerBox.style.display = hasPendingIzin ? 'flex' : 'none';
    if (alertBox) alertBox.style.display = hasPendingIzin ? 'flex' : 'none';

    if (btnSubmit) {
        btnSubmit.disabled = hasPendingIzin;
        btnSubmit.style.opacity = hasPendingIzin ? '0.6' : '1';
        btnSubmit.style.cursor = hasPendingIzin ? 'not-allowed' : 'pointer';
        btnSubmit.title = reason;
    }
    if (btnTambah) {
        btnTambah.disabled = hasPendingIzin;
        btnTambah.style.opacity = hasPendingIzin ? '0.6' : '1';
        btnTambah.style.cursor = hasPendingIzin ? 'not-allowed' : 'pointer';
        btnTambah.style.background = hasPendingIzin ? '#9e9e9e' : '';
        btnTambah.title = reason || 'Buat pengajuan izin baru';
    }
}

function updateCutiFormPendingState() {
    const alertBox = document.getElementById('cuti-pending-alert');
    const bannerBox = document.getElementById('user-cuti-pending-banner');
    const habisBanner = document.getElementById('user-cuti-habis-banner');
    const btnSubmit = document.getElementById('btn-submit-cuti');
    const btnTambah = document.getElementById('btn-tambah-cuti');
    const sisaCuti = (typeof window.userSisaCuti !== 'undefined') ? parseInt(window.userSisaCuti) : 12;

    const hasPendingCuti = Boolean(window.hasPendingCuti);
    const isDisabled = hasPendingCuti || sisaCuti <= 0;

    let reason = '';
    if (hasPendingCuti) {
        reason = 'Anda masih memiliki pengajuan cuti yang menunggu keputusan (Pending).';
    } else if (sisaCuti <= 0) {
        reason = 'Saldo cuti tahunan Anda telah habis (0 hari tersisa).';
    }

    if (bannerBox) bannerBox.style.display = hasPendingCuti ? 'flex' : 'none';
    if (habisBanner) habisBanner.style.display = (!hasPendingCuti && sisaCuti <= 0) ? 'flex' : 'none';
    if (alertBox) alertBox.style.display = hasPendingCuti ? 'flex' : 'none';

    if (btnSubmit) {
        btnSubmit.disabled = isDisabled;
        btnSubmit.style.opacity = isDisabled ? '0.6' : '1';
        btnSubmit.style.cursor = isDisabled ? 'not-allowed' : 'pointer';
        btnSubmit.title = reason;
    }
    if (btnTambah) {
        btnTambah.disabled = isDisabled;
        btnTambah.style.opacity = isDisabled ? '0.6' : '1';
        btnTambah.style.cursor = isDisabled ? 'not-allowed' : 'pointer';
        btnTambah.style.background = isDisabled ? '#9e9e9e' : '#ab47bc';
        btnTambah.title = reason || 'Ajukan cuti baru';
    }
}

function findDateConflicts(startVal, endVal) {
    const locked = window.userLockedDates || {};
    const conflicts = [];
    if (!startVal || !endVal) return conflicts;

    const start = new Date(startVal + 'T00:00:00');
    const end = new Date(endVal + 'T00:00:00');
    if (isNaN(start.getTime()) || isNaN(end.getTime()) || end < start) return conflicts;

    const curr = new Date(start);
    let safety = 0;
    while (curr <= end && safety < 366) {
        const y = curr.getFullYear();
        const m = String(curr.getMonth() + 1).padStart(2, '0');
        const d = String(curr.getDate()).padStart(2, '0');
        const dateStr = `${y}-${m}-${d}`;
        if (locked[dateStr]) {
            conflicts.push({ date: `${d}-${m}-${y}`, raw: dateStr, status: locked[dateStr] });
        }
        curr.setDate(curr.getDate() + 1);
        safety++;
    }
    return conflicts;
}

function validateIzinDates() {
    const startInput = document.getElementById('izin-tgl-mulai');
    const endInput = document.getElementById('izin-tgl-selesai');
    const alertBox = document.getElementById('izin-date-conflict-alert');
    const btnSubmit = document.getElementById('btn-submit-izin');
    if (!startInput || !endInput || !alertBox) return true;

    const startVal = startInput.value;
    const endVal = endInput.value;

    const now = new Date();
    const todayLocal = `${now.getFullYear()}-${String(now.getMonth() + 1).padStart(2, '0')}-${String(now.getDate()).padStart(2, '0')}`;
    startInput.min = todayLocal;
    endInput.min = startVal && startVal > todayLocal ? startVal : todayLocal;

    if (!startVal || !endVal) {
        alertBox.style.display = 'none';
        if (btnSubmit) {
            btnSubmit.disabled = Boolean(window.hasPendingIzin);
            btnSubmit.style.opacity = btnSubmit.disabled ? '0.6' : '1';
            btnSubmit.style.cursor = btnSubmit.disabled ? 'not-allowed' : 'pointer';
        }
        return true;
    }

    if (startVal < todayLocal) {
        alertBox.style.display = 'block';
        alertBox.innerHTML = '<i class="fas fa-ban"></i> Pengajuan izin tidak boleh berlaku surut (mundur). Tanggal mulai harus hari ini atau setelahnya!';
        if (btnSubmit) {
            btnSubmit.disabled = true;
            btnSubmit.style.opacity = '0.6';
            btnSubmit.style.cursor = 'not-allowed';
        }
        return false;
    }

    if (endVal < startVal) {
        alertBox.style.display = 'block';
        alertBox.innerHTML = '<i class="fas fa-exclamation-triangle"></i> Tanggal selesai tidak boleh lebih awal dari tanggal mulai!';
        if (btnSubmit) {
            btnSubmit.disabled = true;
            btnSubmit.style.opacity = '0.6';
            btnSubmit.style.cursor = 'not-allowed';
        }
        return false;
    }

    const conflicts = findDateConflicts(startVal, endVal);
    if (conflicts.length > 0) {
        const listStr = conflicts.map(c => `<strong>${c.date}</strong> (${c.status})`).join(', ');
        alertBox.style.display = 'block';
        alertBox.innerHTML = `<i class="fas fa-ban"></i> Tanggal berikut sudah terisi keputusan dan tidak dapat diajukan: ${listStr}. Silakan pilih tanggal lain.`;
        if (btnSubmit) {
            btnSubmit.disabled = true;
            btnSubmit.style.opacity = '0.6';
            btnSubmit.style.cursor = 'not-allowed';
        }
        return false;
    }

    alertBox.style.display = 'none';
    if (btnSubmit) {
        btnSubmit.disabled = Boolean(window.hasPendingIzin);
        btnSubmit.style.opacity = btnSubmit.disabled ? '0.6' : '1';
        btnSubmit.style.cursor = btnSubmit.disabled ? 'not-allowed' : 'pointer';
    }
    return true;
}

function renderUserIzinTable(data, targetId = 'tbody-user-izin') {
    const container = document.getElementById(targetId);
    if (!container) return;

    if (targetId === 'tbody-user-izin') {
        if (data.some(item => item.status === 'Pending')) {
            window.hasPendingIzin = true;
        }
        updateIzinFormPendingState();
    } else if (targetId === 'tbody-user-cuti') {
        if (data.some(item => item.status === 'Pending')) {
            window.hasPendingCuti = true;
        }
        updateCutiFormPendingState();
    }

    if (data.length === 0) {
        container.innerHTML = '<div style="text-align: center; color: #999; padding: 20px;">Belum ada riwayat pengajuan.</div>';
        return;
    }

    container.innerHTML = data.map(item => {
        if (!window.izinDataMap) window.izinDataMap = {};
        window.izinDataMap[item.id_izin] = item;

        let statusBadge = 'bg-yellow';
        if (item.status === 'Approved') statusBadge = 'bg-green';
        if (item.status === 'Rejected') statusBadge = 'bg-red';

        let dateDisplay = item.tgl_mulai === item.tgl_selesai ? item.tgl_mulai : `${item.tgl_mulai} - ${item.tgl_selesai}`;
        const isCuti = (item.jenis_izin && item.jenis_izin.toLowerCase().indexOf('cuti') > -1);
        const typeParam = isCuti ? 'cuti' : 'izin';

        return `
            <div style="padding: 12px; border: 1px solid #eee; border-radius: 8px; transition: all 0.2s ease;">
                <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 6px;">
                    <div>
                        <div style="font-weight: 700; font-size: 0.8rem; color: #333;">${item.jenis_izin}</div>
                        <div style="font-size: 0.68rem; color: #888;">
                            <i class="fas fa-calendar-alt" style="color: var(--primary); font-size: 0.65rem;"></i> ${dateDisplay}
                        </div>
                    </div>
                    <span class="badge ${statusBadge}" style="font-size: 0.6rem; flex-shrink: 0;">${item.status}</span>
                </div>
                <div style="font-size: 0.72rem; color: #555; margin-bottom: 8px; line-height: 1.3;">
                    ${item.keterangan || '-'}
                </div>
                <div style="display: flex; justify-content: flex-end; align-items: center; gap: 6px; border-top: 1px dashed #eee; padding-top: 8px;">
                    ${item.status === 'Approved' ? `
                    <button type="button" class="action-btn" style="background: #e4f1ef; color: #14544f; border: 1px solid #c8e6c9; padding: 3px 10px; font-size: 0.72rem; border-radius: 4px; display: inline-flex; align-items: center; gap: 5px; cursor: pointer;" title="Generate Surat (Cetak / Simpan PDF)" onclick="openGenerateSurat(${item.id_izin})">
                        <i class="fas fa-print"></i> Generate Surat
                    </button>
                    ` : ''}
                    <button type="button" class="action-btn" style="background: #e4f1ef; color: #14544f; border: 1px solid #bbdefb; padding: 3px 10px; font-size: 0.72rem; border-radius: 4px; display: inline-flex; align-items: center; gap: 5px; cursor: pointer;" title="Lihat Detail Pengajuan" onclick="openIzinDetailModal(${item.id_izin}, '${typeParam}', true)">
                        <i class="fas fa-eye"></i> Detail
                    </button>
                </div>
            </div>
        `;
    }).join('');
}

function openGenerateSurat(idIzin) {
    if (!idIzin) return;
    window.open(getBaseUrl() + 'index.php?url=dashboard/cetak_surat_izin/' + idIzin, '_blank', 'noopener');
}

function saveSuratSettings() {
    submitStandardForm('form-surat-setting', 'dashboard/save_surat_settings', {
        successMsg: 'Pengaturan Ketua Unit pada surat berhasil disimpan.'
    });
}

function loadUserIzinList() {
    const status = document.getElementById('user-filter-izin-status')?.value || '';
    const query = `&status=${status}&jenis_izin=Izin`;
    fetch(getBaseUrl() + 'index.php?url=dashboard/get_izin_list' + query)
        .then(res => res.json())
        .then(res => {
            if (res.success && res.data) {
                if (res.stats) {
                    if (typeof res.stats.has_pending_izin !== 'undefined') {
                        window.hasPendingIzin = Boolean(res.stats.has_pending_izin);
                    }
                    if (res.stats.locked_dates) {
                        window.userLockedDates = res.stats.locked_dates;
                    }
                    if (res.stats.today) {
                        const todayStatus = res.stats.today.status_kehadiran || '';
                        window.todayStatusText = todayStatus;
                        window.isIzinCutiToday = ['Izin', 'Sakit', 'Cuti'].includes(todayStatus);
                        const hasLog = (res.stats.today.jam_masuk && res.stats.today.jam_masuk !== '-- : --') || ['Hadir', 'Terlambat', 'Pulang Cepat', 'Dinas Luar'].includes(todayStatus);
                        window.isHadirToday = Boolean(hasLog);
                    }
                }
                renderUserIzinTable(res.data, 'tbody-user-izin');
                updateIzinFormPendingState();
            }
        });
}

function loadUserCutiList() {
    const status = document.getElementById('user-filter-cuti-status')?.value || '';
    const query = `&status=${status}&jenis_izin=Cuti`;
    fetch(getBaseUrl() + 'index.php?url=dashboard/get_izin_list' + query)
        .then(res => res.json())
        .then(res => {
            if (res.success && res.data) {
                if (res.stats) {
                    window.userSisaCuti = parseInt(res.stats.sisa_cuti) || 0;
                    if (typeof res.stats.has_pending_cuti !== 'undefined') {
                        window.hasPendingCuti = Boolean(res.stats.has_pending_cuti);
                    }
                    if (res.stats.locked_dates) {
                        window.userLockedDates = res.stats.locked_dates;
                    }
                    if (res.stats.today) {
                        const todayStatus = res.stats.today.status_kehadiran || '';
                        window.todayStatusText = todayStatus;
                        window.isIzinCutiToday = ['Izin', 'Sakit', 'Cuti'].includes(todayStatus);
                        const hasLog = (res.stats.today.jam_masuk && res.stats.today.jam_masuk !== '-- : --') || ['Hadir', 'Terlambat', 'Pulang Cepat', 'Dinas Luar'].includes(todayStatus);
                        window.isHadirToday = Boolean(hasLog);
                    }
                    const countCutiEl = document.getElementById('count-cuti');
                    if (countCutiEl) countCutiEl.innerText = `${res.stats.sisa_cuti}/${res.stats.max_cuti} Hari`;
                    const userSisaCutiVal = document.getElementById('user-sisa-cuti-val');
                    if (userSisaCutiVal) userSisaCutiVal.innerText = res.stats.sisa_cuti;
                    const headerSisaCuti = document.getElementById('user-header-sisa-cuti');
                    if (headerSisaCuti) headerSisaCuti.innerText = res.stats.sisa_cuti;
                }
                renderUserIzinTable(res.data, 'tbody-user-cuti');
                updateCutiFormPendingState();
            }
        });
}

function loadUserDinasLuarList() {
    const status = document.getElementById('user-filter-dl-status')?.value || '';
    const query = `&status=${status}&jenis_izin=Dinas Luar`;
    fetch(getBaseUrl() + 'index.php?url=dashboard/get_izin_list' + query)
        .then(res => res.json())
        .then(res => {
            if (res.success && res.data) {
                renderUserIzinTable(res.data, 'tbody-user-dinas-luar');
            }
        });
}

function submitIzinForm() {
    if (window.hasPendingIzin) {
        notify('Anda masih memiliki pengajuan izin yang berstatus Pending. Tunggu keputusan admin terlebih dahulu.', 'warning');
        return;
    }

    if (typeof validateIzinDates === 'function' && !validateIzinDates()) {
        notify('Tanggal yang dipilih sudah terisi keputusan atau tidak valid. Silakan pilih tanggal lain.', 'warning');
        return;
    }

    const form = document.getElementById('form-user-izin');
    if (!form) return;

    if (typeof form.checkValidity === 'function' && !form.checkValidity()) {
        form.reportValidity();
        return;
    }

    const formData = new FormData(form);
    const btn = document.getElementById('btn-submit-izin');

    if (btn) {
        btn.disabled = true;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Mengirim...';
    }

    fetch(getBaseUrl() + 'index.php?url=dashboard/submit_izin', {
        method: 'POST',
        body: formData
    })
        .then(res => {
            if (!res.ok) {
                return res.json().catch(() => {
                    throw new Error('Terjadi kesalahan pada server (Status: ' + res.status + ')');
                }).then(errData => {
                    throw new Error(errData.message || 'Gagal mengirim pengajuan.');
                });
            }
            return res.json();
        })
        .then(res => {
            if (res.success) {
                notify(res.message, 'success');
                const submittedJenis = form.querySelector('[name="jenis_izin"]')?.value || '';
                const submittedMulai = form.querySelector('[name="tgl_mulai"]')?.value || '';
                const submittedSelesai = form.querySelector('[name="tgl_selesai"]')?.value || '';
                const submittedKet = form.querySelector('[name="keterangan"]')?.value || '';
                form.reset();
                loadUserIzinList();
                if (typeof closeIzinModal === 'function') {
                    closeIzinModal();
                }
                if (!window.izinDataMap) window.izinDataMap = {};
                window.izinDataMap['latest'] = {
                    id_izin: 'latest',
                    jenis_izin: submittedJenis,
                    tgl_mulai: submittedMulai,
                    tgl_selesai: submittedSelesai,
                    keterangan: submittedKet,
                    status: 'Pending',
                    approval_step: 1
                };
                if (typeof openIzinDetailModal === 'function') {
                    openIzinDetailModal('latest', 'izin', true, 'atasan');
                }
            } else {
                notify(res.message, 'error');
            }
        })
        .catch(err => {
            notify(err.message || 'Terjadi kesalahan jaringan.', 'error');
        })
        .finally(() => {
            if (btn) {
                btn.disabled = false;
                btn.innerHTML = '<i class="fas fa-paper-plane"></i> Kirim Pengajuan';
            }
            updateIzinFormPendingState();
        });
}

function calcCutiDays() {
    const startInput = document.getElementById('cuti-tgl-mulai');
    const endInput = document.getElementById('cuti-tgl-selesai');
    const infoBox = document.getElementById('cuti-duration-info');
    const sisaCutiEl = document.getElementById('user-sisa-cuti-val');
    const btnSubmit = document.getElementById('btn-submit-cuti');

    if (!startInput || !endInput || !infoBox) return;

    const startVal = startInput.value;
    const endVal = endInput.value;

    const now = new Date();
    const todayLocal = `${now.getFullYear()}-${String(now.getMonth() + 1).padStart(2, '0')}-${String(now.getDate()).padStart(2, '0')}`;
    startInput.min = todayLocal;
    endInput.min = startVal && startVal > todayLocal ? startVal : todayLocal;

    if (!startVal || !endVal) {
        infoBox.style.display = 'none';
        return;
    }

    if (startVal < todayLocal) {
        infoBox.style.display = 'block';
        infoBox.style.background = '#ffebee';
        infoBox.style.border = '1px solid #ffcdd2';
        infoBox.style.color = '#c62828';
        infoBox.innerHTML = '<i class="fas fa-ban"></i> Pengajuan cuti tidak boleh berlaku surut (mundur). Tanggal mulai harus hari ini atau setelahnya!';
        if (btnSubmit) {
            btnSubmit.disabled = true;
            btnSubmit.style.opacity = '0.6';
            btnSubmit.style.cursor = 'not-allowed';
        }
        return;
    }

    const startDate = new Date(startVal + 'T00:00:00');
    const endDate = new Date(endVal + 'T00:00:00');
    const sisaCuti = sisaCutiEl ? parseInt(sisaCutiEl.innerText, 10) || 0 : 0;

    if (endDate < startDate) {
        infoBox.style.display = 'block';
        infoBox.style.background = '#ffebee';
        infoBox.style.border = '1px solid #ffcdd2';
        infoBox.style.color = '#c62828';
        infoBox.innerHTML = '<i class="fas fa-exclamation-triangle"></i> Tanggal selesai tidak boleh lebih awal dari tanggal mulai!';
        if (btnSubmit) btnSubmit.disabled = true;
        return;
    }

    const diffTime = endDate.getTime() - startDate.getTime();
    const diffDays = Math.round(diffTime / (1000 * 3600 * 24)) + 1;

    const conflicts = (typeof findDateConflicts === 'function') ? findDateConflicts(startVal, endVal) : [];

    infoBox.style.display = 'block';
    if (conflicts.length > 0) {
        const listStr = conflicts.map(c => `<strong>${c.date}</strong> (${c.status})`).join(', ');
        infoBox.style.background = '#ffebee';
        infoBox.style.border = '1px solid #ffcdd2';
        infoBox.style.color = '#c62828';
        infoBox.innerHTML = `
            <div style="display: flex; justify-content: space-between; align-items: center;">
                <span><i class="fas fa-ban"></i> Tanggal Bentrok Keputusan:</span>
                <strong style="font-size: 0.9rem;">${conflicts.length} Hari</strong>
            </div>
            <div style="margin-top: 4px; font-size: 0.75rem; color: #d32f2f;">
                Tanggal berikut sudah terisi keputusan dan tidak dapat diambil: ${listStr}. Silakan pilih tanggal lain.
            </div>
        `;
        if (btnSubmit) {
            btnSubmit.disabled = true;
            btnSubmit.style.opacity = '0.6';
            btnSubmit.style.cursor = 'not-allowed';
        }
    } else if (diffDays > sisaCuti) {
        infoBox.style.background = '#ffebee';
        infoBox.style.border = '1px solid #ffcdd2';
        infoBox.style.color = '#c62828';
        infoBox.innerHTML = `
            <div style="display: flex; justify-content: space-between; align-items: center;">
                <span><i class="fas fa-calendar-day"></i> Jumlah Hari Cuti yang Diambil:</span>
                <strong style="font-size: 0.95rem;">${diffDays} Hari</strong>
            </div>
            <div style="margin-top: 4px; font-size: 0.75rem; color: #d32f2f;">
                <i class="fas fa-times-circle"></i> Melebihi sisa saldo cuti Anda (${sisaCuti} hari).
            </div>
        `;
        if (btnSubmit) {
            btnSubmit.disabled = true;
            btnSubmit.style.opacity = '0.6';
            btnSubmit.style.cursor = 'not-allowed';
        }
    } else {
        infoBox.style.background = '#e4f1ef';
        infoBox.style.border = '1px solid #c8e6c9';
        infoBox.style.color = '#14544f';
        infoBox.innerHTML = `
            <div style="display: flex; justify-content: space-between; align-items: center;">
                <span><i class="fas fa-calendar-check"></i> Jumlah Hari Cuti yang Diambil:</span>
                <strong style="font-size: 0.95rem;">${diffDays} Hari</strong>
            </div>
            <div style="margin-top: 4px; font-size: 0.75rem; color: #555;">
                Sisa saldo setelah pengajuan: <strong>${sisaCuti - diffDays} Hari</strong>
            </div>
        `;
        if (btnSubmit) {
            const dis = Boolean(window.hasPendingCuti) || sisaCuti <= 0;
            btnSubmit.disabled = dis;
            btnSubmit.style.opacity = dis ? '0.6' : '1';
            btnSubmit.style.cursor = dis ? 'not-allowed' : 'pointer';
        }
    }
}

function submitUserCutiForm() {
    if (window.hasPendingCuti) {
        notify('Anda masih memiliki pengajuan cuti yang berstatus Pending. Tunggu keputusan admin terlebih dahulu.', 'warning');
        return;
    }

    const startVal = document.getElementById('cuti-tgl-mulai')?.value;
    const endVal = document.getElementById('cuti-tgl-selesai')?.value;

    const now = new Date();
    const todayLocal = `${now.getFullYear()}-${String(now.getMonth() + 1).padStart(2, '0')}-${String(now.getDate()).padStart(2, '0')}`;
    if (startVal && startVal < todayLocal) {
        notify('Pengajuan cuti tidak boleh berlaku surut (mundur). Tanggal mulai harus hari ini atau setelahnya.', 'warning');
        return;
    }

    if (startVal && endVal && typeof findDateConflicts === 'function') {
        const conflicts = findDateConflicts(startVal, endVal);
        if (conflicts.length > 0) {
            notify('Tanggal yang dipilih sudah terisi keputusan (' + conflicts[0].date + ' - ' + conflicts[0].status + '). Silakan pilih tanggal lain.', 'warning');
            return;
        }
    }

    const form = document.getElementById('form-user-cuti');
    if (!form) return;

    if (typeof form.checkValidity === 'function' && !form.checkValidity()) {
        form.reportValidity();
        return;
    }

    const formData = new FormData(form);
    const btn = document.getElementById('btn-submit-cuti');

    if (btn) {
        btn.disabled = true;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Mengirim...';
    }

    fetch(getBaseUrl() + 'index.php?url=dashboard/submit_izin', {
        method: 'POST',
        body: formData
    })
        .then(res => {
            if (!res.ok) {
                return res.json().catch(() => {
                    throw new Error('Terjadi kesalahan pada server (Status: ' + res.status + ')');
                }).then(errData => {
                    throw new Error(errData.message || 'Gagal mengirim pengajuan.');
                });
            }
            return res.json();
        })
        .then(res => {
            if (res.success) {
                notify(res.message, 'success');
                form.reset();
                const infoBox = document.getElementById('cuti-duration-info');
                if (infoBox) infoBox.style.display = 'none';
                loadUserCutiList();
                if (typeof closeCutiModal === 'function') {
                    closeCutiModal();
                }
            } else {
                notify(res.message, 'error');
            }
        })
        .catch(err => {
            notify(err.message || 'Terjadi kesalahan jaringan.', 'error');
        })
        .finally(() => {
            if (btn) {
                btn.disabled = false;
                btn.innerHTML = '<i class="fas fa-paper-plane"></i> Kirim Pengajuan';
            }
            updateCutiFormPendingState();
        });
}

function submitUserDLForm() {
    const form = document.getElementById('form-user-dl');
    if (!form) return;
    const formData = new FormData(form);
    const btn = document.getElementById('btn-submit-dl');

    if (btn) {
        btn.disabled = true;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Mengirim...';
    }

    fetch(getBaseUrl() + 'index.php?url=dashboard/submit_izin', {
        method: 'POST',
        body: formData
    })
        .then(res => res.json())
        .then(res => {
            if (res.success) {
                notify(res.message, 'success');
                form.reset();
                loadUserDinasLuarList();
                if (typeof closeDinasLuarModal === 'function') {
                    closeDinasLuarModal();
                }
            } else {
                notify(res.message, 'error');
            }
        })
        .finally(() => {
            if (btn) {
                btn.disabled = false;
                btn.innerHTML = '<i class="fas fa-paper-plane"></i> Kirim Pengajuan';
            }
        });
}

function updateIzinStatus(id, status, listType = 'izin') {
    const actTxt = status === 'Approved' ? 'menyetujui' : 'menolak';
    showConfirm(`Konfirmasi ${status}`, `Apakah Anda yakin ingin ${actTxt} pengajuan ini?`, () => {
        const formData = new FormData();
        formData.append('id_izin', id);
        formData.append('status', status);

        fetch(getBaseUrl() + 'index.php?url=dashboard/update_izin_status', {
            method: 'POST',
            body: formData
        })
            .then(res => res.json())
            .then(res => {
                if (res.success) {
                    notify(res.message, 'success');
                    refreshAdminDashboardStats();
                    if (listType === 'cuti') loadAdminCutiList();
                    else if (listType === 'dl') loadDinasLuarList();
                    else loadIzinList();

                    // Jika berada di dashboard dengan Kontrol Presensi, reload setelah 1 detik
                    // agar data presensi pada tabel kontrol presensi langsung terupdate seketika
                    if (document.getElementById('section-presensi') || document.getElementById('tab-presensi-all')) {
                        const targetPage = listType === 'cuti' ? 'cuti' : (listType === 'dl' ? 'dinas-luar' : 'izin');
                        sessionStorage.setItem('activePage', targetPage);
                        setTimeout(() => {
                            window.location.reload();
                        }, 1000);
                    }
                } else {
                    notify(res.message, 'error');
                }
            });
    }, status === 'Rejected' ? 'danger' : 'primary');
}

function loadDinasLuarList() {
    const status = document.getElementById('filter-dl-status') ? document.getElementById('filter-dl-status').value : 'Pending';
    const search = document.getElementById('filter-dl-search') ? document.getElementById('filter-dl-search').value : '';
    const tbody = document.getElementById('tbody-dl-admin');
    if (!tbody) return;

    fetch(getBaseUrl() + `index.php?url=dashboard/get_dinas_luar_list&status=${status}&search=${search}`)
        .then(res => res.json())
        .then(result => {
            if (result.success) {
                renderDinasLuarTable(result.data);
            }
        });
}

function renderDinasLuarTable(data) {
    const tbody = document.getElementById('tbody-dl-admin');
    if (!tbody) return;

    if (data.length === 0) {
        tbody.innerHTML = '<tr><td colspan="6" class="text-center">Tidak ada antrean dinas luar.</td></tr>';
        return;
    }

    tbody.innerHTML = data.map(item => {
        const lampiran = item.file_lampiran ? `<a href="${getPublicAssetUrl(item.file_lampiran)}" target="_blank" rel="noopener noreferrer" class="action-btn" style="background: #f5f5f5; color: #666;"><i class="fas fa-file-pdf"></i></a>` : '-';

        return `
            <tr>
                <td>
                    <div style="display: flex; align-items: center; gap: 10px;">
                        <div class="avatar-circle" style="width: 30px; height: 30px; font-size: 0.7rem;">${(item.nama_lengkap || '??').substring(0, 2).toUpperCase()}</div>
                        <div style="line-height: 1.2;">
                            <div style="font-weight: 600; font-size: 0.8rem;">${item.nama_lengkap}</div>
                            <div style="font-size: 0.65rem; color: #888;">NIP: ${item.nip}</div>
                        </div>
                    </div>
                </td>
                <td title="${item.keterangan || ''}">
                    <div style="font-weight:600; font-size:0.8rem;">${item.keterangan || '-'}</div>
                </td>
                <td>${item.tgl_mulai}</td>
                <td>${item.tgl_selesai}</td>
                <td class="text-center">${lampiran}</td>
                <td class="text-center">
                    <div style="display: flex; gap: 5px; justify-content: center;">
                        ${item.status === 'Pending' ? `
                            <button class="action-btn" style="background: #e4f1ef; color: #14544f;" title="Setujui" onclick="updateIzinStatus(${item.id_izin}, 'Approved', 'dl')"><i class="fas fa-check"></i></button>
                            <button class="action-btn" style="background: #ffebee; color: #c62828;" title="Tolak" onclick="updateIzinStatus(${item.id_izin}, 'Rejected', 'dl')"><i class="fas fa-times"></i></button>
                        ` : `<span class="badge ${item.status === 'Approved' ? 'bg-green' : 'bg-red'}">${item.status}</span>`}
                    </div>
                </td>
            </tr>
        `;
    }).join('');
}

// Initial Load
document.addEventListener('DOMContentLoaded', () => {
    // Restore App State
    restoreAppState();

    // Load dynamic data
    if (typeof loadIzinList === 'function' && document.getElementById('table-izin-admin')) loadIzinList();
    if (typeof loadAdminCutiList === 'function' && document.getElementById('table-cuti-admin')) loadAdminCutiList();
    if (typeof loadUserIzinList === 'function' && document.getElementById('tbody-user-izin')) loadUserIzinList();
    if (typeof loadUserCutiList === 'function' && document.getElementById('tbody-user-cuti')) loadUserCutiList();
});

function restoreAppState() {
    // 1. Restore Main Page Section
    const activePage = sessionStorage.getItem('activePage') || window.location.hash.substring(1) || 'dashboard';
    const navItem = document.getElementById('nav-' + activePage);
    if (navItem) {
        // Trigger switch without forcing hash update if possible, or just call it
        switchPage(activePage, navItem);
    } else {
        // Fallback for sections without nav items
        const target = document.getElementById('section-' + activePage);
        if (target) {
            document.querySelectorAll('.view-section').forEach(el => el.style.display = 'none');
            target.style.display = 'block';
        } else {
            const defaultPage = document.getElementById('section-dashboard') ? 'dashboard' : 'user-dashboard';
            const defaultNav = document.getElementById('nav-' + defaultPage);
            if (defaultNav) switchPage(defaultPage, defaultNav);
        }
    }

    // 2. Restore Kamus Tab
    const activeKamusTab = sessionStorage.getItem('activeKamusTab');
    if (activeKamusTab) {
        const tabBtn = document.querySelector(`button[onclick*="switchKamusTab('${activeKamusTab}'"]`);
        if (tabBtn) {
            switchKamusTab(activeKamusTab, tabBtn);
        }
    }
}

/**
 * Modal Bukti Foto Presensi GPS (Dual Kamera: Depan & Belakang)
 */
function viewPresensiPhotos(masukDepan, masukBelakang, pulangDepan, pulangBelakang, tanggal, info, locInfo = null) {
    const modal = document.getElementById('modalPresensiFoto');
    if (!modal) {
        console.warn('modalPresensiFoto tidak ditemukan di DOM');
        return;
    }

    const titleEl = document.getElementById('modal-foto-title');
    const infoEl = document.getElementById('modal-foto-info');
    if (titleEl) titleEl.innerHTML = '<i class="fas fa-camera"></i> Bukti Presensi';
    if (infoEl) infoEl.innerText = tanggal || '';

    const escHtml = function (str) {
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    };

    const renderLocBadge = function (wrapId, locName, latLong) {
        const el = document.getElementById(wrapId);
        if (!el) return;
        const cleanLoc = (locName && locName !== '-') ? locName.trim() : '';
        const cleanCoords = (latLong && latLong !== '-') ? latLong.trim() : '';
        if (!cleanLoc && !cleanCoords) {
            el.style.display = 'none';
            el.innerHTML = '';
            return;
        }
        let html = '<i class="fas fa-location-dot"></i> ';
        if (cleanLoc) html += escHtml(cleanLoc);
        if (cleanCoords) {
            const mapUrl = 'https://www.google.com/maps?q=' + encodeURIComponent(cleanCoords);
            if (cleanLoc) html += ' &bull; ';
            html += `<a href="${mapUrl}" target="_blank" rel="noopener" style="color: inherit; text-decoration: underline;">${escHtml(cleanCoords)} <i class="fas fa-up-right-from-square" style="font-size: 0.62rem;"></i></a>`;
        }
        el.innerHTML = html;
        el.style.display = 'inline-flex';
        el.style.alignItems = 'center';
        el.style.gap = '4px';
    };

    const loc = locInfo || {};
    renderLocBadge('view-masuk-loc-wrap', loc.lokMasuk || '', loc.latLongMasuk || '');
    renderLocBadge('view-pulang-loc-wrap', loc.lokPulang || '', loc.latLongPulang || '');

    const formatPhotoUrl = function (p) {
        if (!p || typeof p !== 'string') return null;
        p = p.trim();
        if (!p) return null;
        if (p.startsWith('http://') || p.startsWith('https://') || p.startsWith('data:image')) return p;
        const cleanPath = p.startsWith('/') ? p.substring(1) : p;
        if (cleanPath.startsWith('public/')) return getBaseUrl() + cleanPath;
        return getBaseUrl() + 'public/' + cleanPath;
    };

    const setupSlot = function (imgId, linkId, emptyId, path) {
        const img = document.getElementById(imgId);
        const link = document.getElementById(linkId);
        const empty = document.getElementById(emptyId);
        const url = formatPhotoUrl(path);

        if (url) {
            if (img) { img.src = url; img.style.display = 'block'; }
            if (link) { link.href = url; link.style.display = 'inline-block'; }
            if (empty) empty.style.display = 'none';
        } else {
            if (img) { img.src = ''; img.style.display = 'none'; }
            if (link) { link.href = '#'; link.style.display = 'none'; }
            if (empty) empty.style.display = 'flex';
        }
    };

    setupSlot('view-masuk-depan-img', 'view-masuk-depan-link', 'view-masuk-depan-empty', masukDepan);
    setupSlot('view-masuk-belakang-img', 'view-masuk-belakang-link', 'view-masuk-belakang-empty', masukBelakang);
    setupSlot('view-pulang-depan-img', 'view-pulang-depan-link', 'view-pulang-depan-empty', pulangDepan);
    setupSlot('view-pulang-belakang-img', 'view-pulang-belakang-link', 'view-pulang-belakang-empty', pulangBelakang);

    modal.style.display = 'flex';
}

function closePresensiFotoModal() {
    const modal = document.getElementById('modalPresensiFoto');
    if (modal) modal.style.display = 'none';
}

// ==========================================
// AKSI EDIT & HAPUS PENGAJUAN IZIN/CUTI (ADMIN)
// ==========================================
function openAdminEditIzinModal(idIzin) {
    if (!window.izinDataMap || !window.izinDataMap[idIzin]) {
        notify('Data pengajuan tidak ditemukan.', 'error');
        return;
    }
    const item = window.izinDataMap[idIzin];

    const modal = document.getElementById('adminEditIzinModal');
    if (!modal) return;

    const idInput = document.getElementById('admin-edit-id-izin');
    if (idInput) idInput.value = item.id_izin;

    const avatar = document.getElementById('admin-edit-avatar');
    if (avatar) avatar.innerText = (item.nama_lengkap || '??').substring(0, 2).toUpperCase();

    const nama = document.getElementById('admin-edit-nama');
    if (nama) nama.innerText = item.nama_lengkap || '-';

    const nip = document.getElementById('admin-edit-nip');
    if (nip) nip.innerText = 'NIP: ' + (item.nip || '-');

    const jenisSelect = document.getElementById('admin-edit-jenis-izin');
    if (jenisSelect) {
        let val = item.jenis_izin || 'Sakit';
        if (['Cuti', 'Cuti Tahunan'].includes(val)) val = 'Cuti';
        jenisSelect.value = val;
    }

    const tglMulai = document.getElementById('admin-edit-tgl-mulai');
    if (tglMulai) tglMulai.value = item.tgl_mulai || '';

    const tglSelesai = document.getElementById('admin-edit-tgl-selesai');
    if (tglSelesai) tglSelesai.value = item.tgl_selesai || '';

    const statusSelect = document.getElementById('admin-edit-status');
    if (statusSelect) statusSelect.value = item.status || 'Pending';

    const ketText = document.getElementById('admin-edit-keterangan');
    if (ketText) ketText.value = item.keterangan || '';

    const currentFileBox = document.getElementById('admin-edit-current-file');
    if (currentFileBox) {
        if (item.file_lampiran) {
            currentFileBox.innerHTML = `Berkas saat ini: <a href="${getPublicAssetUrl(item.file_lampiran)}" target="_blank" rel="noopener noreferrer" style="color: #14544f; font-weight: 600;"><i class="fas fa-external-link-alt"></i> Buka Lampiran</a>`;
        } else {
            currentFileBox.innerHTML = '<span style="color: #999;">Belum ada berkas lampiran.</span>';
        }
    }

    modal.style.display = 'flex';
}

function closeAdminEditIzinModal() {
    const modal = document.getElementById('adminEditIzinModal');
    if (modal) modal.style.display = 'none';
}

function submitAdminEditIzin() {
    const form = document.getElementById('form-admin-edit-izin');
    if (!form) return;

    const btn = document.getElementById('btn-admin-save-edit-izin');
    if (btn) {
        btn.disabled = true;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Menyimpan...';
    }

    const formData = new FormData(form);

    fetch(getBaseUrl() + 'index.php?url=dashboard/save_izin_admin', {
        method: 'POST',
        body: formData
    })
        .then(res => res.json())
        .then(res => {
            if (res.success) {
                notify(res.message || 'Perubahan berhasil disimpan.', 'success');
                closeAdminEditIzinModal();
                refreshAdminDashboardStats();
                if (typeof loadIzinList === 'function') loadIzinList();
                if (typeof loadAdminCutiList === 'function') loadAdminCutiList();
            } else {
                notify(res.message || 'Gagal menyimpan perubahan.', 'error');
            }
        })
        .catch(err => {
            notify('Terjadi kesalahan koneksi atau server.', 'error');
        })
        .finally(() => {
            if (btn) {
                btn.disabled = false;
                btn.innerHTML = '<i class="fas fa-save"></i> Simpan Perubahan';
            }
        });
}

function deleteIzinAdmin(idIzin, listType = 'izin') {
    const isCuti = listType === 'cuti';
    const label = isCuti ? 'cuti' : 'izin';

    showConfirm(
        `Hapus Pengajuan ${isCuti ? 'Cuti' : 'Izin'}`,
        `Apakah Anda yakin ingin menghapus data pengajuan ${label} ini secara permanen? Data yang dihapus tidak dapat dipulihkan.`,
        () => {
            fetch(getBaseUrl() + 'index.php?url=dashboard/delete_izin/' + idIzin, {
                method: 'POST'
            })
                .then(res => res.json())
                .then(res => {
                    if (res.success) {
                        notify(res.message || `Pengajuan ${label} berhasil dihapus.`, 'success');
                        refreshAdminDashboardStats();
                        if (typeof loadIzinList === 'function') loadIzinList();
                        if (typeof loadAdminCutiList === 'function') loadAdminCutiList();
                    } else {
                        notify(res.message || 'Gagal menghapus pengajuan.', 'error');
                    }
                })
                .catch(err => {
                    notify('Terjadi kesalahan koneksi atau server.', 'error');
                });
        },
        'danger'
    );
}

/**
 * Sinkronkan angka stat card Dashboard Admin (Kehadiran, Antrean Izin/Cuti, Total Pegawai)
 */
function refreshAdminDashboardStats() {
    if (!document.getElementById('section-dashboard')) return;
    fetch(getBaseUrl() + 'index.php?url=dashboard/get_stats')
        .then(res => res.json())
        .then(res => {
            if (!res || !res.success || !res.data) return;
            const d = res.data;
            const hadirEl = document.getElementById('count-hadir');
            const izinEl = document.getElementById('count-izin');
            const pegawaiEl = document.getElementById('count-pegawai');
            if (hadirEl && typeof d.hadir !== 'undefined') hadirEl.innerText = d.hadir;
            if (izinEl && typeof d.izin !== 'undefined') izinEl.innerText = d.izin;
            if (pegawaiEl && typeof d.pegawai_aktif_sdm !== 'undefined') pegawaiEl.innerText = d.pegawai_aktif_sdm;

            const navIzinBadge = document.getElementById('nav-badge-izin');
            if (navIzinBadge && typeof d.izin_pending_only !== 'undefined') {
                const c = parseInt(d.izin_pending_only, 10) || 0;
                const readC = parseInt(sessionStorage.getItem('menuReadCount_izin') || '-1', 10);
                navIzinBadge.setAttribute('data-count', String(c));
                navIzinBadge.style.display = (c > 0 && c > readC) ? 'inline-block' : 'none';
            }
            const navCutiBadge = document.getElementById('nav-badge-cuti');
            if (navCutiBadge && typeof d.cuti_pending_only !== 'undefined') {
                const c = parseInt(d.cuti_pending_only, 10) || 0;
                const readC = parseInt(sessionStorage.getItem('menuReadCount_cuti') || '-1', 10);
                navCutiBadge.setAttribute('data-count', String(c));
                navCutiBadge.style.display = (c > 0 && c > readC) ? 'inline-block' : 'none';
            }
        })
        .catch(() => {});
}


// --- AUTO-POLLING RINGAN (30 detik, hanya saat tab aktif) ---
(function () {
    const INTERVAL_MS = 30000;
    setInterval(() => {
        if (document.hidden) return;
        const dash = document.getElementById('section-dashboard');
        const izin = document.getElementById('section-izin');
        const cuti = document.getElementById('section-cuti');

        if (typeof refreshAdminDashboardStats === 'function' && dash) {
            refreshAdminDashboardStats();
        }
        if (izin && izin.style.display !== 'none' && typeof loadIzinList === 'function') {
            loadIzinList();
        }
        if (cuti && cuti.style.display !== 'none' && typeof loadAdminCutiList === 'function') {
            loadAdminCutiList();
        }
    }, INTERVAL_MS);
})();


// Toggle lihat/sembunyikan data sensitif (NIK, NPWP, Rekening, BPJS)
window.toggleSensitiveField = function (btn) {
    const wrap = btn.closest('.sensitive-input-wrap');
    const input = wrap ? wrap.querySelector('input') : null;
    const icon = btn.querySelector('i');
    if (!input) return;
    const isHidden = input.type === 'password';
    input.type = isHidden ? 'text' : 'password';
    if (icon) {
        icon.className = isHidden ? 'fas fa-eye-slash' : 'fas fa-eye';
    }
};
