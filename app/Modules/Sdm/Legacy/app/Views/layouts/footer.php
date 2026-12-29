            </main>
            <footer class="sdm-footer">
                <span>&copy; 2026 <strong>IT Support STITMA</strong></span>
                <span class="sdm-footer-dot">&middot;</span>
                <span>Developed by <strong>Nopal</strong></span>
            </footer>
        </div>
    </div>
    <!-- Container untuk Toast Notification -->
    <div class="toast-container" id="global-toast-container"></div>

    <!-- Loading Overlay (Lokal Login) -->
    <div id="loading-screen" class="loading-overlay">
        <div class="sdm-loading-circle">
            <div class="spinner"></div>
            <img src="<?= legacy_sdm_url('img/logo.png'); ?>" 
                 style="position: absolute; width: 64px; height: 64px; object-fit: contain;" 
                 alt="Logo">
        </div>
    </div>

    <!-- Modal Statistik Detail (Drilldown) -->
    <div id="statDetailModal" class="modal-overlay">
        <div class="modal-content" style="max-width: 400px; padding: 0; overflow: hidden;">
            <div class="modal-header" style="padding: 15px 20px; background: var(--primary-dark);">
                <h4 id="statDetailTitle" style="margin:0; font-size: 0.9rem; color: white;">Detail Statistik</h4>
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
    <div id="confirmModal" class="modal-overlay" style="z-index: 2000;">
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

    <!-- Modal Pilihan Hapus Pegawai -->
    <div id="deletePegawaiChoiceModal" class="modal-overlay" style="z-index: 2005;">
        <div class="modal-content" style="max-width: 400px; padding: 0;">
            <div class="modal-header" style="background: #ef5350; color: white;">
                <h4 style="margin:0; font-size: 0.95rem; color: #fff;">Opsi Penghapusan Pegawai</h4>
                <button class="btn-close-modal" onclick="closeDeleteChoice()" style="color: white;">&times;</button>
            </div>
            <div class="modal-body" style="padding: 30px 25px; text-align: center;">
                <i class="fas fa-user-minus" style="font-size: 3rem; color: #ef5350; margin-bottom: 20px; display: block;"></i>
                <p id="deleteChoiceMessage" style="font-size: 0.85rem; color: #333; margin-bottom: 20px;"></p>
                
                <div style="display: flex; flex-direction: column; gap: 10px;">
                    <button type="button" id="btnSoftDelete" class="btn-save" style="background: #388e3c; border-color: #388e3c; width: 100%; margin: 0; padding: 12px;">
                        <i class="fas fa-file-shield"></i> Hapus Data Profil (Laporan Aman)
                    </button>
                    <button type="button" id="btnHardDelete" class="btn-cancel" style="background: #ef5350; color: white; border-color: #ef5350; width: 100%; margin: 0; padding: 12px;">
                        <i class="fas fa-trash-can"></i> Hapus Permanen (Semua Riwayat Hilang)
                    </button>
                    <button type="button" class="btn-cancel" onclick="closeDeleteChoice()" style="width: 100%; margin-top: 5px; border: none; background: transparent; color: #777;">Batal</button>
                </div>
            </div>
        </div>
    </div>
    <!-- Modal Bukti Foto Presensi GPS (Dual Kamera: Depan & Belakang) -->
    <div id="modalPresensiFoto" class="modal-overlay" style="z-index: 2100; display: none; background: rgba(0,0,0,0.6); backdrop-filter: blur(5px); align-items: center; justify-content: center;">
        <div class="modal-content" style="max-width: 680px; width: 95%; border-radius: 14px; overflow: hidden; padding: 0; box-shadow: 0 25px 50px rgba(0,0,0,0.3);">
            <div class="modal-header" style="background: linear-gradient(135deg, #0d3b38, #0a2e2c); color: white; padding: 14px 22px; display: flex; justify-content: space-between; align-items: center;">
                <div>
                    <h4 id="modal-foto-title" style="margin: 0; font-size: 0.95rem; font-weight: 700; color: white; display: flex; align-items: center; gap: 8px;">
                        <i class="fas fa-camera"></i> Bukti Foto Presensi GPS
                    </h4>
                    <div id="modal-foto-info" style="font-size: 0.72rem; color: #d2e3e0; margin-top: 2px;"></div>
                </div>
                <button type="button" class="btn-close-modal" onclick="closePresensiFotoModal()" style="color: white; font-size: 1.3rem; background: none; border: none; cursor: pointer; line-height: 1;">&times;</button>
            </div>
            <div class="modal-body" style="padding: 18px 22px; max-height: 75vh; overflow-y: auto; background: #fbfbfb;">
                
                <!-- Section 1: Presensi Masuk -->
                <div style="margin-bottom: 18px; border: 1px solid #c8e6c9; border-radius: 10px; overflow: hidden; background: white;">
                    <div style="background: #e4f1ef; padding: 8px 14px; border-bottom: 1px solid #c8e6c9; font-size: 0.78rem; font-weight: 700; color: #1b5e20; display: flex; align-items: center; justify-content: space-between; gap: 8px; flex-wrap: wrap;">
                        <span style="display: flex; align-items: center; gap: 6px;"><i class="fas fa-sign-in-alt" style="color: #14544f;"></i> Foto Presensi Masuk</span>
                        <span id="view-masuk-loc-wrap" style="display: none; font-size: 0.7rem; font-weight: 600; color: #0d3b38;"></span>
                    </div>
                    <div style="padding: 12px; display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 12px;">
                        <!-- Depan Masuk -->
                        <div style="border: 1px solid #eee; border-radius: 8px; padding: 8px; text-align: center; background: #fafafa;">
                            <div style="font-size: 0.7rem; font-weight: 700; color: #0d3b38; margin-bottom: 6px;">
                                <i class="fas fa-user"></i> Kamera Depan (Selfie)
                            </div>
                            <div style="width: 100%; height: 160px; border-radius: 6px; overflow: hidden; background: #eee; position: relative;">
                                <img id="view-masuk-depan-img" src="" alt="Foto Masuk Depan" style="width: 100%; height: 100%; object-fit: cover; display: none;">
                                <div id="view-masuk-depan-empty" style="width: 100%; height: 100%; display: flex; flex-direction: column; align-items: center; justify-content: center; color: #aaa; font-size: 0.7rem;">
                                    <i class="fas fa-image" style="font-size: 1.8rem; margin-bottom: 4px; color: #ccc;"></i>
                                    Tidak ada foto
                                </div>
                            </div>
                            <div style="margin-top: 6px;">
                                <a id="view-masuk-depan-link" href="#" target="_blank" style="display: none; font-size: 0.68rem; color: #0d3b38; text-decoration: none; font-weight: 600;">
                                    <i class="fas fa-up-right-from-square"></i> Lihat Ukuran Penuh
                                </a>
                            </div>
                        </div>

                        <!-- Belakang Masuk -->
                        <div style="border: 1px solid #eee; border-radius: 8px; padding: 8px; text-align: center; background: #fafafa;">
                            <div style="font-size: 0.7rem; font-weight: 700; color: #0d3b38; margin-bottom: 6px;">
                                <i class="fas fa-street-view"></i> Kamera Belakang (Suasana)
                            </div>
                            <div style="width: 100%; height: 160px; border-radius: 6px; overflow: hidden; background: #eee; position: relative;">
                                <img id="view-masuk-belakang-img" src="" alt="Foto Masuk Belakang" style="width: 100%; height: 100%; object-fit: cover; display: none;">
                                <div id="view-masuk-belakang-empty" style="width: 100%; height: 100%; display: flex; flex-direction: column; align-items: center; justify-content: center; color: #aaa; font-size: 0.7rem;">
                                    <i class="fas fa-image" style="font-size: 1.8rem; margin-bottom: 4px; color: #ccc;"></i>
                                    Tidak ada foto
                                </div>
                            </div>
                            <div style="margin-top: 6px;">
                                <a id="view-masuk-belakang-link" href="#" target="_blank" style="display: none; font-size: 0.68rem; color: #0d3b38; text-decoration: none; font-weight: 600;">
                                    <i class="fas fa-up-right-from-square"></i> Lihat Ukuran Penuh
                                </a>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Section 2: Presensi Pulang -->
                <div style="border: 1px solid #ffe0b2; border-radius: 10px; overflow: hidden; background: white;">
                    <div style="background: #fff3e0; padding: 8px 14px; border-bottom: 1px solid #ffe0b2; font-size: 0.78rem; font-weight: 700; color: #e65100; display: flex; align-items: center; justify-content: space-between; gap: 8px; flex-wrap: wrap;">
                        <span style="display: flex; align-items: center; gap: 6px;"><i class="fas fa-sign-out-alt" style="color: #f57c00;"></i> Foto Presensi Pulang</span>
                        <span id="view-pulang-loc-wrap" style="display: none; font-size: 0.7rem; font-weight: 600; color: #bf360c;"></span>
                    </div>
                    <div style="padding: 12px; display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 12px;">
                        <!-- Depan Pulang -->
                        <div style="border: 1px solid #eee; border-radius: 8px; padding: 8px; text-align: center; background: #fafafa;">
                            <div style="font-size: 0.7rem; font-weight: 700; color: #0d3b38; margin-bottom: 6px;">
                                <i class="fas fa-user"></i> Kamera Depan (Selfie)
                            </div>
                            <div style="width: 100%; height: 160px; border-radius: 6px; overflow: hidden; background: #eee; position: relative;">
                                <img id="view-pulang-depan-img" src="" alt="Foto Pulang Depan" style="width: 100%; height: 100%; object-fit: cover; display: none;">
                                <div id="view-pulang-depan-empty" style="width: 100%; height: 100%; display: flex; flex-direction: column; align-items: center; justify-content: center; color: #aaa; font-size: 0.7rem;">
                                    <i class="fas fa-image" style="font-size: 1.8rem; margin-bottom: 4px; color: #ccc;"></i>
                                    Tidak ada foto
                                </div>
                            </div>
                            <div style="margin-top: 6px;">
                                <a id="view-pulang-depan-link" href="#" target="_blank" style="display: none; font-size: 0.68rem; color: #0d3b38; text-decoration: none; font-weight: 600;">
                                    <i class="fas fa-up-right-from-square"></i> Lihat Ukuran Penuh
                                </a>
                            </div>
                        </div>

                        <!-- Belakang Pulang -->
                        <div style="border: 1px solid #eee; border-radius: 8px; padding: 8px; text-align: center; background: #fafafa;">
                            <div style="font-size: 0.7rem; font-weight: 700; color: #0d3b38; margin-bottom: 6px;">
                                <i class="fas fa-street-view"></i> Kamera Belakang (Suasana)
                            </div>
                            <div style="width: 100%; height: 160px; border-radius: 6px; overflow: hidden; background: #eee; position: relative;">
                                <img id="view-pulang-belakang-img" src="" alt="Foto Pulang Belakang" style="width: 100%; height: 100%; object-fit: cover; display: none;">
                                <div id="view-pulang-belakang-empty" style="width: 100%; height: 100%; display: flex; flex-direction: column; align-items: center; justify-content: center; color: #aaa; font-size: 0.7rem;">
                                    <i class="fas fa-image" style="font-size: 1.8rem; margin-bottom: 4px; color: #ccc;"></i>
                                    Tidak ada foto
                                </div>
                            </div>
                            <div style="margin-top: 6px;">
                                <a id="view-pulang-belakang-link" href="#" target="_blank" style="display: none; font-size: 0.68rem; color: #0d3b38; text-decoration: none; font-weight: 600;">
                                    <i class="fas fa-up-right-from-square"></i> Lihat Ukuran Penuh
                                </a>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
            <div class="modal-footer" style="padding: 10px 22px; background: #f8f9fa; border-top: 1px solid #eee; display: flex; justify-content: flex-end;">
                <button type="button" class="btn-cancel" onclick="closePresensiFotoModal()" style="padding: 7px 18px; border-radius: 6px; font-size: 0.8rem; border: 1px solid #ddd; background: white; cursor: pointer;">Tutup</button>
            </div>
        </div>
    </div>

    <!-- Global Account Setting Modal -->
    <?php $this->view('dashboard/account_modal'); ?>

    <script>
        (function () {
            function applySdmTableCardLabels(table) {
                if (!table) return;
                const headers = Array.from(table.querySelectorAll('thead th')).map(th =>
                    (th.textContent || '').replace(/\s+/g, ' ').trim()
                );
                table.querySelectorAll('tbody tr').forEach(tr => {
                    const cells = Array.from(tr.children).filter(el => el.tagName === 'TD');
                    if (cells.length === 1 && cells[0].hasAttribute('colspan')) return;
                    let headMarked = false;
                    cells.forEach((td, idx) => {
                        td.removeAttribute('data-card-head');
                        td.removeAttribute('data-card-actions');
                        if (td.classList.contains('m-check-col') || td.querySelector('input[type="checkbox"][name="ids[]"]')) {
                            td.classList.add('m-check-col');
                            return;
                        }
                        if (!headMarked) {
                            td.setAttribute('data-card-head', '1');
                            headMarked = true;
                        }
                        if (!td.getAttribute('data-label') && headers[idx]) {
                            td.setAttribute('data-label', headers[idx]);
                        }
                    });
                    const last = cells[cells.length - 1];
                    if (last && !last.classList.contains('m-check-col') && (last.querySelector('button, a.action-btn, a.aksi-btn') || (headers[cells.length - 1] || '').toLowerCase() === 'aksi')) {
                        last.setAttribute('data-card-actions', '1');
                    }
                });
            }
            document.addEventListener('DOMContentLoaded', function () {
                document.querySelectorAll('table.table-to-cards').forEach(function (tbl) {
                    applySdmTableCardLabels(tbl);
                    const tbody = tbl.querySelector('tbody');
                    if (tbody && typeof MutationObserver !== 'undefined') {
                        new MutationObserver(() => applySdmTableCardLabels(tbl))
                            .observe(tbody, { childList: true });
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
                const notifOpen = document.getElementById('notif-popup')?.style.display === 'block';
                if (sidebarOpen || profileOpen || notifOpen || curY <= 60) {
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
