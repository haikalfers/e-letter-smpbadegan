<?php

return [
    'admin' => [
        'Utama' => [
            'admin.dashboard' => ['Dashboard', 'layout-dashboard'],
            'requests.index' => ['Pengajuan', 'inbox'],
        ],
        'Persuratan' => [
            'types.index' => ['Jenis Surat', 'files'],
            'archive' => ['Arsip Surat Terbit', 'archive'],
            'incoming.index' => ['Surat Masuk', 'mail-open'],
            'outgoing.index' => ['Surat Keluar', 'send'],
            'reports' => ['Rekap Laporan', 'chart-column'],
        ],
        'Administrasi' => [
            'users.index' => ['Pengguna', 'users'],
            'settings' => ['Pengaturan', 'settings'],
            'activity' => ['Log Aktivitas', 'history'],
        ],
    ],
    'requester' => [
        'Utama' => [
            'home' => ['Beranda', 'layout-dashboard'],
            'requests.create' => ['Ajukan Surat', 'send'],
            'requests.index' => ['Riwayat', 'history'],
        ],
    ],
];
