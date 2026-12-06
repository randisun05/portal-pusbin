# AI_CODE_AUDIT_CHECKLIST — Daftar periksa sebelum merge

Dipakai untuk setiap perubahan, terutama yang ditulis atau dibantu AI. Tujuannya menjaga kendali manusia: tidak ada kode yang digabung tanpa ditinjau oleh orang yang paham maksudnya. Centang semua butir yang relevan; butir yang dilewati ditulis alasannya di deskripsi commit atau PR.

Aturan kerja yang melengkapi: `.clauderules`, `CLAUDE.md`, `MODULE_MAP.md`.

## A. Kendali manusia dan proses

- [ ] Perubahan sesuai tugas yang diperintahkan (bukan perluasan lingkup diam-diam).
- [ ] Satu commit per tugas, pesan commit menjelaskan alasan, bukan hanya apa.
- [ ] Tidak ada push, perubahan server, atau penjalanan migrasi ke data nyata tanpa perintah pengguna.
- [ ] Keputusan bisnis tidak ditebak; bila ada keraguan, diajukan lewat induk dan dicatat di `INTEGRASI.md` C3.
- [ ] Penulis perubahan dapat menjelaskan setiap baris yang berubah. Keluaran AI yang tidak dipahami tidak digabung.
- [ ] Tidak ada dependensi baru (composer/npm) tanpa izin.
- [ ] Paket Integrasi (`app/Services/Pusbin`) hanya diubah bila memang tugasnya, dan sinkron dengan DSB.

## B. Kerahasiaan dan data pribadi (repo publik)

- [ ] Tidak ada token, kata sandi, kunci API, host internal, alamat IP, atau URL internal di kode, tes, komentar, dokumen, dan pesan commit.
- [ ] Tidak ada NIP, nama, surel, nomor HP, atau isi konsultasi asli. Data uji memakai NIP tiruan.
- [ ] Tidak ada tangkapan layar atau berkas contoh berisi data ASN asli.
- [ ] Log tidak berisi NIP, token, atau isi kiriman. Periksa setiap `Log::` dan `catat()` yang baru.
- [ ] Halaman publik hanya agregat; NIP 4 digit akhir (`mask_nip_publik`), nama tersamar (ADR 0003).
- [ ] Tidak ada data pribadi, bank soal, atau dokumen internal yang dikirim ke layanan AI publik (lihat `AI_ENGINE_SPEC.md`).
- [ ] Tidak ada `.env` baru untuk integrasi DSB (ADR 0005).

## C. Keamanan (OWASP Top 10, disesuaikan untuk Laravel)

- [ ] **A01 Kontrol akses:** rute admin memakai `auth` dan `permission:*`; rute baru tidak terbuka tanpa sengaja; tidak ada IDOR (model diikat ke pengguna/izin yang berhak).
- [ ] **A02 Kriptografi:** token memakai cast `encrypted`; kata sandi di-hash; tidak ada kriptografi buatan sendiri.
- [ ] **A03 Injeksi:** tidak ada `DB::raw`/`whereRaw`/`orderByRaw` dengan input tanpa binding; pola `LIKE` meloloskan `%` dan `_`; `{!! !!}` hanya untuk HTML yang sudah disaring `HtmlSanitizer`.
- [ ] **A04 Desain tidak aman:** input publik punya pembatas laju (`throttle`), honeypot/reCAPTCHA bila relevan; pencarian tiket/NIP tidak bisa ditebak beruntun.
- [ ] **A05 Salah konfigurasi:** `APP_DEBUG` mati di produksi; header keamanan (`SecurityHeaders`) tidak dilemahkan; CORS tidak dilonggarkan tanpa alasan.
- [ ] **A06 Komponen rentan:** versi paket tidak diturunkan; `composer audit` dijalankan bila tersedia.
- [ ] **A07 Autentikasi:** login, 2FA, dan SSO tidak dilonggarkan; kode 2FA dan kata sandi tidak dilog; sesi di-regenerasi saat login.
- [ ] **A08 Integritas:** unggahan berkas dibatasi jenis dan ukuran (`mimes`, `max`), disimpan di luar akar publik bila sensitif; payload DSB divalidasi sebelum dipakai.
- [ ] **A09 Pencatatan:** perubahan admin tercatat (`Auditable`); galat penting dilog tanpa data pribadi.
- [ ] **A10 SSRF:** tidak ada pemanggilan HTTP ke URL yang diberikan pengguna; alamat DSB hanya dari `api_connections`.
- [ ] CSRF aktif untuk semua POST/PUT/DELETE web; pengecualian harus beralasan.
- [ ] Pesan galat untuk publik umum, tanpa jalur server, SQL, atau isi respons pihak luar.

