---
kode: Portal Pusbin
berkas: Dokumen-Perancangan-Teknis-Portal
versi: Versi 1.0  |  26 Desember 2026
judul: Dokumen Perancangan Teknis Portal Pusbin
sub: Alur proses dari awal sampai akhir: teknologi, masukan, validasi, dan keluaran di setiap langkah
---

# 1. Tentang dokumen ini

Dokumen ini menjelaskan cara kerja Portal Pusbin dari dalam. Portal adalah pintu layanan pembinaan: informasi, pendaftaran kegiatan, presensi, sertifikat, konsultasi, dan survei.

Dokumen seperti ini disebut **Dokumen Perancangan Teknis** (Technical Design Document). Uraian per langkahnya memakai pola **IPO** (Input, Process, Output).

<!-- lebar: 26,74 -->
| Hal | Isi |
|---|---|
| Aplikasi | Portal Pusbin: layanan pendukung pembinaan JF Manajemen ASN |
| Pembaca | Tim pengembang, pengelola server, penguji, dan penilai sistem |
| Sumber isi | Kode pada branch `integrasi` (sampai POR-M17), dibaca langsung |
| Contoh data | Semua contoh memakai data tiruan |

> Cara membaca: Bagian 3 cukup untuk memahami alur. Bagian 4 dipakai saat perlu rincian satu langkah. Hal yang belum pasti dikumpulkan di bagian 9.

[DAFTAR ISI]

# 2. Teknologi yang digunakan

![Lapisan teknologi Portal](gambar/lapis.png "100")

<!-- lebar: 27,18,55 -->
**Tabel. Teknologi, versi, dan kegunaannya**
| Teknologi | Versi | Dipakai untuk |
|---|---|---|
| PHP dan Laravel | 8.3 dan 12.78 | Kerangka utama: rute, aturan akses, basis data, antrean, jadwal |
| Blade | bagian Laravel | Membuat halaman di server |
| Bootstrap dan Sass | 5.2 | Tampilan halaman |
| Vite | 3 | Menyusun berkas CSS dan JavaScript |
| MySQL atau MariaDB | sesuai pengaturan | Menyimpan semua data |
| Laravel UI dan Sanctum | 4.6 dan 4.5 | Login admin dan token API |
| google2fa | 8.0 | Verifikasi dua langkah admin |
| endroid/qr-code | 6.0 | Kode QR presensi dan sertifikat |
| dompdf | 3.1 | Sertifikat dan notula PDF |
| Maatwebsite Excel | 3.1 | Unduhan data Excel |
| HTMLPurifier | 4.19 | Membersihkan tulisan berformat dari kode berbahaya |
| Intervention Image | 3.11 | Mengolah gambar |
| Eloquent Sluggable | 12 | Alamat halaman dari judul |
| SweetAlert | 7.3 | Kotak pesan |
| SMTP | layanan surel | Pemberitahuan pendaftaran dan konsultasi |
| Anthropic SDK dan Guzzle | 0.47 dan 7.19 | Chat AI Claude dan panggilan HTTP |
| Google Gemini | layanan luar | Chat AI pengganti |

# 3. Alur dari awal sampai akhir

![Alur proses Portal](gambar/alur.png "100")

Alur utama mengikuti satu kegiatan: dibuat admin, didaftari peserta, dihadiri, dinilai, lalu diakhiri dengan sertifikat dan pengiriman data. Konsultasi, survei, dan chat berjalan sendiri dan dapat dipakai kapan saja.

<!-- lebar: 25,25,25,25 -->
**Tabel. Ringkasan masukan dan keluaran**
| Tahap | Masukan | Teknologi utama | Keluaran |
|---|---|---|---|
| Persiapan (langkah 1 dan 2) | Akun admin, data kegiatan | Laravel, 2FA | Halaman kegiatan dan QR |
| Kegiatan (3 sampai 6) | Data peserta | Blade, Validation, SMTP | Pendaftaran dan presensi |
| Sertifikat (7 sampai 9) | Peserta hadir | dompdf, QR | PDF dan halaman verifikasi |
| Layanan lain (10 sampai 12) | Pertanyaan dan jawaban | Blade, AI | Tiket, hasil survei, jawaban |
| Penyelesaian (13 dan 14) | Data berubah | Kotak keluar | Data di Dashboard |

## Contoh satu peserta

