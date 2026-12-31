<!-- SECTION 1: DASHBOARD PENGAJU -->
<div id="section-dashboard-pengaju" class="view-section">
    <div class="sdm-hero-banner">
        <div class="sdm-hero-content">
            <h2 class="sdm-hero-title">Assalamualaikum, <?= e($user_name); ?></h2>
            <p class="sdm-hero-subtitle">Selamat datang di Modul Keuangan. Kelola pengajuan dana dan LPJ unit kerja Anda di sini.</p>
        </div>
        <div class="sdm-hero-actions">
            <div class="sdm-hero-badge" style="margin-bottom: 0; font-size: 0.92rem; padding: 8px 16px; font-weight: 600; gap: 8px;">
                <i class="fas fa-user"></i>
                <span>Pegawai</span>
            </div>
        </div>
    </div>

    <!-- Filter Tanggal Dashboard -->
    <div class="card" style="padding: 12px 18px; margin-bottom: 20px;">
        <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 12px;">
            <div style="display: flex; align-items: center; gap: 8px;">
                <i class="fas fa-filter" style="color: var(--primary);"></i>
                <span style="font-size: 0.82rem; font-weight: 700; color: #333;">Filter Periode Tanggal</span>
            </div>
            <div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
                <div style="display: flex; align-items: center; gap: 6px;">
                    <label style="font-size: 0.75rem; color: #666; margin: 0; font-weight: 600;">Dari:</label>
                    <input type="date" id="dashFilterStartDate" class="form-control" style="width: auto; padding: 6px 10px; font-size: 0.78rem;" onchange="updateDashboardCharts()">
                </div>
                <div style="display: flex; align-items: center; gap: 6px;">
                    <label style="font-size: 0.75rem; color: #666; margin: 0; font-weight: 600;">Sampai:</label>
                    <input type="date" id="dashFilterEndDate" class="form-control" style="width: auto; padding: 6px 10px; font-size: 0.78rem;" onchange="updateDashboardCharts()">
                </div>
                <button type="button" class="btn-cancel" style="padding: 6px 12px; font-size: 0.75rem;" onclick="resetDashboardDateFilter()">
                    <i class="fas fa-rotate-left"></i> Reset
                </button>
            </div>
        </div>
    </div>


    <!-- Stat Grid -->
    <div class="stat-grid">
        <div class="stat-card" onclick="switchPage('riwayat-laporan')" style="cursor: pointer;">
            <div class="stat-info">
                <h3 id="stat-laporan-count">Rp <?= number_format($totalRealisasi ?? 0, 0, ',', '.'); ?></h3>
                <p>Pelaporan Dana</p>
            </div>
            <div class="stat-icon" style="background: linear-gradient(135deg, #29b6f6, #0288d1);">
                <i class="fas fa-file-contract"></i>
            </div>
        </div>
        <div class="stat-card" onclick="switchPage('riwayat-pengajuan')" style="cursor: pointer;">
            <div class="stat-info">
                <h3 id="stat-pencairan-count">Rp <?= number_format($totalPencairan ?? 0, 0, ',', '.'); ?></h3>
                <p>Pencairan Dana</p>
            </div>
            <div class="stat-icon" style="background: linear-gradient(135deg, #66bb6a, #43a047);">
                <i class="fas fa-file-invoice-dollar"></i>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-info">
                <h3 id="stat-saldo-display">Rp <?= number_format($sisaSaldo ?? 0, 0, ',', '.'); ?></h3>
                <p>Sisa Saldo Pencairan</p>
            </div>
            <div class="stat-icon" style="background: linear-gradient(135deg, #ffa726, #fb8c00);">
                <i class="fas fa-wallet"></i>
            </div>
        </div>
    </div>


    <!-- Grafik & Diagram Dashboard -->
    <div class="dashboard-flex-row">
        <!-- Grafik 1: Pencairan Berdasarkan Tanggal -->
        <div class="card flex-1">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px;">
                <h4 class="card-title-sm" style="margin: 0;"><i class="fas fa-chart-line" style="color: var(--primary);"></i> Grafik Pencairan Dana</h4>
                <span class="badge" style="background:#e8f5e9; color:#2e7d32; font-size: 0.7rem;" id="badgeTotalPencairan">Rp 0</span>
            </div>
            <div style="position: relative; height: 280px;">
                <canvas id="pencairanChart"></canvas>
            </div>
        </div>

        <!-- Grafik 2: Diagram Bulat Statistik Pelaporan Berdasarkan Kategori -->
        <div class="card flex-1">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px;">
                <h4 class="card-title-sm" style="margin: 0;"><i class="fas fa-chart-pie" style="color: var(--primary);"></i> Statistik Pelaporan per Kategori</h4>
                <span class="badge" style="background:#e1f5fe; color:#0288d1; font-size: 0.7rem;" id="badgeTotalPelaporan">Rp 0</span>
            </div>
            <div style="position: relative; height: 280px; display: flex; justify-content: center; align-items: center;">
                <canvas id="kategoriLaporanChart"></canvas>
            </div>
        </div>
    </div>
</div>



<!-- SECTION 3: RIWAYAT PENGAJUAN -->
<div id="section-riwayat-pengajuan" class="view-section" style="display: none;">
    <div class="page-header flex-between-responsive" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
        <div>
            <h2 class="page-title">Riwayat & Daftar Pencairan</h2>
            <div class="greeting-text" style="margin-bottom: 0;">Kelola rincian item belanja serta pantau alur approval kegiatan unit Anda.</div>
        </div>
        <?php if (($appSettings['kabag_show_btn_pengajuan'] ?? '1') === '1'): ?>
        <button class="btn-save" onclick="openRincianModal('NEW')" style="padding: 10px 15px; border-radius: 8px;">
            <i class="fas fa-plus"></i> Ajukan Pencairan
        </button>
        <?php endif; ?>
    </div>

    <div class="card">
        <div style="margin-bottom: 15px; display: flex; gap: 10px; align-items: center; flex-wrap: wrap;" class="filter-bar">
            <input type="text" id="filterSearch" class="form-control" style="width: auto; min-width: 200px; flex-grow: 1; padding: 8px 12px;" placeholder="Cari Judul atau No. Pengajuan..." oninput="renderMainTable()">
            <select id="filterStatus" class="form-control" style="width: auto; min-width: 150px; padding: 8px 12px;" onchange="renderMainTable()">
                <option value="">Semua Status</option>
                <option value="Draft">Draft</option>
                <option value="Submitted">Submitted (Diajukan)</option>
                <option value="Completed">Completed (Disetujui)</option>
                <option value="Rejected">Rejected (Ditolak)</option>
            </select>
            <select id="filterKategori" class="form-control" style="width: auto; min-width: 150px; padding: 8px 12px;" onchange="renderMainTable()">
                <option value="">Semua Kategori</option>
                <option value="OP-01">Rutin Kantor</option>
                <option value="OP-02">Kegiatan Akademik</option>
            </select>
        </div>
        <div class="table-container">
            <table class="custom-table table-to-cards" id="mainPengajuanTable">
                <thead>
                    <tr>
                        <th>No. Pengajuan</th>
                        <th>Tanggal</th>
                        <th>Judul Pengajuan</th>
                        <th>Nominal</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody id="pengajuanListBody">
                    <!-- Dinamis terisi via JS -->
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- SECTION 5: RIWAYAT LAPORAN -->
<div id="section-riwayat-laporan" class="view-section" style="display: none;">
    <div class="page-header flex-between-responsive" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
        <div>
            <h2 class="page-title">Riwayat Laporan (LPJ)</h2>
            <div class="greeting-text" style="margin-bottom: 0;">Pantau status laporan pertanggungjawaban yang telah Anda ajukan.</div>
        </div>
        <?php if (($appSettings['kabag_show_btn_lpj'] ?? '1') === '1'): ?>
        <button class="btn-save" onclick="openLaporanModal('NEW')" style="padding: 10px 15px; border-radius: 8px;">
            <i class="fas fa-plus"></i> Tambah Pelaporan
        </button>
        <?php endif; ?>
    </div>

    <div class="card">
        <div style="margin-bottom: 15px; display: flex; gap: 10px; align-items: center; flex-wrap: wrap;" class="filter-bar">
            <input type="text" id="filterLaporanSearch" class="form-control" style="width: auto; min-width: 200px; flex-grow: 1; padding: 8px 12px;" placeholder="Cari Kode LPJ atau Kode Ajuan..." oninput="renderLaporanTable()">
            <select id="filterLaporanStatus" class="form-control" style="width: auto; min-width: 150px; padding: 8px 12px;" onchange="renderLaporanTable()">
                <option value="">Semua Status</option>
                <option value="Draft">Draft</option>
                <option value="Submitted">Submitted (Diajukan)</option>
                <option value="Completed">Completed (Disetujui)</option>
                <option value="Rejected">Rejected (Ditolak)</option>
            </select>
            <button type="button" class="btn-save" onclick="exportAllLaporanExcel()" style="padding: 8px 14px; background: #2e7d32; border-color: #2e7d32; display: flex; align-items: center; gap: 6px;" title="Export Semua Laporan ke Excel">
                <i class="fas fa-file-excel"></i> Export Excel
            </button>
        </div>
        <div class="table-container">
            <table class="custom-table table-to-cards" id="mainLaporanTable">
                <thead>
                    <tr>
                        <th>No. LPJ</th>
                        <th>Kode Ajuan Ref</th>
                        <th>Tanggal Lapor</th>
                        <th>Total Pengeluaran</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody id="laporanListBody">
                    <!-- Dinamis terisi via JS -->
                </tbody>
            </table>
        </div>
    </div>
</div>
<!-- MODAL UTAMA DUA TAHAP: ISI RINCIAN BELANJA -->
<div id="rincianDetailModal" class="modal-overlay" style="z-index: 2005;">
    <div class="modal-content" style="max-width: 800px; max-height: 90vh;">
        <div class="modal-header">
            <h4>Manajemen Rincian Belanja Kegiatan</h4>
            <button class="btn-close-modal" onclick="closeRincianModal()">&times;</button>
        </div>
        <div class="modal-body" style="overflow-y: auto;">
            <!-- Info Header Pengajuan (Editable) -->
            <div style="background: #f1f8f7; border: 1px solid #b2dfdb; border-radius: 8px; padding: 15px; margin-bottom: 20px;">
                <div class="form-grid">
                    <div class="form-group" style="margin-bottom: 0;">
                        <label style="font-size: 0.75rem;">Kode Pengajuan</label>
                        <input type="text" class="form-control" id="modalFormKode" readonly style="background-color: #e9ecef; font-weight: 600; color: #555;">
                    </div>
                    <div class="form-group" style="margin-bottom: 0;">
                        <label style="font-size: 0.75rem;">Judul Kegiatan / Pengadaan *</label>
                        <input type="text" class="form-control" id="modalFormJudul" placeholder="Contoh: Pengadaan ATK Ujian PBA 2026" onchange="updateDraftHeader()">
                    </div>
                    <div class="form-group" style="margin-bottom: 0;">
                        <label style="font-size: 0.75rem;">Tanggal Pengajuan *</label>
                        <input type="date" class="form-control" id="modalFormTanggal" onchange="updateDraftHeader()">
                    </div>
                    <div class="form-group" style="margin-bottom: 0;">
                        <label style="font-size: 0.75rem;">Link Drive File Nota / Dokumen Pendukung</label>
                        <input type="url" class="form-control" id="modalFormFilePengajuan" placeholder="https://drive.google.com/..." onchange="updateDraftHeader()">
                    </div>
                </div>
            </div>

            <!-- List Item Cart CRUD -->
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom: 12px;">
                <h5 style="margin:0; font-size:0.8rem; color:#333; font-weight:700;"><i class="fas fa-list-check"></i> Item Anggaran</h5>
                <button type="button" class="btn-save" style="padding: 4px 10px; font-size: 0.65rem;" onclick="openItemFormModal()">
                    <i class="fas fa-plus"></i> Tambah Item
                </button>
            </div>

            <div class="table-container" style="border: 1px solid #eee; border-radius: 6px; overflow: hidden; margin-bottom: 20px;">
                <table class="custom-table" id="tableModalRincian">
                    <thead>
                        <tr style="background:#f9fafb;">
                            <th style="width:40px; text-align:center;">No</th>
                            <th>Nama Item / Spesifikasi</th>
                            <th style="width:60px; text-align:center;">Vol</th>
                            <th style="text-align:right; width:120px;">Harga Satuan</th>
                            <th style="text-align:right; width:120px;">Subtotal</th>
                            <th style="width:80px; text-align:center;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody id="modalRincianBody">
                        <!-- Terisi via JS -->
                    </tbody>
                    <tfoot>
                        <tr style="background: #f1f8f7;">
                            <td colspan="4" style="text-align: right; font-weight: 700; color: #555;">Total Estimasi:</td>
                            <td style="text-align: right; font-weight: 800; color: var(--primary-dark);" id="modalRincianTotalDisplay">Rp 0</td>
                            <td></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
        <div class="modal-footer" style="display: flex; justify-content: space-between; align-items: center; width: 100%;">
            <button type="button" class="btn-cancel" onclick="closeRincianModal()">Tutup</button>
            <div style="display: flex; gap: 8px;">
                <button type="button" class="btn-save" onclick="saveDraftPengajuan()"><i class="fas fa-save"></i> Simpan Draft</button>
                <button type="button" class="btn-save" style="background: #1976d2;" onclick="submitPengajuanFromModal()"><i class="fas fa-paper-plane"></i> Ajukan Langsung</button>
            </div>
        </div>
    </div>
</div>

<!-- POP-UP TAMBAH ITEM DETIL BELANJA -->
<div id="itemModal" class="modal-overlay" style="z-index: 2010;">
    <div class="modal-content" style="max-width: 400px;">
        <div class="modal-header">
            <h4 id="itemModalTitle">Tambah Rincian Item</h4>
            <button class="btn-close-modal" onclick="closeItemFormModal()">&times;</button>
        </div>
        <div class="modal-body">
            <input type="hidden" id="itemIndex" value="-1">
            <div class="form-group">
                <label>Nama Item / Spesifikasi Kegiatan *</label>
                <input type="text" class="form-control" id="itemUraian" placeholder="Contoh: Kertas HVS A4 80gr" required>
            </div>
            
            <div class="form-group">
                <label>Volume *</label>
                <input type="number" class="form-control" id="itemVolume" min="1" value="1" required oninput="calculateItemSubtotal()">
            </div>

            <div class="form-group">
                <label>Harga Satuan *</label>
                <input type="number" class="form-control" id="itemHarga" min="0" placeholder="Contoh: 65000" required oninput="calculateItemSubtotal()">
            </div>

            <div class="form-group">
                <label>Jumlah Subtotal</label>
                <input type="text" class="form-control" id="itemSubtotalDisplay" readonly value="Rp 0" style="font-weight:700; color:var(--primary-dark); background:#f5f5f5;">
                <input type="hidden" id="itemSubtotal" value="0">
            </div>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn-cancel" onclick="closeItemFormModal()">Batal</button>
            <button type="button" class="btn-save" onclick="saveItem()">Simpan Item</button>
        </div>
    </div>
</div>