## D. Kebenaran dan logic drift

- [ ] Perilaku sesuai ADR dan `FEATURE_SPEC.md`. Bila perilaku sengaja berubah, ADR baru dan spesifikasi diperbarui pada commit yang sama.
- [ ] Kontrak payload ke DSB tidak berubah diam-diam: konstanta versi kontrak naik, migrasi kirim ulang ada, `API_SPECIFICATION.md` diperbarui; DSB berubah lebih dulu.
- [ ] Klasifikasi galat DSB (sementara/permanen) tidak berubah (ADR 0006).
- [ ] Logika yang sama tidak ditulis di dua tempat (prompt AI ganda, validasi NIP ganda); bila terpaksa, diberi catatan dan dicatat di `MODULE_MAP.md`.
- [ ] Kasus tepi diuji: kosong, null, tanggal lintas tahun, NIP bukan 18 digit, DSB mati/timeout, kuota/izin habis.
- [ ] Zona waktu dan format tanggal konsisten (ISO 8601 ke DSB).
- [ ] Migrasi: baru (bukan mengubah yang lama), ada `down()`, tidak menghapus data tanpa persetujuan, bisa diulang (`.clauderules` bagian 6).

## E. Performa

- [ ] Tidak ada N+1: relasi dimuat dengan `with()`; daftar besar dipaginasi.
- [ ] Pekerjaan berat atau panggilan luar tidak berjalan di dalam request pengguna (pakai outbox, jadwal, atau cache). Panggilan luar punya timeout.
- [ ] Hasil DSB yang jarang berubah di-cache dengan kunci yang jelas; tidak ada cache yang menyimpan data pribadi.
- [ ] Query baru yang menyaring/mengurutkan punya indeks yang sesuai; migrasi indeks pada tabel besar dipertimbangkan.
- [ ] Ekspor dan baca bertahap memakai `chunk`/`cursor`, bukan memuat semua baris ke memori.
- [ ] Perulangan tidak menyimpan koleksi besar tanpa batas (kursor dan batas 500 dihormati).

## F. Kode mati dan berulang

- [ ] Tidak ada kode, rute, view, atau berkas yang tidak dipakai ditambahkan. Cari rujukan sebelum menghapus; penghapusan berkas lama butuh persetujuan.
- [ ] Tidak ada salinan berkas "sementara", `*_old`, `*_copy`, atau berkas kosong. Tinjau temuan di `MODULE_MAP.md` bagian 4.
- [ ] Impor yang tidak terpakai dihapus.
- [ ] Komentar `TODO`/`FIXME` baru punya pemilik dan alasan.
- [ ] Fungsi baru dicek terhadap `app/helpers.php` dan `app/Services` agar tidak menduplikasi yang ada.
- [ ] Modul baru dicatat di `MODULE_MAP.md`.

## G. Tes dan bukti

- [ ] Tes baru untuk perilaku baru; tes lama tidak dilonggarkan untuk membuat lolos.
- [ ] Seluruh suite hijau: `php -d memory_limit=1G vendor/bin/phpunit`. Jumlah hasil dicatat di laporan (contoh: "360/360").
- [ ] Hanya satu proses berat dijalankan pada satu waktu (memori terbatas).
- [ ] Bila fitur melibatkan tampilan atau JS, uji peramban dilakukan atau secara jujur ditulis "belum diuji di peramban".
- [ ] Hal yang bergantung pada DSB nyata ditandai "diuji dengan data tiruan" sampai ada uji sungguhan.

## H. Dokumentasi dan pelaporan

- [ ] `CHANGELOG.md` diperbarui di bagian Unreleased (Added/Changed/Deprecated/Removed/Fixed/Security).
- [ ] `INTEGRASI.md` C2 diisi untuk tugas integrasi; pertanyaan terbuka masuk C3.
- [ ] Laporan ke induk memakai format §7: kode tugas, status, commit, tes, yang diubah, uji (ID | skenario | harapan | aktual | status), keputusan yang dibutuhkan, server/data yang disentuh.
- [ ] Fakta dan asumsi dipisahkan; yang belum diketahui ditulis "perlu dilengkapi tim", bukan dikarang.

## I. Tinjauan khusus perubahan fitur AI

- [ ] Data apa saja yang masuk ke prompt? Tidak ada data pribadi atau dokumen internal.
- [ ] Ada fallback tanpa AI dan batas waktu panggilan.
- [ ] Model, prompt, dan batas token ada di satu tempat yang tercatat.
- [ ] Keluaran AI tidak dipakai untuk memutuskan hak atau status seseorang.
- [ ] Kunci API hanya di `.env`; tidak ada di kode, tes, atau log.
