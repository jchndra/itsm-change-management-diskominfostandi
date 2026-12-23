<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Batas Jumlah Super Admin
    |--------------------------------------------------------------------------
    |
    | Jumlah maksimal akun Super Admin yang boleh ada. Batas ini dijaga oleh
    | perintah artisan paraf:create-superadmin agar pembuatan akun Super Admin
    | tetap terkendali.
    |
    */

    'max_super_admins' => 3,

    /*
    |--------------------------------------------------------------------------
    | Batas Tidak Aktif Sesi Super Admin
    |--------------------------------------------------------------------------
    |
    | Lama waktu (menit) sesi Super Admin dibiarkan tanpa aktivitas sebelum
    | dipaksa keluar. Nilai ini tidak mengubah SESSION_LIFETIME global.
    |
    */

    'super_admin_idle_minutes' => 30,

    /*
    |--------------------------------------------------------------------------
    | Ambang Akun Dorman
    |--------------------------------------------------------------------------
    |
    | Akun aktif yang tidak pernah login atau tidak login lagi selama jumlah
    | hari ini dianggap dorman pada dashboard pemantauan.
    |
    */

    'dormant_days' => 60,

    /*
    |--------------------------------------------------------------------------
    | Panjang Kata Sandi Sementara
    |--------------------------------------------------------------------------
    |
    | Panjang kata sandi sementara yang dibuat saat Super Admin membuat akun
    | baru atau mereset kata sandi pengguna.
    |
    */

    'temporary_password_length' => 12,

    /*
    |--------------------------------------------------------------------------
    | Panjang Minimal Kata Sandi Baru
    |--------------------------------------------------------------------------
    |
    | Panjang minimal kata sandi yang wajib dipenuhi pengguna saat mengganti
    | kata sandi melalui halaman Profil. Nilai ini juga diteruskan ke tampilan.
    |
    */

    'password_min_length' => 12,

];