1. Peserta tiruan Siti Contoh memindai kode QR kegiatan.
2. Ia mengetik NIP. Portal menampilkan nama yang disamarkan, misalnya `Si** Co****`, untuk memastikan NIP benar.
3. Siti melengkapi email, lalu mengirim pendaftaran. Bukti dikirim ke emailnya.
4. Pada hari kegiatan, Siti mengisi presensi, penilaian 4 dari 4, dan saran.
5. Admin menerbitkan sertifikat. Siti mengunduhnya dengan NIP dan email yang sama.
6. Data kehadiran Siti dikirim ke Dashboard tanpa nama.

# 4. Rincian setiap langkah

## Langkah 1. Admin masuk

<!-- lebar: 22,78 -->
| Unsur | Rincian |
|---|---|
| **Pemicu** | Petugas membuka halaman login admin. |
| **Masukan (input)** | Email dan kata sandi, atau akun SSO SIASN. Kode enam angka bila verifikasi dua langkah aktif. |
| **Validasi** | Paling banyak 5 percobaan per menit.<br>SSO: NIP harus sudah dihubungkan ke akun admin.<br>Kode dua langkah harus sesuai waktu. |
| **Proses** | Setelah masuk, setiap menu diperiksa izinnya. Kode cadangan hanya dapat dipakai satu kali. |
| **Teknologi** | Laravel Auth, OpenID Connect dengan PKCE, google2fa. |
| **Lokasi kode** | `LoginController`, `SiasnSsoService`, `TwoFactorAuthService`, middleware `EnsurePermission` |
| **Keluaran (output)** | Sesi admin dan catatan di jejak audit. |
| **Bila gagal** | Pesan galat tampil. Menu tanpa izin dijawab 403. |
| **Lanjut ke** | Langkah 2. |

## Langkah 2. Membuat kegiatan

<!-- lebar: 22,78 -->
| Unsur | Rincian |
|---|---|
| **Pemicu** | Admin memilih Tambah Kegiatan. |
| **Masukan (input)** | Nama, jenis, waktu, tanggal selesai, moda, batas presensi, tautan, gambar, dan materi. |
| **Validasi** | Waktu mulai tidak boleh sebelum hari ini.<br>Gambar paling besar 5 MB.<br>Materi pdf, ppt, pptx, doc, atau docx paling besar 20 MB.<br>Jenis dan moda dari daftar. |
| **Proses** | Alamat halaman dibuat dari nama dan tidak berubah saat nama disunting. Tulisan berformat dibersihkan. Kode QR presensi dibuat. |
| **Teknologi** | Laravel Validation, Sluggable, HTMLPurifier, endroid/qr-code. |
| **Lokasi kode** | `AdminKegiatanController`, `HtmlSanitizer` |
| **Keluaran (output)** | Baris di `kegiatans`, halaman publik, dan gambar QR. |
| **Bila gagal** | Formulir kembali terisi dengan pesan di kolom yang salah. |
| **Lanjut ke** | Langkah 3. |

## Langkah 3. Mengisi data otomatis dari NIP

<!-- lebar: 22,78 -->
| Unsur | Rincian |
|---|---|
| **Pemicu** | Peserta mengetik NIP di formulir. |
| **Masukan (input)** | NIP. |
| **Validasi** | NIP tepat 18 angka.<br>Paling banyak 5 kali per menit dan 300 kali per hari dari satu alamat IP. |
| **Proses** | Portal bertanya ke Dashboard. Nama disamarkan sebelum dikirim ke peramban. |
| **Teknologi** | JavaScript, HTTP Client, RateLimiter. |
| **Lokasi kode** | `ProfilNip`, rute `/referensi/nip` |
| **Keluaran (output)** | Nama tersamar, instansi, dan jabatan terisi. |
| **Bila gagal** | NIP tidak ditemukan atau Dashboard mati memberi jawaban yang sama, yaitu tidak ditemukan. Peserta mengisi sendiri. |
| **Lanjut ke** | Langkah 4. |

## Langkah 4. Mendaftar kegiatan

<!-- lebar: 22,78 -->
| Unsur | Rincian |
|---|---|
| **Pemicu** | Peserta menekan Daftar. |
| **Masukan (input)** | NIP, nama, email, jabatan, instansi, dan lampiran bila diminta. |
| **Validasi** | Kegiatan masih dibuka dan kuota belum penuh.<br>Satu NIP satu pendaftaran per kegiatan.<br>Instansi dan jabatan dipilih dari daftar baku.<br>Lampiran paling besar 5 MB.<br>Kolom jebakan robot harus kosong.<br>Paling banyak 5 kiriman per menit. |
| **Proses** | Data disimpan bersama kode baku instansi dan jabatan. Lampiran disimpan di folder privat. Surel konfirmasi dikirim. |
| **Teknologi** | Laravel Validation, SMTP. reCAPTCHA tersedia, tetapi sedang dinonaktifkan. |
| **Lokasi kode** | `PublicKegiatanController`, `PesertaBaku`, `SendEmailKegiatan` |
| **Keluaran (output)** | Baris di `absensis` dan surel konfirmasi. |
| **Bila gagal** | Pendaftaran ganda ditolak dengan pesan.<br>Surel gagal: pendaftaran tetap tersimpan. |
| **Lanjut ke** | Langkah 5. |

