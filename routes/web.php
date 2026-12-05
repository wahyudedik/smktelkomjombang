<?php

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| File ini hanya berisi pemuatan modul route. Definisi route dipisah per
| domain di routes/modules/ agar mudah dirawat. URImethod/name/middleware
| tidak berubah — hanya lokasi definisinya.
|
| URUTAN PENTING: modul dimuat dalam urutan yang sama dengan urutan
| registrasi route sebelumnya di file monolit, karena urutan registrasi
| mempengaruhi pemilihan route saat ada wildcard/duplikasi URI.
|
*/

require __DIR__ . '/modules/public.php';
require __DIR__ . '/modules/api-webhooks.php';
require __DIR__ . '/modules/letters.php';
require __DIR__ . '/modules/attendance.php';
require __DIR__ . '/modules/admin-core.php';
require __DIR__ . '/modules/students.php';
require __DIR__ . '/modules/academic.php';
require __DIR__ . '/modules/osis.php';
require __DIR__ . '/modules/content.php';

require __DIR__ . '/auth.php';
