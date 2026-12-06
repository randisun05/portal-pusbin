# ADR 0006: Klasifikasi galat DSB: sementara versus permanen

- **Status:** Approved
- **Tanggal:** 2026-11-30 (T-18 dan T-19)
- **Pemutus:** pengguna, lewat sesi induk (T-19: "401/403 sementara")

## Konteks

DSB mengembalikan berbagai status. Memperlakukan semua galat sebagai permanen membuat kiriman sah hilang ketika token sedang diganti. Memperlakukan semuanya sementara membuat kiriman yang selalu ditolak berputar tanpa akhir.

## Opsi

1. Semua non-2xx dicoba ulang.
2. Semua 4xx permanen.
3. Pisahkan: jaringan, 5xx, 429, 401, 403 sementara; 404, 409, 422 permanen atau dilaporkan per item.

## Keputusan

Opsi 3, diterapkan di `PusbinClient::panggil` dan `Outbox::kirim`:
- Sementara (`PusbinTidakTersedia`): koneksi putus, 5xx, 429 (menghormati `Retry-After`), 401, 403. Baris outbox dijadwal ulang bertahap sampai batas percobaan. 401/403 sementara karena token atau izin bisa sedang diganti di DSB (keputusan pengguna T-19).
- Permanen (`PusbinKonfigurasiException`): 404, 409 (konflik kunci idempoten, T-18), dan status lain yang tidak dikenal. Baris menjadi `ditolak`; "Kirim ulang" memberi kunci baru.
- 422 atau `rejected > 0`: bukan exception; dilaporkan per item di `HasilKirim::$galat`, status baris `sebagian`.
- Koneksi belum diatur atau nonaktif: baris dibiarkan `menunggu`, bukan ditolak, dan terkirim sendiri setelah koneksi diatur.

## Konsekuensi

- Penggantian token tidak menghilangkan data; kiriman menunggu.
- Galat permanen terlihat di halaman Status Integrasi sebagai "Perlu tindakan".
- Perubahan klasifikasi harus lewat ADR baru dan pembaruan tes `IntegrasiPusbinTest`.