## Langkah 5. Mengisi presensi

<!-- lebar: 22,78 -->
| Unsur | Rincian |
|---|---|
| **Pemicu** | Peserta memindai QR pada hari kegiatan. |
| **Masukan (input)** | NIP, data diri, penilaian, dan saran. |
| **Validasi** | Presensi belum ditutup.<br>Penilaian 1 sampai 4.<br>Saran paling panjang 2.000 huruf.<br>Paling banyak 5 kali per menit per NIP dan kegiatan, dengan batas longgar per alamat IP karena peserta sering memakai jaringan yang sama. |
| **Proses** | Bila sudah mendaftar, datanya dilengkapi. Bila belum, dibuat baru. |
| **Teknologi** | Laravel, RateLimiter. |
| **Lokasi kode** | `PublicAbsensiController` |
| **Keluaran (output)** | Peserta berstatus hadir. |
| **Bila gagal** | Presensi ditutup: dijawab dengan pesan dan kode 422. |
| **Lanjut ke** | Langkah 6. |

## Langkah 6. Memeriksa peserta dan rekap

<!-- lebar: 22,78 -->
| Unsur | Rincian |
|---|---|
| **Pemicu** | Admin membuka daftar peserta. |
| **Masukan (input)** | Data pendaftaran dan presensi. |
| **Validasi** | Admin harus mempunyai izin kegiatan. |
| **Proses** | Kehadiran dan penilaian direkap. Nama instansi yang belum baku dipetakan admin. |
| **Teknologi** | Laravel, Maatwebsite Excel. |
| **Lokasi kode** | `AdminKegiatanController`, menu Integrasi |
| **Keluaran (output)** | Rekap di layar dan berkas Excel. |
| **Bila gagal** | Nama yang belum dipetakan masuk daftar antrean pemetaan. |
| **Lanjut ke** | Langkah 7. |

## Langkah 7. Menerbitkan sertifikat

<!-- lebar: 22,78 -->
| Unsur | Rincian |
|---|---|
| **Pemicu** | Admin menekan Terbitkan. |
| **Masukan (input)** | Peserta dan templat sertifikat. |
| **Validasi** | Satu sertifikat per peserta per kegiatan.<br>Nomor tidak boleh sama, dijaga oleh basis data. |
| **Proses** | Nomor berikutnya diambil dari nomor terbesar ditambah satu, dengan format awalan, tahun, dan urutan. |
| **Teknologi** | Laravel, basis data. |
| **Lokasi kode** | `AdminSertifikatController`, `Sertifikat::generateNomor` |
| **Keluaran (output)** | Baris di `sertifikats`. |
| **Bila gagal** | Dua admin menerbitkan bersamaan: salah satu dapat ditolak basis data dan perlu diulang. |
| **Lanjut ke** | Langkah 8 dan 9. |

## Langkah 8. Mengunduh dan memeriksa sertifikat

<!-- lebar: 22,78 -->
| Unsur | Rincian |
|---|---|
| **Pemicu** | Peserta membuka halaman unduh, atau pihak lain memindai QR. |
| **Masukan (input)** | Unduh: NIP, email, dan kegiatan. Periksa: nomor sertifikat. |
| **Validasi** | NIP dan email harus sama dengan saat mendaftar.<br>Paling banyak 10 percobaan per menit.<br>Pesan untuk data salah dibuat sama agar tidak dapat ditebak. |
| **Proses** | PDF dibuat saat diminta dari templat, lengkap dengan QR. |
| **Teknologi** | dompdf, endroid/qr-code. |
| **Lokasi kode** | `SertifikatUnduhController`, `SertifikatVerifikasiController` |
| **Keluaran (output)** | PDF A4 mendatar, atau halaman keaslian dengan nama tersamar dan tanpa NIP. |
| **Bila gagal** | Nomor tidak dikenal: halaman menyatakan sertifikat tidak ditemukan. |
| **Lanjut ke** | Selesai bagi peserta. |

## Langkah 9. Mengirim sertifikat ke MyASN

