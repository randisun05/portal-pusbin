# ADR 0004: Kirim ke DSB lewat outbox dengan kunci idempoten

- **Status:** Approved
- **Tanggal:** 2026-11-28 (Paket Integrasi v2, standar A4 dan A6 di `INTEGRASI.md`)
- **Pemutus:** standar ekosistem dari sesi induk; diterapkan di POR pada POR-01

## Konteks

POR mengirim data layanan ke DSB melalui jaringan yang bisa gagal. Pengguna publik tidak boleh menunggu atau melihat galat DSB. Kiriman ganda tidak boleh menggandakan data di DSB. Setiap kiriman keluar harus ada jejaknya dan bisa dikirim ulang.

## Opsi

1. Kirim sinkron di dalam request pengguna.
2. Antrean Laravel penuh (worker permanen).
3. Tabel outbox sendiri, dikirim oleh perintah terjadwal, dengan `Idempotency-Key` per baris.

## Keputusan

Opsi 3. Sumber dataset (`app/Integrasi/Sumber`) mengambil perubahan sejak kursor `updated_at|id`, `Outbox::antrekan` menyimpannya sebagai baris `integrasi_outbox` (maksimal 500 item), `integrasi:kirim` mengirim tiap menit. Kunci idempoten dari kode dataset + hash isi; kunci panjang diringkas (awalan + `~` + 16 heksa sha256) agar muat 100 karakter dan tidak bertabrakan. Gagal sementara dijadwal ulang 1, 5, 15, 30, 60, 120, 240, 480 menit, maksimal 9 percobaan, lalu menunggu kirim ulang dari konsol. `versi` item = stempel waktu agar DSB menerima versi lebih besar dan mengabaikan yang sama.

## Konsekuensi

- Halaman publik tidak terpengaruh DSB mati.
- Kiriman aman diulang; baris `ditolak`/`sebagian` diberi kunci baru saat "Kirim ulang" supaya DSB tidak sekadar me-replay jawaban lama.
- Perubahan kontrak payload mewajibkan menaikkan versi kontrak dan migrasi yang mengosongkan kursor dataset (contoh: migrasi 2026-12-05 untuk `peserta-pembinaan`).
- Perlu perintah terjadwal berjalan (cron `schedule:run`); jika tidak, antrean menumpuk (lihat `DEPLOYMENT_OPS.md`).
