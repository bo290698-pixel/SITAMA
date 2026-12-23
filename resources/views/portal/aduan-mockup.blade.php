<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $portal['name'] ?? 'Portal Aduan' }} — SITAMA STIT Madani</title>
    <link rel="shortcut icon" href="{{ asset('images/logo-stitma.jpg') }}" type="image/x-icon">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <style>
        :root {
            --primary: #14544f;
            --primary-dark: #0d3b38;
            --primary-accent: #1d7068;
            --primary-light: #e4f1ef;
            --text-dark: #143836;
            --text-muted: #5f7674;
            --border-soft: #dfeae8;
            --white: #ffffff;
        }
        * { box-sizing: border-box; scroll-behavior: smooth; }
        body {
            margin: 0;
            font-family: 'Poppins', sans-serif;
            color: var(--text-dark);
            background: linear-gradient(160deg, #f7fbfa 0%, #eaf3f1 55%, #f4f9f8 100%);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            overflow-x: hidden;
        }

        /* Navbar */
        .aduan-nav {
            position: sticky;
            top: 0;
            z-index: 1200;
            background: rgba(255, 255, 255, 0.9);
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            border-bottom: 1px solid rgba(223, 234, 232, 0.85);
            transition: box-shadow .25s ease;
        }
        .aduan-nav.scrolled { box-shadow: 0 10px 30px rgba(13, 59, 56, 0.08); }
        .nav-inner {
            max-width: 1180px;
            margin: 0 auto;
            padding: 12px 24px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
        }
        .brand {
            display: flex;
            align-items: center;
            gap: 12px;
            text-decoration: none;
            color: var(--primary-dark);
            cursor: pointer;
        }
        .brand img {
            width: 40px; height: 40px; border-radius: 11px;
            object-fit: contain; background: #fff; padding: 4px;
            border: 1.5px solid var(--border-soft);
        }
        .brand-title { font-weight: 700; font-size: 0.95rem; line-height: 1.2; }
        .brand-sub { font-size: 0.68rem; color: var(--text-muted); }
        .nav-links {
            display: flex;
            align-items: center;
            gap: 5px;
            flex-wrap: wrap;
        }
        .nav-tab {
            border: none;
            background: transparent;
            color: var(--text-muted);
            font-family: inherit;
            font-size: 0.82rem;
            font-weight: 500;
            padding: 7px 13px;
            border-radius: 9px;
            cursor: pointer;
            transition: all .2s ease;
        }
        .nav-tab:hover { color: var(--primary-dark); background: var(--primary-light); }
        .nav-tab.active {
            background: var(--primary-light);
            color: var(--primary-dark);
            font-weight: 600;
        }
        .btn-login-nav {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            padding: 8px 16px;
            border-radius: 10px;
            background: linear-gradient(135deg, var(--primary-dark), var(--primary));
            color: #fff;
            text-decoration: none;
            font-size: 0.8rem;
            font-weight: 600;
            box-shadow: 0 6px 16px rgba(13, 59, 56, 0.18);
            transition: transform .18s ease, box-shadow .18s ease;
        }
        .btn-login-nav:hover { transform: translateY(-1px); box-shadow: 0 10px 22px rgba(13, 59, 56, 0.26); }

        /* Page Views (SPA Switching) */
        .portal-view {
            display: none;
            flex: 1;
            animation: viewEnter .38s ease;
        }
        .portal-view.active { display: block; }
        @keyframes viewEnter {
            from { opacity: 0; transform: translateY(14px); }
            to { opacity: 1; transform: translateY(0); }
        }

        /* Hero */
        .hero {
            position: relative;
            background:
                linear-gradient(180deg, rgba(0, 108, 74, 0.86) 0%, rgba(6, 76, 98, 0.90) 100%),
                url("{{ asset('images/background.jpg') }}") center center / cover no-repeat;
            color: #fff;
            padding: 58px 24px 96px;
            overflow: hidden;
        }
        .hero::before, .hero::after {
            content: '';
            position: absolute;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.05);
            pointer-events: none;
            animation: floatSlow 9s ease-in-out infinite;
        }
        .hero::before { width: 360px; height: 360px; top: -140px; right: -90px; }
        .hero::after { width: 240px; height: 240px; bottom: -100px; left: -60px; animation-delay: -4s; }
        @keyframes floatSlow {
            0%, 100% { transform: translateY(0) scale(1); }
            50% { transform: translateY(-16px) scale(1.04); }
        }
        .hero-inner {
            position: relative;
            z-index: 1;
            max-width: 1180px;
            margin: 0 auto;
            text-align: center;
        }
        .live-pill {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 6px 15px;
            border-radius: 999px;
            background: rgba(255, 255, 255, 0.12);
            border: 1px solid rgba(255, 255, 255, 0.22);
            font-size: 0.75rem;
            color: #dcf2ef;
            margin-bottom: 16px;
        }
        .live-dot {
            width: 8px; height: 8px; border-radius: 50%;
            background: #5eead4;
            animation: pulseDot 1.8s infinite;
        }
        @keyframes pulseDot {
            0% { box-shadow: 0 0 0 0 rgba(94, 234, 212, 0.7); }
            70% { box-shadow: 0 0 0 10px rgba(94, 234, 212, 0); }
            100% { box-shadow: 0 0 0 0 rgba(94, 234, 212, 0); }
        }
        .hero h1 {
            margin: 0 auto 12px;
            max-width: 760px;
            font-size: clamp(1.65rem, 3.4vw, 2.45rem);
            font-weight: 700;
            line-height: 1.25;
            letter-spacing: -0.4px;
        }
        .hero p {
            margin: 0 auto 24px;
            max-width: 600px;
            font-size: 0.9rem;
            color: #cde6e3;
            line-height: 1.6;
        }
        .hero-cta { display: flex; justify-content: center; gap: 12px; flex-wrap: wrap; }
        .btn-hero-solid {
            display: inline-flex; align-items: center; gap: 8px;
            padding: 11px 22px; border-radius: 12px; border: none;
            background: #ffffff; color: var(--primary-dark);
            font-family: inherit; font-weight: 600; font-size: 0.86rem; cursor: pointer;
            box-shadow: 0 12px 28px rgba(4, 24, 23, 0.25);
            transition: transform .2s ease;
        }
        .btn-hero-solid:hover { transform: translateY(-2px); }
        .btn-hero-ghost {
            display: inline-flex; align-items: center; gap: 8px;
            padding: 11px 20px; border-radius: 12px;
            background: rgba(255, 255, 255, 0.12);
            border: 1px solid rgba(255, 255, 255, 0.28);
            color: #ffffff; font-family: inherit; font-weight: 500; font-size: 0.86rem; cursor: pointer;
            transition: background .2s ease, transform .2s ease;
        }
        .btn-hero-ghost:hover { background: rgba(255, 255, 255, 0.22); transform: translateY(-2px); }

        /* Floating KPI Stats */
        .stats-wrap {
            max-width: 1180px;
            margin: -52px auto 0;
            padding: 0 24px;
            position: relative;
            z-index: 10;
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 16px;
        }
        .stat-box {
            background: #ffffff;
            border: 1px solid var(--border-soft);
            border-radius: 18px;
            padding: 20px 22px;
            box-shadow: 0 14px 36px rgba(13, 59, 56, 0.08);
            display: flex;
            align-items: center;
            justify-content: space-between;
            transition: transform .22s ease, box-shadow .22s ease;
        }
        .stat-box:hover { transform: translateY(-4px); box-shadow: 0 20px 40px rgba(13, 59, 56, 0.12); }
        .stat-num { font-size: 1.75rem; font-weight: 700; color: var(--primary-dark); line-height: 1.1; }
        .stat-lbl { font-size: 0.74rem; color: var(--text-muted); margin-top: 4px; }
        .stat-ico {
            width: 46px; height: 46px; border-radius: 13px;
            background: var(--primary-light); color: var(--primary);
            display: flex; align-items: center; justify-content: center; font-size: 1.15rem;
        }

        /* Section Container */
        .section {
            max-width: 1180px;
            margin: 0 auto;
            padding: 36px 24px 10px;
        }
        .sec-head { text-align: center; margin-bottom: 28px; }
        .sec-tag {
            display: inline-block; font-size: 0.68rem; font-weight: 600;
            text-transform: uppercase; letter-spacing: 1px;
            color: var(--primary); background: var(--primary-light);
            padding: 4px 12px; border-radius: 999px; margin-bottom: 8px;
        }
        .sec-title { margin: 0 0 6px; font-size: 1.45rem; font-weight: 700; color: var(--primary-dark); }
        .sec-sub { margin: 0 auto; max-width: 560px; font-size: 0.84rem; color: var(--text-muted); }

        .panel-card {
            background: #fff;
            border: 1px solid var(--border-soft);
            border-radius: 20px;
            padding: 24px;
            box-shadow: 0 10px 30px rgba(13, 59, 56, 0.05);
        }

        /* Interactive Landscape Kawasan Map */
        .map-card {
            background: #fff;
            border: 1px solid var(--border-soft);
            border-radius: 22px;
            padding: 24px;
            box-shadow: 0 12px 34px rgba(13, 59, 56, 0.06);
            margin-bottom: 22px;
        }
        .map-grid {
            display: grid;
            grid-template-columns: 1.65fr 1fr;
            gap: 20px;
            align-items: stretch;
        }
        .map-canvas {
            position: relative;
            isolation: isolate;
            border-radius: 16px;
            background: #e1efec;
            border: 1.5px solid rgba(255, 255, 255, 0.25);
            overflow: hidden;
            min-height: 410px;
        }
        #kawasanLeafletMap {
            width: 100%;
            height: 100%;
            min-height: 410px;
            z-index: 1;
        }
        .map-floating-info {
            position: absolute;
            left: 14px;
            right: 14px;
            bottom: 14px;
            z-index: 500;
            background: linear-gradient(180deg, rgba(0, 139, 94, 0.90) 0%, rgba(9, 103, 129, 0.92) 100%);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            border-radius: 14px;
            padding: 14px 16px;
            color: #ffffff;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 14px;
            flex-wrap: wrap;
            box-shadow: 0 12px 28px rgba(4, 24, 23, 0.35);
        }
        .map-floating-stats {
            display: flex;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
        }
        .map-mini-stat {
            background: rgba(255, 255, 255, 0.12);
            border: 1px solid rgba(255, 255, 255, 0.16);
            border-radius: 10px;
            padding: 6px 11px;
            text-align: center;
            min-width: 68px;
        }
        .map-mini-stat-val { font-size: 0.92rem; font-weight: 700; color: #ffffff; line-height: 1.15; }
        .map-mini-stat-lbl { font-size: 0.62rem; color: #cde6e3; }
        .map-photo-card {
            position: relative;
            border-radius: 16px;
            overflow: hidden;
            border: 1.5px solid rgba(255, 255, 255, 0.28);
            box-shadow: 0 14px 32px rgba(4, 24, 23, 0.28);
            aspect-ratio: 1 / 1;
            width: 100%;
            min-height: 360px;
            background: rgba(255, 255, 255, 0.1);
        }
        .map-photo-card img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
            transition: transform .4s ease;
        }
        .map-photo-card:hover img { transform: scale(1.04); }
        .map-photo-cta {
            position: absolute;
            left: 14px;
            right: 14px;
            bottom: 14px;
            z-index: 2;
        }
        .map-zone-pills {
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
            margin-bottom: 14px;
        }
        .map-pill-btn {
            border: 1.5px solid var(--border-soft);
            background: #fbfdfd;
            color: var(--text-dark);
            padding: 6px 13px;
            border-radius: 999px;
            font-size: 0.75rem;
            font-weight: 500;
            font-family: inherit;
            cursor: pointer;
            transition: all .18s ease;
        }
        .map-pill-btn:hover { border-color: var(--primary); background: var(--primary-light); }
        .map-pill-btn.active {
            background: linear-gradient(135deg, var(--primary-dark), var(--primary));
            border-color: var(--primary-dark);
            color: #ffffff;
            font-weight: 600;
        }
        .leaflet-custom-pin {
            width: 18px;
            height: 18px;
            border-radius: 50%;
            background: #14544f;
            border: 3px solid #ffffff;
            box-shadow: 0 0 0 0 rgba(94, 234, 212, 0.8), 0 4px 10px rgba(0, 0, 0, 0.35);
            animation: pulseDot 2s infinite;
        }
        .map-zone-shape {
            cursor: pointer;
            transition: all .25s ease;
        }
        .map-zone-shape:hover { filter: brightness(0.95); }
        .map-zone-shape.active {
            fill: #14544f !important;
            stroke: #0d3b38 !important;
        }
        .map-zone-label {
            pointer-events: none;
            font-family: 'Poppins', sans-serif;
            font-weight: 600;
            font-size: 12px;
            fill: #0d3b38;
        }
        .map-zone-shape.active + .map-zone-label { fill: #ffffff; }
        .map-pin-pulse {
            transform-box: fill-box;
            transform-origin: center;
            animation: svgPulse 2s infinite;
        }
        @keyframes svgPulse {
            0% { transform: scale(1); opacity: 0.7; }
            70% { transform: scale(2.1); opacity: 0; }
            100% { transform: scale(1); opacity: 0; }
        }
        .map-card-overlay {
            background:
                linear-gradient(145deg, rgba(10, 46, 44, 0.86) 0%, rgba(20, 84, 79, 0.78) 55%, rgba(13, 59, 56, 0.90) 100%),
                url("{{ asset('images/background.jpg') }}") center center / cover no-repeat;
            border: 1px solid rgba(20, 84, 79, 0.35);
            color: #ffffff;
            transition: background-image .35s ease;
        }
        .map-card-overlay .map-pill-btn {
            background: rgba(255, 255, 255, 0.14);
            border-color: rgba(255, 255, 255, 0.24);
            color: #e6f5f3;
        }
        .map-card-overlay .map-pill-btn:hover {
            background: rgba(255, 255, 255, 0.24);
            border-color: rgba(255, 255, 255, 0.4);
        }
        .map-card-overlay .map-pill-btn.active {
            background: #ffffff;
            border-color: #ffffff;
            color: var(--primary-dark);
        }
        .map-detail {
            position: relative;
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(8px);
            border: 1px solid rgba(255, 255, 255, 0.6);
            border-radius: 16px;
            padding: 20px;
            color: var(--text-dark);
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            overflow: hidden;
        }
        .map-detail-head {
            display: flex;
            align-items: center;
            gap: 14px;
            margin-top: 10px;
        }
        .map-detail-photo {
            width: 78px;
            height: 78px;
            aspect-ratio: 1 / 1;
            border-radius: 14px;
            object-fit: cover;
            border: 2px solid var(--border-soft);
            box-shadow: 0 6px 16px rgba(13, 59, 56, 0.12);
            flex-shrink: 0;
            background: var(--primary-light);
        }
        .map-metric-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 10px;
            margin: 14px 0;
        }
        .map-metric {
            background: #f6faf9;
            border: 1px solid var(--border-soft);
            border-radius: 12px;
            padding: 10px 12px;
        }

        /* Statistik Charts Grid */
        .charts-grid {
            display: grid;
            grid-template-columns: 1.35fr 1fr;
            gap: 20px;
        }
        .bar-chart {
            display: flex;
            align-items: flex-end;
            justify-content: space-between;
            gap: 12px;
            height: 170px;
            padding: 16px 8px 4px;
            border-bottom: 1.5px solid #e6f0ee;
        }
        .bar-col {
            flex: 1;
            display: flex;
            flex-direction: column;
            align-items: center;
            height: 100%;
            justify-content: flex-end;
            gap: 6px;
        }
        .bar-fill {
            width: 100%;
            max-width: 38px;
            border-radius: 10px 10px 4px 4px;
            background: linear-gradient(180deg, var(--primary-accent), var(--primary-dark));
            transition: height .8s ease, opacity .2s ease;
            position: relative;
        }
        .bar-fill:hover { opacity: 0.85; }
        .bar-val { font-size: 0.7rem; font-weight: 600; color: var(--primary-dark); }
        .bar-lbl { font-size: 0.7rem; color: var(--text-muted); margin-top: 6px; }
        .prog-item { margin-bottom: 14px; }
        .prog-top { display: flex; justify-content: space-between; font-size: 0.78rem; margin-bottom: 6px; }
        .prog-track { height: 8px; border-radius: 999px; background: #e6f0ee; overflow: hidden; }
        .prog-fill { height: 100%; border-radius: 999px; background: linear-gradient(90deg, var(--primary-dark), var(--primary-accent)); }

        /* Alur, Dual Form, Zona, Info */
        .flow-grid, .zona-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 16px; }
        .flow-card, .zona-card {
            background: #fff; border: 1.5px solid var(--border-soft); border-radius: 18px;
            padding: 22px 20px; transition: all .22s ease;
        }
        .flow-card { cursor: pointer; }
        .flow-card:hover, .zona-card:hover { transform: translateY(-4px); box-shadow: 0 14px 28px rgba(13, 59, 56, 0.1); }
        .flow-card.active { background: linear-gradient(150deg, var(--primary-dark), var(--primary)); color: #fff; border-color: var(--primary); }
        .flow-step { font-size: 0.72rem; font-weight: 700; color: var(--primary); margin-bottom: 8px; }
        .flow-card.active .flow-step { color: #b7e4de; }
        .flow-card.active p { color: #d8efec !important; }
        .dual-grid { display: grid; grid-template-columns: 1.15fr 1fr; gap: 22px; align-items: start; }
        .f-group { margin-bottom: 13px; }
        .f-label { display: block; font-size: 0.75rem; font-weight: 600; color: #4c6462; margin-bottom: 5px; }
        .f-input, .f-select, .f-textarea {
            width: 100%; border: 1.5px solid #dbe6e4; border-radius: 11px;
            padding: 10px 14px; font-size: 0.84rem; font-family: inherit; background: #fbfdfd; color: var(--text-dark);
        }
        .f-input:focus, .f-select:focus, .f-textarea:focus { outline: none; border-color: var(--primary); background: #fff; box-shadow: 0 0 0 3px rgba(20, 84, 79, 0.1); }
        .upload-zone { border: 1.5px dashed #bfd6d2; border-radius: 12px; padding: 16px; text-align: center; background: #f6faf9; cursor: pointer; display: block; }
        .btn-primary {
            width: 100%; border: none; border-radius: 11px; padding: 11px 18px;
            background: linear-gradient(135deg, var(--primary-dark), var(--primary));
            color: #fff; font-family: inherit; font-weight: 600; font-size: 0.86rem; cursor: pointer;
            box-shadow: 0 10px 22px rgba(13, 59, 56, 0.2);
        }
        .track-result { margin-top: 16px; padding: 16px; border-radius: 14px; background: #f6faf9; border: 1px solid var(--border-soft); }
        .timeline { list-style: none; padding: 0; margin: 12px 0 0; }
        .timeline li { position: relative; padding-left: 26px; padding-bottom: 12px; font-size: 0.79rem; }
        .timeline li::before { content: ''; position: absolute; left: 5px; top: 4px; width: 10px; height: 10px; border-radius: 50%; background: #cbd8d6; }
        .timeline li.done::before { background: var(--primary); box-shadow: 0 0 0 4px rgba(20, 84, 79, 0.14); }
        .timeline li::after { content: ''; position: absolute; left: 9px; top: 16px; bottom: 0; width: 2px; background: #dce7e5; }
        .timeline li:last-child::after { display: none; }
        .chip-row { display: flex; flex-wrap: wrap; justify-content: center; gap: 10px; }
        .cat-chip { display: inline-flex; align-items: center; gap: 8px; padding: 10px 18px; border-radius: 999px; background: #fff; border: 1.5px solid var(--border-soft); font-size: 0.82rem; font-weight: 500; color: var(--primary-dark); }
        .alat-showcase {
            display: grid;
            grid-template-columns: 1.05fr 1fr;
            gap: 22px;
            align-items: stretch;
        }
        .alat-photo-pane {
            position: relative;
            border-radius: 16px;
            overflow: hidden;
            background: linear-gradient(180deg, #008B5E 0%, #096781 100%);
            min-height: 310px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            padding: 24px;
            color: #ffffff;
        }
        .alat-photo-pane::before {
            content: '';
            position: absolute;
            width: 240px;
            height: 240px;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.07);
            top: -80px;
            right: -60px;
            pointer-events: none;
        }
        .alat-photo-visual {
            position: relative;
            z-index: 1;
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 12px 0;
        }
        .alat-photo-circle {
            width: 132px;
            height: 132px;
            border-radius: 28px;
            background: rgba(255, 255, 255, 0.14);
            border: 1.5px solid rgba(255, 255, 255, 0.24);
            backdrop-filter: blur(6px);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 3.1rem;
            color: #ffffff;
            box-shadow: 0 16px 34px rgba(4, 24, 23, 0.25);
            transition: transform .3s ease;
        }
        .alat-photo-pane:hover .alat-photo-circle { transform: scale(1.06) rotate(-3deg); }
        .alat-list {
            display: flex;
            flex-direction: column;
            gap: 10px;
            justify-content: center;
        }
        .alat-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding: 13px 16px;
            border-radius: 14px;
            border: 1.5px solid var(--border-soft);
            background: #fbfdfd;
            cursor: pointer;
            transition: all .2s ease;
            text-align: left;
            font-family: inherit;
            width: 100%;
        }
        .alat-item:hover {
            border-color: var(--primary-accent);
            background: #ffffff;
            transform: translateX(3px);
        }
        .alat-item.active {
            background: linear-gradient(135deg, var(--primary-dark), var(--primary));
            border-color: var(--primary-dark);
            color: #ffffff;
            box-shadow: 0 10px 22px rgba(13, 59, 56, 0.2);
        }
        .alat-item-ico {
            width: 38px;
            height: 38px;
            border-radius: 10px;
            background: var(--primary-light);
            color: var(--primary);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.95rem;
            flex-shrink: 0;
        }
        .alat-item.active .alat-item-ico {
            background: rgba(255, 255, 255, 0.18);
            color: #ffffff;
        }
        .alat-item-name { font-weight: 600; font-size: 0.86rem; color: var(--primary-dark); }
        .alat-item-sub { font-size: 0.72rem; color: var(--text-muted); margin-top: 2px; }
        .alat-item.active .alat-item-name { color: #ffffff; }
        .alat-item.active .alat-item-sub { color: #cde6e3; }
        .alat-item-badge {
            font-size: 0.7rem;
            font-weight: 600;
            padding: 3px 10px;
            border-radius: 999px;
            background: #eef6f4;
            color: var(--primary-dark);
            flex-shrink: 0;
        }
        .alat-item.active .alat-item-badge {
            background: rgba(255, 255, 255, 0.18);
            color: #ffffff;
        }
        @media (max-width: 960px) {
            .alat-showcase { grid-template-columns: 1fr; }
        }
        .info-tabs { display: flex; justify-content: center; flex-wrap: wrap; gap: 8px; margin-bottom: 18px; }
        .info-tab { border: 1.5px solid var(--border-soft); background: #fff; color: var(--text-muted); padding: 8px 15px; border-radius: 10px; font-size: 0.82rem; font-weight: 500; cursor: pointer; font-family: inherit; }
        .info-tab.active { background: linear-gradient(135deg, var(--primary-dark), var(--primary)); border-color: var(--primary-dark); color: #fff; font-weight: 600; }
        .info-pane { display: none; }
        .info-pane.active { display: block; animation: viewEnter .25s ease; }

        .wa-float {
            position: fixed; right: 22px; bottom: 22px; z-index: 90;
            width: 52px; height: 52px; border-radius: 50%;
            background: linear-gradient(135deg, #0d3b38, #14544f); color: #fff;
            display: flex; align-items: center; justify-content: center;
            font-size: 1.4rem; text-decoration: none;
            box-shadow: 0 12px 26px rgba(13, 59, 56, 0.35);
            animation: waPulse 2.4s infinite;
        }
        @keyframes waPulse {
            0% { box-shadow: 0 0 0 0 rgba(20, 84, 79, 0.45); }
            70% { box-shadow: 0 0 0 14px rgba(20, 84, 79, 0); }
            100% { box-shadow: 0 0 0 0 rgba(20, 84, 79, 0); }
        }
        .portal-footer { text-align: center; padding: 36px 24px 22px; font-size: 0.74rem; color: rgba(20, 56, 54, 0.5); margin-top: auto; }

        @media (max-width: 960px) {
            .stats-wrap { grid-template-columns: repeat(2, 1fr); }
            .map-grid, .charts-grid, .flow-grid, .zona-grid, .dual-grid { grid-template-columns: 1fr; }
        }

        /* Pola Selang-Seling: Hero & Peta Kawasan Berwarna, Stat Card & Card Lain Putih Bersih dengan Aksen #008B5E -> #096781 */
        .btn-login-nav,
        .wa-float,
        .btn-primary,
        .flow-card.active,
        .alat-item.active,
        .info-tab.active,
        .bar-fill,
        .prog-fill {
            background: linear-gradient(180deg, #008B5E 0%, #096781 100%) !important;
        }
        .typing-cursor {
            display: inline-block;
            width: 3px;
            height: 0.92em;
            background: #5eead4;
            margin-left: 4px;
            vertical-align: -0.08em;
            animation: blinkCursor 0.8s step-end infinite;
        }
        @keyframes blinkCursor {
            0%, 100% { opacity: 1; }
            50% { opacity: 0; }
        }
        .stat-box {
            background: #ffffff;
            border: 1px solid #dfece9;
            box-shadow: 0 14px 36px rgba(9, 103, 129, 0.12);
            animation: statFloat 3.6s ease-in-out infinite;
        }
        .stat-box:nth-child(2) { animation-delay: 0.45s; }
        .stat-box:nth-child(3) { animation-delay: 0.9s; }
        .stat-box:nth-child(4) { animation-delay: 1.35s; }
        .stat-box:hover { animation-play-state: paused; transform: translateY(-6px); }
        @keyframes statFloat {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-6px); }
        }
        #section-alur .map-card {
            background: linear-gradient(180deg, #008B5E 0%, #096781 100%) !important;
            border: 1px solid rgba(255, 255, 255, 0.18) !important;
            color: #ffffff !important;
            box-shadow: 0 14px 34px rgba(9, 103, 129, 0.2) !important;
        }
        #section-alur .map-card h3 { color: #ffffff !important; }
        #section-alur .map-card span[style*="text-muted"] { color: #d5f0ea !important; }
        #section-alur .sec-tag {
            background: rgba(255, 255, 255, 0.16) !important;
            color: #e6f9f5 !important;
            border: 1px solid rgba(255, 255, 255, 0.25);
        }
        #section-alur .flow-card {
            background: rgba(255, 255, 255, 0.12) !important;
            border-color: rgba(255, 255, 255, 0.22) !important;
            color: #ffffff !important;
        }
        #section-alur .flow-card .flow-step { color: #b7f2e1 !important; }
        #section-alur .flow-card p { color: #dcf5ee !important; }
        #section-alur .flow-card.active {
            background: #ffffff !important;
            border-color: #ffffff !important;
            color: var(--primary-dark) !important;
        }
        #section-alur .flow-card.active .flow-step { color: #008B5E !important; }
        #section-alur .flow-card.active h3 { color: #096781 !important; }
        #section-alur .flow-card.active p { color: var(--text-muted) !important; }
        .stat-box .stat-num { color: #096781; }
        .stat-box .stat-ico {
            background: #e6f6f2;
            color: #008B5E;
            border: 1px solid #ccebe3;
        }
        .panel-card,
        .map-card:not(.map-card-overlay) {
            background: #ffffff;
            border: 1px solid #dfece9;
            color: var(--text-dark);
            box-shadow: 0 10px 30px rgba(9, 103, 129, 0.06);
        }
        .flow-card.active,
        .flow-card.active h3,
        .flow-card.active .flow-step,
        .flow-card.active p {
            color: #ffffff !important;
        }
        .flow-card.active .flow-step { color: #b7f2e1 !important; }
        .flow-card.active p { color: #dcf5ee !important; }
        .info-grid-3 { display: grid; grid-template-columns: repeat(3, 1fr); gap: 14px; }
        .info-grid-2 { display: grid; grid-template-columns: repeat(2, 1fr); gap: 14px; }
        .info-subcard {
            background: #f6faf9;
            border: 1px solid #dfece9;
            border-radius: 14px;
            padding: 16px;
            color: var(--text-dark);
        }
        .info-subcard ul,
        .info-subcard p { color: var(--text-muted) !important; }
        .info-subcard [style*="color:#99f6e4"],
        #info-lpj [style*="color:#99f6e4"] {
            color: #008B5E !important;
            font-weight: 600;
        }
        #info-struktur .info-subcard > div:first-child {
            background: linear-gradient(180deg, #008B5E 0%, #096781 100%) !important;
            color: #ffffff !important;
            box-shadow: 0 6px 14px rgba(9, 103, 129, 0.2);
        }
        .faq-item {
            background: #f6faf9;
            border: 1px solid #dfece9;
            border-radius: 12px;
            margin-bottom: 10px;
            overflow: hidden;
        }
        .faq-q {
            width: 100%;
            background: transparent;
            border: none;
            color: var(--primary-dark);
            padding: 13px 16px;
            text-align: left;
            font-family: inherit;
            font-size: 0.84rem;
            font-weight: 600;
            display: flex;
            justify-content: space-between;
            align-items: center;
            cursor: pointer;
        }
        .faq-a {
            display: none;
            padding: 0 16px 14px;
            font-size: 0.79rem;
            color: var(--text-muted);
            line-height: 1.6;
        }
        .faq-item.open .faq-a { display: block; }
        .faq-item.open .faq-q i { transform: rotate(180deg); }
        .faq-q i { transition: transform .2s ease; font-size: 0.75rem; color: #008B5E; }
        #view-lacak table,
        #info-lpj table {
            color: var(--text-dark) !important;
        }
        #view-lacak thead tr,
        #info-lpj thead tr {
            background: #f2f8f7 !important;
            color: var(--text-muted) !important;
        }
        #view-lacak tbody tr,
        #info-lpj tbody tr {
            border-top: 1px solid #e6f0ee !important;
        }
        #view-lacak tbody td,
        #info-lpj tbody td {
            color: var(--text-dark) !important;
        }
        @media (max-width: 820px) {
            .info-grid-3, .info-grid-2 { grid-template-columns: 1fr; }
        }
        .aduan-modal-backdrop {
            position: fixed;
            inset: 0;
            z-index: 2000;
            background: rgba(7, 36, 42, 0.52);
            backdrop-filter: blur(4px);
            display: none;
            align-items: center;
            justify-content: center;
            padding: 18px;
        }
        .aduan-modal-backdrop.open {
            display: flex;
            animation: viewEnter .2s ease;
        }
        .aduan-modal-card {
            width: 100%;
            max-width: 500px;
            background: #ffffff;
            border-radius: 18px;
            border: 1px solid #dfece9;
            box-shadow: 0 24px 56px rgba(7, 36, 42, 0.28);
            overflow: hidden;
        }
        .aduan-modal-head {
            background: linear-gradient(180deg, #008B5E 0%, #096781 100%);
            color: #ffffff;
            padding: 16px 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
        }
        .aduan-modal-body {
            padding: 20px;
            color: var(--text-dark);
        }
        .aduan-modal-foot {
            padding: 12px 20px;
            border-top: 1px solid #e6f0ee;
            display: flex;
            justify-content: flex-end;
            background: #f8fbfa;
        }
    </style>
</head>
<body>

{{-- Navbar --}}
<nav class="aduan-nav" id="aduanNav">
    <div class="nav-inner">
        <div class="brand" onclick="switchPortalView('home')">
            <img src="{{ asset('images/logo-stitma.jpg') }}" alt="Logo STITMA">
            <div>
                <div class="brand-title">{{ $portal['name'] ?? 'Portal Aduan' }}</div>
                <div class="brand-sub">Kebersihan &amp; Sarana Prasarana STITMA</div>
            </div>
        </div>
        <div class="nav-links">
            <button type="button" class="nav-tab active" data-view="home" onclick="switchPortalView('home')">Beranda</button>
            <button type="button" class="nav-tab" data-view="lacak" onclick="switchPortalView('lacak')">Lacak</button>
            <button type="button" class="nav-tab" data-view="informasi" onclick="switchPortalView('informasi')">Informasi</button>
            <button type="button" class="btn-login-nav" style="border:none;cursor:pointer;font-family:inherit;" onclick="switchPortalView('lapor')">
                <i class="fas fa-bullhorn"></i> Lapor
            </button>
        </div>
    </div>
</nav>

{{-- ==================== VIEW 1: HOME / STATISTIK (DEFAULT) ==================== --}}
<div id="view-home" class="portal-view active">
    <section class="hero">
        <div class="hero-inner">
            <div class="live-pill">
                <span class="live-dot"></span>
                <span>Monitoring Operasional</span>
            </div>
            <h1><span id="heroTypingText"></span><span class="typing-cursor" aria-hidden="true"></span></h1>
            <p>Pantau kondisi kebersihan, progres penanganan aduan pelayanan Sekolah Tinggi Ilmu Tarbiyah Madani secara transparan.</p>
            <div class="hero-cta">
                <button type="button" class="btn-hero-solid" onclick="switchPortalView('lapor')"><i class="fas fa-paper-plane"></i> Buat Pengaduan</button>
                <button type="button" class="btn-hero-ghost" onclick="switchPortalView('lacak')"><i class="fas fa-magnifying-glass"></i> Lacak Tiket</button>
            </div>
        </div>
    </section>

    <div class="stats-wrap">
        <div class="stat-box">
            <div><div class="stat-num" data-count="14">0</div><div class="stat-lbl">Unit &amp; Zona Terjangkau</div></div>
            <div class="stat-ico"><i class="fas fa-map-location-dot"></i></div>
        </div>
        <div class="stat-box">
            <div><div class="stat-num" data-count="128">0</div><div class="stat-lbl">Total Pengaduan Masuk</div></div>
            <div class="stat-ico"><i class="fas fa-clipboard-list"></i></div>
        </div>
        <div class="stat-box">
            <div><div class="stat-num" data-count="94" data-suffix="%">0%</div><div class="stat-lbl">Tingkat Penyelesaian</div></div>
            <div class="stat-ico"><i class="fas fa-circle-check"></i></div>
        </div>
        <div class="stat-box">
            <div><div class="stat-num" data-count="86">0</div><div class="stat-lbl">Item Alat Tersedia</div></div>
            <div class="stat-ico"><i class="fas fa-boxes-stacked"></i></div>
        </div>
    </div>

    <section class="section">
        {{-- Interactive Landscape Kawasan Map (Leaflet Satelit + Dynamic Green Photo Overlay Card) --}}
        <div class="map-card map-card-overlay" id="kawasanSectionCard">
            <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;margin-bottom:12px;">
                <div>
                    <h3 style="margin:0;font-size:1.08rem;color:#ffffff;">Peta Kawasan &amp; Zona Pelayanan</h3>
                    <span style="font-size:0.76rem;color:#cde6e3;">Peta satelit interaktif 4 kompleks kampus STIT Madani. Klik pin atau pilih kawasan.</span>
                </div>
                <span style="display:inline-block;font-size:0.68rem;font-weight:600;text-transform:uppercase;letter-spacing:0.9px;color:#d6f2ee;background:rgba(255,255,255,0.14);border:1px solid rgba(255,255,255,0.22);padding:4px 12px;border-radius:999px;">Satelit · 4 Kompleks</span>
            </div>

            <div class="map-zone-pills">
                <button type="button" class="map-pill-btn active" data-zone="all" onclick="focusAllZones(this)">Semua Kompleks</button>
                <button type="button" class="map-pill-btn" data-zone="kuden" onclick="selectMapZone('kuden')">Kompleks Kuden</button>
                <button type="button" class="map-pill-btn" data-zone="aisyah" onclick="selectMapZone('aisyah')">Kompleks Aisyah</button>
                <button type="button" class="map-pill-btn" data-zone="khadijah" onclick="selectMapZone('khadijah')">Kompleks Khadijah</button>
                <button type="button" class="map-pill-btn" data-zone="juday" onclick="selectMapZone('juday')">Kompleks Juday</button>
            </div>

            <div class="map-grid">
                {{-- Kiri: Peta Satelit + Floating Judul, Deskripsi & Stat Counter --}}
                <div class="map-canvas">
                    <div id="kawasanLeafletMap"></div>
                    <div class="map-floating-info">
                        <div style="flex:1;min-width:190px;">
                            <div id="mdTitle" style="font-size:0.98rem;font-weight:700;color:#ffffff;line-height:1.2;">Kompleks Kuden</div>
                            <div id="mdDesc" style="font-size:0.72rem;color:#d5ece9;margin-top:3px;line-height:1.45;">Kawasan pendidikan, perkantoran, dan fasilitas utama kampus.</div>
                        </div>
                        <div class="map-floating-stats">
                            <div class="map-mini-stat">
                                <div class="map-mini-stat-val" id="mdScore">96%</div>
                                <div class="map-mini-stat-lbl">Skor</div>
                            </div>
                            <div class="map-mini-stat">
                                <div class="map-mini-stat-val" id="mdActive">1</div>
                                <div class="map-mini-stat-lbl">Aduan</div>
                            </div>
                            <div class="map-mini-stat">
                                <div class="map-mini-stat-val" id="mdRooms">18</div>
                                <div class="map-mini-stat-lbl">Ruang</div>
                            </div>
                            <div class="map-mini-stat">
                                <div class="map-mini-stat-val" id="mdTeam">4 Kader</div>
                                <div class="map-mini-stat-lbl">Tim</div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Kanan: Full Foto 1:1 Kawasan --}}
                <div class="map-photo-card">
                    <img id="mdPhoto" src="{{ asset('images/background.jpg') }}" alt="Foto Kawasan">
                    <div class="map-photo-cta">
                        <button type="button" class="btn-hero-solid" style="width:100%;justify-content:center;padding:11px 16px;" onclick="switchPortalView('lapor')">
                            <i class="fas fa-plus"></i> Lapor di Kawasan Ini
                        </button>
                    </div>
                </div>
            </div>
        </div>

        {{-- Grafik Statistik Operasional --}}
        <div class="charts-grid">
            <div class="panel-card">
                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px;">
                    <h4 style="margin:0;font-size:0.98rem;color:var(--primary-dark);">Tren Pengaduan (6 Bulan Terakhir)</h4>
                    <span class="sec-tag" style="margin:0;">Bulanan</span>
                </div>
                <div class="bar-chart">
                    <div class="bar-col"><span class="bar-val">18</span><div class="bar-fill" style="height:52%;"></div><span class="bar-lbl">Jul</span></div>
                    <div class="bar-col"><span class="bar-val">24</span><div class="bar-fill" style="height:72%;"></div><span class="bar-lbl">Agu</span></div>
                    <div class="bar-col"><span class="bar-val">19</span><div class="bar-fill" style="height:56%;"></div><span class="bar-lbl">Sep</span></div>
                    <div class="bar-col"><span class="bar-val">28</span><div class="bar-fill" style="height:86%;"></div><span class="bar-lbl">Okt</span></div>
                    <div class="bar-col"><span class="bar-val">21</span><div class="bar-fill" style="height:64%;"></div><span class="bar-lbl">Nov</span></div>
                    <div class="bar-col"><span class="bar-val">18</span><div class="bar-fill" style="height:52%;"></div><span class="bar-lbl">Des</span></div>
                </div>
            </div>

            <div class="panel-card">
                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:16px;">
                    <h4 style="margin:0;font-size:0.98rem;color:var(--primary-dark);">Status Penanganan</h4>
                    <span class="sec-tag" style="margin:0;">Ringkasan</span>
                </div>
                <div class="prog-item">
                    <div class="prog-top"><span>Tuntas</span><strong>120 (94%)</strong></div>
                    <div class="prog-track"><div class="prog-fill" style="width:94%;"></div></div>
                </div>
                <div class="prog-item">
                    <div class="prog-top"><span>Dalam Eksekusi</span><strong>5 (4%)</strong></div>
                    <div class="prog-track"><div class="prog-fill" style="width:18%;"></div></div>
                </div>
                <div class="prog-item" style="margin-bottom:0;">
                    <div class="prog-top"><span>Menunggu Disposisi</span><strong>3 (2%)</strong></div>
                    <div class="prog-track"><div class="prog-fill" style="width:10%;"></div></div>
                </div>
            </div>
        </div>
    </section>

    {{-- Alur 4 Tahap (dalam satu card seragam) --}}
    <section class="section" id="section-alur" style="padding-top:32px;">
        <div class="map-card" style="margin-bottom:0;">
            <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;margin-bottom:18px;">
                <div>
                    <h3 style="margin:0;font-size:1.08rem;color:var(--primary-dark);">4 Tahap Penanganan Laporan</h3>
                    <span style="font-size:0.76rem;color:var(--text-muted);">Klik setiap tahapan untuk melihat proses penyelesaian laporan dari awal hingga tuntas.</span>
                </div>
                <span class="sec-tag" style="margin:0;">Alur Transparan</span>
            </div>
            <div class="flow-grid">
                <div class="flow-card active" onclick="selectFlow(this)">
                    <div class="flow-step">01 · LAPOR</div>
                    <h3 style="margin:0 0 6px;font-size:1rem;">Kirim Laporan</h3>
                    <p style="margin:0;font-size:0.78rem;color:var(--text-muted);line-height:1.55;">Isi formulir singkat, pilih lokasi/zona, dan unggah foto kendala untuk verifikasi cepat.</p>
                </div>
                <div class="flow-card" onclick="selectFlow(this)">
                    <div class="flow-step">02 · DISPOSISI</div>
                    <h3 style="margin:0 0 6px;font-size:1rem;">Verifikasi Admin</h3>
                    <p style="margin:0;font-size:0.78rem;color:var(--text-muted);line-height:1.55;">Admin Sarpras memvalidasi laporan masuk dan menugaskan petugas/kader terkait.</p>
                </div>
                <div class="flow-card" onclick="selectFlow(this)">
                    <div class="flow-step">03 · EKSEKUSI</div>
                    <h3 style="margin:0 0 6px;font-size:1rem;">Tindakan Lapangan</h3>
                    <p style="margin:0;font-size:0.78rem;color:var(--text-muted);line-height:1.55;">Tim kebersihan atau teknisi sarana menangani kendala langsung di lokasi.</p>
                </div>
                <div class="flow-card" onclick="selectFlow(this)">
                    <div class="flow-step">04 · TUNTAS</div>
                    <h3 style="margin:0 0 6px;font-size:1rem;">Konfirmasi Selesai</h3>
                    <p style="margin:0;font-size:0.78rem;color:var(--text-muted);line-height:1.55;">Laporan ditutup dengan bukti foto hasil penanganan yang dapat dicek lewat kode tiket.</p>
                </div>
            </div>
        </div>
    </section>

    {{-- Kategori Peralatan (Card Tersendiri mencakup Judul, Subjudul, Kiri Foto, Kanan Jenis Alat) --}}
    <section class="section" style="padding-top:40px;padding-bottom:16px;">
        <div class="map-card" style="margin-bottom:0;">
            <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;margin-bottom:18px;">
                <div>
                    <h3 style="margin:0;font-size:1.08rem;color:var(--primary-dark);">Kategori Peralatan Kebersihan</h3>
                    <span style="font-size:0.76rem;color:var(--text-muted);">Pilih jenis alat di kanan untuk melihat pratinjau peralatan dan ajukan kebutuhan unit.</span>
                </div>
                <span class="sec-tag" style="margin:0;">Logistik &amp; Gudang</span>
            </div>
            <div class="alat-showcase">
            {{-- Kiri: Foto / Preview Alat --}}
            <div class="alat-photo-pane">
                <div style="position:relative;z-index:1;display:flex;justify-content:space-between;align-items:center;">
                    <span id="alatPreviewBadge" style="font-size:0.72rem;font-weight:600;padding:4px 12px;border-radius:999px;background:rgba(255,255,255,0.16);color:#e6f5f3;">24 Item Tersedia</span>
                    <span style="font-size:0.72rem;color:#c9e3e0;"><i class="fas fa-warehouse"></i> Gudang Sarpras</span>
                </div>
                <div class="alat-photo-visual">
                    <div class="alat-photo-circle" id="alatPreviewIcon">
                        <i class="fas fa-broom"></i>
                    </div>
                </div>
                <div style="position:relative;z-index:1;">
                    <h3 id="alatPreviewTitle" style="margin:0 0 6px;font-size:1.2rem;font-weight:700;">Sapu &amp; Pel</h3>
                    <p id="alatPreviewDesc" style="margin:0 0 16px;font-size:0.8rem;color:#d6ece9;line-height:1.55;">Sapu ijuk, kain pel microfiber, kemoceng, serok, dan sikat lantai.</p>
                    <button type="button" id="alatPreviewBtn" class="btn-hero-solid" style="padding:9px 18px;font-size:0.8rem;" onclick="requestTool('Sapu & Pel')">
                        <i class="fas fa-paper-plane"></i> Ajukan Alat Ini
                    </button>
                </div>
            </div>

            {{-- Kanan: Daftar Jenis Alat --}}
            <div class="alat-list">
                <button type="button" class="alat-item active" onclick="selectAlat(this, 'sapu')">
                    <div style="display:flex;align-items:center;gap:12px;">
                        <div class="alat-item-ico"><i class="fas fa-broom"></i></div>
                        <div>
                            <div class="alat-item-name">Sapu &amp; Pel</div>
                            <div class="alat-item-sub">Sapu ijuk, kain pel, kemoceng, serok</div>
                        </div>
                    </div>
                    <span class="alat-item-badge">24 Item</span>
                </button>
                <button type="button" class="alat-item" onclick="selectAlat(this, 'wadah')">
                    <div style="display:flex;align-items:center;gap:12px;">
                        <div class="alat-item-ico"><i class="fas fa-trash-can"></i></div>
                        <div>
                            <div class="alat-item-name">Wadah Sampah</div>
                            <div class="alat-item-sub">Tempat sampah pilah, tong besar, kantong</div>
                        </div>
                    </div>
                    <span class="alat-item-badge">18 Item</span>
                </button>
                <button type="button" class="alat-item" onclick="selectAlat(this, 'cairan')">
                    <div style="display:flex;align-items:center;gap:12px;">
                        <div class="alat-item-ico"><i class="fas fa-spray-can-sparkles"></i></div>
                        <div>
                            <div class="alat-item-name">Cairan &amp; Bahan Kimia</div>
                            <div class="alat-item-sub">Karbol, pembersih kaca, disinfektan, sabun</div>
                        </div>
                    </div>
                    <span class="alat-item-badge">16 Item</span>
                </button>
                <button type="button" class="alat-item" onclick="selectAlat(this, 'mesin')">
                    <div style="display:flex;align-items:center;gap:12px;">
                        <div class="alat-item-ico"><i class="fas fa-gears"></i></div>
                        <div>
                            <div class="alat-item-name">Mesin &amp; Alat Berat</div>
                            <div class="alat-item-sub">Mesin rumput, vacuum, jet cleaner, gerobak</div>
                        </div>
                    </div>
                    <span class="alat-item-badge">8 Item</span>
                </button>
                <button type="button" class="alat-item" onclick="selectAlat(this, 'lainnya')">
                    <div style="display:flex;align-items:center;gap:12px;">
                        <div class="alat-item-ico"><i class="fas fa-box-open"></i></div>
                        <div>
                            <div class="alat-item-name">Lainnya</div>
                            <div class="alat-item-sub">Sarung tangan, sepatu boot, selang air</div>
                        </div>
                    </div>
                    <span class="alat-item-badge">20 Item</span>
                </button>
            </div>
        </div>
        </div>
    </section>
</div>

{{-- ==================== VIEW 2: LAPOR (TERPISAH) ==================== --}}
<div id="view-lapor" class="portal-view">
    <section class="section" style="padding-top:44px;">
        <div class="sec-head">
            <span class="sec-tag">Layanan Cepat</span>
            <h2 class="sec-title">Formulir Pengaduan</h2>
            <p class="sec-sub">Sampaikan laporan kebersihan, kendala sarana, atau pengajuan alat beserta bukti foto.</p>
        </div>

        <div class="panel-card" style="max-width:740px;margin:0 auto;">
            {{-- Box Kode Tiket Berhasil (muncul setelah submit) --}}
            <div id="ticketSuccessBox" style="display:none;background:#e6f6f2;border:1.5px solid #008B5E;border-radius:14px;padding:18px 20px;margin-bottom:20px;">
                <div style="display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;">
                    <div>
                        <div style="font-size:0.74rem;color:#008B5E;font-weight:700;"><i class="fas fa-circle-check"></i> Laporan Berhasil Dikirim</div>
                        <div style="font-size:1.35rem;font-weight:700;letter-spacing:1px;color:#096781;margin-top:2px;" id="generatedTicketCode">ADU-2026-0000</div>
                        <div style="font-size:0.74rem;color:var(--text-muted);margin-top:2px;">Simpan atau salin kode tiket ini untuk melacak progres penanganan.</div>
                    </div>
                    <div style="display:flex;gap:8px;flex-wrap:wrap;">
                        <button type="button" id="btnCopyTicket" onclick="copyTicketCode()" class="btn-primary" style="width:auto;padding:9px 16px;font-size:0.8rem;display:inline-flex;align-items:center;gap:6px;">
                            <i class="fas fa-copy"></i> Salin Kode
                        </button>
                        <button type="button" onclick="goTrackGeneratedTicket()" style="background:#ffffff;color:#096781;border:1.5px solid #096781;border-radius:10px;padding:9px 16px;font-size:0.8rem;font-weight:600;cursor:pointer;font-family:inherit;display:inline-flex;align-items:center;gap:6px;">
                            Lacak Tiket <i class="fas fa-arrow-right"></i>
                        </button>
                    </div>
                </div>
            </div>

            <form id="aduanSubmitForm" onsubmit="submitMockupAduan(event)">
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
                    <div class="f-group"><label class="f-label">Nama Pelapor</label><input type="text" id="laporNama" class="f-input" placeholder="Nama lengkap" required></div>
                    <div class="f-group"><label class="f-label">No. WhatsApp</label><input type="text" id="laporWa" class="f-input" placeholder="08xxxxxxxxxx" required></div>
                </div>
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
                    <div class="f-group">
                        <label class="f-label">Kawasan</label>
                        <select class="f-select" id="formZoneSelect" required>
                            <option value="Kompleks Kuden">Kompleks Kuden</option>
                            <option value="Kompleks Aisyah">Kompleks Aisyah</option>
                            <option value="Kompleks Khadijah">Kompleks Khadijah</option>
                            <option value="Kompleks Juday">Kompleks Juday</option>
                        </select>
                    </div>
                    <div class="f-group">
                        <label class="f-label">Jenis Kendala</label>
                        <select class="f-select" id="laporJenis" required>
                            <option value="Kebersihan">Kebersihan Lingkungan</option>
                            <option value="Sarana">Kerusakan Sarana / Aset</option>
                            <option value="Pengajuan Alat">Permintaan Peralatan</option>
                        </select>
                    </div>
                </div>
                <div class="f-group"><label class="f-label">Detail Laporan</label><textarea id="laporDetail" class="f-textarea" rows="3" placeholder="Jelaskan lokasi ruang dan kondisi yang perlu ditangani..." required></textarea></div>
                <div class="f-group">
                    <label class="f-label">Bukti Foto</label>
                    <label class="upload-zone">
                        <input type="file" id="laporFoto" accept="image/*" style="display:none;" onchange="previewPhoto(this)">
                        <i class="fas fa-cloud-arrow-up" style="font-size:1.25rem;display:block;margin-bottom:5px;"></i>
                        <span id="uploadLabel" style="font-size:0.78rem;">Klik untuk unggah foto (JPG/PNG, maks 2MB)</span>
                    </label>
                </div>
                <button type="submit" class="btn-primary"><i class="fas fa-paper-plane" style="margin-right:6px;"></i> Kirim Pengaduan</button>
            </form>
        </div>
    </section>
</div>

{{-- ==================== VIEW 3: LACAK (TERPISAH, BENTUK TABEL + FILTER) ==================== --}}
<div id="view-lacak" class="portal-view">
    <section class="section" style="padding-top:44px;">
        <div class="sec-head">
            <span class="sec-tag">Pelacakan Mandiri</span>
            <h2 class="sec-title">Lacak Status Pengaduan</h2>
            <p class="sec-sub">Cari laporan berdasarkan kode tiket, kawasan, atau status penanganan.</p>
        </div>

        <div class="panel-card">
            {{-- Kolom Pencarian Tunggal + Tombol Cari --}}
            <form onsubmit="event.preventDefault(); searchTicketDb();" style="display:flex;align-items:center;gap:10px;margin-bottom:18px;padding-bottom:16px;border-bottom:1px solid #e6f0ee;">
                <input type="text" id="lacakSearchKode" class="f-input" placeholder="Masukkan 8 karakter kode tiket (mis. aB3k9Zp2)..." maxlength="32" style="flex:1;height:42px;padding:0 16px;" required>
                <button type="submit" id="btnCariTiket" class="btn-primary" style="width:auto;height:42px;padding:0 22px;display:inline-flex;align-items:center;gap:8px;white-space:nowrap;">
                    <i class="fas fa-magnifying-glass"></i> Cari
                </button>
            </form>

            {{-- Prompt Awal Sebelum Pencarian --}}
            <div id="lacakEmptyPrompt" style="text-align:center;padding:34px 16px;color:var(--text-muted);font-size:0.84rem;background:#f8fbfa;border:1px dashed #ccebe3;border-radius:12px;">
                <i class="fas fa-magnifying-glass" style="font-size:1.35rem;color:#008B5E;display:block;margin-bottom:8px;"></i>
                Masukkan kode tiket atau pilih filter di atas untuk menampilkan hasil pelacakan.
            </div>

            {{-- Tabel Pelacakan (muncul setelah user mencari) --}}
            <div id="lacakTableWrap" style="display:none;overflow-x:auto;border-radius:12px;border:1px solid #dfece9;background:#ffffff;">
                <table style="width:100%;border-collapse:collapse;font-size:0.82rem;color:var(--text-dark);">
                    <thead>
                        <tr style="background:#f2f8f7;text-align:left;font-size:0.72rem;text-transform:uppercase;letter-spacing:0.5px;color:var(--text-muted);">
                            <th style="padding:12px 14px;">Kode Tiket</th>
                            <th style="padding:12px 14px;">Tanggal</th>
                            <th style="padding:12px 14px;">Kawasan</th>
                            <th style="padding:12px 14px;">Jenis &amp; Ringkasan</th>
                            <th style="padding:12px 14px;">Tahap / Status</th>
                            <th style="padding:12px 14px;text-align:center;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody id="lacakTableBody"></tbody>
                </table>
            </div>

            {{-- Modal Pop-Up Detail Timeline Tiket --}}
            <div id="lacakDetailModal" class="aduan-modal-backdrop" onclick="if(event.target===this) closeTicketModal()">
                <div class="aduan-modal-card" role="dialog" aria-modal="true" aria-labelledby="ldKode">
                    <div class="aduan-modal-head">
                        <div>
                            <div style="font-size:0.7rem;text-transform:uppercase;letter-spacing:0.6px;opacity:0.85;">Detail Progres Tiket</div>
                            <strong id="ldKode" style="font-size:1.05rem;"></strong>
                        </div>
                        <button type="button" onclick="closeTicketModal()" aria-label="Tutup" style="background:rgba(255,255,255,0.16);border:none;color:#ffffff;width:32px;height:32px;border-radius:8px;font-size:1.15rem;cursor:pointer;line-height:1;">&times;</button>
                    </div>
                    <div class="aduan-modal-body">
                        <div id="ldMeta" style="font-size:0.8rem;color:var(--text-muted);background:#f2f8f7;border:1px solid #dfece9;border-radius:10px;padding:10px 12px;margin-bottom:14px;"></div>
                        <ul class="timeline" id="ldTimeline" style="margin:0;"></ul>
                    </div>
                    <div class="aduan-modal-foot">
                        <button type="button" onclick="closeTicketModal()" style="border:1px solid #ccebe3;background:#ffffff;color:#096781;font-weight:600;padding:8px 16px;border-radius:10px;font-size:0.8rem;cursor:pointer;font-family:inherit;">Tutup</button>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>

{{-- ==================== VIEW 4: INFORMASI (ON CLICK) ==================== --}}
<div id="view-informasi" class="portal-view">
    <section class="section" style="padding-top:44px;">
        <div class="sec-head">
            <span class="sec-tag">Transparansi</span>
            <h2 class="sec-title">Pusat Informasi Kebersihan</h2>
            <p class="sec-sub">Program kerja, standar operasional, struktur tim, tanya jawab, dan laporan pertanggungjawaban.</p>
        </div>
        <div class="panel-card" style="max-width:980px;margin:0 auto;">
            <div class="info-tabs">
                <button type="button" class="info-tab active" onclick="switchInfoTab(this, 'proker')">Program Kerja</button>
                <button type="button" class="info-tab" onclick="switchInfoTab(this, 'sop')">SOP Kebersihan</button>
                <button type="button" class="info-tab" onclick="switchInfoTab(this, 'struktur')">Struktur Tim</button>
                <button type="button" class="info-tab" onclick="switchInfoTab(this, 'faq')">FAQ</button>
                <button type="button" class="info-tab" onclick="switchInfoTab(this, 'lpj')">Transparansi LPJ</button>
            </div>

            {{-- Tab 1: Program Kerja --}}
            <div id="info-proker" class="info-pane active">
                <div class="info-grid-3">
                    <div class="info-subcard">
                        <span class="sec-tag" style="margin-bottom:8px;">Harian</span>
                        <h4 style="margin:0 0 8px;font-size:0.95rem;">Pembersihan Rutin</h4>
                        <ul style="margin:0;padding-left:18px;font-size:0.78rem;line-height:1.7;color:#d0e8e5;">
                            <li>Sapu &amp; pel koridor, ruang kelas, dan kantor (06:00 &amp; 15:30).</li>
                            <li>Pengosongan tempat sampah seluruh kompleks.</li>
                            <li>Pembersihan kamar mandi &amp; area wudhu.</li>
                        </ul>
                    </div>
                    <div class="info-subcard">
                        <span class="sec-tag" style="margin-bottom:8px;">Pekanan</span>
                        <h4 style="margin:0 0 8px;font-size:0.95rem;">Kerja Bakti &amp; Taman</h4>
                        <ul style="margin:0;padding-left:18px;font-size:0.78rem;line-height:1.7;color:#d0e8e5;">
                            <li>Jumat Bersih serentak di 4 kompleks kampus.</li>
                            <li>Pemangkasan rumput &amp; pembersihan saluran air.</li>
                            <li>Pengecekan stok cairan &amp; alat kebersihan gudang.</li>
                        </ul>
                    </div>
                    <div class="info-subcard">
                        <span class="sec-tag" style="margin-bottom:8px;">Bulanan</span>
                        <h4 style="margin:0 0 8px;font-size:0.95rem;">Audit &amp; Evaluasi</h4>
                        <ul style="margin:0;padding-left:18px;font-size:0.78rem;line-height:1.7;color:#d0e8e5;">
                            <li>Penilaian skor kebersihan tiap kompleks.</li>
                            <li>Audit kelayakan inventaris sarana &amp; prasarana.</li>
                            <li>Publikasi laporan pertanggungjawaban (LPJ).</li>
                        </ul>
                    </div>
                </div>
            </div>

            {{-- Tab 2: SOP Kebersihan --}}
            <div id="info-sop" class="info-pane">
                <div class="info-grid-2">
                    <div class="info-subcard">
                        <div style="font-size:0.72rem;font-weight:700;color:#99f6e4;margin-bottom:4px;">SOP-01</div>
                        <h4 style="margin:0 0 6px;font-size:0.92rem;">Penanganan Aduan Cepat (SLA 1×24 Jam)</h4>
                        <p style="margin:0;font-size:0.78rem;line-height:1.6;">Laporan diverifikasi maksimal 1 jam kerja, didisposisikan ke kader kompleks, dan diselesaikan dengan bukti foto hasil.</p>
                    </div>
                    <div class="info-subcard">
                        <div style="font-size:0.72rem;font-weight:700;color:#99f6e4;margin-bottom:4px;">SOP-02</div>
                        <h4 style="margin:0 0 6px;font-size:0.92rem;">Pemilahan &amp; Pengangkutan Sampah</h4>
                        <p style="margin:0;font-size:0.78rem;line-height:1.6;">Sampah dipilah menjadi organik, anorganik, dan residu sebelum diangkut ke TPS terjadwal setiap pagi &amp; sore.</p>
                    </div>
                    <div class="info-subcard">
                        <div style="font-size:0.72rem;font-weight:700;color:#99f6e4;margin-bottom:4px;">SOP-03</div>
                        <h4 style="margin:0 0 6px;font-size:0.92rem;">Peminjaman &amp; Pengajuan Alat Gudang</h4>
                        <p style="margin:0;font-size:0.78rem;line-height:1.6;">Pengurus unit mengajukan alat lewat formulir online, dicatat oleh Admin Sarpras, dan dikembalikan dalam kondisi bersih.</p>
                    </div>
                    <div class="info-subcard">
                        <div style="font-size:0.72rem;font-weight:700;color:#99f6e4;margin-bottom:4px;">SOP-04</div>
                        <h4 style="margin:0 0 6px;font-size:0.92rem;">Inspeksi &amp; Penilaian Skor Kawasan</h4>
                        <p style="margin:0;font-size:0.78rem;line-height:1.6;">Tim melakukan pengecekan mingguan pada lantai, ventilasi, sanitasi, dan kerapian ruang sebagai dasar skor kawasan.</p>
                    </div>
                </div>
            </div>

            {{-- Tab 3: Struktur Tim --}}
            <div id="info-struktur" class="info-pane">
                <div class="info-grid-3">
                    <div class="info-subcard" style="text-align:center;">
                        <div style="width:48px;height:48px;border-radius:50%;background:rgba(255,255,255,0.18);display:flex;align-items:center;justify-content:center;font-weight:700;margin:0 auto 10px;">KS</div>
                        <h4 style="margin:0 0 3px;font-size:0.9rem;">Koordinator Sarpras</h4>
                        <div style="font-size:0.74rem;color:#99f6e4;">Penanggung Jawab Umum</div>
                    </div>
                    <div class="info-subcard" style="text-align:center;">
                        <div style="width:48px;height:48px;border-radius:50%;background:rgba(255,255,255,0.18);display:flex;align-items:center;justify-content:center;font-weight:700;margin:0 auto 10px;">AD</div>
                        <h4 style="margin:0 0 3px;font-size:0.9rem;">Admin Disposisi</h4>
                        <div style="font-size:0.74rem;color:#99f6e4;">Verifikasi &amp; Gudang Logistik</div>
                    </div>
                    <div class="info-subcard" style="text-align:center;">
                        <div style="width:48px;height:48px;border-radius:50%;background:rgba(255,255,255,0.18);display:flex;align-items:center;justify-content:center;font-weight:700;margin:0 auto 10px;">KK</div>
                        <h4 style="margin:0 0 3px;font-size:0.9rem;">PJ Kompleks Kuden</h4>
                        <div style="font-size:0.74rem;color:#99f6e4;">4 Kader Kebersihan</div>
                    </div>
                    <div class="info-subcard" style="text-align:center;">
                        <div style="width:48px;height:48px;border-radius:50%;background:rgba(255,255,255,0.18);display:flex;align-items:center;justify-content:center;font-weight:700;margin:0 auto 10px;">KA</div>
                        <h4 style="margin:0 0 3px;font-size:0.9rem;">PJ Kompleks Aisyah</h4>
                        <div style="font-size:0.74rem;color:#99f6e4;">4 Kader Kebersihan</div>
                    </div>
                    <div class="info-subcard" style="text-align:center;">
                        <div style="width:48px;height:48px;border-radius:50%;background:rgba(255,255,255,0.18);display:flex;align-items:center;justify-content:center;font-weight:700;margin:0 auto 10px;">KH</div>
                        <h4 style="margin:0 0 3px;font-size:0.9rem;">PJ Kompleks Khadijah</h4>
                        <div style="font-size:0.74rem;color:#99f6e4;">3 Kader Kebersihan</div>
                    </div>
                    <div class="info-subcard" style="text-align:center;">
                        <div style="width:48px;height:48px;border-radius:50%;background:rgba(255,255,255,0.18);display:flex;align-items:center;justify-content:center;font-weight:700;margin:0 auto 10px;">KJ</div>
                        <h4 style="margin:0 0 3px;font-size:0.9rem;">PJ Kompleks Juday</h4>
                        <div style="font-size:0.74rem;color:#99f6e4;">3 Kader Kebersihan</div>
                    </div>
                </div>
            </div>

            {{-- Tab 4: FAQ Accordion --}}
            <div id="info-faq" class="info-pane">
                <div class="faq-item open">
                    <button type="button" class="faq-q" onclick="this.parentElement.classList.toggle('open')">
                        <span>Apakah harus login untuk membuat pengaduan?</span>
                        <i class="fas fa-chevron-down"></i>
                    </button>
                    <div class="faq-a">Tidak perlu. Pengaduan terbuka untuk seluruh civitas akademika. Cukup isi formulir di menu Lapor dan simpan kode tiket untuk pelacakan.</div>
                </div>
                <div class="faq-item">
                    <button type="button" class="faq-q" onclick="this.parentElement.classList.toggle('open')">
                        <span>Berapa lama estimasi penanganan laporan?</span>
                        <i class="fas fa-chevron-down"></i>
                    </button>
                    <div class="faq-a">Laporan kebersihan ringan ditangani maksimal 1×24 jam. Untuk kerusakan sarana berat, Admin akan memberikan estimasi waktu melalui status tiket.</div>
                </div>
                <div class="faq-item">
                    <button type="button" class="faq-q" onclick="this.parentElement.classList.toggle('open')">
                        <span>Bagaimana cara mengajukan permintaan peralatan kebersihan?</span>
                        <i class="fas fa-chevron-down"></i>
                    </button>
                    <div class="faq-a">Buka menu Lapor (atau klik "Ajukan Alat" pada Kategori Peralatan di Beranda), pilih jenis "Permintaan Peralatan", lalu tuliskan daftar alat &amp; jumlahnya.</div>
                </div>
                <div class="faq-item" style="margin-bottom:0;">
                    <button type="button" class="faq-q" onclick="this.parentElement.classList.toggle('open')">
                        <span>Apa yang harus dilakukan jika lupa kode tiket?</span>
                        <i class="fas fa-chevron-down"></i>
                    </button>
                    <div class="faq-a">Anda dapat mencari berdasarkan kata kunci lokasi/ringkasan di menu Lacak, atau menghubungi Hotline WhatsApp di pojok kanan bawah.</div>
                </div>
            </div>

            {{-- Tab 5: Transparansi LPJ --}}
            <div id="info-lpj" class="info-pane">
                <div style="overflow-x:auto;border-radius:12px;border:1px solid rgba(255,255,255,0.16);background:rgba(255,255,255,0.06);">
                    <table style="width:100%;border-collapse:collapse;font-size:0.8rem;color:#ffffff;">
                        <thead>
                            <tr style="background:rgba(255,255,255,0.1);text-align:left;font-size:0.72rem;text-transform:uppercase;letter-spacing:0.5px;color:#cde6e3;">
                                <th style="padding:11px 14px;">Periode</th>
                                <th style="padding:11px 14px;">Total Aduan</th>
                                <th style="padding:11px 14px;">Tuntas</th>
                                <th style="padding:11px 14px;">Capaian</th>
                                <th style="padding:11px 14px;text-align:center;">Dokumen LPJ</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr style="border-top:1px solid rgba(255,255,255,0.12);">
                                <td style="padding:11px 14px;font-weight:600;">Desember 2026</td>
                                <td style="padding:11px 14px;">18</td>
                                <td style="padding:11px 14px;">17</td>
                                <td style="padding:11px 14px;color:#99f6e4;font-weight:600;">94.4%</td>
                                <td style="padding:11px 14px;text-align:center;"><span class="sec-tag" style="margin:0;cursor:pointer;"><i class="fas fa-file-pdf"></i> Unduh PDF</span></td>
                            </tr>
                            <tr style="border-top:1px solid rgba(255,255,255,0.12);">
                                <td style="padding:11px 14px;font-weight:600;">November 2026</td>
                                <td style="padding:11px 14px;">21</td>
                                <td style="padding:11px 14px;">20</td>
                                <td style="padding:11px 14px;color:#99f6e4;font-weight:600;">95.2%</td>
                                <td style="padding:11px 14px;text-align:center;"><span class="sec-tag" style="margin:0;cursor:pointer;"><i class="fas fa-file-pdf"></i> Unduh PDF</span></td>
                            </tr>
                            <tr style="border-top:1px solid rgba(255,255,255,0.12);">
                                <td style="padding:11px 14px;font-weight:600;">Oktober 2026</td>
                                <td style="padding:11px 14px;">28</td>
                                <td style="padding:11px 14px;">26</td>
                                <td style="padding:11px 14px;color:#99f6e4;font-weight:600;">92.8%</td>
                                <td style="padding:11px 14px;text-align:center;"><span class="sec-tag" style="margin:0;cursor:pointer;"><i class="fas fa-file-pdf"></i> Unduh PDF</span></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </section>
</div>

<footer class="portal-footer">
    &copy; 2026 <strong>IT Support STITMA</strong> &middot; Developed by <strong>Nopal</strong>
</footer>

<a href="https://wa.me/6281234567890" target="_blank" rel="noopener" class="wa-float" title="Hotline WhatsApp CS">
    <i class="fab fa-whatsapp"></i>
</a>

<script>
    @php
        $kawasanPhotoMap = [];
        foreach ($kawasans ?? [] as $kw) {
            $slugKey = strtolower(str_replace('Kompleks ', '', $kw->nama));
            if ($kw->foto) {
                $kawasanPhotoMap[$slugKey] = route('portal.aduan.kawasan.foto', $kw);
            }
        }
        $defaultKawasanPhoto = asset('images/background.jpg');
    @endphp
    const defaultKawasanPhoto = @json($defaultKawasanPhoto);
    const kawasanPhotoMap = @json($kawasanPhotoMap);

    const zoneData = {
        kuden: {
            title: 'Kompleks Kuden',
            lat: -7.8425057027961405,
            lng: 110.4363286381726,
            photo: kawasanPhotoMap.kuden || defaultKawasanPhoto,
            desc: 'Kawasan pendidikan, perkantoran, dan fasilitas utama kampus.',
            score: '96%', active: '1', rooms: '18', team: '4 Kader'
        },
        aisyah: {
            title: 'Kompleks Aisyah',
            lat: -7.840652854749318,
            lng: 110.44433569198321,
            photo: kawasanPhotoMap.aisyah || defaultKawasanPhoto,
            desc: 'Kawasan asrama, sarana ibadah, dan lingkungan belajar.',
            score: '94%', active: '2', rooms: '16', team: '4 Kader'
        },
        khadijah: {
            title: 'Kompleks Khadijah',
            lat: -7.839994304962725,
            lng: 110.44439746168595,
            photo: kawasanPhotoMap.khadijah || defaultKawasanPhoto,
            desc: 'Kawasan asrama putri, ruang kegiatan, dan fasilitas pendukung.',
            score: '98%', active: '0', rooms: '14', team: '3 Kader'
        },
        juday: {
            title: 'Kompleks Juday',
            lat: -7.839684792357625,
            lng: 110.44799740949688,
            photo: kawasanPhotoMap.juday || defaultKawasanPhoto,
            desc: 'Kawasan hunian pendukung, area terbuka, dan logistik.',
            score: '95%', active: '1', rooms: '10', team: '3 Kader'
        },
    };

    let kawasanMap = null;
    const kawasanMarkers = {};
    let kawasanBounds = null;

    function initKawasanMap() {
        const mapEl = document.getElementById('kawasanLeafletMap');
        if (!mapEl || typeof L === 'undefined') return;

        const satelit = L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}', {
            maxZoom: 19,
            attribution: 'Esri World Imagery'
        });
        const jalan = L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; OpenStreetMap'
        });

        kawasanMap = L.map('kawasanLeafletMap', {
            center: [-7.8406, 110.4430],
            zoom: 16,
            layers: [satelit],
            scrollWheelZoom: false
        });

        L.control.layers({ 'Satelit': satelit, 'Peta Jalan': jalan }, null, { position: 'topright' }).addTo(kawasanMap);

        const pinIcon = L.divIcon({
            className: '',
            html: '<div class="leaflet-custom-pin"></div>',
            iconSize: [18, 18],
            iconAnchor: [9, 9]
        });

        const coords = [];
        Object.entries(zoneData).forEach(([key, d]) => {
            coords.push([d.lat, d.lng]);
            L.circle([d.lat, d.lng], {
                radius: 55,
                color: '#5eead4',
                weight: 1.5,
                fillColor: '#14544f',
                fillOpacity: 0.28
            }).addTo(kawasanMap);

            const m = L.marker([d.lat, d.lng], { icon: pinIcon })
                .addTo(kawasanMap)
                .bindTooltip(d.title, { direction: 'top', offset: [0, -10] })
                .on('click', () => selectMapZone(key));

            kawasanMarkers[key] = m;
        });

        kawasanBounds = L.latLngBounds(coords).pad(0.22);
        kawasanMap.fitBounds(kawasanBounds);
    }

    function focusAllZones(btn) {
        document.querySelectorAll('.map-pill-btn').forEach(b => b.classList.remove('active'));
        if (btn) btn.classList.add('active');
        if (kawasanMap && kawasanBounds) {
            kawasanMap.flyToBounds(kawasanBounds, { duration: 0.8 });
        }
    }

    function switchPortalView(viewId) {
        document.querySelectorAll('.portal-view').forEach(v => v.classList.remove('active'));
        document.querySelectorAll('.nav-tab').forEach(t => t.classList.toggle('active', t.dataset.view === viewId));
        const target = document.getElementById('view-' + viewId);
        if (target) target.classList.add('active');
        if (viewId === 'home' && kawasanMap) {
            setTimeout(() => kawasanMap.invalidateSize(), 200);
        }
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }

    function applyZonePhoto(photoUrl) {
        const img = document.getElementById('mdPhoto');
        const sectionCard = document.getElementById('kawasanSectionCard');
        if (img) img.src = photoUrl;
        if (sectionCard) {
            sectionCard.style.background =
                `linear-gradient(180deg, rgba(0, 139, 94, 0.84) 0%, rgba(9, 103, 129, 0.88) 100%), url("${photoUrl}") center center / cover no-repeat`;
        }
    }

    function selectMapZone(key) {
        const d = zoneData[key];
        if (!d) return;
        document.querySelectorAll('.map-pill-btn').forEach(b => b.classList.toggle('active', b.dataset.zone === key));
        document.getElementById('mdTitle').textContent = d.title;
        document.getElementById('mdDesc').textContent = d.desc;
        document.getElementById('mdScore').textContent = d.score;
        document.getElementById('mdActive').textContent = d.active;
        document.getElementById('mdRooms').textContent = d.rooms;
        document.getElementById('mdTeam').textContent = d.team;
        applyZonePhoto(d.photo || defaultKawasanPhoto);
        const sel = document.getElementById('formZoneSelect');
        if (sel) sel.value = d.title;
        if (kawasanMap) {
            kawasanMap.flyTo([d.lat, d.lng], 18, { duration: 0.9 });
            kawasanMarkers[key]?.openTooltip();
        }
    }

    document.addEventListener('DOMContentLoaded', () => {
        initKawasanMap();
        applyZonePhoto(zoneData.kuden.photo || defaultKawasanPhoto);
    });

    function selectFlow(el) {
        document.querySelectorAll('.flow-card').forEach(c => c.classList.remove('active'));
        el.classList.add('active');
    }

    const alatData = {
        sapu: { title: 'Sapu & Pel', count: '24 Item Tersedia', icon: 'fas fa-broom', desc: 'Sapu ijuk, kain pel microfiber, kemoceng, serok, dan sikat lantai.' },
        wadah: { title: 'Wadah Sampah', count: '18 Item Tersedia', icon: 'fas fa-trash-can', desc: 'Tempat sampah pilah organik/anorganik, tong besar, dan kantong plastik.' },
        cairan: { title: 'Cairan & Bahan Kimia', count: '16 Item Tersedia', icon: 'fas fa-spray-can-sparkles', desc: 'Karbol, pembersih kaca, disinfektan, sabun cuci tangan, dan pewangi.' },
        mesin: { title: 'Mesin & Alat Berat', count: '8 Item Tersedia', icon: 'fas fa-gears', desc: 'Mesin potong rumput, vacuum cleaner, jet cleaner, dan gerobak angkut.' },
        lainnya: { title: 'Lainnya', count: '20 Item Tersedia', icon: 'fas fa-box-open', desc: 'Sarung tangan karet, sepatu boot, selang air, dan perlengkapan pendukung.' },
    };

    function selectAlat(el, key) {
        const d = alatData[key];
        if (!d) return;
        document.querySelectorAll('.alat-item').forEach(i => i.classList.remove('active'));
        el.classList.add('active');
        document.getElementById('alatPreviewBadge').textContent = d.count;
        document.getElementById('alatPreviewTitle').textContent = d.title;
        document.getElementById('alatPreviewDesc').textContent = d.desc;
        document.getElementById('alatPreviewIcon').innerHTML = `<i class="${d.icon}"></i>`;
        document.getElementById('alatPreviewBtn').setAttribute('onclick', `requestTool('${d.title}')`);
    }

    function requestTool(category) {
        switchPortalView('lapor');
        const jenis = document.getElementById('laporJenis');
        if (jenis) jenis.value = 'Pengajuan Alat';
        const detail = document.getElementById('laporDetail');
        if (detail) detail.value = 'Permintaan alat kategori: ' + category + ' — ';
    }

    function previewPhoto(input) {
        const label = document.getElementById('uploadLabel');
        if (input.files && input.files[0]) {
            label.innerHTML = `<strong>${input.files[0].name}</strong> siap diunggah`;
        }
    }

    const mockupTickets = [];

    let lastGeneratedCode = '';

    async function submitMockupAduan(e) {
        e.preventDefault();
        const btn = e.target.querySelector('button[type="submit"]');
        const origHtml = btn ? btn.innerHTML : '';
        if (btn) {
            btn.disabled = true;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin" style="margin-right:6px;"></i> Mengirim...';
        }

        const fd = new FormData();
        fd.append('nama_pelapor', document.getElementById('laporNama')?.value || '');
        fd.append('no_wa', document.getElementById('laporWa')?.value || '');
        fd.append('kawasan', document.getElementById('formZoneSelect')?.value || 'Kompleks Kuden');
        fd.append('jenis', document.getElementById('laporJenis')?.value || 'Kebersihan');
        fd.append('detail', (document.getElementById('laporDetail')?.value || '').trim());
        const fotoInput = document.getElementById('laporFoto');
        if (fotoInput && fotoInput.files && fotoInput.files[0]) {
            fd.append('foto', fotoInput.files[0]);
        }

        try {
            const res = await fetch('{{ route('portal.aduan.store') }}', {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Accept': 'application/json',
                },
                body: fd,
            });
            const json = await res.json();
            if (!res.ok || !json.ok) {
                throw new Error(json.message || 'Gagal mengirim pengaduan.');
            }

            lastGeneratedCode = json.ticket.kode;
            mockupTickets.unshift(json.ticket);

            document.getElementById('generatedTicketCode').textContent = json.ticket.kode;
            document.getElementById('ticketSuccessBox').style.display = 'block';
            document.getElementById('aduanSubmitForm').reset();
            document.getElementById('uploadLabel').textContent = 'Klik untuk unggah foto (JPG/PNG, maks 2MB)';
            renderTrackTable();
        } catch (err) {
            alert(err.message || 'Terjadi kesalahan saat mengirim pengaduan.');
        } finally {
            if (btn) {
                btn.disabled = false;
                btn.innerHTML = origHtml;
            }
        }
    }

    function copyTicketCode() {
        const code = document.getElementById('generatedTicketCode')?.textContent || '';
        const btn = document.getElementById('btnCopyTicket');
        if (!code) return;
        navigator.clipboard?.writeText(code).then(() => {
            if (btn) {
                btn.innerHTML = '<i class="fas fa-check"></i> Tersalin!';
                setTimeout(() => { btn.innerHTML = '<i class="fas fa-copy"></i> Salin Kode'; }, 1800);
            }
        });
    }

    function goTrackGeneratedTicket() {
        switchPortalView('lacak');
        const input = document.getElementById('lacakSearchKode');
        if (input && lastGeneratedCode) {
            input.value = lastGeneratedCode;
            searchTicketDb();
        }
    }

    async function searchTicketDb() {
        const input = document.getElementById('lacakSearchKode');
        const btn = document.getElementById('btnCariTiket');
        const wrap = document.getElementById('lacakTableWrap');
        const prompt = document.getElementById('lacakEmptyPrompt');
        const tbody = document.getElementById('lacakTableBody');
        const kode = (input?.value || '').trim();

        if (!kode) {
            if (wrap) wrap.style.display = 'none';
            if (prompt) prompt.style.display = 'block';
            return;
        }

        const origHtml = btn ? btn.innerHTML : '';
        if (btn) {
            btn.disabled = true;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Mencari...';
        }

        try {
            const res = await fetch('{{ route('portal.aduan.lacak') }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Accept': 'application/json',
                },
                body: JSON.stringify({ kode_tiket: kode }),
            });
            const json = await res.json();

            if (wrap) wrap.style.display = 'block';
            if (prompt) prompt.style.display = 'none';

            if (!res.ok || !json.ok || !json.ticket) {
                tbody.innerHTML = '<tr><td colspan="6" style="padding:22px;text-align:center;color:var(--text-muted);">Kode tiket tidak ditemukan.</td></tr>';
                return;
            }

            const t = json.ticket;
            const idx = mockupTickets.findIndex(x => x.kode === t.kode);
            if (idx >= 0) mockupTickets[idx] = t;
            else mockupTickets.unshift(t);

            tbody.innerHTML = `
                <tr style="border-top:1px solid #e6f0ee;">
                    <td style="padding:12px 14px;font-weight:700;white-space:nowrap;color:#096781;">${t.kode}</td>
                    <td style="padding:12px 14px;white-space:nowrap;color:var(--text-muted);">${t.tgl}</td>
                    <td style="padding:12px 14px;white-space:nowrap;">${t.kawasan}</td>
                    <td style="padding:12px 14px;"><span style="font-weight:600;color:var(--primary-dark);">${t.jenis}</span> &middot; <span style="color:var(--text-muted);">${t.ringkasan}</span></td>
                    <td style="padding:12px 14px;white-space:nowrap;">
                        <span style="font-size:0.72rem;font-weight:600;padding:4px 11px;border-radius:999px;background:#e6f6f2;color:#096781;border:1px solid #ccebe3;">${t.status}</span>
                    </td>
                    <td style="padding:12px 14px;text-align:center;">
                        <button type="button" onclick="showTicketTimeline('${t.kode}')" style="border:1px solid #ccebe3;background:#f2f8f7;color:#096781;font-weight:600;padding:5px 12px;border-radius:8px;font-size:0.74rem;cursor:pointer;font-family:inherit;">
                            Detail
                        </button>
                    </td>
                </tr>`;
        } catch (err) {
            if (wrap) wrap.style.display = 'block';
            if (prompt) prompt.style.display = 'none';
            tbody.innerHTML = '<tr><td colspan="6" style="padding:22px;text-align:center;color:var(--text-muted);">Gagal memeriksa kode tiket.</td></tr>';
        } finally {
            if (btn) {
                btn.disabled = false;
                btn.innerHTML = origHtml;
            }
        }
    }

    function renderTrackTable() {
        // Dipertahankan untuk kompatibilitas pemanggilan setelah submit
    }

    function showTicketTimeline(kode) {
        const t = mockupTickets.find(x => x.kode === kode);
        if (!t) return;
        document.getElementById('ldKode').textContent = t.kode;
        document.getElementById('ldMeta').textContent = `${t.kawasan} · ${t.jenis} · ${t.ringkasan}`;
        if (t.status === 'Ditolak') {
            document.getElementById('ldTimeline').innerHTML = `
                <li class="done"><strong>01. Kirim Laporan</strong> — Laporan diterima sistem</li>
                <li style="color:#a32929;">
                    <strong>02. Verifikasi Admin — Ditolak</strong>
                    <div style="margin-top:6px;padding:8px 10px;background:#faf5f5;border:1px solid #efd8d8;border-radius:8px;font-size:0.76rem;color:#a32929;">
                        ${t.petugas ? `<div style="font-weight:600;">Petugas: ${t.petugas}</div>` : ''}
                        ${t.alasan_tolak ? `<div style="margin-top:2px;">Alasan: ${t.alasan_tolak}</div>` : ''}
                    </div>
                </li>
            `;
        } else {
            const verifySub = (t.step >= 2 && (t.catatan_verifikasi || t.petugas))
                ? `<div style="margin-top:6px;padding:8px 10px;background:#f2f8f7;border:1px solid #dfece9;border-radius:8px;font-size:0.76rem;color:var(--text-dark);">
                        ${t.petugas ? `<div style="font-weight:600;color:#096781;">Petugas: ${t.petugas}</div>` : ''}
                        ${t.catatan_verifikasi ? `<div style="margin-top:2px;color:var(--text-muted);">Catatan: ${t.catatan_verifikasi}</div>` : ''}
                   </div>`
                : '';

            const tindakanSub = (t.step >= 3 && (t.catatan_admin || t.foto_selesai_url))
                ? `<div style="margin-top:6px;padding:8px 10px;background:#e6f6f2;border:1px solid #ccebe3;border-radius:8px;font-size:0.76rem;color:var(--text-dark);">
                        ${t.petugas ? `<div style="font-weight:600;color:#096781;">Petugas: ${t.petugas}</div>` : ''}
                        ${t.catatan_admin ? `<div style="margin-top:2px;">Catatan Perbaikan: ${t.catatan_admin}</div>` : ''}
                        ${t.foto_selesai_url ? `<img src="${t.foto_selesai_url}" alt="Dokumentasi Perbaikan" style="margin-top:8px;max-width:100%;max-height:170px;border-radius:8px;border:1px solid #ccebe3;object-fit:cover;display:block;">` : ''}
                   </div>`
                : '';

            const stepItems = [
                '<strong>01. Kirim Laporan</strong> — Laporan diterima sistem',
                `<strong>02. Verifikasi Admin</strong> — Laporan diterima &amp; diverifikasi Admin Sarpras${verifySub}`,
                `<strong>03. Tindakan Lapangan</strong> — Petugas menangani &amp; mendokumentasikan perbaikan${tindakanSub}`,
                '<strong>04. Konfirmasi Selesai</strong> — Proses perbaikan selesai',
            ];

            document.getElementById('ldTimeline').innerHTML = stepItems.map((txt, idx) =>
                `<li class="${idx < t.step ? 'done' : ''}">${txt}</li>`
            ).join('');
        }
        document.getElementById('lacakDetailModal')?.classList.add('open');
    }

    function closeTicketModal() {
        document.getElementById('lacakDetailModal')?.classList.remove('open');
    }

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') closeTicketModal();
    });

    document.addEventListener('DOMContentLoaded', renderTrackTable);

    // Animasi Pengetikan Judul Hero
    (function () {
        const el = document.getElementById('heroTypingText');
        if (!el) return;
        const text = 'Portal Aduan Kebersihan & Sarana Prasarana';
        let idx = 0;
        function typeNext() {
            if (idx <= text.length) {
                el.textContent = text.slice(0, idx);
                idx++;
                setTimeout(typeNext, 48);
            }
        }
        typeNext();
    })();

    function switchInfoTab(btn, id) {
        document.querySelectorAll('.info-tab').forEach(b => b.classList.remove('active'));
        document.querySelectorAll('.info-pane').forEach(p => p.classList.remove('active'));
        btn.classList.add('active');
        document.getElementById('info-' + id)?.classList.add('active');
    }

    window.addEventListener('scroll', () => {
        document.getElementById('aduanNav')?.classList.toggle('scrolled', window.scrollY > 12);
    });

    // Animasi counter saat halaman dimuat
    document.querySelectorAll('[data-count]').forEach(el => {
        const target = parseInt(el.dataset.count, 10) || 0;
        const suffix = el.dataset.suffix || '';
        let cur = 0;
        const step = Math.max(1, Math.ceil(target / 28));
        const t = setInterval(() => {
            cur += step;
            if (cur >= target) { cur = target; clearInterval(t); }
            el.textContent = cur + suffix;
        }, 28);
    });
</script>
@include('partials.loading-screen')
</body>
</html>