<!-- MODAL UTAMA DUA TAHAP: ISI RINCIAN LAPORAN (LPJ) -->
<div id="laporanDetailModal" class="modal-overlay" style="z-index: 2005;">
    <div class="modal-content" style="max-width: 800px; max-height: 90vh;">
        <div class="modal-header">
            <h4>Manajemen Rincian Laporan Pertanggungjawaban</h4>
            <button class="btn-close-modal" onclick="closeLaporanModal()">&times;</button>
        </div>
        <div class="modal-body" style="overflow-y: auto;">
            <!-- Info Header LPJ (Editable) -->
            <div style="background: #f1f8f7; border: 1px solid #b2dfdb; border-radius: 8px; padding: 15px; margin-bottom: 20px;">
                <div class="form-grid">
                    <div class="form-group" style="margin-bottom: 0;">
                        <label style="font-size: 0.75rem;">Kode LPJ</label>
                        <input type="text" class="form-control" id="modalFormKodeLaporan" readonly style="background-color: #e9ecef; font-weight: 600; color: #555;">
                    </div>
                    <div class="form-group" style="margin-bottom: 0;">
                        <label style="font-size: 0.75rem;">Kode Ajuan (Referensi) *</label>
                        <select class="form-control" id="modalFormKodeAjuanLaporan" onchange="autoFillLaporanFromAjuan()">
                            <option value="">-- Pilih Ajuan (Referensi) --</option>
                        </select>
                    </div>
                    <div class="form-group" style="margin-bottom: 0;">
                        <label style="font-size: 0.75rem;">Tanggal Lapor *</label>
                        <input type="date" class="form-control" id="modalFormTanggalLaporan" onchange="updateDraftLaporan()">
                    </div>
                    <div class="form-group" style="margin-bottom: 0;">
                        <label style="font-size: 0.75rem;">Link Drive File Nota / Bukti LPJ</label>
                        <input type="url" class="form-control" id="modalFormFileLaporan" placeholder="https://drive.google.com/..." onchange="updateDraftLaporan()">
                    </div>
                </div>
            </div>

            <!-- List Item Cart CRUD -->
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom: 12px;">
                <h5 style="margin:0; font-size:0.8rem; color:#333; font-weight:700;"><i class="fas fa-list-check"></i> Item Realisasi Anggaran</h5>
                <button type="button" class="btn-save" style="padding: 4px 10px; font-size: 0.65rem;" onclick="openItemLaporanModal()">
                    <i class="fas fa-plus"></i> Tambah Item
                </button>
            </div>

            <div class="table-container" style="border: 1px solid #eee; border-radius: 6px; overflow: hidden; margin-bottom: 20px;">
                <table class="custom-table" id="tableModalRincianLaporan">
                    <thead>
                        <tr style="background:#f9fafb;">
                            <th style="width:40px; text-align:center;">No</th>
                            <th>Nama Item / Spesifikasi</th>
                            <th style="width:160px;">Kategori</th>
                            <th style="width:55px; text-align:center;">Vol</th>
                            <th style="text-align:right; width:120px;">Harga Satuan</th>
                            <th style="text-align:right; width:120px;">Subtotal</th>
                            <th style="width:80px; text-align:center;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody id="modalRincianLaporanBody">
                        <!-- Terisi via JS -->
                    </tbody>
                    <tfoot>
                        <tr style="background: #f1f8f7;">
                            <td colspan="5" style="text-align: right; font-weight: 700; color: #555;">Total Dana Cair (Ajuan):</td>
                            <td style="text-align: right; font-weight: 700; color: #333;" id="modalRincianDanaCairDisplay">Rp 0</td>
                            <td></td>
                        </tr>
                        <tr id="rowModalSudahDilaporkan" style="background: #f1f8f7; display: none;">
                            <td colspan="5" style="text-align: right; font-weight: 600; color: #64748b;">Sudah Dilaporkan Sebelumnya:</td>
                            <td style="text-align: right; font-weight: 700; color: #475569;" id="modalRincianSudahDilaporkanDisplay">Rp 0</td>
                            <td></td>
                        </tr>
                        <tr id="rowModalSisaTersedia" style="background: #f1f8f7; display: none;">
                            <td colspan="5" style="text-align: right; font-weight: 700; color: #2e7d32;">Sisa Belum Dilaporkan:</td>
                            <td style="text-align: right; font-weight: 700; color: #2e7d32;" id="modalRincianSisaTersediaDisplay">Rp 0</td>
                            <td></td>
                        </tr>
                        <tr style="background: #f1f8f7;">
                            <td colspan="5" style="text-align: right; font-weight: 700; color: #555;">Total Realisasi (Pelaporan):</td>
                            <td style="text-align: right; font-weight: 700; color: #333;" id="modalRincianTotalLaporanDisplay">Rp 0</td>
                            <td></td>
                        </tr>
                        <tr style="background: #e0f2f1;">
                            <td colspan="5" style="text-align: right; font-weight: 800; color: #00695c;">Sisa Saldo:</td>
                            <td style="text-align: right; font-weight: 800; color: #00695c;" id="modalRincianSaldoDisplay">Rp 0</td>
                            <td></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
        <div class="modal-footer" style="display: flex; justify-content: space-between; align-items: center; width: 100%;">
            <button type="button" class="btn-cancel" onclick="closeLaporanModal()">Tutup</button>
            <div style="display: flex; gap: 8px;">
                <button type="button" class="btn-save" onclick="saveDraftLaporan()"><i class="fas fa-save"></i> Simpan Draft</button>
                <button type="button" class="btn-save" style="background: #1976d2;" onclick="submitLaporanFromModal()"><i class="fas fa-paper-plane"></i> Ajukan LPJ</button>
            </div>
        </div>
    </div>
</div>

<!-- POP-UP TAMBAH ITEM DETIL BELANJA LAPORAN -->
<div id="itemLaporanModal" class="modal-overlay" style="z-index: 2010;">
    <div class="modal-content" style="max-width: 400px;">
        <div class="modal-header">
            <h4 id="itemLaporanModalTitle">Tambah Rincian Realisasi</h4>
            <button class="btn-close-modal" onclick="closeItemLaporanModal()">&times;</button>
        </div>
        <div class="modal-body">
            <input type="hidden" id="itemLaporanIndex" value="-1">
            <div class="form-group">
                <label>Nama Item / Spesifikasi Kegiatan *</label>
                <input type="text" class="form-control" id="itemLaporanUraian" placeholder="Contoh: Kertas HVS A4 80gr" required>
            </div>

            <div class="form-group">
                <label>Volume *</label>
                <input type="number" class="form-control" id="itemLaporanVolume" min="1" value="1" required oninput="calculateItemLaporanSubtotal()">
            </div>
            
            <div class="form-group">
                <label>Kategori Realisasi *</label>
                <select class="form-control" id="itemLaporanKategori" required>
                    <option value="">-- Pilih Kategori --</option>
                    <option value="Biaya Buku">Biaya Buku</option>
                    <option value="Biaya Seragam">Biaya Seragam</option>
                    <option value="Biaya Pelatihan dan Pendidikan">Biaya Pelatihan dan Pendidikan</option>
                    <option value="Biaya Makan - Lauk">Biaya Makan - Lauk</option>
                    <option value="Biaya Bahan Pokok">Biaya Bahan Pokok</option>
                    <option value="Biaya Rihlah">Biaya Rihlah</option>
                    <option value="Ekstrakulikuler">Ekstrakulikuler</option>
                    <option value="Biaya Kesehatan">Biaya Kesehatan</option>
                    <option value="Biaya Cuci/Loundry">Biaya Cuci/Loundry</option>
                    <option value="Biaya Proyek Pembangunan">Biaya Proyek Pembangunan</option>
                    <option value="Biaya Atas Pengiriman Barang">Biaya Atas Pengiriman Barang</option>
                    <option value="Biaya Administrasi & Umum">Biaya Administrasi & Umum</option>
                    <option value="Honor">Honor</option>
                    <option value="Tunjangan Karyawan">Tunjangan Karyawan</option>
                    <option value="Lembur Karyawan">Lembur Karyawan</option>
                    <option value="Listrik">Listrik</option>
                    <option value="Telepon dan Internet">Telepon dan Internet</option>
                    <option value="BBM, Parkir, Tol">BBM, Parkir, Tol</option>
                    <option value="ATK">ATK</option>
                    <option value="Kebersihan & Keamanan">Kebersihan & Keamanan</option>
                    <option value="Sumbangan">Sumbangan</option>
                    <option value="Perbaikan dan Pemeliharaan">Perbaikan dan Pemeliharaan</option>
                    <option value="Perjalanan Dinas">Perjalanan Dinas</option>
                    <option value="Sewa">Sewa</option>
                    <option value="Pemasaran">Pemasaran</option>
                    <option value="Dakwah">Dakwah</option>
                    <option value="Jamuan Tamu">Jamuan Tamu</option>
                    <option value="Iuran">Iuran</option>
                    <option value="Makan dan Minum">Makan dan Minum</option>
                    <option value="Administrasi Perijinan">Administrasi Perijinan</option>
                    <option value="Biaya Lain-lain">Biaya Lain-lain</option>
                </select>
            </div>

            <div class="form-group">
                <label>Harga Satuan Realisasi (Rp) *</label>
                <input type="number" class="form-control" id="itemLaporanHarga" min="0" placeholder="Contoh: 65000" required oninput="calculateItemLaporanSubtotal()">
            </div>

            <div class="form-group" style="background: #f8fafc; padding: 10px; border-radius: 6px; border: 1px dashed #cbd5e1;">
                <label style="margin-bottom: 2px; color: #64748b; font-size: 0.7rem;">Subtotal Realisasi</label>
                <div id="itemLaporanSubtotalDisplay" style="font-weight: 700; font-size: 1.1rem; color: var(--primary-dark);">Rp 0</div>
                <input type="hidden" id="itemLaporanSubtotal" value="0">
            </div>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn-cancel" onclick="closeItemLaporanModal()">Batal</button>
            <button type="button" class="btn-save" onclick="saveLaporanItem()">Simpan Item</button>
        </div>
    </div>
</div>

<!-- MODAL DETAIL & STATUS TRACKING PENGAJUAN -->
<div id="viewPengajuanModal" class="modal-overlay" style="z-index: 2005;">
    <div class="modal-content" style="max-width: 720px; max-height: 90vh;">
        <div class="modal-header">
            <h4><i class="fas fa-file-invoice-dollar"></i> Detail & Riwayat Pengajuan</h4>
            <button class="btn-close-modal" onclick="closeViewPengajuanModal()">&times;</button>
        </div>
        <!-- Tab Navigation -->
        <div class="tab-nav-container">
            <button type="button" class="tab-nav-btn active" id="btnTabPengajuanDetail" onclick="switchPengajuanViewTab('detail')">
                <i class="fas fa-list-check"></i> Rincian Belanja
            </button>
            <button type="button" class="tab-nav-btn" id="btnTabPengajuanTracking" onclick="switchPengajuanViewTab('tracking')">
                <i class="fas fa-route"></i> Status & Riwayat
            </button>
        </div>
        <div class="modal-body" style="overflow-y: auto; padding: 16px 20px;">
            <!-- TAB 1: DETAIL RINCIAN -->
            <div id="tabContentPengajuanDetail">
                <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 12px 14px; margin-bottom: 14px;">
                    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 8px;">
                        <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
                            <span id="viewPengajuanKode" style="font-weight: 700; color: var(--primary-dark); font-size: 0.95rem;">-</span>
                            <span id="viewPengajuanStatusBadge">-</span>
                        </div>
                        <div id="viewPengajuanFile" style="font-size: 0.78rem;">-</div>
                    </div>
                    <div id="viewPengajuanJudul" style="margin-top: 6px; font-weight: 600; color: #1e293b; font-size: 0.86rem;">-</div>
                    <div style="margin-top: 4px; font-size: 0.76rem; color: #64748b; display: flex; flex-wrap: wrap; gap: 6px 14px;">
                        <span><i class="fas fa-calendar-alt" style="margin-right: 4px;"></i><span id="viewPengajuanTanggal">-</span></span>
                    </div>
                </div>

                <div class="table-container" style="border: 1px solid #e2e8f0; border-radius: 8px; overflow: hidden; margin-bottom: 10px;">
                    <table class="custom-table" id="tableViewPengajuanItems" style="margin-bottom: 0;">
                        <thead>
                            <tr style="background:#f8fafc;">
                                <th style="width:38px; text-align:center;">No</th>
                                <th>Item & Satuan</th>
                                <th style="width:130px; text-align:right;">Qty × Harga</th>
                                <th style="width:120px; text-align:right;">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody id="viewPengajuanItemsBody">
                            <!-- Dinamis via JS -->
                        </tbody>
                        <tfoot>
                            <tr style="background: #f8fafc; border-top: 2px solid #e2e8f0;">
                                <td colspan="3" style="text-align: right; font-size: 0.78rem; color: #475569; font-weight: 700;">Total Estimasi</td>
                                <td style="text-align: right; font-weight: 800; color: var(--primary-dark); font-variant-numeric: tabular-nums;" id="viewPengajuanTotalDisplay">Rp 0</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>

            <!-- TAB 2: STATUS & RIWAYAT PENGAJUAN -->
            <div id="tabContentPengajuanTracking" style="display: none;">
                <div id="viewPengajuanTrackingBody" style="display: flex; flex-direction: column; gap: 10px;">
                    <!-- Dinamis via JS (Timeline) -->
                </div>
            </div>
        </div>
        <div class="modal-footer" style="display: flex; justify-content: flex-start; align-items: center; padding: 12px 20px;">
            <button type="button" class="btn-cancel" onclick="closeViewPengajuanModal()" style="padding: 7px 14px; font-size: 0.8rem;">Tutup</button>
        </div>
    </div>
</div>

