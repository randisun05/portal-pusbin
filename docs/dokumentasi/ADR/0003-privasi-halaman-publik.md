# ADR 0003: Privasi halaman publik

- **Status:** Approved
- **Tanggal:** 2026-12-03
- **Pemutus:** pengguna, lewat sesi induk ("P1 sampai P3 diperbaiki")

## Konteks

Halaman publik POR melayani pengunjung tanpa login. Audit menemukan tiga tempat yang membuka data pribadi per orang: nama dan NIP pada halaman verifikasi sertifikat, tampilan NIP pada pengecekan tiket konsultasi (mask enam awal dan empat akhir), serta lencana dan hitungan survei per NIP. ATURAN-KOMANDO melarang data ASN asli bocor dan repo ini publik.

## Opsi

1. Biarkan, mengandalkan "hanya orang yang tahu nomornya" yang bisa melihat.
2. Samarkan data pribadi di halaman publik dan sisakan tampilan lengkap hanya untuk admin.
3. Hapus fitur verifikasi dan cek tiket.

## Keputusan

Opsi 2:
- NIP di halaman publik hanya 4 digit terakhir (`mask_nip_publik`).
- Nama pada verifikasi sertifikat tersamar (`ProfilNip::samarkan`: dua huruf awal per kata, sisanya `*`), baris NIP dihapus.
- Survei publik tanpa lencana dan tanpa hitungan per NIP.
- Admin tetap memakai `mask_nip` (6 digit awal dan 4 digit akhir).
- Pengecekan tiket konsultasi sengaja dipertahankan: harus memasukkan nomor tiket persis, bukan pencarian parsial, dan NIP hanya 4 digit akhir.

## Konsekuensi

- Pengunjung tidak bisa lagi membaca nama atau NIP lengkap orang lain dari halaman publik.
- Verifikasi sertifikat tetap dapat memastikan keabsahan tanpa membuka identitas penuh.
- Tes `PrivasiPublikTest` mengunci perilaku ini; perubahan harus lewat ADR baru.
