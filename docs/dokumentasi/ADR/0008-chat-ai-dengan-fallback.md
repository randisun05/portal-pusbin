# ADR 0008: Chat AI opsional dengan fallback tanpa AI

- **Status:** Proposed. Mencatat kondisi kode yang ada; tiga risiko di bawah memerlukan keputusan pengguna.
- **Tanggal:** 2026-12-06
- **Pemutus:** perlu keputusan pengguna

## Konteks

Pengunjung dapat bertanya lewat chat. Jawaban dihasilkan penyedia AI eksternal (Claude atau Gemini) berbekal FAQ, basis pengetahuan aktif, dan dokumen repository JDIH sebagai konteks. Chat harus tetap berguna ketika AI mati atau kunci kosong.

## Opsi

1. Tanpa AI, hanya pencarian FAQ.
2. AI wajib untuk semua jawaban.
3. AI opsional dengan fallback ke pencarian FAQ; admin memilih penyedia.

## Keputusan (kondisi kode saat ini, **[FAKTA]**)

Opsi 3. `FaqController::ask` memilih penyedia dari `PengaturanChat::current()->provider`; layanan mengembalikan `null` bila kunci kosong atau pemanggilan gagal; controller mengembalikan `{"answer": null}` dan widget chat di peramban jatuh ke pencarian kata kunci pada FAQ dan basis pengetahuan yang sudah dimuat di halaman (`chat-widget.blade.php`). Batas 12 permintaan per menit per IP. Maksimal 512 token keluaran. Gemini mendukung sampai 5 kunci bergantian (`GeminiKeyPool`, anggaran 25 detik total, 15 detik per percobaan).

## Risiko terbuka (perlu keputusan pengguna)

1. **Konteks dikirim ke pihak luar.** Konteks mencakup SEMUA dokumen Repository tanpa filter status terbit (`Jdihjfk::select(...)->get()` di `FaqController`; komentar `AiChatService` menyebut "baik yang dipublikasikan maupun yang internal"). Dokumen internal terkirim ke layanan AI publik, padahal aturan ekosistem melarang data pribadi dan bank soal dikirim ke layanan AI publik. Usul: batasi ke dokumen terbit.
2. **Pertanyaan pengunjung dikirim apa adanya.** Tidak ada penyaringan NIP, nama, atau surel di dalam pertanyaan sebelum dikirim. Usul: saring pola NIP 18 digit dan alamat surel.
3. **Model dan prompt tertanam di kode.** Model Claude ditulis langsung di `AiChatService` dan prompt sistem diduplikasi di dua kelas. Usul: pindahkan ke satu tempat yang bisa diatur dan tercatat.

## Konsekuensi

- Chat tetap berfungsi tanpa AI.
- Selama risiko 1 dan 2 belum diputuskan, pengelola harus sadar bahwa isi konteks dan pertanyaan meninggalkan POR.
- Lihat `AI_ENGINE_SPEC.md` untuk rincian.
