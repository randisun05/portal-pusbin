<?php

namespace App\Services;

use App\Services\Chat\KonteksChat;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;

class GeminiChatService
{
    public function __construct(private GeminiKeyPool $keyPool)
    {
    }

    /**
     * Jawab pertanyaan pengunjung memakai Google Gemini, dibekali Basis
     * Pengetahuan, FAQ, dan dokumen Repository sebagai konteks. Struktur
     * dan perilaku method ini sengaja dibuat identik dengan
     * AiChatService::answer() supaya FaqController bisa menukar provider
     * tanpa mengubah cara pemanggilannya. Mengembalikan null jika API key
     * belum dikonfigurasi atau pemanggilan gagal. Hingga 5 API key dipakai
     * bergantian (lihat GeminiKeyPool) jika kuota key sebelumnya habis atau error.
     */
    public function answer(string $question, Collection $faqs, ?Collection $repository = null, ?Collection $knowledge = null): ?string
    {
        if (! $this->keyPool->isConfigured()) {
            return null;
        }

        $systemPrompt = KonteksChat::promptSistem($faqs, $repository, $knowledge);
        $question = KonteksChat::samarkan($question);

        try {
            $response = $this->keyPool->generateContent([
                'systemInstruction' => [
                    'parts' => [['text' => $systemPrompt]],
                ],
                'contents' => [
                    ['role' => 'user', 'parts' => [['text' => $question]]],
                ],
                'generationConfig' => [
                    'maxOutputTokens' => KonteksChat::MAX_TOKEN,
                ],
            ]);

            $teks = data_get($response, 'candidates.0.content.parts.0.text');

            return is_string($teks) ? KonteksChat::samarkan($teks) : null;
        } catch (\Throwable $e) {
            Log::warning('GeminiChatService: gagal memanggil Gemini API.', ['error' => $e->getMessage()]);

            return null;
        }
    }
}
