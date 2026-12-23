
<!-- Modal Setting Akun Global -->
<div id="globalAccountModal" class="modal-overlay" style="z-index: 2000; display: none;">
    <div class="modal-content" style="max-width: 450px; border-radius: 16px; overflow: hidden; box-shadow: 0 25px 50px -12px rgba(0,0,0,0.25);">
        <div class="modal-header" style="background: linear-gradient(135deg, var(--primary-dark), #1a237e); color: white; padding: 20px 25px;">
            <h4 style="margin: 0; font-weight: 600; display: flex; align-items: center; gap: 12px;">
                <i class="fas fa-user-shield"></i> Pengaturan Keamanan Akun
            </h4>
            <button class="btn-close-modal" onclick="closeGlobalAccountModal()" style="color: white; opacity: 0.8; font-size: 1.5rem;">&times;</button>
        </div>
        <div class="modal-body" style="padding: 25px;">
            <div id="account-loading-state" style="text-align: center; padding: 30px; display: none;">
                <i class="fas fa-spinner fa-spin" style="font-size: 2rem; color: var(--primary);"></i>
                <p style="margin-top: 10px; color: #666;">Memuat informasi akun...</p>
            </div>

            <div id="account-form-content">
                <form id="form-global-account">
                <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px; padding: 15px; margin-bottom: 25px; display: flex; align-items: center; gap: 15px;">
                    <div style="position: relative; width: 60px; height: 60px; flex-shrink: 0;">
                        <div style="width: 100%; height: 100%; background: white; border-radius: 50%; display: flex; align-items: center; justify-content: center; overflow: hidden; border: 3px solid var(--primary-light); box-shadow: 0 4px 6px -1px rgba(0,0,0,0.1);">
                            <img id="global-preview-foto" src="" style="width: 100%; height: 100%; object-fit: cover; display: none;">
                            <i class="fas fa-user fa-2x" id="global-default-foto-icon" style="color: #cbd5e1;"></i>
                        </div>
                        <input type="file" id="global-upload-foto" name="foto_profil" accept="image/jpeg, image/png, image/jpg" style="display: none;" onchange="previewFoto(this, 'global-preview-foto', 'global-default-foto-icon')">
                        <button type="button" onclick="document.getElementById('global-upload-foto').click();" 
                                style="position: absolute; bottom: -5px; right: -5px; background: var(--primary); color: white; border: none; width: 28px; height: 28px; border-radius: 50%; cursor: pointer; box-shadow: 0 2px 4px rgba(0,0,0,0.2); display: flex; align-items: center; justify-content: center;">
                            <i class="fas fa-camera" style="font-size: 0.7rem;"></i>
                        </button>
                    </div>
                    <div>
                        <div id="modal-user-name" style="font-weight: 700; color: #1e293b; font-size: 1rem;">Memuat...</div>
                        <div id="modal-user-email" style="font-size: 0.8rem; color: #64748b;">memuat@institusi.ac.id</div>
                    </div>
                </div>

                    <input type="hidden" name="id_pegawai" id="global-acc-id">
                    <input type="hidden" name="email_institusi" id="global-acc-email-hidden">
                    
                    <div class="form-group" style="margin-bottom: 15px;">
                        <label style="font-weight: 600; font-size: 0.8rem; color: #475569; margin-bottom: 8px; display: block;">Password Lama</label>
                        <div style="position: relative;">
                            <input type="password" class="form-control" name="old_password" id="global-old-password" 
                                   placeholder="Diisi jika ingin mengubah password" 
                                   style="padding-right: 45px; border-radius: 8px; border: 1.5px solid #e2e8f0;">
                            <button type="button" onclick="toggleVisibility('global-old-password', 'globalToggleOldPasswordIcon')" style="position: absolute; right: 12px; top: 50%; transform: translateY(-50%); background: none; border: none; color: #94a3b8; cursor: pointer;">
                                <i class="fas fa-eye" id="globalToggleOldPasswordIcon"></i>
                            </button>
                        </div>
                    </div>

                    <div class="form-group" style="margin-bottom: 20px;">
                        <label style="font-weight: 600; font-size: 0.8rem; color: #475569; margin-bottom: 8px; display: block;">Password Baru</label>
                        <div style="position: relative;">
                            <input type="password" class="form-control" name="new_password" id="global-new-password" 
                                   placeholder="Minimal 8 karakter" 
                                   style="padding-right: 45px; border-radius: 8px; border: 1.5px solid #e2e8f0;"
                                   onkeyup="validateGlobalPassword(this.value)">
                            <button type="button" onclick="toggleVisibility('global-new-password', 'globalTogglePasswordIcon')" style="position: absolute; right: 12px; top: 50%; transform: translateY(-50%); background: none; border: none; color: #94a3b8; cursor: pointer;">
                                <i class="fas fa-eye" id="globalTogglePasswordIcon"></i>
                            </button>
                        </div>
                        
                        <!-- Password Validation Rules -->
                        <div id="global-password-rules" style="margin-top: 12px; display: grid; grid-template-columns: 1fr 1fr; gap: 8px;">
                            <div id="g-rule-len" style="font-size: 0.7rem; color: #94a3b8; display: flex; align-items: center; gap: 6px;">
                                <i class="fas fa-circle-check"></i> Minimal 8 Karakter
                            </div>
                            <div id="g-rule-up" style="font-size: 0.7rem; color: #94a3b8; display: flex; align-items: center; gap: 6px;">
                                <i class="fas fa-circle-check"></i> Huruf Besar & Kecil
                            </div>
                            <div id="g-rule-num" style="font-size: 0.7rem; color: #94a3b8; display: flex; align-items: center; gap: 6px;">
                                <i class="fas fa-circle-check"></i> Ada Angka (0-9)
                            </div>
                            <div id="g-rule-sym" style="font-size: 0.7rem; color: #94a3b8; display: flex; align-items: center; gap: 6px;">
                                <i class="fas fa-circle-check"></i> Karakter Simbol (@#$)
                            </div>
                        </div>
                    </div>

                    <div style="background: #fff9db; padding: 12px; border-radius: 8px; border-left: 4px solid #fcc419; margin-top: 20px;">
                        <div style="display: flex; gap: 10px;">
                            <i class="fas fa-circle-exclamation" style="color: #f08c00; margin-top: 2px;"></i>
                            <p style="font-size: 0.7rem; color: #856404; margin: 0; line-height: 1.4;">
                                <strong>Catatan:</strong> Kosongkan jika tidak ingin mengubah password. Setelah mengubah password, Anda akan tetap masuk tetapi disarankan untuk menggunakan password baru pada login berikutnya.
                            </p>
                        </div>
                    </div>
                </form>
            </div>
        </div>
        <div class="modal-footer" style="padding: 15px 25px; background: #f8fafc; border-top: 1px solid #e2e8f0; display: flex; justify-content: flex-end; gap: 12px;">
            <button class="btn-cancel" onclick="closeGlobalAccountModal()" style="padding: 10px 20px; font-weight: 600; border-radius: 8px;">Batal</button>
            <button class="btn-save" onclick="saveGlobalAccountSettings()" style="padding: 10px 25px; font-weight: 600; border-radius: 8px; background: var(--primary);">
                <i class="fas fa-check-circle"></i> Simpan
            </button>
        </div>
    </div>
</div>

<script>
/**
 * Global Account Setting Scripts
 */

function openGlobalAccountModal() {
    const modal = document.getElementById('globalAccountModal');
    const loading = document.getElementById('account-loading-state');
    const content = document.getElementById('account-form-content');
    
    modal.style.display = 'flex';
    loading.style.display = 'block';
    content.style.display = 'none';
    
    // Get user identity via session email
    const email = "<?= $_SESSION['user_email'] ?? ''; ?>";
    
    fetch(getBaseUrl() + 'index.php?url=dashboard/get_pegawai_by_email/' + email)
        .then(res => res.json())
        .then(data => {
            loading.style.display = 'none';
            content.style.display = 'block';
            
            if(data.success) {
                const p = data.data;
                document.getElementById('global-acc-id').value = p.id_pegawai;
                document.getElementById('global-acc-email-hidden').value = p.email_institusi;
                document.getElementById('modal-user-name').innerText = p.nama_lengkap;
                document.getElementById('modal-user-email').innerText = p.email_institusi;
                
                const previewFoto = document.getElementById('global-preview-foto');
                const defaultIcon = document.getElementById('global-default-foto-icon');
                if (p.foto_profil) {
                    previewFoto.src = getPublicAssetUrl(p.foto_profil);
                    previewFoto.style.display = 'block';
                    if (defaultIcon) defaultIcon.style.display = 'none';
                } else {
                    previewFoto.src = '';
                    previewFoto.style.display = 'none';
                    if (defaultIcon) defaultIcon.style.display = 'block';
                }
                
                // Clear password input
                document.getElementById('global-new-password').value = '';
                document.getElementById('global-old-password').value = '';
                document.getElementById('global-upload-foto').value = '';
                validateGlobalPassword('');
            }
        })
        .catch(err => {
            console.error(err);
            closeGlobalAccountModal();
            showAlert('Error', 'Gagal memuat data akun.', 'error');
        });
}

function closeGlobalAccountModal() {
    document.getElementById('globalAccountModal').style.display = 'none';
}

function toggleVisibility(inputId, iconId) {
    const input = document.getElementById(inputId);
    const icon = document.getElementById(iconId);
    if (input.type === 'password') {
        input.type = 'text';
        icon.classList.replace('fa-eye', 'fa-eye-slash');
    } else {
        input.type = 'password';
        icon.classList.replace('fa-eye-slash', 'fa-eye');
    }
}

function validateGlobalPassword(pass) {
    const rules = {
        len: pass.length >= 8,
        up: /[A-Z]/.test(pass) && /[a-z]/.test(pass),
        num: /[0-9]/.test(pass),
        sym: /[^A-Za-z0-9]/.test(pass)
    };
    
    for (const [id, met] of Object.entries(rules)) {
        const el = document.getElementById('g-rule-' + id);
        if (met) {
            el.style.color = '#14544f'; // text-success
            el.querySelector('i').style.color = '#14544f';
        } else {
            el.style.color = '#94a3b8'; // muted
            el.querySelector('i').style.color = '#94a3b8';
        }
    }
}

function saveGlobalAccountSettings() {
    const oldPass = document.getElementById('global-old-password').value;
    const newPass = document.getElementById('global-new-password').value;
    
    if (newPass) {
        if (!oldPass) {
            showAlert('Informasi', 'Password lama wajib diisi untuk mengubah password.', 'warning');
            return;
        }
        if (newPass.length < 8) {
            showAlert('Password Terlalu Pendek', 'Password baru minimal harus 8 karakter.', 'warning');
            return;
        }
    }

    const form = document.getElementById('form-global-account');
    const formData = new FormData(form);

    showLoading();
    fetch(getBaseUrl() + 'index.php?url=dashboard/save_pegawai_account', {
        method: 'POST',
        body: formData
    })
    .then(res => res.json())
    .then(result => {
        hideLoading();
        if (result.success) {
            closeGlobalAccountModal();
            showAlert('Berhasil', 'Password Anda telah diperbarui.', 'success');
        } else {
            showAlert('Gagal', result.message || 'Gagal mengubah password.', 'error');
        }
    })
    .catch(err => {
        hideLoading();
        showAlert('Error', 'Terjadi kesalahan sistem.', 'error');
    });
}
</script>
