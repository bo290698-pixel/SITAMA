<?php

/**
 * Registry modul STITMA.
 *
 * enabled    : modul aktif (route + menu terpasang)
 * guard      : 'internal' = SSO pegawai; modul dengan guard sendiri (mis. portal aduan)
 *              memakai autentikasi terpisah
 * public     : modul punya halaman publik (tanpa login) — terpisah dari area admin
 * roles      : slug role yang boleh masuk; kosong [] = semua user internal
 * entry      : path setelah user masuk modul
 * permissions: daftar permission yang di-seed saat modul diaktifkan
 */
return [
    'modules' => [
        'masterdata' => [
            'name' => 'Master Data',
            'description' => 'Unit kerja, jabatan, bagian, lokasi, dan referensi bersama',
            'icon' => 'bi-diagram-3',
            'enabled' => true,
            'guard' => 'internal',
            'public' => false,
            'roles' => [],
            'entry' => '/masterdata',
            'permissions' => ['masterdata.view', 'masterdata.manage'],
        ],

        'sdm' => [
            'name' => 'SDM',
            'description' => 'Data pegawai, riwayat jabatan, dan status kepegawaian',
            'icon' => 'bi-people',
            'enabled' => true,
            'guard' => 'internal',
            'public' => false,
            'roles' => ['superadmin', 'sdm.admin', 'sdm.staff'],
            'entry' => '/sdm',
            'permissions' => ['sdm.pegawai.view', 'sdm.pegawai.create', 'sdm.pegawai.edit', 'sdm.pegawai.delete'],
        ],

        'keuangan' => [
            'name' => 'Keuangan',
            'description' => 'Anggaran, transaksi, pengajuan, dan persetujuan',
            'icon' => 'bi-cash-coin',
            'enabled' => true,
            'guard' => 'internal',
            'public' => false,
            'roles' => ['superadmin', 'keu.admin', 'keu.staff'],
            'entry' => '/keuangan',
            'permissions' => ['keu.transaksi.view', 'keu.transaksi.create', 'keu.transaksi.approve'],
        ],

        'sarpras' => [
            'name' => 'Sarana & Prasarana',
            'description' => 'Inventaris aset, peminjaman, pemeliharaan, dan mutasi',
            'icon' => 'bi-building',
            'enabled' => true,
            'guard' => 'internal',
            'public' => false,
            'roles' => ['superadmin', 'sarpras.admin', 'sarpras.petugas'],
            'entry' => '/sarpras',
            'permissions' => ['sarpras.aset.view', 'sarpras.aset.create', 'sarpras.peminjaman.approve'],
        ],

        'persuratan' => [
            'name' => 'Persuratan',
            'description' => 'Pencatatan surat, nomor surat, disposisi, dan arsip',
            'icon' => 'bi-envelope-paper',
            'enabled' => true,
            'guard' => 'internal',
            'public' => false,
            'roles' => ['superadmin', 'surat.admin', 'surat.staff'],
            'entry' => '/persuratan',
            'permissions' => ['surat.view', 'surat.create', 'surat.disposisi'],
        ],

        'kontroling' => [
            'name' => 'Kontroling',
            'description' => 'Tugas, tindak lanjut, pemantauan proses, dan laporan',
            'icon' => 'bi-graph-up',
            'enabled' => true,
            'guard' => 'internal',
            'public' => false,
            'roles' => ['superadmin', 'kontroling.admin', 'kontroling.pimpinan'],
            'entry' => '/kontroling',
            'permissions' => ['kontroling.view', 'kontroling.tindaklanjut'],
        ],

        // Contoh modul dengan portal login sendiri (guard terpisah, pihak eksternal).
        // Aktifkan setelah modul aduan dibangun.
        'aduan' => [
            'name' => 'Portal Aduan',
            'description' => 'Pengaduan untuk pihak eksternal (login terpisah, bukan SSO pegawai)',
            'icon' => 'bi-chat-square-text',
            'enabled' => false,
            'guard' => 'aduan',
            'public' => true,
            'roles' => [],
            'entry' => '/aduan',
            'permissions' => [],
        ],
    ],
];
