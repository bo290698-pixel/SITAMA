<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $judul ?? 'Login SIMAKU'; ?></title>
    <link rel="shortcut icon" href="<?= url('img/logo.png'); ?>" type="image/x-icon">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= url('css/global-simaku.css'); ?>">
</head>
<body class="login-page">

<!-- Overlay Loading -->
<div id="loading-overlay" class="loading-overlay">
    <div style="position: relative; display: flex; justify-content: center; align-items: center;">
        <div class="spinner"></div>
        <img src="<?= url('img/logo.png'); ?>" 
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
        <img src="<?= url('img/logo.png'); ?>" 
             alt="Logo" 
             style="width: 48px; height: 48px; object-fit: contain;">
    </div>
    <h2>SIMAKU STITMA</h2>
    <p>Sistem Informasi Manajemen Keuangan</p>

    <!-- Login dengan Google -->
    <a href="<?= url('auth/google_login'); ?>" class="btn btn-google">
        <img src="https://www.gstatic.com/firebasejs/ui/2.0.0/images/auth/google.svg" alt="Google Logo">
        Masuk dengan Google
    </a>

    <div class="separator">
        <span>atau</span>
    </div>

    <!-- Form Login Manual -->
    <form id="loginForm" action="<?= url('auth/login_post'); ?>" method="POST" onsubmit="showLoading()">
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
        Hubungi Bagian Keuangan jika belum memiliki akun.
    </div>
</div>

<script>
    sessionStorage.clear();

    function showLoading() {
        document.getElementById('loading-overlay').style.display = 'flex';
    }

    setTimeout(() => {
        const toasts = document.querySelectorAll('.toast');
        toasts.forEach(t => {
            t.style.transition = 'opacity 0.5s ease-out, transform 0.5s ease-out';
            t.style.opacity = '0';
            t.style.transform = 'translateX(20px)';
            setTimeout(() => t.remove(), 500);
        });
    }, 5000);

    const togglePassword = document.querySelector('#togglePassword');
    const password = document.querySelector('#password');

    togglePassword.addEventListener('click', function (e) {
        const type = password.getAttribute('type') === 'password' ? 'text' : 'password';
        password.setAttribute('type', type);
        this.classList.toggle('fa-eye');
        this.classList.toggle('fa-eye-slash');
    });
</script>

</body>
</html>
