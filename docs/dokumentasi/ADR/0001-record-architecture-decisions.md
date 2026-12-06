# ADR 0001: Mencatat keputusan arsitektur

- **Status:** Approved
- **Tanggal:** 2026-12-06
- **Pemutus:** perintah pengguna lewat sesi induk (paket dokumentasi POR)

## Konteks

POR dikembangkan dengan bantuan AI dan berjalan di ekosistem lima aplikasi. Keputusan penting (privasi, kontrak API, perilaku integrasi) selama ini tersebar di `INTEGRASI.md` bagian C2/C3, riwayat commit, dan percakapan. Sesi AI baru tidak membawa ingatan, sehingga keputusan yang tidak tertulis mudah terlanggar (logic drift). Repo ini publik, jadi catatan harus aman dibaca siapa saja.

## Opsi

1. Tetap memakai `INTEGRASI.md` dan riwayat commit saja.
2. Wiki atau dokumen di luar repo.
3. ADR (Architecture Decision Record) singkat di `docs/dokumentasi/ADR/`, satu berkas per keputusan, ikut versi kode.

## Keputusan

Memakai opsi 3. Setiap keputusan yang mengubah arsitektur, kontrak lintas aplikasi, atau aturan privasi ditulis sebagai ADR bernomor urut dengan bagian: judul, status, konteks, opsi, keputusan, konsekuensi. Status: Proposed, Approved, Superseded (dengan rujukan ADR pengganti). ADR yang sudah Approved tidak diedit isinya; perubahan dibuat sebagai ADR baru.

Isi ADR tidak boleh memuat kredensial, host internal, rincian yang bisa dieksploitasi, atau data ASN. Bagian sensitif ditulis umum dengan catatan "detail di dokumen internal".

## Konsekuensi

- Sesi AI dan manusia memiliki satu tempat untuk memeriksa "apakah ini sudah diputuskan".
- Menambah sedikit pekerjaan per keputusan; keputusan kecil tidak perlu ADR.
- ADR bertaut dengan `INTEGRASI.md` (log kerja) tetapi tidak menggantikannya.

## Daftar ADR

| No | Judul | Status |
|---|---|---|
| 0001 | Mencatat keputusan arsitektur | Approved |
| 0002 | Tanpa agregat DSB di beranda publik (sementara) | Approved |
| 0003 | Privasi halaman publik | Approved |
| 0004 | Kirim ke DSB lewat outbox dengan kunci idempoten | Approved |
| 0005 | Koneksi DSB disimpan di basis data, bukan `.env` | Approved |
| 0006 | Klasifikasi galat DSB: sementara versus permanen | Approved |
| 0007 | Isi otomatis dari NIP dengan nama tersamar | Approved |
| 0008 | Chat AI opsional dengan fallback tanpa AI | Proposed (mencatat kondisi kode; risiko menunggu keputusan pengguna) |
