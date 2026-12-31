<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>404 — Halaman Tidak Tersedia</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}" type="image/x-icon">
    <link rel="shortcut icon" href="{{ asset('favicon.ico') }}" type="image/x-icon">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        *, *::before, *::after { box-sizing: border-box; }
        body {
            margin: 0;
            min-height: 100vh;
            font-family: 'Poppins', sans-serif;
            background: linear-gradient(155deg, #f3faf8 0%, #e4f1ee 55%, #f7fbfa 100%);
            color: #143836;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 24px;
        }
        .err-card {
            width: 100%;
            max-width: 460px;
            background: #ffffff;
            border: 1px solid #dfece9;
            border-radius: 22px;
            padding: 36px 28px 32px;
            text-align: center;
            box-shadow: 0 18px 48px rgba(13, 59, 56, 0.10);
        }
        .err-icon-wrap {
            width: 72px;
            height: 72px;
            margin: 0 auto 16px;
            border-radius: 20px;
            background: linear-gradient(135deg, #0d3b38, #008B5E);
            color: #ffffff;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.9rem;
            box-shadow: 0 10px 24px rgba(0, 139, 94, 0.22);
        }
        .err-code {
            font-size: 3rem;
            font-weight: 800;
            line-height: 1;
            letter-spacing: -1.5px;
            color: #0d3b38;
            margin: 0 0 8px;
        }
        .err-title {
            margin: 0 0 10px;
            font-size: 1.2rem;
            font-weight: 700;
            color: #143836;
        }
        .err-desc {
            margin: 0 0 24px;
            font-size: 0.84rem;
            line-height: 1.6;
            color: #64748b;
        }
        .err-actions {
            display: flex;
            justify-content: center;
            gap: 10px;
            flex-wrap: wrap;
        }
        .btn-primary-err {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 10px 20px;
            border-radius: 12px;
            background: linear-gradient(135deg, #008B5E, #0d3b38);
            color: #ffffff;
            font-size: 0.84rem;
            font-weight: 600;
            text-decoration: none;
            border: none;
            cursor: pointer;
            transition: transform 0.15s, box-shadow 0.15s;
        }
        .btn-primary-err:hover {
            transform: translateY(-1px);
            box-shadow: 0 8px 20px rgba(0, 139, 94, 0.24);
        }
        .btn-secondary-err {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 10px 18px;
            border-radius: 12px;
            background: #f1f7f5;
            color: #0d3b38;
            border: 1px solid #d4e5e1;
            font-family: inherit;
            font-size: 0.84rem;
            font-weight: 600;
            cursor: pointer;
        }
        .err-footer {
            margin-top: 22px;
            font-size: 0.72rem;
            color: rgba(20, 56, 54, 0.45);
            text-align: center;
        }
    </style>
</head>
<body>
    <div class="err-card">
        <div class="err-icon-wrap">
            <i class="fas fa-compass"></i>
        </div>
        <div class="err-code">404</div>
        <h1 class="err-title">Halaman Tidak Tersedia</h1>
        <p class="err-desc">Maaf, halaman yang Anda cari tidak ditemukan atau sudah dipindahkan.</p>
        <div class="err-actions">
            <button type="button" class="btn-secondary-err" onclick="history.back()">
                <i class="fas fa-arrow-left"></i> Kembali
            </button>
            <a href="{{ auth()->check() ? route('portal') : route('login') }}" class="btn-primary-err">
                <i class="fas fa-house"></i> Beranda
            </a>
        </div>
    </div>
    <div class="err-footer">
        &copy; 2026 <strong>IT Support STITMA</strong> &middot; Developed by <strong>Nopal</strong>
    </div>
</body>
</html>
