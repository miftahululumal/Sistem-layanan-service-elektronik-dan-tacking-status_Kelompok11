<?php

/*
| Kontak & media sosial toko (ditampilkan di footer).
| Isi lewat file .env. Kosongkan yang tidak dipakai, ikonnya otomatis disembunyikan.
*/

return [
    'whatsapp' => env('CONTACT_WHATSAPP'),     // nomor WA, contoh: 6281234567890 atau 081234567890
    'instagram' => env('CONTACT_INSTAGRAM'),   // username tanpa @, contoh: tokoelektronik
    'facebook' => env('CONTACT_FACEBOOK'),     // nama halaman, contoh: tokoelektronik  (facebook.com/tokoelektronik)
    'x' => env('CONTACT_X'),                   // username tanpa @, contoh: tokoelektronik
    'email' => env('CONTACT_EMAIL'),
    'address' => env('CONTACT_ADDRESS'),
    'hours' => env('CONTACT_HOURS', 'Senin - Sabtu, 09.00 - 17.00'),
];