<!-- MODAL DETAIL & STATUS TRACKING LAPORAN (LPJ) -->
<div id="viewLaporanModal" class="modal-overlay" style="z-index: 2005;">
    <div class="modal-content" style="max-width: 720px; max-height: 90vh;">
        <div class="modal-header">
            <h4><i class="fas fa-file-contract"></i> Detail & Riwayat LPJ</h4>
            <button class="btn-close-modal" onclick="closeViewLaporanModal()">&times;</button>
        </div>
        <!-- Tab Navigation -->
        <div class="tab-nav-container">
            <button type="button" class="tab-nav-btn active" id="btnTabLaporanDetail" onclick="switchLaporanViewTab('detail')">
                <i class="fas fa-list-check"></i> Rincian Belanja
            </button>
            <button type="button" class="tab-nav-btn" id="btnTabLaporanTracking" onclick="switchLaporanViewTab('tracking')">
                <i class="fas fa-route"></i> Status & Riwayat
            </button>
        </div>
        <div class="modal-body" style="overflow-y: auto; padding: 16px 20px;">
            <!-- TAB 1: DETAIL REALISASI -->
            <div id="tabContentLaporanDetail">
                <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 12px 14px; margin-bottom: 14px;">
                    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 8px;">
                        <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
                            <span id="viewLaporanKode" style="font-weight: 700; color: var(--primary-dark); font-size: 0.95rem;">-</span>
                            <span id="viewLaporanStatusBadge">-</span>
                        </div>
                        <div id="viewLaporanFile" style="font-size: 0.78rem;">-</div>
                    </div>
                    <div style="margin-top: 6px; font-size: 0.76rem; color: #64748b; display: flex; flex-wrap: wrap; gap: 6px 14px;">
                        <span><i class="fas fa-calendar-alt" style="margin-right: 4px;"></i><span id="viewLaporanTanggal">-</span></span>
                        <span><i class="fas fa-link" style="margin-right: 4px;"></i>Ref: <strong id="viewLaporanRefAjuan" style="color: #334155;">-</strong></span>
                    </div>
                </div>

                <div class="table-container" style="border: 1px solid #e2e8f0; border-radius: 8px; overflow: hidden; margin-bottom: 10px;">
                    <table class="custom-table" id="tableViewLaporanItems" style="margin-bottom: 0;">
                        <thead>
                            <tr style="background:#f8fafc;">
                                <th style="width:38px; text-align:center;">No</th>
                                <th>Item & Kategori</th>
                                <th style="width:130px; text-align:right;">Qty × Harga</th>
                                <th style="width:120px; text-align:right;">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody id="viewLaporanItemsBody">
                            <!-- Dinamis via JS -->
                        </tbody>
                        <tfoot>
                            <tr style="background: #f8fafc; border-top: 2px solid #e2e8f0;">
                                <td colspan="3" style="text-align: right; font-size: 0.76rem; color: #64748b; font-weight: 600;">Dana Pencairan</td>
                                <td style="text-align: right; font-weight: 700; color: #1e293b; font-variant-numeric: tabular-nums;" id="viewLaporanDanaCairDisplay">Rp 0</td>
                            </tr>
                            <tr id="rowViewLaporanSudahLain" style="background: #f8fafc; display: none;">
                                <td colspan="3" style="text-align: right; font-size: 0.76rem; color: #64748b; font-weight: 600;">Dilaporkan LPJ Lain</td>
                                <td style="text-align: right; font-weight: 600; color: #475569; font-variant-numeric: tabular-nums;" id="viewLaporanSudahLainDisplay">Rp 0</td>
                            </tr>
                            <tr style="background: #f8fafc;">
                                <td colspan="3" style="text-align: right; font-size: 0.76rem; color: #64748b; font-weight: 600;">Total Realisasi</td>
                                <td style="text-align: right; font-weight: 700; color: var(--primary-dark); font-variant-numeric: tabular-nums;" id="viewLaporanTotalDisplay">Rp 0</td>
                            </tr>
                            <tr style="background: #f8fafc;">
                                <td colspan="3" style="text-align: right; font-size: 0.78rem; color: #475569; font-weight: 700;">Sisa Saldo</td>
                                <td style="text-align: right; font-weight: 800; color: var(--primary-dark); font-variant-numeric: tabular-nums;" id="viewLaporanSaldoDisplay">Rp 0</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>

            <!-- TAB 2: STATUS & RIWAYAT PELAPORAN -->
            <div id="tabContentLaporanTracking" style="display: none;">
                <div id="viewLaporanTrackingBody" style="display: flex; flex-direction: column; gap: 10px;">
                    <!-- Dinamis via JS (Timeline) -->
                </div>
            </div>
        </div>
        <div class="modal-footer" style="display: flex; justify-content: space-between; align-items: center; padding: 12px 20px;">
            <button type="button" class="btn-cancel" onclick="closeViewLaporanModal()" style="padding: 7px 14px; font-size: 0.8rem;">Tutup</button>
            <div id="viewLaporanUserActionArea" style="display: flex; gap: 8px; align-items: center;"></div>
        </div>
    </div>
</div>