<!-- lebar: 22,78 -->
| Unsur | Rincian |
|---|---|
| **Pemicu** | Admin mengirim, bila jalurnya diaktifkan. |
| **Masukan (input)** | Data sertifikat dan berkas PDF. |
| **Validasi** | Alamat layanan harus terisi. Bila kosong, jalur ini mati. |
| **Proses** | Data dikirim lebih dulu, kemudian berkasnya. |
| **Teknologi** | Guzzle, HTTP Client. |
| **Lokasi kode** | `JfManagementService`, `MyAsnPublisher` |
| **Keluaran (output)** | Status terkirim per sertifikat. |
| **Bila gagal** | Berkas gagal: hanya pengiriman berkas yang diulang agar data tidak ganda. |
| **Lanjut ke** | Langkah 13. |

## Langkah 10. Melayani konsultasi

<!-- lebar: 22,78 -->
| Unsur | Rincian |
|---|---|
| **Pemicu** | Pengguna mengirim pertanyaan. |
| **Masukan (input)** | NIP, nama, email, instansi, topik, uraian, dan usulan jadwal. |
| **Validasi** | Topik dari daftar.<br>Uraian paling panjang 2.000 huruf.<br>Jadwal tidak boleh sebelum hari ini. |
| **Proses** | Nomor tiket acak dibuat. Admin mengisi jadwal, petugas, tautan, dan keterangan. |
| **Teknologi** | Laravel, SMTP. |
| **Lokasi kode** | `KonsultasiController`, `Konsultasi::buatNomorTiket` |
| **Keluaran (output)** | Tiket, surel, dan status yang dapat dicek dengan nomor tiket. |
| **Bila gagal** | Nomor tiket salah: tidak ada data yang ditampilkan. |
| **Lanjut ke** | Langkah 13 setelah dijawab. |

## Langkah 11. Mengumpulkan survei dan formulir

<!-- lebar: 22,78 -->
| Unsur | Rincian |
|---|---|
| **Pemicu** | Pengguna membuka survei atau formulir. |
| **Masukan (input)** | Jawaban tiap pertanyaan. |
| **Validasi** | Semua butir survei harus dijawab dengan angka sesuai skala.<br>Satu NIP satu jawaban per survei.<br>Formulir mengikuti jenis kolom: email, angka, tanggal, pilihan, atau berkas paling besar 5 MB. |
| **Proses** | Aturan pemeriksaan disusun otomatis dari rancangan formulir. |
| **Teknologi** | Laravel Validation. |
| **Lokasi kode** | `SurveiPublicController`, `PublicFormulirController` |
| **Keluaran (output)** | Jawaban tersimpan dan rekapnya. |
| **Bila gagal** | Jawaban kurang ditolak dengan pesan per kolom. |
| **Lanjut ke** | Langkah 13 untuk survei. |

## Langkah 12. Menjawab lewat chat AI

<!-- lebar: 22,78 -->
| Unsur | Rincian |
|---|---|
| **Pemicu** | Pengunjung bertanya di jendela chat. |
| **Masukan (input)** | Pertanyaan. |
| **Validasi** | Paling panjang 500 huruf.<br>Paling banyak 12 pertanyaan per menit. |
| **Proses** | Email, NIP, dan nomor telepon disamarkan lebih dulu. Bahan jawaban hanya dari FAQ dan dokumen yang sudah terbit. |
| **Teknologi** | Claude atau Gemini. |
| **Lokasi kode** | `AiChatService`, `GeminiChatService`, `KonteksChat` |
| **Keluaran (output)** | Jawaban di jendela chat. |
| **Bila gagal** | Layanan pertama gagal: dicoba layanan kedua. Bila keduanya gagal, jawaban diambil dari FAQ. |
| **Lanjut ke** | Selesai. |

## Langkah 13. Mengirim data ke Dashboard

<!-- lebar: 22,78 -->
| Unsur | Rincian |
|---|---|
| **Pemicu** | Kegiatan, peserta, konsultasi, atau survei berubah. Diperiksa setiap menit. |
| **Masukan (input)** | Dataset `kegiatan-pembinaan`, `peserta-pembinaan`, `konsultasi`, dan `survei-kepuasan`. |
| **Validasi** | Hanya data dengan kode baku lengkap.<br>Paling banyak 500 baris per kiriman. |
| **Proses** | Data masuk kotak keluar dengan nomor versi, lalu dikirim. |
| **Teknologi** | Paket integrasi, HTTPS, token Bearer, `Idempotency-Key`. |
| **Lokasi kode** | `app/Integrasi/Sumber`, `Outbox`, `PusbinClient` |
| **Keluaran (output)** | Status kiriman dan alasan baris yang ditolak. |
| **Bila gagal** | Dicoba lagi setelah 1, 5, 15, 30, 60, 120, 240, dan 480 menit. Setelah 9 kali gagal, dicoba satu kali sehari. |
| **Lanjut ke** | Langkah 14. |

