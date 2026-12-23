<?php
/**
 * Konfigurasi bawaan CarFit (cocok untuk XAMPP/LAMPP: user root tanpa sandi).
 * Jangan edit file ini untuk sandi asli. Salin config.local.example.php
 * menjadi config/config.local.php dan ubah di sana (nilainya menimpa file ini).
 */
return [
    'db' => [
        // 127.0.0.1 (bukan "localhost") memaksa koneksi TCP, sehingga tidak
        // bergantung pada lokasi socket MySQL milik LAMPP.
        'host'    => '127.0.0.1',
        'port'    => 3306,
        'name'    => 'carfit',
        'user'    => 'root',
        'pass'    => '',
        'charset' => 'utf8mb4',
    ],
    'timezone'     => 'Asia/Jakarta',
    'session_name' => 'CARFITSESS',
    // null = dideteksi otomatis dari lokasi folder di htdocs (mis. "/carfit").
    'base_url'     => null,
    // true hanya saat pengembangan: menampilkan detail error.
    'debug'        => false,
    'upload' => [
        'max_bytes' => 2 * 1024 * 1024,
    ],
];
