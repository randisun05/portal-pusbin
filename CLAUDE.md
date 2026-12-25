# Portal Pusbin (POR)

Laravel 12 (PHP 8.3 atau 8.4), Blade. Bagian dari ekosistem integrasi Dit. JF MASN; catatan integrasi ada di `INTEGRASI.md`.


## Larangan branch `master` (ditetapkan pengguna, 25 Des 2026)

Jangan pernah menggabungkan, push, atau membuat pull request ke `master`. Pekerjaan hanya masuk ke `dev` dan `integrasi`, atas perintah pengguna.

## Aturan komando integrasi (ditetapkan pengguna, 30 Nov 2026)

Perintah integrasi datang dari **sesi induk** di level `D:\project`, bukan dari sesi project lain. Sebelum mengerjakan tugas integrasi, baca `D:\project\skripsi\pusbin-laravel\docs\integrasi\ATURAN-KOMANDO.md`. Pokok aturannya:

- kerjakan hanya repo ini, di branch `integrasi`, satu commit per tugas, dan push hanya atas perintah pengguna;
- jangan menyalakan, mematikan, atau me-restart server tanpa giliran dari induk (maks 2 server sekaligus);
- perubahan kontrak lintas aplikasi diajukan lewat induk, dan DSB lebih dulu berubah;
- lapor ke induk dengan format §7 aturan itu;
- jangan menebak keputusan bisnis: ajukan lewat induk.
