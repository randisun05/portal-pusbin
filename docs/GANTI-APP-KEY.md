# Mengganti APP_KEY dan sandi email

`APP_KEY` dan sandi email pernah tersimpan di berkas `.envgit` di repo publik. Menghapus berkasnya tidak cukup: nilainya masih ada di riwayat git. Yang menghentikan risikonya adalah mengganti keduanya.

Kerjakan di tiap tempat Portal terpasang (server, laptop), dengan kode yang sudah memuat perintah `kunci:enkripsi-ulang`. Jangan pernah menempel nilai kunci di chat, tiket, atau commit.

## Sandi email

1. Ganti sandi di penyedia email. Untuk Gmail, cabut App Password yang lama lalu buat yang baru.
2. Isi `MAIL_PASSWORD` di `.env` dengan yang baru.
3. Periksa riwayat masuk dan folder terkirim akun itu untuk kegiatan yang tidak dikenal.

## APP_KEY

Akibatnya bagi pengguna: semua orang keluar dari sesi dan perlu login lagi. Password akun tidak berubah.

1. Cadangkan basis data dan berkas `.env`.
2. Jalankan `php artisan down`. Hentikan `queue:work` dan penjadwal.
3. Jalankan `php artisan key:generate --show`. Perintah ini hanya menampilkan kunci baru, tidak mengubah apa pun.
4. Di `.env`, pindahkan kunci lama ke `APP_PREVIOUS_KEYS` dan isi `APP_KEY` dengan yang baru:

   ```
   APP_KEY=base64:kunci-baru
   APP_PREVIOUS_KEYS=base64:kunci-lama
   ```

5. Jalankan `php artisan optimize:clear`, lalu `php artisan kunci:enkripsi-ulang`. Bila ada yang tidak terbaca, tidak ada data yang diubah; periksa lagi kunci lamanya.
6. **Hapus baris `APP_PREVIOUS_KEYS`** dari `.env`. Selama masih ada, kunci yang bocor tetap diterima.
7. Jalankan `php artisan optimize:clear`, lalu `php artisan kunci:enkripsi-ulang --periksa`. Hasilnya harus "Semua ... data memakai kunci sekarang".
8. Jalankan `php artisan up`, lalu nyalakan lagi `queue:work` dan penjadwal.
9. Coba login dengan 2FA, lalu klik Uji sambungan di Status Integrasi.

Bila gagal di tengah jalan, kembalikan `.env` dan basis data dari cadangan langkah 1, lalu jalankan `php artisan optimize:clear`. Setelah semuanya beres, simpan cadangan itu di tempat aman atau hapus, karena memuat kunci lama.

Jangan menjalankan `php artisan key:generate` tanpa `--show` di server yang sudah dipakai: kunci lama langsung tertimpa, dan token Dashboard serta 2FA tidak terbaca lagi.