<script>
    // State global untuk daftar pengajuan (dari database)
    let pengajuanList = <?= json_encode(!empty($jsPengajuanList) ? $jsPengajuanList : [], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?>;

    // Pointer pengajuan aktif yang sedang diisi rinciannya
    let activePengajuanNo = null;

    // Render Table
    function renderMainTable() {
        const tbody = document.getElementById('pengajuanListBody');
        if (!tbody) return;

        const filterSearch = (document.getElementById('filterSearch')?.value || '').toLowerCase();
        const filterStatus = document.getElementById('filterStatus')?.value || '';
        const filterKategori = document.getElementById('filterKategori')?.value || '';

        let filteredList = pengajuanList.filter(p => {
            const matchSearch = p.judul.toLowerCase().includes(filterSearch) || p.no.toLowerCase().includes(filterSearch);
            const matchStatus = filterStatus === '' || p.status === filterStatus;
            const matchKategori = filterKategori === '' || p.kategori === filterKategori;
            return matchSearch && matchStatus && matchKategori;
        });

        if (filteredList.length === 0) {
            tbody.innerHTML = '<tr><td colspan="7" class="text-center" style="padding: 20px; color:#888;">Belum ada pengajuan kegiatan atau tidak ada hasil yang cocok.</td></tr>';
            return;
        }

        tbody.innerHTML = filteredList.map(p => {
            let statusBadge = '';
            let actionBtn = '';

            if (p.status === 'Draft') {
                statusBadge = '<span class="badge" style="background:#eee; color:#666;">Draft</span>';
                actionBtn = `
                    <div style="display: flex; gap: 4px; justify-content: center;">
                        <button class="action-btn" style="background: #1976d2; color: white;" onclick="confirmSubmitPengajuan('${p.no}')" title="Ajukan"><i class="fas fa-paper-plane"></i></button>
                        <button class="action-btn" style="background: #388e3c; color: white;" onclick="openRincianModal('${p.no}')" title="Isi Rincian"><i class="fas fa-list-check"></i></button>
                        <button class="action-btn btn-delete" onclick="deleteActivityHeader('${p.no}')" title="Hapus Kegiatan"><i class="fas fa-trash-can"></i></button>
                    </div>
                `;
            } else {
                if (p.status === 'Submitted') {
                    statusBadge = '<span class="badge" style="background:#e3f2fd; color:#1976d2;">Diajukan</span>';
                } else if (p.status === 'Rejected') {
                    statusBadge = '<span class="badge" style="background:#ffebee; color:#c62828;">Ditolak</span>';
                } else {
                    statusBadge = '<span class="badge bg-green">Disetujui</span>';
                }
                actionBtn = `<button class="action-btn btn-view" onclick="openViewPengajuanModal('${p.no}')" title="Lihat Detail & Riwayat Pengajuan"><i class="fas fa-eye"></i></button>`;
            }

            return `
                <tr>
                    <td data-label="No. Pengajuan" style="font-weight: 700; color: var(--primary-dark);">${p.no}</td>
                    <td data-label="Tanggal">${p.tanggal}</td>
                    <td data-label="Judul Pengajuan"><strong>${eHTML(p.judul)}</strong></td>
                    <td data-label="Nominal" style="font-weight: 700;">Rp ${p.nominal.toLocaleString('id-ID')}</td>
                    <td data-label="Status">${statusBadge}</td>
                    <td data-label="Aksi" style="text-align: center;">${actionBtn}</td>
                </tr>
            `;
        }).join('');

        // Sinkronisasi data ke charts & counter jika filter aktif
        if (typeof updateDashboardCharts === 'function' && document.getElementById('dashFilterStartDate')?.value) {
            updateDashboardCharts();
        }
    }

    function updateDraftHeader() {
        if (!activePengajuanNo) return;
        const p = pengajuanList.find(x => x.no === activePengajuanNo);
        if (p) {
            p.judul = document.getElementById('modalFormJudul').value.trim();
            const filePengajuanInput = document.getElementById('modalFormFilePengajuan');
            if (filePengajuanInput) p.file = filePengajuanInput.value.trim();
            // parse date format from YYYY-MM-DD back to DD-MM-YYYY if needed, or just save it
            const tglVal = document.getElementById('modalFormTanggal').value;
            if (tglVal) {
                const parts = tglVal.split('-');
                if (parts.length === 3) p.tanggal = `${parts[2]}-${parts[1]}-${parts[0]}`;
            }
            renderMainTable();
        }
    }

    // Open Rincian Modal (can handle NEW or existing)
    function openRincianModal(no) {
        if (no === 'NEW') {
            const date = new Date();
            const dateStr = `${String(date.getDate()).padStart(2, '0')}-${String(date.getMonth() + 1).padStart(2, '0')}-${date.getFullYear()}`;
            const newNo = `PKU/PBA/${date.getFullYear()}/${String(date.getMonth() + 1).padStart(2, '0')}/${String(pengajuanList.length + 1).padStart(3, '0')}`;

            const newHeader = {
                id: null,
                no: newNo,
                tanggal: dateStr,
                judul: '',
                kategori: 'OP-01',
                nominal: 0,
                status: 'Draft',
                approval: 'Draft Pengajuan',
                items: [],
                file: null
            };

            pengajuanList.unshift(newHeader);
            no = newNo;
            renderMainTable();
        }

        activePengajuanNo = no;
        const p = pengajuanList.find(x => x.no === no);
        if (!p) return;

        // format date from DD-MM-YYYY to YYYY-MM-DD for input type date
        let dateVal = '';
        if (p.tanggal) {
            const parts = p.tanggal.split('-');
            if (parts.length === 3) {
                if (parts[0].length === 4) {
                    dateVal = p.tanggal;
                } else {
                    dateVal = `${parts[2]}-${parts[1]}-${parts[0]}`;
                }
            }
        }
        if (!dateVal) {
            const now = new Date();
            dateVal = `${now.getFullYear()}-${String(now.getMonth() + 1).padStart(2, '0')}-${String(now.getDate()).padStart(2, '0')}`;
        }

        document.getElementById('modalFormKode').value = p.no;
        document.getElementById('modalFormJudul').value = p.judul || '';
        document.getElementById('modalFormTanggal').value = dateVal;
        const filePengajuanInput = document.getElementById('modalFormFilePengajuan');
        if (filePengajuanInput) filePengajuanInput.value = p.file || '';

        renderModalRincianItems();
        document.getElementById('rincianDetailModal').classList.add('active');
    }

    function closeRincianModal() {
        const p = pengajuanList.find(x => x.no === activePengajuanNo);
        // Clean up empty drafts if closed without saving/filling details
        if (p && !p.id && p.status === 'Draft' && p.judul === '' && (!p.items || p.items.length === 0)) {
             pengajuanList = pengajuanList.filter(x => x.no !== activePengajuanNo);
             renderMainTable();
        }
        document.getElementById('rincianDetailModal').classList.remove('active');
        activePengajuanNo = null;
    }

    function saveDraftPengajuan() {
        if (!activePengajuanNo) return;
        const p = pengajuanList.find(x => x.no === activePengajuanNo);
        if (!p) return;

        const judul = document.getElementById('modalFormJudul').value.trim();
        if (!judul) {
            showAlert('Judul Wajib Diisi', 'Silakan isi judul kegiatan sebelum menyimpan draft.', 'warning');
            document.getElementById('modalFormJudul').focus();
            return;
        }

        const tglVal = document.getElementById('modalFormTanggal').value;
        let tglKirim = tglVal;
        if (tglVal) {
            const parts = tglVal.split('-');
            if (parts.length === 3) {
                p.tanggal = `${parts[2]}-${parts[1]}-${parts[0]}`;
                tglKirim = tglVal;
            }
        } else {
            const now = new Date();
            tglKirim = `${now.getFullYear()}-${String(now.getMonth() + 1).padStart(2, '0')}-${String(now.getDate()).padStart(2, '0')}`;
            p.tanggal = `${String(now.getDate()).padStart(2, '0')}-${String(now.getMonth() + 1).padStart(2, '0')}-${now.getFullYear()}`;
        }

        p.judul = judul;

        const filePengajuanInput = document.getElementById('modalFormFilePengajuan');
        if (filePengajuanInput) p.file = filePengajuanInput.value.trim();

        showLoading();
        fetch((window.BASE_URL || '') + 'index.php?url=api/pengajuan_create', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                id: p.id || null,
                no_pengajuan: p.no,
                judul: p.judul,
                nominal: p.nominal || 0,
                status: 'draft',
                tanggal_pengajuan: tglKirim,
                file_pendukung: p.file || null,
                items: p.items || []
            })
        })
        .then(res => res.json())
        .then(data => {
            hideLoading();
            if (data.success) {
                if (data.data) {
                    if (data.data.id) p.id = data.data.id;
                    if (data.data.no_pengajuan) {
                        p.no = data.data.no_pengajuan;
                        activePengajuanNo = data.data.no_pengajuan;
                        document.getElementById('modalFormKode').value = data.data.no_pengajuan;
                    }
                }
                p.status = 'Draft';
                p.approval = 'Draft Pengajuan';
                renderMainTable();
                showAlert('Draft Tersimpan', data.message || 'Draft pengajuan berhasil disimpan ke database.', 'success');
                document.getElementById('rincianDetailModal').classList.remove('active');
                activePengajuanNo = null;
            } else {
                showAlert('Gagal Menyimpan', data.message || 'Terjadi kesalahan saat menyimpan draft.', 'error');
            }
        })
        .catch(err => {
            hideLoading();
            console.error(err);
            showAlert('Error', 'Gagal terhubung ke server untuk menyimpan draft.', 'error');
        });
    }

    function submitPengajuanFromModal() {
        if (!activePengajuanNo) return;
        const p = pengajuanList.find(x => x.no === activePengajuanNo);
        if (!p) return;

        const judul = document.getElementById('modalFormJudul').value.trim();
        if (!judul) {
            showAlert('Data Belum Lengkap', 'Judul kegiatan wajib diisi.', 'error');
            document.getElementById('modalFormJudul').focus();
            return;
        }

        if (!p.items || p.items.length === 0) {
            showAlert('Data Belum Lengkap', 'Rincian item belanja wajib diisi minimal 1 item sebelum diajukan.', 'error');
            return;
        }

        const tglVal = document.getElementById('modalFormTanggal').value;
        let tglKirim = tglVal;
        if (tglVal) {
            const parts = tglVal.split('-');
            if (parts.length === 3) {
                p.tanggal = `${parts[2]}-${parts[1]}-${parts[0]}`;
                tglKirim = tglVal;
            }
        } else {
            const now = new Date();
            tglKirim = `${now.getFullYear()}-${String(now.getMonth() + 1).padStart(2, '0')}-${String(now.getDate()).padStart(2, '0')}`;
            p.tanggal = `${String(now.getDate()).padStart(2, '0')}-${String(now.getMonth() + 1).padStart(2, '0')}-${now.getFullYear()}`;
        }

        p.judul = judul;
        const filePengajuanInput = document.getElementById('modalFormFilePengajuan');
        if (filePengajuanInput) p.file = filePengajuanInput.value.trim();

        showConfirm(
            'Ajukan Kegiatan',
            'Apakah Anda yakin ingin mengajukan kegiatan ini? Setelah diajukan, rincian tidak dapat diedit kembali.',
            () => {
                showLoading();
                fetch((window.BASE_URL || '') + 'index.php?url=api/pengajuan_create', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        id: p.id || null,
                        no_pengajuan: p.no,
                        judul: p.judul,
                        nominal: p.nominal || 0,
                        status: 'submitted',
                        tanggal_pengajuan: tglKirim,
                        file_pendukung: p.file || null,
                        items: p.items || []
                    })
                })
                .then(res => res.json())
                .then(res => {
                    hideLoading();
                    if (res.success) {
                        if (res.data && res.data.id) p.id = res.data.id;
                        p.status = 'Submitted';
                        p.approval = 'Verifikasi Keuangan';
                        renderMainTable();
                        document.getElementById('rincianDetailModal').classList.remove('active');
                        activePengajuanNo = null;
                        showAlert('Ajuan Terkirim', 'Pengajuan berhasil diajukan ke Keuangan.', 'success');
                        setTimeout(() => location.reload(), 1000);
                    } else {
                        showAlert('Gagal Mengajukan', res.message || 'Terjadi kesalahan saat mengajukan.', 'error');
                    }
                })
                .catch(err => {
                    hideLoading();
                    console.error(err);
                    showAlert('Error', 'Gagal menghubungi server.', 'error');
                });
            }
        );
    }

    // Rincian Modal Items Rendering
    function renderModalRincianItems() {
        const p = pengajuanList.find(x => x.no === activePengajuanNo);
        if (!p) return;

        const tbody = document.getElementById('modalRincianBody');

        if (!p.items || p.items.length === 0) {
            tbody.innerHTML = '<tr><td colspan="6" class="text-center" style="padding: 20px; color:#888;">Belum ada rincian item. Silakan tambah item belanja.</td></tr>';
            document.getElementById('modalRincianTotalDisplay').innerText = 'Rp 0';
            return;
        }

        let total = 0;
        tbody.innerHTML = p.items.map((item, idx) => {
            total += item.subtotal;
            return `
                <tr>
                    <td style="text-align:center; font-weight:600; color:#666;">${idx + 1}</td>
                    <td><strong>${eHTML(item.uraian)}</strong></td>
                    <td style="text-align:center;">${item.volume}</td>
                    <td style="text-align:right;">Rp ${item.harga.toLocaleString('id-ID')}</td>
                    <td style="text-align:right; font-weight:700; color:var(--primary-dark);">Rp ${item.subtotal.toLocaleString('id-ID')}</td>
                    <td style="text-align:center;">
                        <button type="button" class="action-btn btn-edit" style="padding: 4px 8px; font-size: 0.65rem;" onclick="openItemFormModal(${idx})"><i class="fas fa-edit"></i></button>
                        <button type="button" class="action-btn btn-delete" style="padding: 4px 8px; font-size: 0.65rem;" onclick="deleteModalItem(${idx})"><i class="fas fa-trash"></i></button>
                    </td>
                </tr>
            `;
        }).join('');

        p.nominal = total;
        document.getElementById('modalRincianTotalDisplay').innerText = 'Rp ' + total.toLocaleString('id-ID');
    }

    // Item CRUD inside modal
    function openItemFormModal(index = -1) {
        const modal = document.getElementById('itemModal');
        const title = document.getElementById('itemModalTitle');
        const itemIdxInput = document.getElementById('itemIndex');

        const urInput = document.getElementById('itemUraian');
        const volInput = document.getElementById('itemVolume');
        const prInput = document.getElementById('itemHarga');
        const subDisplay = document.getElementById('itemSubtotalDisplay');
        const subVal = document.getElementById('itemSubtotal');

        itemIdxInput.value = index;

        const p = pengajuanList.find(x => x.no === activePengajuanNo);

        if (index > -1 && p) {
            title.innerText = "Edit Item Belanja";
            const item = p.items[index];
            urInput.value = item.uraian;
            volInput.value = item.volume;
            prInput.value = item.harga;
            subVal.value = item.subtotal;
            subDisplay.value = 'Rp ' + item.subtotal.toLocaleString('id-ID');
        } else {
            title.innerText = "Tambah Item Belanja";
            urInput.value = '';
            volInput.value = '1';
            prInput.value = '';
            subVal.value = '0';
            subDisplay.value = 'Rp 0';
        }

        modal.classList.add('active');
    }

    function closeItemFormModal() {
        document.getElementById('itemModal').classList.remove('active');
    }

    function calculateItemSubtotal() {
        const volume = parseInt(document.getElementById('itemVolume').value) || 0;
        const harga = parseInt(document.getElementById('itemHarga').value) || 0;
        const subtotal = volume * harga;

        document.getElementById('itemSubtotal').value = subtotal;
        document.getElementById('itemSubtotalDisplay').value = 'Rp ' + subtotal.toLocaleString('id-ID');
    }

    function saveItem() {
        const index = parseInt(document.getElementById('itemIndex').value);
        const uraian = document.getElementById('itemUraian').value.trim();
        const volume = parseInt(document.getElementById('itemVolume').value) || 0;
        const harga = parseInt(document.getElementById('itemHarga').value) || 0;
        const subtotal = volume * harga;

        if (!uraian || volume <= 0 || harga <= 0) {
            showAlert('Input Salah', 'Harap isi semua kolom item dengan benar.', 'error');
            return;
        }

        const p = pengajuanList.find(x => x.no === activePengajuanNo);
        if (!p) return;

        const itemData = { uraian, volume, harga, subtotal };

        if (index > -1) {
            p.items[index] = itemData;
        } else {
            p.items.push(itemData);
        }

        closeItemFormModal();
        renderModalRincianItems();
        renderMainTable();
    }

    function deleteModalItem(index) {
        const p = pengajuanList.find(x => x.no === activePengajuanNo);
        if (!p) return;

        p.items.splice(index, 1);
        renderModalRincianItems();
        renderMainTable();
    }

    // Submit Final request from Table
    function confirmSubmitPengajuan(no) {
        const p = pengajuanList.find(x => x.no === no);
        if (!p) return;

        if (!p.judul || !p.tanggal) {
            showAlert('Data Belum Lengkap', 'Judul dan Tanggal Pengajuan wajib diisi. Silakan Isi Rincian terlebih dahulu.', 'error');
            return;
        }

        if (!p.items || p.items.length === 0) {
             showAlert('Data Belum Lengkap', 'Rincian item belanja wajib diisi minimal 1 item. Silakan Isi Rincian terlebih dahulu.', 'error');
             return;
        }

        showConfirm(
            'Ajukan Kegiatan',
            'Apakah Anda yakin ingin mengajukan kegiatan ini? Setelah diajukan, rincian tidak dapat diedit kembali.',
            () => {
                showLoading();
                let tglKirim = p.tanggal;
                if (p.tanggal && p.tanggal.includes('-')) {
                    const parts = p.tanggal.split('-');
                    if (parts.length === 3 && parts[0].length === 2) {
                        tglKirim = `${parts[2]}-${parts[1]}-${parts[0]}`;
                    }
                }

                fetch((window.BASE_URL || '') + 'index.php?url=api/pengajuan_create', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        id: p.id || null,
                        no_pengajuan: p.no,
                        judul: p.judul,
                        nominal: p.nominal || 0,
                        status: 'submitted',
                        tanggal_pengajuan: tglKirim,
                        items: p.items || []
                    })
                })
                .then(res => res.json())
                .then(res => {
                    hideLoading();
                    if (res.success) {
                        if (res.data && res.data.id) p.id = res.data.id;
                        p.status = 'Submitted';
                        p.approval = 'Verifikasi Keuangan';
                        renderMainTable();
                        showAlert('Ajuan Terkirim', 'Pengajuan berhasil diajukan ke Keuangan.', 'success');
                        setTimeout(() => location.reload(), 1000);
                    } else {
                        showAlert('Gagal Mengajukan', res.message || 'Terjadi kesalahan saat mengajukan.', 'error');
                    }
                })
                .catch(err => {
                    hideLoading();
                    console.error(err);
                    showAlert('Error', 'Gagal menghubungi server.', 'error');
                });
            }
        );
    }

    function viewDetailAjuan(no) {
        openViewPengajuanModal(no);
    }

    function openViewPengajuanModal(no) {
        const p = pengajuanList.find(x => x.no === no);
        if (!p) return;

        // Populate Tab 1: Detail
        document.getElementById('viewPengajuanKode').innerText = p.no;
        document.getElementById('viewPengajuanJudul').innerText = p.judul || '-';
        document.getElementById('viewPengajuanTanggal').innerText = p.tanggal || '-';

        let badgeHtml = '';
        if (p.status === 'Draft') {
            badgeHtml = '<span class="badge" style="background:#eee; color:#666;">Draft</span>';
        } else if (p.status === 'Submitted') {
            badgeHtml = '<span class="badge" style="background:#e3f2fd; color:#1976d2;">Diajukan</span>';
        } else if (p.status === 'Rejected') {
            badgeHtml = '<span class="badge" style="background:#ffebee; color:#c62828;">Ditolak</span>';
        } else {
            badgeHtml = '<span class="badge bg-green">Disetujui</span>';
        }
        document.getElementById('viewPengajuanStatusBadge').innerHTML = badgeHtml;

        const fileEl = document.getElementById('viewPengajuanFile');
        if (p.file) {
            const isUrl = p.file.startsWith('http://') || p.file.startsWith('https://');
            const fileHref = isUrl ? p.file : ((window.BASE_URL || '') + p.file);
            fileEl.innerHTML = `<a href="${fileHref}" target="_blank" rel="noopener noreferrer" style="color: var(--primary); font-weight: 600; text-decoration: none;"><i class="fas fa-external-link-alt"></i> Buka Link Drive / Lampiran</a>`;
        } else {
            fileEl.innerHTML = '<span style="color:#94a3b8; font-style:italic;">Tidak ada berkas terlampir</span>';
        }

        // Render Item Table
        const tbody = document.getElementById('viewPengajuanItemsBody');
        let total = 0;
        if (!p.items || p.items.length === 0) {
            tbody.innerHTML = '<tr><td colspan="4" class="text-center" style="padding: 18px; color:#94a3b8; font-size: 0.8rem;">Tidak ada rincian item anggaran.</td></tr>';
        } else {
            tbody.innerHTML = p.items.map((item, idx) => {
                const vol = item.volume !== undefined ? item.volume : 1;
                const sat = item.satuan || 'Pcs';
                const harga = item.harga !== undefined ? item.harga : (item.subtotal || 0);
                const subtotal = item.subtotal !== undefined ? item.subtotal : (vol * harga);
                total += subtotal;
                return `
                    <tr>
                        <td style="text-align:center; color:#64748b; font-size: 0.78rem;">${idx + 1}</td>
                        <td>
                            <div style="font-weight: 600; color: #1e293b; font-size: 0.82rem;">${eHTML(item.uraian)}</div>
                            <span style="display: inline-block; margin-top: 2px; font-size: 0.68rem; color: #475569; background: #f1f5f9; padding: 1px 6px; border-radius: 4px;">${eHTML(sat)}</span>
                        </td>
                        <td style="text-align:right; color:#475569; font-size: 0.78rem; font-variant-numeric: tabular-nums;">${vol} × Rp ${harga.toLocaleString('id-ID')}</td>
                        <td style="text-align:right; font-weight:700; color:var(--primary-dark); font-size: 0.82rem; font-variant-numeric: tabular-nums;">Rp ${subtotal.toLocaleString('id-ID')}</td>
                    </tr>
                `;
            }).join('');
        }
        document.getElementById('viewPengajuanTotalDisplay').innerText = 'Rp ' + (p.nominal || total).toLocaleString('id-ID');

        // Populate Tab 2: Status & Tracking
        const approvalTextEl = document.getElementById('viewPengajuanApprovalText');
        const pillEl = document.getElementById('viewPengajuanStatusPill');
        const bannerEl = document.getElementById('viewPengajuanReviewerBanner');

        if (approvalTextEl) approvalTextEl.innerText = p.approval || 'Verifikasi Pengajuan';
        if (pillEl) pillEl.innerHTML = badgeHtml;

        if (bannerEl) {
            if (p.status === 'Rejected') {
                bannerEl.style.display = 'block';
                bannerEl.innerHTML = `
                    <div style="background: #fff5f5; border: 1px solid #feb2b2; border-left: 4px solid #e53e3e; border-radius: 6px; padding: 12px 16px;">
                        <div style="font-size: 0.8rem; font-weight: 700; color: #c53030; margin-bottom: 4px;">
                            <i class="fas fa-circle-exclamation"></i> Alasan / Catatan Penolakan:
                        </div>
                        <div style="font-size: 0.78rem; color: #742a2a; line-height: 1.4;">${eHTML(p.catatan || 'Pengajuan ini ditolak oleh verifikator. Silakan periksa kelengkapan proposal/rincian atau buat pengajuan baru.')}</div>
                    </div>
                `;
            } else {
                bannerEl.style.display = 'none';
            }
        }

        // Table Tracking Generation for Pengajuan
        const pTrackingBodyEl = document.getElementById('viewPengajuanTrackingBody');
        if (pTrackingBodyEl) {
            let row1Badge = '<span class="badge bg-green"><i class="fas fa-check"></i> Diajukan</span>';
            let row1Date = p.tanggal || '-';
            let row1Note = '<span style="color:#2e7d32;"><i class="fas fa-circle-check"></i> Berkas pengajuan kegiatan dan estimasi rincian biaya telah didaftarkan ke sistem.</span>';

            let row2Badge = '<span class="badge" style="background:#f5f5f5; color:#888;"><i class="fas fa-clock"></i> Menunggu</span>';
            let row2Date = '-';
            let row2Note = '<span style="color:#888; font-style:italic;">Menunggu verifikasi dokumen oleh Bagian Keuangan.</span>';

            let row3Badge = '<span class="badge" style="background:#f5f5f5; color:#888;"><i class="fas fa-clock"></i> Menunggu</span>';
            let row3Date = '-';
            let row3Note = '<span style="color:#888; font-style:italic;">Menunggu persetujuan Pimpinan / Ketua.</span>';

            let row4Badge = '<span class="badge" style="background:#f5f5f5; color:#888;"><i class="fas fa-clock"></i> Menunggu</span>';
            let row4Date = '-';
            let row4Note = '<span style="color:#888; font-style:italic;">Menunggu jadwal pencairan kas operasional.</span>';

            const approverName = p.approver || 'Bagian Keuangan / Pimpinan';
            const approvalDate = p.tanggalApproval || p.tanggal || '-';

            if (p.status === 'Draft') {
                row1Badge = '<span class="badge" style="background:#eee; color:#666;"><i class="fas fa-pencil"></i> Draft</span>';
                row1Note = '<span style="color:#777; font-style:italic;">Pengajuan masih tersimpan sebagai draft dan belum diajukan.</span>';
            } else if (p.status === 'Submitted') {
                row2Badge = '<span class="badge" style="background:#e3f2fd; color:#1976d2;"><i class="fas fa-spinner fa-spin"></i> Sedang Diproses</span>';
                row2Date = `<span style="color:#1976d2; font-weight:600;">Dalam Proses</span>`;
                row2Note = `
                    <div style="color: #1565c0; font-size: 0.78rem;">
                        <i class="fas fa-hourglass-half"></i> Sedang dalam pemeriksaan validitas anggaran dan pos akun oleh Bagian Keuangan.
                    </div>
                `;
            } else if (p.status === 'Rejected') {
                row2Badge = '<span class="badge bg-red"><i class="fas fa-times-circle"></i> Ditolak</span>';
                row2Date = approvalDate;
                row2Note = `
                    <div style="background: #fff5f5; border: 1px solid #ffcdd2; border-left: 4px solid #d32f2f; padding: 8px 12px; border-radius: 6px; color: #c62828;">
                        <div style="font-weight: 700; font-size: 0.75rem; margin-bottom: 2px;">
                            <i class="fas fa-circle-exclamation"></i> Catatan Penolakan (${eHTML(approverName)}):
                        </div>
                        <div style="font-size: 0.78rem; line-height: 1.4;">${eHTML(p.catatan || 'Kebutuhan anggaran kegiatan tidak disetujui / melebihi alokasi plafon prodi.')}</div>
                    </div>
                `;
                row3Badge = '<span class="badge bg-red"><i class="fas fa-ban"></i> Dibatalkan</span>';
                row3Note = '<span style="color:#c62828; font-size: 0.78rem;"><i class="fas fa-times"></i> Persetujuan pimpinan dibatalkan karena pengajuan ditolak.</span>';
                row4Badge = '<span class="badge bg-red"><i class="fas fa-ban"></i> Dibatalkan</span>';
                row4Note = '<span style="color:#c62828; font-size: 0.78rem;"><i class="fas fa-times"></i> Pencairan dana dibatalkan.</span>';
            } else if (p.status === 'Approved' || p.status === 'Completed') {
                row2Badge = '<span class="badge bg-green"><i class="fas fa-check-circle"></i> Terverifikasi</span>';
                row2Date = approvalDate;
                row2Note = '<span style="color:#2e7d32; font-size: 0.78rem;"><i class="fas fa-check"></i> Rincian anggaran diverifikasi valid dan sesuai alokasi rencana belanja prodi.</span>';

                row3Badge = '<span class="badge bg-green"><i class="fas fa-check-circle"></i> Disetujui</span>';
                row3Date = approvalDate;
                row3Note = `
                    <div style="background: #f0fdf4; border: 1px solid #c8e6c9; border-left: 4px solid #2e7d32; padding: 8px 12px; border-radius: 6px; color: #1b5e20;">
                        <div style="font-weight: 700; font-size: 0.75rem; margin-bottom: 2px;">
                            <i class="fas fa-stamp"></i> Persetujuan Pimpinan (${eHTML(approverName)}):
                        </div>
                        <div style="font-size: 0.78rem; line-height: 1.4;">${eHTML(p.catatan || 'Pengajuan kegiatan telah disetujui untuk diteruskan ke tahap pencairan dana.')}</div>
                    </div>
                `;

                if (p.status === 'Completed') {
                    row4Badge = '<span class="badge bg-green"><i class="fas fa-check-double"></i> Dana Cair</span>';
                    row4Date = approvalDate;
                    row4Note = '<span style="color:#2e7d32; font-size: 0.78rem;"><i class="fas fa-money-bill-wave"></i> Dana telah berhasil diserahkan/dicairkan kepada penanggung jawab kegiatan.</span>';
                } else {
                    row4Badge = '<span class="badge" style="background:#e3f2fd; color:#1976d2;"><i class="fas fa-hourglass-half"></i> Siap Dicairkan</span>';
                    row4Date = approvalDate;
                    row4Note = '<span style="color:#1976d2; font-size: 0.78rem;"><i class="fas fa-info-circle"></i> Pengajuan telah disetujui, silakan koordinasi dengan bagian keuangan/kasir untuk pencairan dana.</span>';
                }
            }

            pTrackingBodyEl.innerHTML = `
                <div style="border: 1px solid #e2e8f0; border-radius: 8px; padding: 12px 14px; background: #fff;">
                    <div style="display: flex; justify-content: space-between; align-items: center; gap: 8px; flex-wrap: wrap;">
                        <strong style="font-size: 0.82rem; color: #1e293b;"><i class="fas fa-file-invoice" style="color: var(--primary); margin-right: 6px;"></i>1. Pengajuan Berkas</strong>
                        <div style="display: flex; align-items: center; gap: 8px;">
                            <span style="font-size: 0.74rem; color: #64748b;">${row1Date}</span>
                            ${row1Badge}
                        </div>
                    </div>
                    <div style="margin-top: 6px; font-size: 0.78rem;">${row1Note}</div>
                </div>
                <div style="border: 1px solid #e2e8f0; border-radius: 8px; padding: 12px 14px; background: #fff;">
                    <div style="display: flex; justify-content: space-between; align-items: center; gap: 8px; flex-wrap: wrap;">
                        <strong style="font-size: 0.82rem; color: #1e293b;"><i class="fas fa-clipboard-check" style="color: var(--primary); margin-right: 6px;"></i>2. Verifikasi Keuangan</strong>
                        <div style="display: flex; align-items: center; gap: 8px;">
                            <span style="font-size: 0.74rem; color: #64748b;">${row2Date}</span>
                            ${row2Badge}
                        </div>
                    </div>
                    <div style="margin-top: 6px; font-size: 0.78rem;">${row2Note}</div>
                </div>
                <div style="border: 1px solid #e2e8f0; border-radius: 8px; padding: 12px 14px; background: #fff;">
                    <div style="display: flex; justify-content: space-between; align-items: center; gap: 8px; flex-wrap: wrap;">
                        <strong style="font-size: 0.82rem; color: #1e293b;"><i class="fas fa-stamp" style="color: var(--primary); margin-right: 6px;"></i>3. Persetujuan Pimpinan</strong>
                        <div style="display: flex; align-items: center; gap: 8px;">
                            <span style="font-size: 0.74rem; color: #64748b;">${row3Date}</span>
                            ${row3Badge}
                        </div>
                    </div>
                    <div style="margin-top: 6px; font-size: 0.78rem;">${row3Note}</div>
                </div>
                <div style="border: 1px solid #e2e8f0; border-radius: 8px; padding: 12px 14px; background: #fff;">
                    <div style="display: flex; justify-content: space-between; align-items: center; gap: 8px; flex-wrap: wrap;">
                        <strong style="font-size: 0.82rem; color: #1e293b;"><i class="fas fa-money-bill-wave" style="color: var(--primary); margin-right: 6px;"></i>4. Pencairan Dana</strong>
                        <div style="display: flex; align-items: center; gap: 8px;">
                            <span style="font-size: 0.74rem; color: #64748b;">${row4Date}</span>
                            ${row4Badge}
                        </div>
                    </div>
                    <div style="margin-top: 6px; font-size: 0.78rem;">${row4Note}</div>
                </div>
            `;
        }

        switchPengajuanViewTab('detail');
        document.getElementById('viewPengajuanModal').classList.add('active');
    }

    function closeViewPengajuanModal() {
        document.getElementById('viewPengajuanModal').classList.remove('active');
    }

    function switchPengajuanViewTab(tab) {
        const btnDetail = document.getElementById('btnTabPengajuanDetail');
        const btnTracking = document.getElementById('btnTabPengajuanTracking');
        const contentDetail = document.getElementById('tabContentPengajuanDetail');
        const contentTracking = document.getElementById('tabContentPengajuanTracking');

        if (tab === 'detail') {
            btnDetail.classList.add('active');
            btnTracking.classList.remove('active');
            contentDetail.style.display = 'block';
            contentTracking.style.display = 'none';
        } else {
            btnDetail.classList.remove('active');
            btnTracking.classList.add('active');
            contentDetail.style.display = 'none';
            contentTracking.style.display = 'block';
        }
    }

    function openViewLaporanModal(no) {
        const lap = laporanList.find(x => x.no === no);
        if (!lap) return;

        // Populate Tab 1: Detail
        document.getElementById('viewLaporanKode').innerText = lap.no;
        document.getElementById('viewLaporanRefAjuan').innerText = lap.refAjuan || '-';
        document.getElementById('viewLaporanTanggal').innerText = lap.tanggal || '-';

        let badgeHtml = '';
        if (lap.status === 'Draft') {
            badgeHtml = '<span class="badge" style="background:#eee; color:#666;">Draft</span>';
        } else if (lap.status === 'Submitted') {
            badgeHtml = '<span class="badge" style="background:#e3f2fd; color:#1976d2;">Diajukan</span>';
        } else if (lap.status === 'Revision') {
            badgeHtml = '<span class="badge" style="background:#e8f5e9; color:#2e7d32;">Revisi</span>';
        } else if (lap.status === 'Rejected') {
            badgeHtml = '<span class="badge" style="background:#ffebee; color:#c62828;">Ditolak</span>';
        } else {
            badgeHtml = '<span class="badge bg-green">Disetujui</span>';
        }
        document.getElementById('viewLaporanStatusBadge').innerHTML = badgeHtml;

        const fileEl = document.getElementById('viewLaporanFile');
        if (lap.file) {
            const isUrl = lap.file.startsWith('http://') || lap.file.startsWith('https://');
            const fileHref = isUrl ? lap.file : ((window.BASE_URL || '') + lap.file);
            fileEl.innerHTML = `<a href="${fileHref}" target="_blank" rel="noopener noreferrer" style="color: var(--primary); font-weight: 600; text-decoration: none;"><i class="fas fa-external-link-alt"></i> Buka Link Drive / Bukti LPJ</a>`;
        } else {
            fileEl.innerHTML = '<span style="color:#94a3b8; font-style:italic;">Tidak ada berkas bukti fisik</span>';
        }

        // Dana cair ajuan
        let danaCair = 0;
        if (lap.refAjuan) {
            const ajuan = pengajuanList.find(x => x.no === lap.refAjuan);
            if (ajuan) danaCair = ajuan.nominal || 0;
        }

        // Items
        const tbody = document.getElementById('viewLaporanItemsBody');
        let total = 0;
        if (!lap.items || lap.items.length === 0) {
            tbody.innerHTML = '<tr><td colspan="4" class="text-center" style="padding: 18px; color:#94a3b8; font-size: 0.8rem;">Tidak ada rincian item realisasi.</td></tr>';
        } else {
            tbody.innerHTML = lap.items.map((item, idx) => {
                const vol = item.volume !== undefined ? item.volume : 1;
                const harga = item.harga !== undefined ? item.harga : (item.subtotal || 0);
                const subtotal = item.subtotal !== undefined ? item.subtotal : (vol * harga);
                total += subtotal;
                return `
                    <tr>
                        <td style="text-align:center; color:#64748b; font-size: 0.78rem;">${idx + 1}</td>
                        <td>
                            <div style="font-weight: 600; color: #1e293b; font-size: 0.82rem;">${eHTML(item.uraian)}</div>
                            <span style="display: inline-block; margin-top: 2px; font-size: 0.68rem; color: #475569; background: #f1f5f9; padding: 1px 6px; border-radius: 4px;">${eHTML(item.kategori || 'Umum')}</span>
                        </td>
                        <td style="text-align:right; color:#475569; font-size: 0.78rem; font-variant-numeric: tabular-nums;">${vol} × Rp ${harga.toLocaleString('id-ID')}</td>
                        <td style="text-align:right; font-weight:700; color:var(--primary-dark); font-size: 0.82rem; font-variant-numeric: tabular-nums;">Rp ${subtotal.toLocaleString('id-ID')}</td>
                    </tr>
                `;
            }).join('');
        }

        const nominalLapor = lap.nominal || total;
        const summary = lap.refAjuan ? getAjuanReportingSummary(lap.refAjuan, lap.no) : { danaCair: 0, sudahDilaporkan: 0, sisaBelumDilaporkan: 0 };
        const sudahLain = summary.sudahDilaporkan;
        const saldo = danaCair - sudahLain - nominalLapor;

        document.getElementById('viewLaporanDanaCairDisplay').innerText = 'Rp ' + danaCair.toLocaleString('id-ID');
        const rowSudahLain = document.getElementById('rowViewLaporanSudahLain');
        const dispSudahLain = document.getElementById('viewLaporanSudahLainDisplay');
        if (rowSudahLain && dispSudahLain) {
            if (sudahLain > 0) {
                rowSudahLain.style.display = '';
                dispSudahLain.innerText = 'Rp ' + sudahLain.toLocaleString('id-ID');
            } else {
                rowSudahLain.style.display = 'none';
            }
        }
        document.getElementById('viewLaporanTotalDisplay').innerText = 'Rp ' + nominalLapor.toLocaleString('id-ID');
        const saldoEl = document.getElementById('viewLaporanSaldoDisplay');
        saldoEl.innerText = 'Rp ' + saldo.toLocaleString('id-ID');
        if (saldo < 0) {
            saldoEl.style.color = '#c62828';
        } else {
            saldoEl.style.color = 'var(--primary-dark)';
        }

        // Tab 2: Status & Tracking
        const approvalTextEl = document.getElementById('viewLaporanApprovalText');
        const pillEl = document.getElementById('viewLaporanStatusPill');

        if (approvalTextEl) approvalTextEl.innerText = lap.approval || 'Pemeriksaan LPJ';
        if (pillEl) pillEl.innerHTML = badgeHtml;

        // Table Tracking Generation for LPJ
        const trackingBodyEl = document.getElementById('viewLaporanTrackingBody');
        if (trackingBodyEl) {
            let row1StatusBadge = '<span class="badge bg-green"><i class="fas fa-check"></i> Diserahkan</span>';
            let row1Date = lap.tanggal || '-';
            let row1Note = '<span style="color:#2e7d32;"><i class="fas fa-circle-check"></i> Berkas fisik LPJ dan kuitansi realisasi belanja berhasil diserahkan ke bagian keuangan.</span>';

            let row2StatusBadge = '<span class="badge" style="background:#f5f5f5; color:#888;"><i class="fas fa-clock"></i> Menunggu</span>';
            let row2Date = '-';
            let row2Note = '<span style="color:#888; font-style:italic;">Menunggu antrean pemeriksaan berkas fisik kuitansi.</span>';

            let row3StatusBadge = '<span class="badge" style="background:#f5f5f5; color:#888;"><i class="fas fa-clock"></i> Menunggu</span>';
            let row3Date = '-';
            let row3Note = '<span style="color:#888; font-style:italic;">Menunggu verifikasi administrasi kuitansi selesai.</span>';

            const verifierName = lap.verifier || 'Bagian Keuangan';
            const verifyDate = lap.tanggalVerifikasi || lap.tanggal || '-';

            if (lap.status === 'Draft') {
                row1StatusBadge = '<span class="badge" style="background:#eee; color:#666;"><i class="fas fa-pencil"></i> Draft</span>';
                row1Note = '<span style="color:#777; font-style:italic;">LPJ masih tersimpan sebagai draft dan belum diserahkan ke bagian keuangan.</span>';
            } else if (lap.status === 'Submitted') {
                row2StatusBadge = '<span class="badge" style="background:#e3f2fd; color:#1976d2;"><i class="fas fa-spinner fa-spin"></i> Sedang Diperiksa</span>';
                row2Date = `<span style="color:#1976d2; font-weight:600;">Dalam Proses</span>`;
                row2Note = `
                    <div style="color: #1565c0; font-size: 0.78rem;">
                        <i class="fas fa-hourglass-half"></i> Sedang dalam pemeriksaan fisik nota belanja, kuitansi bermaterai, dan rekonsiliasi pengeluaran oleh <strong>${eHTML(verifierName)}</strong>.
                    </div>
                `;
            } else if (lap.status === 'Revision') {
                row2StatusBadge = '<span class="badge" style="background:#e8f5e9; color:#2e7d32;"><i class="fas fa-rotate-left"></i> Perlu Revisi</span>';
                row2Date = verifyDate;
                row2Note = `
                    <div style="background: #f0fdf4; border: 1px solid #c8e6c9; border-left: 4px solid #2e7d32; padding: 8px 12px; border-radius: 6px; color: #2e7d32;">
                        <div style="font-weight: 700; font-size: 0.75rem; margin-bottom: 2px;">
                            <i class="fas fa-comment-dots"></i> Catatan Revisi (${eHTML(verifierName)}):
                        </div>
                        <div style="font-size: 0.78rem; line-height: 1.4;">${eHTML(lap.catatan || 'Mohon periksa kembali kelengkapan nota atau rincian realisasi LPJ.')}</div>
                    </div>
                `;
                row3StatusBadge = '<span class="badge" style="background:#e8f5e9; color:#2e7d32;"><i class="fas fa-pause-circle"></i> Menunggu Perbaikan</span>';
                row3Note = '<span style="color:#2e7d32; font-size: 0.78rem;"><i class="fas fa-triangle-exclamation"></i> Silakan perbaiki rincian/bukti LPJ dan ajukan ulang untuk verifikasi.</span>';
            } else if (lap.status === 'Rejected') {
                row2StatusBadge = '<span class="badge bg-red"><i class="fas fa-times-circle"></i> Ditolak</span>';
                row2Date = verifyDate;
                row2Note = `
                    <div style="background: #fff5f5; border: 1px solid #ffcdd2; border-left: 4px solid #d32f2f; padding: 8px 12px; border-radius: 6px; color: #c62828;">
                        <div style="font-weight: 700; font-size: 0.75rem; margin-bottom: 2px;">
                            <i class="fas fa-circle-exclamation"></i> Catatan Verifikator (${eHTML(verifierName)}):
                        </div>
                        <div style="font-size: 0.78rem; line-height: 1.4;">${eHTML(lap.catatan || 'Kuitansi belanja atau bukti transaksi fisik belum lengkap / tidak sesuai nominal riil.')}</div>
                    </div>
                `;
                row3StatusBadge = '<span class="badge bg-green"><i class="fas fa-pause-circle"></i> Ditangguhkan</span>';
                row3Note = '<span style="color:#2e7d32; font-size: 0.78rem;"><i class="fas fa-triangle-exclamation"></i> Tutup buku ditangguhkan sampai LPJ diperbaiki dan diajukan ulang.</span>';
            } else if (lap.status === 'Approved' || lap.status === 'Completed') {
                row2StatusBadge = '<span class="badge bg-green"><i class="fas fa-check-circle"></i> Valid & Sesuai</span>';
                row2Date = verifyDate;
                row2Note = `
                    <div style="background: #f0fdf4; border: 1px solid #c8e6c9; border-left: 4px solid #2e7d32; padding: 8px 12px; border-radius: 6px; color: #1b5e20;">
                        <div style="font-weight: 700; font-size: 0.75rem; margin-bottom: 2px;">
                            <i class="fas fa-circle-check"></i> Catatan Verifikator (${eHTML(verifierName)}):
                        </div>
                        <div style="font-size: 0.78rem; line-height: 1.4;">${eHTML(lap.catatan || 'Seluruh nota, kuitansi, dan rincian realisasi belanja telah diverifikasi sah dan valid.')}</div>
                    </div>
                `;
                row3StatusBadge = '<span class="badge bg-green"><i class="fas fa-check-double"></i> Tutup Buku</span>';
                row3Date = verifyDate;
                row3Note = `
                    <div style="color: #166534; font-size: 0.78rem;">
                        <i class="fas fa-stamp"></i> Administrasi LPJ telah tuntas, rekonsiliasi saldo selesai, dan kegiatan resmi ditutup.
                    </div>
                `;
            }

            trackingBodyEl.innerHTML = `
                <div style="border: 1px solid #e2e8f0; border-radius: 8px; padding: 12px 14px; background: #fff;">
                    <div style="display: flex; justify-content: space-between; align-items: center; gap: 8px; flex-wrap: wrap;">
                        <strong style="font-size: 0.82rem; color: #1e293b;"><i class="fas fa-file-upload" style="color: var(--primary); margin-right: 6px;"></i>1. Penyerahan LPJ</strong>
                        <div style="display: flex; align-items: center; gap: 8px;">
                            <span style="font-size: 0.74rem; color: #64748b;">${row1Date}</span>
                            ${row1StatusBadge}
                        </div>
                    </div>
                    <div style="margin-top: 6px; font-size: 0.78rem;">${row1Note}</div>
                </div>
                <div style="border: 1px solid #e2e8f0; border-radius: 8px; padding: 12px 14px; background: #fff;">
                    <div style="display: flex; justify-content: space-between; align-items: center; gap: 8px; flex-wrap: wrap;">
                        <strong style="font-size: 0.82rem; color: #1e293b;"><i class="fas fa-clipboard-check" style="color: var(--primary); margin-right: 6px;"></i>2. Verifikasi Kuitansi & Administrasi</strong>
                        <div style="display: flex; align-items: center; gap: 8px;">
                            <span style="font-size: 0.74rem; color: #64748b;">${row2Date}</span>
                            ${row2StatusBadge}
                        </div>
                    </div>
                    <div style="margin-top: 6px; font-size: 0.78rem;">${row2Note}</div>
                </div>
                <div style="border: 1px solid #e2e8f0; border-radius: 8px; padding: 12px 14px; background: #fff;">
                    <div style="display: flex; justify-content: space-between; align-items: center; gap: 8px; flex-wrap: wrap;">
                        <strong style="font-size: 0.82rem; color: #1e293b;"><i class="fas fa-book" style="color: var(--primary); margin-right: 6px;"></i>3. Penyelesaian & Tutup Buku</strong>
                        <div style="display: flex; align-items: center; gap: 8px;">
                            <span style="font-size: 0.74rem; color: #64748b;">${row3Date}</span>
                            ${row3StatusBadge}
                        </div>
                    </div>
                    <div style="margin-top: 6px; font-size: 0.78rem;">${row3Note}</div>
                </div>
            `;
        }

        const userActionArea = document.getElementById('viewLaporanUserActionArea');
        if (userActionArea) {
            if (lap.status === 'Revision') {
                userActionArea.innerHTML = `<button type="button" class="btn-save" style="padding: 7px 14px; font-size: 0.8rem; background: var(--primary);" onclick="closeViewLaporanModal(); openLaporanModal('${lap.no}');"><i class="fas fa-edit"></i> Perbaiki LPJ</button>`;
            } else {
                userActionArea.innerHTML = '';
            }
        }

        switchLaporanViewTab('detail');
        document.getElementById('viewLaporanModal').classList.add('active');
    }

    function closeViewLaporanModal() {
        document.getElementById('viewLaporanModal').classList.remove('active');
    }

    function switchLaporanViewTab(tab) {
        const btnDetail = document.getElementById('btnTabLaporanDetail');
        const btnTracking = document.getElementById('btnTabLaporanTracking');
        const contentDetail = document.getElementById('tabContentLaporanDetail');
        const contentTracking = document.getElementById('tabContentLaporanTracking');

        if (tab === 'detail') {
            btnDetail.classList.add('active');
            btnTracking.classList.remove('active');
            contentDetail.style.display = 'block';
            contentTracking.style.display = 'none';
        } else {
            btnDetail.classList.remove('active');
            btnTracking.classList.add('active');
            contentDetail.style.display = 'none';
            contentTracking.style.display = 'block';
        }
    }

    function deleteActivityHeader(no) {
        showConfirm(
            'Hapus Kegiatan',
            'Apakah Anda yakin ingin menghapus kegiatan ini beserta seluruh rinciannya?',
            () => {
                const p = pengajuanList.find(x => x.no === no);
                if (p && p.id) {
                    showLoading();
                    fetch((window.BASE_URL || '') + 'index.php?url=api/pengajuan_delete', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ id: p.id, no: p.no })
                    })
                    .then(res => res.json())
                    .then(res => {
                        hideLoading();
                        if (res.success) {
                            pengajuanList = pengajuanList.filter(x => x.no !== no);
                            renderMainTable();
                            showAlert('Dihapus', 'Pengajuan kegiatan telah dihapus dari database.', 'success');
                        } else {
                            showAlert('Gagal Menghapus', res.message || 'Gagal menghapus data dari database.', 'error');
                        }
                    })
                    .catch(err => {
                        hideLoading();
                        console.error(err);
                        showAlert('Error', 'Gagal menghubungi server.', 'error');
                    });
                } else {
                    pengajuanList = pengajuanList.filter(x => x.no !== no);
                    renderMainTable();
                    showAlert('Dihapus', 'Pengajuan kegiatan telah dihapus.', 'success');
                }
            },
            'danger'
        );
    }

    // --- LPJ JAVASCRIPT LOGIC (dari database) ---
    let laporanList = <?= json_encode(!empty($jsLaporanList) ? $jsLaporanList : [], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?>;
    let activeLaporanNo = null;

    function renderLaporanTable() {
        const tbody = document.getElementById('laporanListBody');
        if (!tbody) return;

        const filterSearch = (document.getElementById('filterLaporanSearch')?.value || '').toLowerCase();
        const filterStatus = document.getElementById('filterLaporanStatus')?.value || '';

        let filteredList = laporanList.filter(p => {
            const matchSearch = p.no.toLowerCase().includes(filterSearch) || (p.refAjuan && p.refAjuan.toLowerCase().includes(filterSearch));
            const matchStatus = filterStatus === '' || p.status === filterStatus;
            return matchSearch && matchStatus;
        });

        if (filteredList.length === 0) {
            tbody.innerHTML = '<tr><td colspan="6" class="text-center" style="padding: 20px; color:#888;">Belum ada laporan pertanggungjawaban.</td></tr>';
            return;
        }

        tbody.innerHTML = filteredList.map(p => {
            let statusBadge = '';
            let actionBtn = '';

            let exportBtn = `<button class="action-btn" style="background: #e8f5e9; color: #2e7d32; border: 1px solid #c8e6c9;" onclick="exportSingleLaporanExcel('${p.no}')" title="Export Excel LPJ"><i class="fas fa-file-excel"></i></button>`;

            if (p.status === 'Draft') {
                statusBadge = '<span class="badge" style="background:#eee; color:#666;">Draft</span>';
                actionBtn = `
                    <div style="display: flex; gap: 4px; justify-content: center;">
                        <button class="action-btn" style="background: #388e3c; color: white;" onclick="openLaporanModal('${p.no}')" title="Isi Laporan"><i class="fas fa-list-check"></i></button>
                        <button class="action-btn btn-delete" onclick="deleteLaporanHeader('${p.no}')" title="Hapus LPJ"><i class="fas fa-trash-can"></i></button>
                    </div>
                `;
            } else if (p.status === 'Revision') {
                statusBadge = '<span class="badge" style="background:#e8f5e9; color:#2e7d32;">Revisi</span>';
                actionBtn = `
                    <div style="display: flex; gap: 4px; justify-content: center;">
                        <button class="action-btn btn-view" onclick="openViewLaporanModal('${p.no}')" title="Lihat Detail & Catatan Revisi"><i class="fas fa-eye"></i></button>
                        <button class="action-btn" style="background: #2e7d32; color: white;" onclick="openLaporanModal('${p.no}')" title="Perbaiki LPJ"><i class="fas fa-edit"></i></button>
                    </div>
                `;
            } else {
                const st = (p.status || '').toLowerCase();
                const isApproved = (st === 'completed' || st === 'approved');
                if (st === 'submitted') {
                    statusBadge = '<span class="badge" style="background:#e3f2fd; color:#1976d2;">Diajukan</span>';
                } else if (st === 'rejected') {
                    statusBadge = '<span class="badge" style="background:#ffebee; color:#c62828;">Ditolak</span>';
                } else {
                    statusBadge = '<span class="badge bg-green">Disetujui</span>';
                }
                actionBtn = `
                    <div style="display: flex; gap: 4px; justify-content: center;">
                        <button class="action-btn btn-view" onclick="openViewLaporanModal('${p.no}')" title="Lihat Detail & Riwayat LPJ"><i class="fas fa-eye"></i></button>
                        ${isApproved ? exportBtn : ''}
                    </div>
                `;
            }

            return `
                <tr>
                    <td data-label="No. LPJ" style="font-weight: 700; color: var(--primary-dark);">${p.no}</td>
                    <td data-label="Kode Ajuan Ref">${p.refAjuan || '-'}</td>
                    <td data-label="Tanggal Lapor">${p.tanggal}</td>
                    <td data-label="Total Pengeluaran" style="font-weight: 700;">Rp ${p.nominal.toLocaleString('id-ID')}</td>
                    <td data-label="Status">${statusBadge}</td>
                    <td data-label="Aksi" style="text-align: center;">${actionBtn}</td>
                </tr>
            `;
        }).join('');

        // Sinkronisasi data ke charts & counter jika filter aktif
        if (typeof updateDashboardCharts === 'function' && document.getElementById('dashFilterStartDate')?.value) {
            updateDashboardCharts();
        }
    }

    // Export single LPJ (.xlsx)
    function exportSingleLaporanExcel(no) {
        const lap = laporanList.find(x => x.no === no);
        if (!lap) {
            showAlert('Data Tidak Ditemukan', 'Laporan dengan nomor ' + no + ' tidak ditemukan.', 'error');
            return;
        }
        const params = new URLSearchParams({
            url: 'api/laporan_single_export_xlsx',
            no: lap.no
        });
        window.location.href = (window.BASE_URL || '') + 'index.php?' + params.toString();
        showAlert('Export Berhasil', `Data LPJ ${lap.no} (.xlsx) sedang diunduh.`, 'success');
    }

    // Export all/filtered LPJ list (.xlsx)
    function exportAllLaporanExcel() {
        const filterSearch = (document.getElementById('filterLaporanSearch')?.value || '').toLowerCase();
        const filterStatus = document.getElementById('filterLaporanStatus')?.value || '';

        let filteredList = laporanList.filter(p => {
            const matchSearch = p.no.toLowerCase().includes(filterSearch) || (p.refAjuan && p.refAjuan.toLowerCase().includes(filterSearch));
            const matchStatus = filterStatus === '' || p.status === filterStatus;
            return matchSearch && matchStatus;
        });

        if (filteredList.length === 0) {
            showAlert('Tidak Ada Data', 'Tidak ada data laporan pertanggungjawaban yang sesuai untuk diekspor.', 'warning');
            return;
        }

        const params = new URLSearchParams({
            url: 'api/laporan_rekap_export_xlsx',
            search: filterSearch,
            status: filterStatus
        });
        window.location.href = (window.BASE_URL || '') + 'index.php?' + params.toString();
        showAlert('Export Berhasil', `Rekap ${filteredList.length} data LPJ (.xlsx) sedang diunduh.`, 'success');
    }

    function getAjuanReportingSummary(noPengajuan, excludeLaporanNo = null) {
        const ajuan = pengajuanList.find(x => x.no === noPengajuan);
        const danaCair = ajuan ? (ajuan.nominal || 0) : 0;
        let sudahDilaporkan = 0;
        if (noPengajuan) {
            laporanList.forEach(l => {
                if (l.refAjuan !== noPengajuan) return;
                if (excludeLaporanNo && l.no === excludeLaporanNo) return;
                const st = (l.status || '').toLowerCase();
                if (st === 'submitted' || st === 'approved' || st === 'completed' || st === 'revision') {
                    sudahDilaporkan += (l.nominal || 0);
                }
            });
        }
        const sisaBelumDilaporkan = danaCair - sudahDilaporkan;
        return { danaCair, sudahDilaporkan, sisaBelumDilaporkan };
    }

    function populateKodeAjuanDropdown(selectedRef = '') {
        const selectEl = document.getElementById('modalFormKodeAjuanLaporan');
        if (!selectEl) return;
        selectEl.innerHTML = '<option value="">-- Pilih Ajuan (Referensi) --</option>';
        
        // 1. Ajuan yang disetujui / dicairkan dan masih memiliki sisa belum dilaporkan (atau sedang dipilih)
        const readyAjuan = pengajuanList.filter(x => {
            const s = (x.status || '').toLowerCase();
            const isReady = (s === 'approved' || s === 'completed' || s === 'disetujui' || s === 'selesai');
            if (!isReady) return false;
            const summary = getAjuanReportingSummary(x.no, activeLaporanNo);
            return summary.sisaBelumDilaporkan > 0 || x.no === selectedRef;
        });

        // 2. Ajuan lainnya yang bukan ditolak (misal: Submitted / Diajukan) dan masih memiliki sisa belum dilaporkan
        const otherAjuan = pengajuanList.filter(x => {
            const s = (x.status || '').toLowerCase();
            const isOther = s !== 'approved' && s !== 'completed' && s !== 'disetujui' && s !== 'selesai' && s !== 'rejected';
            if (!isOther) return false;
            const summary = getAjuanReportingSummary(x.no, activeLaporanNo);
            return summary.sisaBelumDilaporkan > 0 || x.no === selectedRef;
        });

        if (readyAjuan.length > 0) {
            const groupReady = document.createElement('optgroup');
            groupReady.label = 'Ajuan Disetujui / Siap LPJ';
            readyAjuan.forEach(a => {
                const opt = document.createElement('option');
                opt.value = a.no;
                const summary = getAjuanReportingSummary(a.no, activeLaporanNo);
                const nominalStr = (a.nominal || 0).toLocaleString('id-ID');
                if (summary.sudahDilaporkan > 0) {
                    const sisaStr = summary.sisaBelumDilaporkan.toLocaleString('id-ID');
                    opt.innerText = `${a.no} - ${a.judul} (Sisa Belum Lapor: Rp ${sisaStr} dari Rp ${nominalStr})`;
                } else {
                    opt.innerText = `${a.no} - ${a.judul} (Rp ${nominalStr} | ${a.status})`;
                }
                if (a.no === selectedRef) opt.selected = true;
                groupReady.appendChild(opt);
            });
            selectEl.appendChild(groupReady);
        }

        if (otherAjuan.length > 0) {
            const groupOther = document.createElement('optgroup');
            groupOther.label = 'Ajuan Lainnya (Dalam Proses / Draft)';
            otherAjuan.forEach(a => {
                const opt = document.createElement('option');
                opt.value = a.no;
                const nominalStr = (a.nominal || 0).toLocaleString('id-ID');
                opt.innerText = `${a.no} - ${a.judul} (Rp ${nominalStr} | ${a.status})`;
                if (a.no === selectedRef) opt.selected = true;
                groupOther.appendChild(opt);
            });
            selectEl.appendChild(groupOther);
        }

        // Jika ada selectedRef tapi belum tercover (misal dari data lama)
        if (selectedRef) {
            selectEl.value = selectedRef;
            if (!selectEl.value && selectedRef) {
                const opt = document.createElement('option');
                opt.value = selectedRef;
                opt.innerText = selectedRef;
                opt.selected = true;
                selectEl.appendChild(opt);
                selectEl.value = selectedRef;
            }
        }
    }

    function autoFillLaporanFromAjuan() {
        const refNo = document.getElementById('modalFormKodeAjuanLaporan').value;
        if (!activeLaporanNo) return;
        
        const lap = laporanList.find(x => x.no === activeLaporanNo);
        if (!lap) return;

        if (!refNo) {
            lap.refAjuan = '';
            renderModalLaporanItems();
            updateDraftLaporan();
            return;
        }
        
        const ajuan = pengajuanList.find(x => x.no === refNo);
        if (ajuan) {
            lap.refAjuan = refNo;
            updateDraftLaporan();
            renderModalLaporanItems();
        }
    }

    function updateDraftLaporan() {
        if (!activeLaporanNo) return;
        const lap = laporanList.find(x => x.no === activeLaporanNo);
        if (lap) {
            lap.refAjuan = document.getElementById('modalFormKodeAjuanLaporan').value;
            const fileLaporanInput = document.getElementById('modalFormFileLaporan');
            if (fileLaporanInput) lap.file = fileLaporanInput.value.trim();
            const tglVal = document.getElementById('modalFormTanggalLaporan').value;
            if (tglVal) {
                const parts = tglVal.split('-');
                if (parts.length === 3) lap.tanggal = `${parts[2]}-${parts[1]}-${parts[0]}`;
            }
            renderLaporanTable();
        }
    }

    function openLaporanModal(no) {
        if (no === 'NEW') {
            const date = new Date();
            const dateStr = `${String(date.getDate()).padStart(2, '0')}-${String(date.getMonth() + 1).padStart(2, '0')}-${date.getFullYear()}`;
            const newNo = `LPJ/${date.getFullYear()}/${String(date.getMonth() + 1).padStart(2, '0')}/${String(laporanList.length + 1).padStart(3, '0')}`;

            const newLpj = {
                id: null,
                no: newNo,
                refAjuan: '',
                tanggal: dateStr,
                nominal: 0,
                status: 'Draft',
                approval: 'Draft LPJ',
                items: [],
                file: null
            };

            laporanList.unshift(newLpj);
            no = newNo;
            renderLaporanTable();
        }

        activeLaporanNo = no;
        const lap = laporanList.find(x => x.no === no);
        if (!lap) return;

        let dateVal = '';
        if (lap.tanggal) {
            const parts = lap.tanggal.split('-');
            if (parts.length === 3) {
                if (parts[0].length === 4) {
                    dateVal = lap.tanggal;
                } else {
                    dateVal = `${parts[2]}-${parts[1]}-${parts[0]}`;
                }
            }
        }
        if (!dateVal) {
            const now = new Date();
            dateVal = `${now.getFullYear()}-${String(now.getMonth() + 1).padStart(2, '0')}-${String(now.getDate()).padStart(2, '0')}`;
        }

        document.getElementById('modalFormKodeLaporan').value = lap.no;
        populateKodeAjuanDropdown(lap.refAjuan);
        document.getElementById('modalFormTanggalLaporan').value = dateVal;
        const fileLaporanInput = document.getElementById('modalFormFileLaporan');
        if (fileLaporanInput) fileLaporanInput.value = lap.file || '';

        renderModalLaporanItems();
        document.getElementById('laporanDetailModal').classList.add('active');
    }

    function closeLaporanModal() {
        const lap = laporanList.find(x => x.no === activeLaporanNo);
        if (lap && !lap.id && lap.status === 'Draft' && lap.refAjuan === '' && (!lap.items || lap.items.length === 0)) {
             laporanList = laporanList.filter(x => x.no !== activeLaporanNo);
             renderLaporanTable();
        }
        document.getElementById('laporanDetailModal').classList.remove('active');
        activeLaporanNo = null;
    }

    function saveDraftLaporan() {
        if (!activeLaporanNo) return;
        const lap = laporanList.find(x => x.no === activeLaporanNo);
        if (!lap) return;

        const refAjuan = document.getElementById('modalFormKodeAjuanLaporan').value;
        const tglVal = document.getElementById('modalFormTanggalLaporan').value;
        let tglKirim = tglVal;
        if (tglVal) {
            const parts = tglVal.split('-');
            if (parts.length === 3) {
                lap.tanggal = `${parts[2]}-${parts[1]}-${parts[0]}`;
                tglKirim = tglVal;
            }
        } else {
            const now = new Date();
            tglKirim = `${now.getFullYear()}-${String(now.getMonth() + 1).padStart(2, '0')}-${String(now.getDate()).padStart(2, '0')}`;
            lap.tanggal = `${String(now.getDate()).padStart(2, '0')}-${String(now.getMonth() + 1).padStart(2, '0')}-${now.getFullYear()}`;
        }

        lap.refAjuan = refAjuan;
        const fileLaporanInput = document.getElementById('modalFormFileLaporan');
        if (fileLaporanInput) lap.file = fileLaporanInput.value.trim();

        showLoading();
        fetch((window.BASE_URL || '') + 'index.php?url=api/laporan_create', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                id: lap.id || null,
                no_lpj: lap.no,
                pengajuan_id: lap.refAjuan || null,
                total_realisasi: lap.nominal || 0,
                status: 'draft',
                tanggal_lapor: tglKirim,
                file_bukti: lap.file || null,
                items: lap.items || []
            })
        })
        .then(res => res.json())
        .then(data => {
            hideLoading();
            if (data.success) {
                if (data.data) {
                    if (data.data.id) lap.id = data.data.id;
                    if (data.data.no_lpj) {
                        lap.no = data.data.no_lpj;
                        activeLaporanNo = data.data.no_lpj;
                        document.getElementById('modalFormKodeLaporan').value = data.data.no_lpj;
                    }
                }
                lap.status = 'Draft';
                lap.approval = 'Draft LPJ';
                renderLaporanTable();
                showAlert('Draft LPJ Tersimpan', data.message || 'Draft LPJ berhasil disimpan ke database.', 'success');
                document.getElementById('laporanDetailModal').classList.remove('active');
                activeLaporanNo = null;
            } else {
                showAlert('Gagal Menyimpan', data.message || 'Terjadi kesalahan saat menyimpan draft LPJ.', 'error');
            }
        })
        .catch(err => {
            hideLoading();
            console.error(err);
            showAlert('Error', 'Gagal terhubung ke server untuk menyimpan draft LPJ.', 'error');
        });
    }

    function submitLaporanFromModal() {
        if (!activeLaporanNo) return;
        const lap = laporanList.find(x => x.no === activeLaporanNo);
        if (!lap) return;

        const refAjuan = document.getElementById('modalFormKodeAjuanLaporan').value;
        if (!refAjuan) {
            showAlert('Data Belum Lengkap', 'Silakan pilih Kode Ajuan Referensi sebelum mengajukan LPJ.', 'error');
            document.getElementById('modalFormKodeAjuanLaporan').focus();
            return;
        }

        if (!lap.items || lap.items.length === 0) {
            showAlert('Data Belum Lengkap', 'Rincian item realisasi wajib diisi minimal 1 item.', 'error');
            return;
        }

        const tglVal = document.getElementById('modalFormTanggalLaporan').value;
        let tglKirim = tglVal;
        if (tglVal) {
            const parts = tglVal.split('-');
            if (parts.length === 3) {
                lap.tanggal = `${parts[2]}-${parts[1]}-${parts[0]}`;
                tglKirim = tglVal;
            }
        } else {
            const now = new Date();
            tglKirim = `${now.getFullYear()}-${String(now.getMonth() + 1).padStart(2, '0')}-${String(now.getDate()).padStart(2, '0')}`;
            lap.tanggal = `${String(now.getDate()).padStart(2, '0')}-${String(now.getMonth() + 1).padStart(2, '0')}-${now.getFullYear()}`;
        }

        lap.refAjuan = refAjuan;
        const fileLaporanInput = document.getElementById('modalFormFileLaporan');
        if (fileLaporanInput) lap.file = fileLaporanInput.value.trim();

        showConfirm(
            'Ajukan LPJ',
            'Apakah Anda yakin ingin mengajukan LPJ ini? Setelah diajukan, rincian tidak dapat diedit kembali.',
            () => {
                showLoading();
                fetch((window.BASE_URL || '') + 'index.php?url=api/laporan_create', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        id: lap.id || null,
                        no_lpj: lap.no,
                        pengajuan_id: lap.refAjuan,
                        total_realisasi: lap.nominal || 0,
                        status: 'submitted',
                        tanggal_lapor: tglKirim,
                        file_bukti: lap.file || null,
                        items: lap.items || []
                    })
                })
                .then(res => res.json())
                .then(res => {
                    hideLoading();
                    if (res.success) {
                        if (res.data && res.data.id) lap.id = res.data.id;
                        lap.status = 'Submitted';
                        lap.approval = 'Verifikasi Keuangan';
                        renderLaporanTable();
                        document.getElementById('laporanDetailModal').classList.remove('active');
                        activeLaporanNo = null;
                        showAlert('LPJ Terkirim', 'LPJ berhasil diajukan ke Keuangan.', 'success');
                        setTimeout(() => location.reload(), 1000);
                    } else {
                        showAlert('Gagal Mengajukan', res.message || 'Terjadi kesalahan saat mengajukan LPJ.', 'error');
                    }
                })
                .catch(err => {
                    hideLoading();
                    console.error(err);
                    showAlert('Error', 'Gagal menghubungi server.', 'error');
                });
            }
        );
    }

    function renderModalLaporanItems() {
        const lap = laporanList.find(x => x.no === activeLaporanNo);
        if (!lap) return;

        const tbody = document.getElementById('modalRincianLaporanBody');

        let total = 0;
        if (!lap.items || lap.items.length === 0) {
            tbody.innerHTML = '<tr><td colspan="7" class="text-center" style="padding: 20px; color:#888;">Belum ada rincian realisasi belanja. Silakan pilih ajuan referensi atau tambah item.</td></tr>';
        } else {
            tbody.innerHTML = lap.items.map((item, idx) => {
                const vol = item.volume !== undefined ? item.volume : 1;
                const harga = item.harga !== undefined ? item.harga : (item.subtotal || 0);
                const subtotal = item.subtotal !== undefined ? item.subtotal : (vol * harga);
                total += subtotal;
                return `
                    <tr>
                        <td style="text-align:center; font-weight:600; color:#666;">${idx + 1}</td>
                        <td><strong>${eHTML(item.uraian)}</strong></td>
                        <td><span class="badge" style="background:#e8f5e9; color:#2e7d32; border:1px solid #c8e6c9;">${eHTML(item.kategori || '-')}</span></td>
                        <td style="text-align:center;">${vol}</td>
                        <td style="text-align:right;">Rp ${harga.toLocaleString('id-ID')}</td>
                        <td style="text-align:right; font-weight:700; color:var(--primary-dark);">Rp ${subtotal.toLocaleString('id-ID')}</td>
                        <td style="text-align:center;">
                            <button type="button" class="action-btn btn-edit" style="padding: 4px 8px; font-size: 0.65rem;" onclick="openItemLaporanModal(${idx})"><i class="fas fa-edit"></i></button>
                            <button type="button" class="action-btn btn-delete" style="padding: 4px 8px; font-size: 0.65rem;" onclick="deleteLaporanItem(${idx})"><i class="fas fa-trash"></i></button>
                        </td>
                    </tr>
                `;
            }).join('');
        }

        lap.nominal = total;

        const summary = lap.refAjuan
            ? getAjuanReportingSummary(lap.refAjuan, lap.no)
            : { danaCair: 0, sudahDilaporkan: 0, sisaBelumDilaporkan: 0 };
        const danaCair = summary.danaCair;
        const sudahDilaporkan = summary.sudahDilaporkan;
        const sisaBelumDilaporkan = summary.sisaBelumDilaporkan;
        const saldo = sisaBelumDilaporkan - total;

        const dcEl = document.getElementById('modalRincianDanaCairDisplay');
        if (dcEl) dcEl.innerText = 'Rp ' + danaCair.toLocaleString('id-ID');

        const rowSudah = document.getElementById('rowModalSudahDilaporkan');
        const dispSudah = document.getElementById('modalRincianSudahDilaporkanDisplay');
        const rowSisa = document.getElementById('rowModalSisaTersedia');
        const dispSisa = document.getElementById('modalRincianSisaTersediaDisplay');
        if (rowSudah && dispSudah && rowSisa && dispSisa) {
            if (sudahDilaporkan > 0) {
                rowSudah.style.display = '';
                dispSudah.innerText = 'Rp ' + sudahDilaporkan.toLocaleString('id-ID');
                rowSisa.style.display = '';
                dispSisa.innerText = 'Rp ' + sisaBelumDilaporkan.toLocaleString('id-ID');
            } else {
                rowSudah.style.display = 'none';
                rowSisa.style.display = 'none';
            }
        }

        const totEl = document.getElementById('modalRincianTotalLaporanDisplay');
        if (totEl) totEl.innerText = 'Rp ' + total.toLocaleString('id-ID');

        const saldoEl = document.getElementById('modalRincianSaldoDisplay');
        if (saldoEl) {
            saldoEl.innerText = 'Rp ' + saldo.toLocaleString('id-ID');
            if (saldo < 0) {
                saldoEl.style.color = '#c62828';
            } else {
                saldoEl.style.color = '#00695c';
            }
        }
    }

    function calculateItemLaporanSubtotal() {
        const vol = parseFloat(document.getElementById('itemLaporanVolume').value) || 0;
        const pr = parseFloat(document.getElementById('itemLaporanHarga').value) || 0;
        const subtotal = Math.round(vol * pr);
        const subDisplay = document.getElementById('itemLaporanSubtotalDisplay');
        const subVal = document.getElementById('itemLaporanSubtotal');
        if (subDisplay) subDisplay.innerText = 'Rp ' + subtotal.toLocaleString('id-ID');
        if (subVal) subVal.value = subtotal;
    }

    function openItemLaporanModal(index = -1) {
        const modal = document.getElementById('itemLaporanModal');
        const title = document.getElementById('itemLaporanModalTitle');
        const itemIdxInput = document.getElementById('itemLaporanIndex');
        const urInput = document.getElementById('itemLaporanUraian');
        const volInput = document.getElementById('itemLaporanVolume');
        const katInput = document.getElementById('itemLaporanKategori');
        const prInput = document.getElementById('itemLaporanHarga');

        itemIdxInput.value = index;

        const lap = laporanList.find(x => x.no === activeLaporanNo);

        if (index > -1 && lap) {
            title.innerText = "Edit Item Realisasi";
            const item = lap.items[index];
            urInput.value = item.uraian || '';
            volInput.value = item.volume !== undefined ? item.volume : 1;
            katInput.value = item.kategori || '';
            prInput.value = item.harga !== undefined ? item.harga : (item.subtotal || '');
        } else {
            title.innerText = "Tambah Item Realisasi";
            urInput.value = '';
            volInput.value = '1';
            katInput.value = '';
            prInput.value = '';
        }

        calculateItemLaporanSubtotal();
        modal.classList.add('active');
    }

    function closeItemLaporanModal() {
        document.getElementById('itemLaporanModal').classList.remove('active');
    }

    function saveLaporanItem() {
        const index = parseInt(document.getElementById('itemLaporanIndex').value);
        const uraian = document.getElementById('itemLaporanUraian').value.trim();
        const volume = parseFloat(document.getElementById('itemLaporanVolume').value) || 0;
        const kategori = document.getElementById('itemLaporanKategori').value;
        const harga = parseInt(document.getElementById('itemLaporanHarga').value) || 0;
        const subtotal = Math.round(volume * harga);

        if (!uraian || volume <= 0 || !kategori || harga <= 0) {
            showAlert('Input Tidak Valid', 'Pastikan nama item, volume, kategori, dan nominal terisi dengan benar.', 'error');
            return;
        }

        const lap = laporanList.find(x => x.no === activeLaporanNo);
        if (!lap) return;

        const itemData = { uraian, volume, kategori, harga, subtotal };

        if (index > -1) {
            lap.items[index] = itemData;
        } else {
            lap.items.push(itemData);
        }

        closeItemLaporanModal();
        renderModalLaporanItems();
        renderLaporanTable();
    }

    function deleteLaporanItem(index) {
        const lap = laporanList.find(x => x.no === activeLaporanNo);
        if (!lap) return;

        lap.items.splice(index, 1);
        renderModalLaporanItems();
        renderLaporanTable();
    }



    function confirmSubmitLaporan(no) {
        const lap = laporanList.find(x => x.no === no);
        if (!lap) return;

        if (!lap.refAjuan || !lap.tanggal) {
            showAlert('Data Belum Lengkap', 'Kode Ajuan Referensi dan Tanggal wajib diisi.', 'error');
            return;
        }

        if (!lap.items || lap.items.length === 0) {
             showAlert('Data Belum Lengkap', 'Rincian item realisasi wajib diisi minimal 1 item.', 'error');
             return;
        }

        showConfirm(
            'Ajukan LPJ',
            'Apakah Anda yakin ingin mengajukan LPJ ini? Setelah diajukan, rincian tidak dapat diedit kembali.',
            () => {
                showLoading();
                let tglKirim = lap.tanggal;
                if (lap.tanggal && lap.tanggal.includes('-')) {
                    const parts = lap.tanggal.split('-');
                    if (parts.length === 3 && parts[0].length === 2) {
                        tglKirim = `${parts[2]}-${parts[1]}-${parts[0]}`;
                    }
                }

                fetch((window.BASE_URL || '') + 'index.php?url=api/laporan_create', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        id: lap.id || null,
                        no_lpj: lap.no,
                        pengajuan_id: lap.refAjuan,
                        total_realisasi: lap.nominal || 0,
                        status: 'submitted',
                        tanggal_lapor: tglKirim,
                        items: lap.items || []
                    })
                })
                .then(res => res.json())
                .then(res => {
                    hideLoading();
                    if (res.success) {
                        if (res.data && res.data.id) lap.id = res.data.id;
                        lap.status = 'Submitted';
                        lap.approval = 'Verifikasi Keuangan';
                        renderLaporanTable();
                        showAlert('LPJ Terkirim', 'LPJ berhasil diajukan ke Keuangan.', 'success');
                        setTimeout(() => location.reload(), 1000);
                    } else {
                        showAlert('Gagal Mengajukan', res.message || 'Terjadi kesalahan saat mengajukan LPJ.', 'error');
                    }
                })
                .catch(err => {
                    hideLoading();
                    console.error(err);
                    showAlert('Error', 'Gagal menghubungi server.', 'error');
                });
            }
        );
    }

    function deleteLaporanHeader(no) {
        showConfirm(
            'Hapus LPJ',
            'Apakah Anda yakin ingin menghapus draft LPJ ini beserta seluruh rinciannya?',
            () => {
                const lap = laporanList.find(x => x.no === no);
                if (lap && lap.id) {
                    showLoading();
                    fetch((window.BASE_URL || '') + 'index.php?url=api/laporan_delete', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ id: lap.id, no: lap.no })
                    })
                    .then(res => res.json())
                    .then(res => {
                        hideLoading();
                        if (res.success) {
                            laporanList = laporanList.filter(x => x.no !== no);
                            renderLaporanTable();
                            showAlert('Dihapus', 'Draft LPJ telah dihapus dari database.', 'success');
                        } else {
                            showAlert('Gagal Menghapus', res.message || 'Gagal menghapus data dari database.', 'error');
                        }
                    })
                    .catch(err => {
                        hideLoading();
                        console.error(err);
                        showAlert('Error', 'Gagal menghubungi server.', 'error');
                    });
                } else {
                    laporanList = laporanList.filter(x => x.no !== no);
                    renderLaporanTable();
                    showAlert('Dihapus', 'LPJ telah dihapus.', 'success');
                }
            },
            'danger'
        );
    }

    // --- DASHBOARD CHARTS & DATE FILTER LOGIC ---
    let pencairanChartInstance = null;
    let kategoriLaporanChartInstance = null;

    // Helper konversi string DD-MM-YYYY atau YYYY-MM-DD ke objek Date
    function parseDateDMY(dStr) {
        if (!dStr) return null;
        const parts = dStr.split('-');
        if (parts.length === 3) {
            if (parts[0].length === 4) {
                // YYYY-MM-DD
                return new Date(parseInt(parts[0]), parseInt(parts[1]) - 1, parseInt(parts[2]));
            } else {
                // DD-MM-YYYY
                return new Date(parseInt(parts[2]), parseInt(parts[1]) - 1, parseInt(parts[0]));
            }
        }
        return new Date(dStr);
    }

    // Helper konversi Date ke format YYYY-MM-DD untuk input date
    function formatDateToInput(d) {
        if (!d) return '';
        const y = d.getFullYear();
        const m = String(d.getMonth() + 1).padStart(2, '0');
        const day = String(d.getDate()).padStart(2, '0');
        return `${y}-${m}-${day}`;
    }

    // Inisialisasi default filter dari tanggal pengajuan pertama ke tanggal pengajuan terakhir
    function initDashboardDateFilter() {
        const startInput = document.getElementById('dashFilterStartDate');
        const endInput = document.getElementById('dashFilterEndDate');
        if (!startInput || !endInput) return;

        // Kumpulkan semua tanggal dari pengajuanList dan laporanList
        const dates = [...pengajuanList, ...laporanList]
            .map(p => parseDateDMY(p.tanggal))
            .filter(d => d instanceof Date && !isNaN(d));

        if (dates.length > 0) {
            dates.sort((a, b) => a - b);
            const firstDate = dates[0];
            const lastDate = dates[dates.length - 1];
            startInput.value = formatDateToInput(firstDate);
            endInput.value = formatDateToInput(lastDate);
        } else {
            const now = new Date();
            startInput.value = formatDateToInput(new Date(now.getFullYear(), 0, 1));
            endInput.value = formatDateToInput(now);
        }

        updateDashboardCharts();
    }

    function resetDashboardDateFilter() {
        initDashboardDateFilter();
    }

    function updateDashboardCharts() {
        const startVal = document.getElementById('dashFilterStartDate')?.value;
        const endVal = document.getElementById('dashFilterEndDate')?.value;

        const startDate = startVal ? new Date(startVal + 'T00:00:00') : null;
        const endDate = endVal ? new Date(endVal + 'T23:59:59') : null;

        // 1. Filter Data Pencairan (Status Completed / Cair)
        const completedAjuan = pengajuanList.filter(p => {
            const st = (p.status || '').toLowerCase();
            if (st !== 'completed' && st !== 'selesai') return false;
            const d = parseDateDMY(p.tanggal);
            if (!d) return false;
            if (startDate && d < startDate) return false;
            if (endDate && d > endDate) return false;
            return true;
        });

        // Urutkan berdasarkan tanggal ascending
        completedAjuan.sort((a, b) => parseDateDMY(a.tanggal) - parseDateDMY(b.tanggal));

        // Kelompokkan total per tanggal pencairan
        const pencairanByDate = {};
        let totalPencairanNominal = 0;
        completedAjuan.forEach(a => {
            totalPencairanNominal += (a.nominal || 0);
            if (!pencairanByDate[a.tanggal]) {
                pencairanByDate[a.tanggal] = 0;
            }
            pencairanByDate[a.tanggal] += (a.nominal || 0);
        });

        const pencairanLabels = Object.keys(pencairanByDate);
        const pencairanValues = Object.values(pencairanByDate);

        // Update badge total pencairan
        const badgePencairan = document.getElementById('badgeTotalPencairan');
        if (badgePencairan) {
            badgePencairan.innerText = 'Total: Rp ' + totalPencairanNominal.toLocaleString('id-ID');
        }

        renderPencairanChart(pencairanLabels, pencairanValues);

        // 2. Filter Data Pelaporan (laporanList) & Rincian per Kategori
        const filteredLaporan = laporanList.filter(l => {
            const st = (l.status || '').toLowerCase();
            if (st !== 'completed' && st !== 'approved' && st !== 'disetujui' && st !== 'selesai') return false;
            const d = parseDateDMY(l.tanggal);
            if (!d) return false;
            if (startDate && d < startDate) return false;
            if (endDate && d > endDate) return false;
            return true;
        });

        const categoryTotals = {};
        let totalPelaporanNominal = 0;

        filteredLaporan.forEach(l => {
            if (l.items && l.items.length > 0) {
                l.items.forEach(it => {
                    const kat = it.kategori || 'Biaya Lain-lain';
                    const nom = it.subtotal || it.harga || 0;
                    categoryTotals[kat] = (categoryTotals[kat] || 0) + nom;
                    totalPelaporanNominal += nom;
                });
            } else if (l.nominal) {
                const kat = 'Biaya Lain-lain';
                categoryTotals[kat] = (categoryTotals[kat] || 0) + l.nominal;
                totalPelaporanNominal += l.nominal;
            }
        });

        const badgePelaporan = document.getElementById('badgeTotalPelaporan');
        if (badgePelaporan) {
            badgePelaporan.innerText = 'Total: Rp ' + totalPelaporanNominal.toLocaleString('id-ID');
        }

        const catLabels = Object.keys(categoryTotals);
        const catValues = Object.values(categoryTotals);

        renderKategoriLaporanChart(catLabels, catValues, totalPelaporanNominal);

        // 3. Update Stat Counter Cards pada Dashboard Sesuai Filter (Format Rupiah)
        const statLaporanEl = document.getElementById('stat-laporan-count');
        if (statLaporanEl) {
            statLaporanEl.innerText = 'Rp ' + totalPelaporanNominal.toLocaleString('id-ID');
        }

        const statPencairanEl = document.getElementById('stat-pencairan-count');
        if (statPencairanEl) {
            statPencairanEl.innerText = 'Rp ' + totalPencairanNominal.toLocaleString('id-ID');
        }

        const sisaSaldo = totalPencairanNominal - totalPelaporanNominal;
        const statSaldoEl = document.getElementById('stat-saldo-display');
        if (statSaldoEl) {
            statSaldoEl.innerText = 'Rp ' + sisaSaldo.toLocaleString('id-ID');
        }
    }

    function renderPencairanChart(labels, values) {
        const ctx = document.getElementById('pencairanChart');
        if (!ctx) return;

        if (pencairanChartInstance) {
            pencairanChartInstance.destroy();
        }

        if (labels.length === 0) {
            labels = ['Tidak Ada Data'];
            values = [0];
        }

        pencairanChartInstance = new Chart(ctx, {
            type: 'line',
            data: {
                labels: labels,
                datasets: [{
                    label: 'Nominal Pencairan',
                    data: values,
                    borderColor: '#00897b',
                    backgroundColor: 'rgba(0, 137, 123, 0.12)',
                    fill: true,
                    tension: 0.35,
                    borderWidth: 2.5,
                    pointBackgroundColor: '#004d40',
                    pointBorderColor: '#ffffff',
                    pointBorderWidth: 2,
                    pointRadius: 5,
                    pointHoverRadius: 7
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                return ' Pencairan: Rp ' + (context.parsed.y || 0).toLocaleString('id-ID');
                            }
                        }
                    }
                },
                scales: {
                    x: {
                        grid: {
                            display: false
                        },
                        ticks: {
                            font: { size: 11 }
                        }
                    },
                    y: {
                        beginAtZero: true,
                        grid: {
                            color: '#f0f0f0'
                        },
                        ticks: {
                            font: { size: 10 },
                            callback: function(val) {
                                return 'Rp ' + (val >= 1000000 ? (val / 1000000) + ' Jt' : val.toLocaleString('id-ID'));
                            }
                        }
                    }
                }
            }
        });
    }

    function renderKategoriLaporanChart(labels, values, totalNominal) {
        const ctx = document.getElementById('kategoriLaporanChart');
        if (!ctx) return;

        if (kategoriLaporanChartInstance) {
            kategoriLaporanChartInstance.destroy();
        }

        const presetColors = [
            '#00897b', '#26a69a', '#42a5f5', '#1e88e5', '#ab47bc',
            '#ffa726', '#ff7043', '#26c6da', '#66bb6a', '#8d6e63',
            '#78909c', '#ec407a', '#7e57c2', '#5c6bc0', '#9ccc65'
        ];

        let bgColors = [];
        if (labels.length === 0) {
            labels = ['Belum Ada Pelaporan'];
            values = [1];
            bgColors = ['#e0e0e0'];
        } else {
            bgColors = labels.map((_, i) => presetColors[i % presetColors.length]);
        }

        kategoriLaporanChartInstance = new Chart(ctx, {
            type: 'doughnut',
            data: {
                labels: labels,
                datasets: [{
                    data: values,
                    backgroundColor: bgColors,
                    borderWidth: 2,
                    borderColor: '#ffffff',
                    hoverOffset: 6
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            boxWidth: 12,
                            padding: 10,
                            font: { size: 10 }
                        }
                    },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                if (totalNominal === 0) {
                                    return ' ' + context.label;
                                }
                                const val = context.parsed || 0;
                                const pct = ((val / totalNominal) * 100).toFixed(1);
                                return ` ${context.label}: Rp ${val.toLocaleString('id-ID')} (${pct}%)`;
                            }
                        }
                    }
                },
                cutout: '58%'
            }
        });
    }

    // Init
    document.addEventListener('DOMContentLoaded', () => {
        renderMainTable();
        renderLaporanTable();
        initDashboardDateFilter();
    });
</script>