## Langkah 14. Mencocokkan dan merapikan

<!-- lebar: 22,78 -->
| Unsur | Rincian |
|---|---|
| **Pemicu** | Jadwal harian pukul 02.00 dan 03.00. |
| **Masukan (input)** | Jumlah kiriman dan log lama. |
| **Validasi** | Rentang waktu kedua sisi disamakan. |
| **Proses** | Jumlah terkirim dibandingkan dengan jumlah di Dashboard. Log lama dihapus. |
| **Teknologi** | Laravel Scheduler. |
| **Lokasi kode** | `app/Console/Kernel.php` |
| **Keluaran (output)** | Status cocok atau selisih. Ini akhir alur. |
| **Bila gagal** | Selisih ditandai untuk ditindaklanjuti admin. |
| **Lanjut ke** | Selesai. |

# 5. Layanan pendukung lain

- **Notula:** dibuat sebagai draf, lalu disahkan. Pengesahan mewajibkan pimpinan, notulis, dan isi. Setelah sah, notula terkunci sampai dibuka kembali. PDF dibuat dengan dompdf.
- **Data pribadi:** admin dapat mengunduh semua data satu NIP, atau menganonimkannya. Penganoniman meminta admin mengetik kata `ANONIMKAN`.
- **Penghitung kunjungan:** halaman publik yang dibuka dicatat. Bila pencatatan gagal, halaman tetap tampil.

# 6. Rekap validasi dan jawaban sistem

<!-- lebar: 30,38,32 -->
**Tabel. Pemeriksaan penting**
| Pemeriksaan | Aturan | Akibat bila tidak sesuai |
|---|---|---|
| NIP | Tepat 18 angka | Pesan di kolom NIP |
| Lampiran | pdf, jpg, jpeg, png, doc, atau docx, paling besar 5 MB | Unggahan ditolak |
| Pendaftaran ganda | NIP dan kegiatan yang sama | Ditolak dengan pesan |
| Kolom jebakan robot | Harus kosong | Tidak disimpan |
| Penilaian | 1 sampai 4 | Ditolak |
| Survei | Semua butir terjawab | Ditolak |
| Kiriman terlalu sering | 5 per menit untuk formulir | Dijawab 429 |
| Hak akses admin | Sesuai izin menu | Dijawab 403 |

# 7. Keamanan

- **Akun admin:** kata sandi disimpan sebagai sidik. Verifikasi dua langkah tersedia.
- **Kunci dan token:** disimpan tersandi di basis data.
- **Lampiran:** disimpan di folder privat dan hanya dapat diunduh admin yang berizin.
- **Tulisan berformat:** dibersihkan sebelum ditampilkan.
- **Halaman publik:** nama pada verifikasi sertifikat disamarkan.
- **Peramban:** aturan sumber skrip (CSP) dan HTTPS diterapkan.
- **AI:** data pribadi yang dikenali polanya disamarkan. Nama orang tidak dapat dikenali otomatis, jadi pengguna diminta tidak menulisnya.
- **Jejak audit:** tindakan admin dicatat.

# 8. Tugas otomatis

<!-- lebar: 20,42,38 -->
**Tabel. Jadwal tugas**
| Waktu | Tugas | Tujuan |
|---|---|---|
| Setiap menit | `integrasi:kirim` | Mengirim kotak keluar |
| Setiap jam | sinkron jadwal ukom | Menampilkan jadwal ujian |
| 01.30 | sinkron referensi | Menyalin kode baku |
| 01.45 dan 01.50 | normalisasi kegiatan dan peserta | Menautkan data lama ke kode baku |
| 02.00 | pangkas log | Menghapus log lama |
| 03.00 | rekonsiliasi | Mencocokkan kiriman |

Server harus menjalankan `schedule:run` setiap menit dan pekerja antrean `queue:work`.

# 9. Keterbatasan dan hal yang perlu dilengkapi

- **reCAPTCHA** sedang dinonaktifkan. Perlindungan robot mengandalkan kolom jebakan dan pembatas laju.
- **Nomor sertifikat** dijaga tetap unik oleh basis data, tetapi penerbitan bersamaan dapat gagal dan perlu diulang.
- **Chat AI** memakai layanan luar, sehingga data pribadi tidak boleh ditulis di dalamnya.
- **Masa simpan** data peserta dan lampiran perlu ditetapkan.
- **Perlu dilengkapi tim:** ukuran server, tata cara pemulihan, dan jadwal pencadangan.
