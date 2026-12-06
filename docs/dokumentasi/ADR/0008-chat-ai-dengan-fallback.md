# ADR 0008: Chat AI opsional dengan fallback tanpa AI

- **Status:** Accepted. Tiga risiko di bawah disetujui pengguna untuk diperbaiki (perintah induk 2026-12-06) dan sudah diterapkan di kode.
- **Tanggal:** 2026-12-06
- **Pemutus:** pengguna

## Konteks

Pengunjung dapat bertanya lewat chat. Jawaban dihasilkan penyedia AI eksternal (Claude atau Gemini) berbekal FAQ, basis pengetahuan aktif, dan dokumen repository JDIH sebagai konteks. Chat harus tetap berguna ketika AI mati atau kunci kosong.

## Opsi

1. Tanpa AI, hanya pencarian FAQ.
2. AI wajib untuk semua jawaban.
3. AI opsional dengan fallback ke pencarian FAQ; admin memilih penyedia.

## Keputusan (kondisi kode saat ini, **[FAKTA]**)

Opsi 3. `FaqController::ask` memilih penyedia dari `PengaturanChat::current()->provider`; layanan mengembalikan `null` bila kunci kosong atau pemanggilan gagal; controller mengembalikan `{"answer": null}` dan widget chat di peramban jatuh ke pencarian kata kunci pada FAQ dan basis pengetahuan yang sudah dimuat di halaman (`chat-widget.blade.php`). Batas 12 permintaan per menit per IP. Maksimal 512 token keluaran. Gemini mendukung sampai 5 kunci bergantian (`GeminiKeyPool`, anggaran 25 detik total, 15 detik per percobaan).

## Risiko (semua ditangani 2026-12-06)

Penanganan: (1) hanya dokumen `published` masuk konteks; (2) NIP 18 digit, nomor HP Indonesia (+62/62/08), dan surel disamarkan pada pertanyaan dan jawaban, widget memberi peringatan; nama tidak disaring atas keputusan pengguna 2026-12-06 (cukup peringatan); (3) prompt, batas token, dan nama model ada di `app/Services/Chat/KonteksChat.php`, model Claude dapat diatur lewat `ANTHROPIC_MODEL`; tambahan: server mencoba penyedia lain bila penyedia utama gagal. Teks asli risiko:

1. **Konteks dikirim ke pihak luar.** Konteks mencakup SEMUA dokumen Repository tanpa filter status terbit (`Jdihjfk::select(...)->get()` di `FaqController`; komentar `AiChatService` menyebut "baik yang dipublikasikan maupun yang internal"). Dokumen internal terkirim ke layanan AI publik, padahal aturan ekosistem melarang data pribadi dan bank soal dikirim ke layanan AI publik. Usul: batasi ke dokumen terbit.
2. **Pertanyaan pengunjung dikirim apa adanya.** Tidak ada penyaringan NIP, nama, atau surel di dalam pertanyaan sebelum dikirim. Usul: saring pola NIP 18 digit dan alamat surel.
3. **Model dan prompt tertanam di kode.** Model Claude ditulis langsung di `AiChatService` dan prompt sistem diduplikasi di dua kelas. Usul: pindahkan ke satu tempat yang bisa diatur dan tercatat.

## Konsekuensi

- Chat tetap berfungsi tanpa AI.
- Selama risiko 1 dan 2 belum diputuskan, pengelola harus sadar bahwa isi konteks dan pertanyaan meninggalkan POR.
- Lihat `AI_ENGINE_SPEC.md` untuk rincian.
