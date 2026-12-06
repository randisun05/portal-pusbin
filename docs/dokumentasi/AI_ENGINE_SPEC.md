# AI_ENGINE_SPEC — Komponen AI di POR

Penanda: **[FAKTA]** dari kode, **[RISIKO]** temuan yang perlu keputusan, **[PERLU DILENGKAPI TIM]** tidak ada di repo.

## 1. Ada atau tidak

**[FAKTA]** POR **memiliki satu komponen AI**: chat asisten virtual untuk pengunjung (`POST /chat/ask`). Tidak ada komponen AI lain: tidak ada penilaian otomatis, klasifikasi data peserta, pembuatan konten, atau keputusan otomatis atas data pribadi. Pengembangan POR dibantu AI (Claude Code), tetapi itu alat kerja, bukan fitur aplikasi; aturannya ada di `.clauderules` dan `AI_CODE_AUDIT_CHECKLIST.md`.

## 2. Arsitektur chat AI

```text
Pengunjung ─► POST /chat/ask (throttle 12/menit) ─► FaqController::ask
   ├─ PengaturanChat::current()->provider = claude ─► AiChatService  ─► penyedia Claude (SDK anthropic-ai/sdk)
   └─ provider = gemini ─► GeminiChatService ─► GeminiKeyPool (1-5 kunci, bergantian) ─► penyedia Gemini (HTTP)
   Konteks (FAQ, Pengetahuan::active, Jdihjfk) ─► prompt sistem + pertanyaan pengunjung
   null (kunci kosong / gagal) ─► server mengembalikan {"answer": null}; widget chat (JS di browser)
   jatuh ke pencarian kata kunci dari FAQ dan basis pengetahuan yang sudah dimuat di halaman
```

| Hal | Nilai | Sumber |
|---|---|---|
| Penyedia | Claude (Anthropic) atau Gemini (Google), dipilih admin di menu Pengaturan Chat AI | `PengaturanChat` |
| Model Claude | `config('services.anthropic.model')` (env `ANTHROPIC_MODEL`); bila kosong, `KonteksChat::MODEL_CLAUDE_DEFAULT` | **[FAKTA]**, satu tempat di `app/Services/Chat/KonteksChat.php` |
| Model Gemini | `GEMINI_MODEL` (bawaan `gemini-2.0-flash` di `config/services.php`) | **[FAKTA]** |
| Batas keluaran | 512 token (`KonteksChat::MAX_TOKEN`, dipakai kedua penyedia) | **[FAKTA]** |
| Rotasi kunci Gemini | Maks 5 kunci; pindah ke kunci berikutnya bila kuota habis/galat; indeks aktif disimpan di cache; anggaran total 25 detik, 15 detik per percobaan | `GeminiKeyPool` |
| Pembatas laju | 12 per menit per IP | `routes/web.php` |
| Batas pertanyaan | 500 karakter | `FaqController::ask` |
| Fallback | Server mencoba penyedia utama, lalu penyedia lain; bila keduanya gagal `null` → widget chat mencari kata kunci di data FAQ/pengetahuan yang dimuat halaman (sisi peramban) | `layout/partial/chat-widget.blade.php` |
| Kunci API | `ANTHROPIC_API_KEY`, `GEMINI_API_KEY`, `GEMINI_API_KEY_1..5` di `.env` (hanya nama; nilai tidak di repo) | `.env.example` |
| Log | `Log::warning` bila gagal, berisi pesan galat; tanpa pertanyaan pengunjung | **[FAKTA]** |

### Prompt sistem (ringkas)

Asisten virtual Direktorat JF MASN, menjawab singkat, sopan, Bahasa Indonesia, berdasarkan Basis Pengetahuan, FAQ, dan dokumen Repository; bila di luar sumber, arahkan ke halaman Kontak. Teks lengkap hanya ada di `KonteksChat::promptSistem` (satu sumber untuk kedua penyedia).

## 4. Data yang dikirim ke penyedia AI

| Data | Dikirim? | Catatan |
|---|---|---|
| Pertanyaan pengunjung | Ya, setelah NIP 18 digit, nomor HP Indonesia, dan surel disamarkan (`KonteksChat::samarkan`); keluaran model juga disamarkan. Widget menampilkan peringatan jangan memasukkan data pribadi | **[FAKTA]**; nama sengaja tidak disaring (keputusan pengguna 2026-12-06), cukup peringatan di widget |
| FAQ | Ya, semua | konten publik |
| Basis pengetahuan aktif | Ya | konten admin |
| Dokumen Repository JDIH (judul dan deskripsi) | Ya, hanya berstatus terbit (`Jdihjfk::published()`) | **[FAKTA]** |
| Data peserta, NIP, surel, konsultasi, jawaban ujian | Tidak ada jalur dari kode | **[FAKTA]** |

## 5. Risiko terbuka (keputusan pengguna diperlukan; lihat ADR 0008)

1. **[TERTANGANI 2026-12-06]** (dulu RISIKO 1) Dokumen Repository yang internal ikut menjadi konteks dan terkirim ke layanan AI publik. Aturan ekosistem melarang data pribadi dan bank soal dikirim ke layanan AI publik. Usul kecil: kirim hanya dokumen `published`.
2. **[TERTANGANI 2026-12-06]** (dulu RISIKO 2; NIP, HP, dan surel disamarkan; nama tidak disaring atas keputusan pengguna) Pertanyaan pengunjung dikirim tanpa penyaringan. Pengunjung bisa mengetik NIP, nama, atau surel. Usul kecil: saring pola 18 digit dan alamat surel sebelum dikirim, dan tampilkan pemberitahuan di jendela chat bahwa pertanyaan diproses layanan pihak ketiga.
3. **[TERTANGANI 2026-12-06]** (dulu RISIKO 3) Model Claude tertanam di kode dan prompt diduplikasi di dua kelas; perubahan satu sisi membuat perilaku dua penyedia berbeda (logic drift). Usul kecil: satu kelas pembangun prompt bersama dan model dari konfigurasi.
4. **[RISIKO 4]** Jawaban AI tidak diberi tanda bahwa ini jawaban otomatis dan tidak ada jalur pelaporan jawaban keliru. **[ASUMSI]** perlu dicek di tampilan chat; belum diuji di peramban.
5. **[RISIKO 5]** Pemilik kunci, kuota, biaya, dan kebijakan penyimpanan data di sisi penyedia tidak tercatat di repo. **[PERLU DILENGKAPI TIM]**

## 6. Batasan dan aturan

- AI hanya menjawab informasi umum; tidak boleh dipakai untuk memutuskan hak atau status seseorang.
- Fitur harus tetap berfungsi tanpa AI (fallback); jangan membuat halaman bergantung pada penyedia AI.
- Kunci API tidak pernah ditulis di kode, dokumen, atau chat.
- Perubahan model, prompt, atau data konteks diperlakukan sebagai perubahan kontrak: tulis ADR dan perbarui tes `PengaturanChatTest` dan `GeminiKeyRotationTest`.
- Pengelolaan AI untuk pengembangan (Claude Code): ikuti `.clauderules`; semua keluaran AI ditinjau manusia sebelum merge.

## 7. Pengujian

- `PengaturanChatTest`: pemilihan penyedia dan fallback.
- `GeminiKeyRotationTest`: rotasi kunci.
- **[PERLU DILENGKAPI TIM]** Tidak ada tes isi prompt atau evaluasi kualitas jawaban; tidak ada pengujian dengan penyedia nyata di repo.
