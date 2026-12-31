            </main>
            <footer class="sdm-footer">
                <span>&copy; 2026 <strong>STIT Madani Yogyakarta</strong></span>
                <span class="sdm-footer-dot">&bull;</span>
                <span>Modul Keuangan</span>
            </footer>
        </div>
    </div>
    <!-- Container untuk Toast Notification -->
    <div class="toast-container" id="global-toast-container"></div>

    <!-- Loading Overlay -->
    <div id="loading-screen" class="loading-overlay">
        <div class="sdm-loading-circle">
            <div class="spinner"></div>
            <img src="/assets/sdm/img/logo.png"
                 style="position: absolute; width: 64px; height: 64px; object-fit: contain;"
                 alt="Logo">
        </div>
    </div>

    <!-- Modal Detail Drilldown (Untuk Statistik Keuangan) -->
    <div id="statDetailModal" class="modal-overlay">
        <div class="modal-content" style="max-width: 450px; padding: 0; overflow: hidden;">
            <div class="modal-header" style="padding: 15px 20px; background: var(--primary-dark);">
                <h4 id="statDetailTitle" style="margin:0; font-size: 0.9rem; color: white;">Detail Transaksi</h4>
                <button class="btn-close-modal" onclick="closeStatDetail()" style="color: white; opacity: 0.8;">&times;</button>
            </div>
            <div id="statDetailList" style="max-height: 400px; overflow-y: auto; background: white;">
                <!-- List data akan diisi via JS -->
            </div>
            <div class="modal-footer" style="padding: 10px 20px; background: #fdfdfd; border-top: 1px solid #eee;">
                <button type="button" class="btn-cancel" onclick="closeStatDetail()" style="width: 100%; margin: 0; padding: 8px;">Tutup</button>
            </div>
        </div>
    </div>

    <!-- Modal Konfirmasi & Alert Kustom (Standard) -->
    <div id="confirmModal" class="modal-overlay" style="z-index: 9999;">
        <div class="modal-content" style="max-width: 350px;">
            <div class="modal-header">
                <h4 id="confirmTitle">Konfirmasi</h4>
                <button class="btn-close-modal" onclick="closeConfirm()">&times;</button>
            </div>
            <div class="modal-body" style="text-align: center; padding: 25px 20px;">
                <p id="confirmMessage" style="font-size: 0.8rem; color: #444; margin: 0; line-height: 1.5;"></p>
            </div>
            <div class="modal-footer" style="justify-content: center; background: white; padding-top: 0;">
                <button type="button" class="btn-cancel" id="btnConfirmCancel" onclick="closeConfirm()">Batal</button>
                <button type="button" class="btn-save" id="btnConfirmOk">Lanjutkan</button>
            </div>
        </div>
    </div>

    <!-- Global Account Setting Modal Placeholder -->
    <div id="accountSettingModal" class="modal-overlay">
        <div class="modal-content" style="max-width: 500px;">
            <div class="modal-header">
                <h4>Setting Akun</h4>
                <button class="btn-close-modal" onclick="closeGlobalAccountModal()">&times;</button>
            </div>
            <div class="modal-body">
                <form id="accountSettingForm" onsubmit="event.preventDefault(); saveGlobalAccountSettings();">
                    <div class="form-group">
                        <label>Nama Lengkap</label>
                        <input type="text" class="form-control" value="<?= e($user_name ?? $_SESSION['user_name'] ?? ''); ?>" readonly style="background-color: #f8fafc; font-weight: 600;">
                    </div>
                    <div class="form-group">
                        <label>Email</label>
                        <input type="email" class="form-control" value="<?= e($user_email ?? $_SESSION['user_email'] ?? ''); ?>" readonly style="background-color: #f8fafc; font-weight: 600;">
                    </div>
                    <div class="form-group">
                        <label>Password Baru</label>
                        <input type="password" id="accSettingNewPass" class="form-control" placeholder="Biarkan kosong jika tidak ingin mengganti password">
                    </div>
                    <div class="form-group">
                        <label>Konfirmasi Password</label>
                        <input type="password" id="accSettingConfirmPass" class="form-control" placeholder="Ketik ulang password baru">
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-cancel" onclick="closeGlobalAccountModal()">Batal</button>
                <button type="button" class="btn-save" onclick="saveGlobalAccountSettings()">Simpan Perubahan</button>
            </div>
        </div>
    </div>

    <script>
        function openGlobalAccountModal() {
            document.getElementById('accountSettingModal').classList.add('active');
        }
        function closeGlobalAccountModal() {
            document.getElementById('accountSettingModal').classList.remove('active');
        }
        function saveGlobalAccountSettings() {
            const newPass = document.getElementById('accSettingNewPass')?.value.trim() || '';
            const confirmPass = document.getElementById('accSettingConfirmPass')?.value.trim() || '';

            if (newPass || confirmPass) {
                if (newPass.length < 6) {
                    showAlert('Password Kurang', 'Password baru minimal 6 karakter.', 'warning');
                    return;
                }
                if (newPass !== confirmPass) {
                    showAlert('Password Tidak Cocok', 'Konfirmasi password tidak cocok dengan password baru.', 'error');
                    return;
                }

                if (typeof showLoading === 'function') showLoading();
                fetch((window.BASE_URL || '') + 'index.php?url=api/account_update', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ password: newPass, konfirmasi: confirmPass })
                })
                .then(r => r.json())
                .then(res => {
                    if (typeof hideLoading === 'function') hideLoading();
                    if (res.success) {
                        closeGlobalAccountModal();
                        document.getElementById('accSettingNewPass').value = '';
                        document.getElementById('accSettingConfirmPass').value = '';
                        showAlert('Sukses', res.message || 'Pengaturan akun berhasil disimpan.', 'success');
                    } else {
                        showAlert('Gagal', res.message || 'Gagal menyimpan pengaturan akun.', 'error');
                    }
                })
                .catch(err => {
                    if (typeof hideLoading === 'function') hideLoading();
                    showAlert('Error', 'Gagal menghubungi server.', 'error');
                });
            } else {
                closeGlobalAccountModal();
                showAlert('Sukses', 'Data akun sudah sesuai.', 'success');
            }
        }
        function closeStatDetail() {
            document.getElementById('statDetailModal').style.display = 'none';
        }

        // Seragamkan Konfirmasi Keluar dengan SITAMA (POST /logout)
        window.confirmLogout = function (event) {
            if (event) event.preventDefault();
            const doLogout = function () {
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
                showConfirm('Konfirmasi Keluar', 'Apakah Anda yakin ingin keluar dari sistem?', doLogout);
            } else if (confirm('Apakah Anda yakin ingin keluar dari sistem?')) {
                doLogout();
            }
        };

        // Terapkan card view mobile & topbar auto-hide seperti modul SITAMA lainnya
        (function () {
            function applyKeuTableCards(table) {
                if (!table) return;
                table.classList.add('table-to-cards');
                const headers = Array.from(table.querySelectorAll('thead th')).map(th =>
                    (th.textContent || '').replace(/\s+/g, ' ').trim()
                );
                table.querySelectorAll('tbody tr').forEach(tr => {
                    const cells = Array.from(tr.children).filter(el => el.tagName === 'TD');
                    if (cells.length === 1 && cells[0].hasAttribute('colspan')) return;
                    let headMarked = false;
                    cells.forEach((td, idx) => {
                        if (!headMarked) {
                            td.setAttribute('data-card-head', '1');
                            headMarked = true;
                        }
                        if (!td.getAttribute('data-label') && headers[idx]) {
                            td.setAttribute('data-label', headers[idx]);
                        }
                    });
                    const last = cells[cells.length - 1];
                    if (last && (last.querySelector('button, a.action-btn') || (headers[cells.length - 1] || '').toLowerCase() === 'aksi')) {
                        last.setAttribute('data-card-actions', '1');
                    }
                });
            }

            document.addEventListener('DOMContentLoaded', function () {
                document.querySelectorAll('table.custom-table').forEach(tbl => {
                    applyKeuTableCards(tbl);
                    const tbody = tbl.querySelector('tbody');
                    if (tbody && typeof MutationObserver !== 'undefined') {
                        new MutationObserver(() => applyKeuTableCards(tbl)).observe(tbody, { childList: true });
                    }
                });
            });

            let lastScrollY = window.scrollY || 0;
            window.addEventListener('scroll', function () {
                const topbar = document.querySelector('.top-header');
                if (!topbar || window.innerWidth > 768) {
                    topbar?.classList.remove('topbar-hidden');
                    return;
                }
                const curY = window.scrollY || 0;
                const sidebarOpen = document.querySelector('.sidebar')?.classList.contains('active');
                const profileOpen = document.getElementById('profile-menu')?.classList.contains('show');
                if (sidebarOpen || profileOpen || curY <= 60) {
                    topbar.classList.remove('topbar-hidden');
                } else if (curY > lastScrollY + 6) {
                    topbar.classList.add('topbar-hidden');
                } else if (curY < lastScrollY - 6) {
                    topbar.classList.remove('topbar-hidden');
                }
                lastScrollY = Math.max(0, curY);
            }, { passive: true });
        })();
    </script>
</body>
</html>
