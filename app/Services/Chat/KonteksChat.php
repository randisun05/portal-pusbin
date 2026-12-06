<?php

namespace App\Services\Chat;

use Illuminate\Support\Collection;

/**
 * Satu-satunya tempat prompt sistem, batas token, dan penyamaran data
 * pribadi untuk chat AI. Dipakai AiChatService (Claude) dan
 * GeminiChatService (Gemini) supaya keduanya tidak menyimpang.
 * Nama model: config('services.anthropic.model') dan config('services.gemini.model').
 */
class KonteksChat
{
    public const MAX_TOKEN = 512;

    public const MODEL_CLAUDE_DEFAULT = 'claude-opus-5';

    public static function modelClaude(): string
    {
        return config('services.anthropic.model') ?: self::MODEL_CLAUDE_DEFAULT;
    }

    /**
     * Samarkan NIP (18 digit, boleh berspasi/bertitik), nomor HP Indonesia, dan alamat surel
     * sebelum teks keluar ke atau masuk dari layanan AI publik.
     */
    public static function samarkan(string $teks): string
    {
        $teks = preg_replace('/[A-Za-z0-9._%+\-]+@[A-Za-z0-9.\-]+\.[A-Za-z]{2,}/', '[surel disamarkan]', $teks);

        $teks = preg_replace('/(?<!\d)\d{8}[ .\-]?\d{6}[ .\-]?\d[ .\-]?\d{3}(?!\d)/', '[NIP disamarkan]', $teks);

        // Nomor HP Indonesia: +62/62/08 diikuti digit, boleh spasi atau strip.
        return preg_replace('/(?<![\d+])(?:\+62|62|0)[ \-]?8\d(?:[ \-]?\d){7,11}(?!\d)/', '[HP disamarkan]', $teks);
    }

    public static function promptSistem(Collection $faqs, ?Collection $repository, ?Collection $knowledge): string
    {
        $faqContext = $faqs->map(function ($faq) {
            return "Q: {$faq->pertanyaan}\nA: {$faq->jawaban}";
        })->implode("\n\n");

        $repositoryContext = ($repository ?? collect())->map(function ($doc) {
            return "Judul: {$doc->title}\nIsi: {$doc->deskripsi}";
        })->implode("\n\n");

        $knowledgeContext = ($knowledge ?? collect())->map(function ($item) {
            $kataKunci = $item->kata_kunci ? " (Kata kunci: {$item->kata_kunci})" : '';

            return "Judul: {$item->judul}{$kataKunci}\nIsi: {$item->isi}";
        })->implode("\n\n");

        return "Anda adalah asisten virtual Direktorat Jabatan Fungsional Manajemen Aparatur Sipil Negara (Direktorat JF MASN), Badan Kepegawaian Negara. "
            . "Jawab pertanyaan pengunjung website secara singkat, sopan, dan dalam Bahasa Indonesia, "
            . "berdasarkan Basis Pengetahuan, daftar FAQ, dan dokumen Repository berikut. Jika pertanyaan tidak tercakup dalam sumber tersebut, arahkan pengunjung "
            . "untuk menghubungi kami melalui halaman Kontak. Jangan meminta atau mengulang NIP, surel, atau data pribadi pengunjung."
            . "\n\nBasis Pengetahuan:\n{$knowledgeContext}\n\nDaftar FAQ:\n{$faqContext}\n\nDokumen Repository:\n{$repositoryContext}";
    }
}
