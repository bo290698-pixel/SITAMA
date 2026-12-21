<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $judul; ?></title>
    <link rel="shortcut icon" href="<?= legacy_sdm_url('img/logo.png'); ?>" type="image/x-icon">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <style>
        body { 
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; 
            background-color: #e0f2f1; 
            background-image: 
                radial-gradient(circle at 10% 20%, rgba(0, 150, 136, 0.15) 0%, transparent 40%),
                radial-gradient(circle at 90% 80%, rgba(0, 150, 136, 0.15) 0%, transparent 40%),
                url("data:image/svg+xml,%3Csvg width='60' height='60' viewBox='0 0 60 60' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none' fill-rule='evenodd'%3E%3Cg fill='%23004d40' fill-opacity='0.1'%3E%3Cpath d='M36 34v-4h-2v4h-4v2h4v4h2v-4h4v-2h-4zm0-30V0h-2v4h-4v2h4v4h2V6h4V4h-4zM6 34v-4H4v4H0v2h4v4h2v-4h4v-2H6zM6 4V0H4v4H0v2h4v4h2V6h4V4H6z'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E");
            display: flex; 
            justify-content: center; 
            align-items: center; 
            height: 100vh; 
            margin: 0; 
        }
        .login-card { 
            background: white; 
            padding: 20px 25px; 
            border-radius: 15px; 
            box-shadow: 0 10px 25px rgba(0, 77, 64, 0.1); 
            width: 100%; 
            max-width: 350px; 
            text-align: center; 
            border-top: 5px solid #009688;
        }
        .login-card h2 { margin-bottom: 5px; color: #004d40; font-size: 1.5rem; font-weight: 700; }
        .login-card p { color: #00796b; font-size: 0.9rem; margin-bottom: 15px; }
        .form-group { margin-bottom: 12px; text-align: left; }
        .form-group label { display: block; margin-bottom: 4px; color: #00695c; font-size: 0.85rem; font-weight: 600; }
        .form-group input { width: 100%; padding: 8px 10px; border: 1px solid #b2dfdb; border-radius: 5px; box-sizing: border-box; font-size: 0.95rem; transition: border-color 0.3s; }
        .form-group input:focus { outline: none; border-color: #009688; box-shadow: 0 0 5px rgba(0, 150, 136, 0.2); }
        
        /* Password Toggle Styling */
        .password-box { position: relative; }
        .password-box i {
            position: absolute;
            right: 12px;
            top: 50%;
            transform: translateY(-50%);
            cursor: pointer;
            color: #00796b;
            font-size: 1rem;
            transition: color 0.3s;
        }
        .password-box i:hover { color: #004d40; }
        .password-box input { padding-right: 40px; } /* Ensure text doesn't overlap icon */

        .btn { width: 100%; padding: 12px; border: none; border-radius: 5px; cursor: pointer; font-size: 1rem; margin-top: 10px; font-weight: bold; transition: transform 0.2s, background 0.3s; box-sizing: border-box; }
        .btn:active { transform: scale(0.98); }
        .btn-primary { 
            background: linear-gradient(135deg, #009688 0%, #00796b 100%); 
            color: white; 
            box-shadow: 0 4px 10px rgba(0, 150, 136, 0.3);
        }
        .btn-primary:hover { background: linear-gradient(135deg, #00897b 0%, #00695c 100%); }
        
        .btn-google {
            background: white;
            color: #444;
            border: 1px solid #dadce0;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            text-decoration: none;
            box-shadow: 0 2px 4px rgba(0,0,0,0.05);
            padding: 9px 12px;
    font-size: 13px;
        }
        .btn-google:hover {
            background: #f8f9fa;
            border-color: #d2e3fc;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .btn-google img {
            width: 20px;
            height: 20px;
        }

        .separator {
            margin: 8px 0;
            position: relative;
            text-align: center;
        }
        .separator::before {
            content: "";
            position: absolute;
            top: 50%;
            left: 0;
            right: 0;
            height: 1px;
            background: #eee;
            z-index: 1;
        }
        .separator span {
            background: white;
            padding: 0 15px;
            color: #888;
            font-size: 0.8rem;
            position: relative;
            z-index: 2;
        }
        
        /* Notification Toast */
        .toast-container { position: fixed; top: 20px; right: 20px; z-index: 9999; }
        .toast { 
            background: white; padding: 12px 20px; border-radius: 8px; margin-bottom: 10px; 
            box-shadow: 0 5px 15px rgba(0,0,0,0.2); display: flex; align-items: center; gap: 10px;
            animation: slideIn 0.3s ease-out forwards; min-width: 250px; border-left: 5px solid;
            font-size: 0.9rem; font-weight: 500;
        }
        @keyframes slideIn { from { transform: translateX(100%); opacity: 0; } to { transform: translateX(0); opacity: 1; } }
        .toast-error { border-color: #ef5350; color: #c62828; }
        .toast-success { border-color: #4caf50; color: #2e7d32; }

        /* Loading Overlay */
        #loading-overlay {
            position: fixed; top: 0; left: 0; width: 100%; height: 100%;
            background: rgba(255, 255, 255, 0.8); backdrop-filter: blur(3px);
            display: none; flex-direction: column; justify-content: center; align-items: center;
            z-index: 10000;
        }
        .spinner {
            width: 40px; height: 40px; border: 4px solid #b2dfdb; border-top: 4px solid #009688;
            border-radius: 50%; animation: spin 0.8s linear infinite;
        }
        @keyframes spin { 0% { transform: rotate(0deg); } 100% { transform: rotate(360deg); } }
        .loading-text { margin-top: 15px; color: #00796b; font-weight: bold; font-size: 0.9rem; }
        
        .logo-placeholder { margin-bottom: 10px; }
        .cta-wa { margin-top: 15px; font-size: 12px; color: #00695c; }
        .cta-wa a { color: #009688; text-decoration: none; font-weight: bold; }
        .cta-wa a:hover { text-decoration: underline; color: #00796b; }

        /* Media Query untuk Mobile */
        @media screen and (max-width: 480px) {
            .login-card { 
                padding: 20px; 
                max-width: 85%;
                margin: 20px;
            }
            .login-card h2 { font-size: 1.2rem; }
            .login-card p { font-size: 0.8rem; margin-bottom: 20px; }
            .logo-placeholder img { width: 40px; height: 40px; }
            .form-group label { font-size: 0.75rem; }
            .form-group input { padding: 8px; font-size: 0.85rem; }
            .btn { padding: 10px; font-size: 0.9rem; }
            .cta-wa { font-size: 11px; }
        }
    </style>
</head>
<body>

<!-- Overlay Loading -->
<div id="loading-overlay">
    <div style="position: relative; display: flex; justify-content: center; align-items: center;">
        <div class="spinner"></div>
        <img src="<?= legacy_sdm_url('img/logo.png'); ?>" 
             style="position: absolute; width: 25px; height: 25px; object-fit: contain;" 
             alt="Logo">
    </div>
    <div class="loading-text">Memproses...</div>
</div>

<!-- Container Toast -->
<div class="toast-container">
    <?php if (isset($_SESSION['flash'])): ?>
        <div class="toast toast-error">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="8" x2="12" y2="12"></line><line x1="12" y1="16" x2="12.01" y2="16"></line></svg>
            <?= $_SESSION['flash']; unset($_SESSION['flash']); ?>
        </div>
    <?php endif; ?>

    <?php if (isset($_SESSION['success'])): ?>
        <div class="toast toast-success">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="20 6 9 17 4 12"></polyline></svg>
            <?= $_SESSION['success']; unset($_SESSION['success']); ?>
        </div>
    <?php endif; ?>
</div>

<div class="login-card">
    <div class="logo-placeholder">
        <img src="<?= legacy_sdm_url('img/logo.png'); ?>" 
             alt="Logo" 
             style="width: 50px; height: 50px; object-fit: contain;">
    </div>
    <h2>Sistem SDM</h2>
    <p>Silahkan masuk dengan akun masing-masing</p>

    <!-- Login dengan Google -->
    <a href="<?= legacy_sdm_url('auth/google_login'); ?>" class="btn btn-google">
        <img src="https://www.gstatic.com/firebasejs/ui/2.0.0/images/auth/google.svg" alt="Google Logo">
        Masuk dengan Google
    </a>

    <div class="separator">
        <span>atau</span>
    </div>

    <!-- Form Login Manual -->
    <form id="loginForm" action="<?= legacy_sdm_url('auth/login_post'); ?>" method="POST" onsubmit="showLoading()">
        <?= csrf_field(); ?>
        
        <div class="form-group">
            <label for="email">Email Institusi</label>
            <input type="email" name="email" id="email" required placeholder="user@stitmadani.ac.id">
        </div>

        <div class="form-group">
            <label for="password">Password</label>
            <div class="password-box">
                <input type="password" name="password" id="password" required placeholder="********">
                <i class="fas fa-eye" id="togglePassword"></i>
            </div>
        </div>

        <button type="submit" class="btn btn-primary">Masuk</button>
    </form>

    <div class="cta-wa">
        Belum memiliki akun? <a href="https://wa.me/6285773060881" target="_blank">Hubungi Admin</a>
    </div>
</div>

<script>
    // Pastikan session storage bersih agar saat login masuk ke Dashboard Overview (bukan menu terakhir)
    sessionStorage.clear();

    function showLoading() {
        document.getElementById('loading-overlay').style.display = 'flex';
    }

    // Auto-hide Toast setelah 5 detik
    setTimeout(() => {
        const toasts = document.querySelectorAll('.toast');
        toasts.forEach(t => {
            t.style.transition = 'opacity 0.5s ease-out, transform 0.5s ease-out';
            t.style.opacity = '0';
            t.style.transform = 'translateX(20px)';
            setTimeout(() => t.remove(), 500);
        });
    }, 5000);

    // Toggle Password Visibility
    const togglePassword = document.querySelector('#togglePassword');
    const password = document.querySelector('#password');

    togglePassword.addEventListener('click', function (e) {
        // Toggle the type attribute
        const type = password.getAttribute('type') === 'password' ? 'text' : 'password';
        password.setAttribute('type', type);
        
        // Toggle the eye / eye-slash icon
        this.classList.toggle('fa-eye');
        this.classList.toggle('fa-eye-slash');
    });
</script>

</body>
</html>
