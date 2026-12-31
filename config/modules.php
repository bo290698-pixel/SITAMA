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
        'sdm' => [
            'name' => 'SDM',
            'description' => 'Master data (unit kerja, jabatan, bagian, lokasi, referensi), data pegawai, dan status kepegawaian',
            'icon' => 'bi-people',
            'enabled' => true,
            'guard' => 'internal',
            'public' => false,
            'roles' => ['superadmin', 'sdm.admin', 'sdm.staff'],
            'entry' => '/sdm',
            'permissions' => [
                'sdm.masterdata.view', 'sdm.masterdata.manage',
                'sdm.pegawai.view', 'sdm.pegawai.create', 'sdm.pegawai.edit', 'sdm.pegawai.delete',
            ],
        ],

        'keuangan' => [
            'name' => 'Keuangan',
            'description' => 'Anggaran, transaksi, pengajuan, dan persetujuan',
            'icon' => 'bi-cash-coin',
            'enabled' => true,
            'guard' => 'internal',
            'public' => false,
            'roles' => ['superadmin', 'keuangan.admin', 'keuangan.staff', 'keuangan.pimpinan', 'keu.admin', 'keu.staff'],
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
            'roles' => [],
            'entry' => '/sarpras',
            'permissions' => ['sarpras.aset.view', 'sarpras.aset.create', 'sarpras.peminjaman.approve'],
        ],

        'kontroling' => [
            'name' => 'Kontroling',
            'description' => 'Tugas, tindak lanjut, pemantauan proses, dan laporan',
            'icon' => 'bi-graph-up',
            'enabled' => true,
            'guard' => 'internal',
            'public' => false,
            'roles' => [],
            'entry' => '/kontroling',
            'permissions' => ['kontroling.view', 'kontroling.tindaklanjut'],
        ],

        'cpanel' => [
            'name' => 'Control Panel',
            'description' => 'Dashboard administrator, manajemen akun, dan log aktivitas seluruh modul',
            'icon' => 'bi-sliders',
            'enabled' => true,
            'guard' => 'internal',
            'public' => false,
            'roles' => ['superadmin'],
            'entry' => '/cpanel',
            'permissions' => ['cpanel.view', 'cpanel.users.manage', 'cpanel.audit.view'],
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
            'connected_module' => 'sarpras',
            'roles' => [],
            'entry' => '/aduan',
            'permissions' => [],
        ],
    ],
];
