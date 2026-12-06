# ADR 0005: Koneksi DSB disimpan di basis data, bukan `.env`

- **Status:** Approved
- **Tanggal:** 2026-11-28
- **Pemutus:** standar ekosistem (Bagian A `INTEGRASI.md`), dipakai di POR pada POR-01

## Konteks

Token API DSB bisa diganti atau dipulihkan sewaktu-waktu. Mengubah `.env` memerlukan akses server dan restart. Aturan ekosistem melarang `.env` baru untuk integrasi, dan token tidak boleh tampil atau dikirim.

## Opsi

1. Variabel `.env` untuk URL dan token DSB.
2. Tabel `api_connections` dengan token terenkripsi, diatur dari menu admin Integrasi.

## Keputusan

Opsi 2. `ApiConnections::koneksi('pusbin')` mengambil baris aktif; tidak ada cadangan `.env`. Token memakai cast terenkripsi Laravel dan tidak pernah ditampilkan di tampilan. Setiap panggilan keluar dicatat di `api_request_logs` (metode, jalur, status, durasi) tanpa token dan tanpa isi. Izin mengelola: `kelola-integrasi`; izin melihat status: `lihat-status-integrasi`.

Catatan keamanan: kunci enkripsi aplikasi (`APP_KEY`) melindungi token. Detail penyimpanan dan rotasi: dokumen internal.

## Konsekuensi

- Admin yang berizin dapat mengganti token tanpa akses server.
- Kehilangan `APP_KEY` berarti token tidak terbaca dan harus dimasukkan ulang.
- Variabel lain yang bukan integrasi DSB (SIASN, MyASN, AI, reCAPTCHA) tetap lewat `.env`; ini bukan bagian keputusan ini. Pemindahan pengaturan MyASN ke konsol masih pertanyaan terbuka di `INTEGRASI.md` C3.
