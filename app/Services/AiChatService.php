<?php

namespace App\Services;

use Anthropic\Client;
use App\Services\Chat\KonteksChat;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;

class AiChatService
{
    /**
     * Jawab pertanyaan pengunjung memakai Claude, dibekali daftar FAQ,
     * materi Basis Pengetahuan, dan dokumen Repository yang
     * berstatus terbit (disaring pemanggil) sebagai konteks pengetahuan.
     * Mengembalikan null jika API key belum dikonfigurasi atau pemanggilan
     * gagal, sehingga pemanggil bisa jatuh kembali ke pencarian kata kunci
     * FAQ biasa.
     */
    public function answer(string $question, Collection $faqs, ?Collection $repository = null, ?Collection $knowledge = null): ?string
    {
        $apiKey = config('services.anthropic.api_key');

        if (empty($apiKey)) {
            return null;
        }

        $systemPrompt = KonteksChat::promptSistem($faqs, $repository, $knowledge);
        $question = KonteksChat::samarkan($question);

        try {
            $client = new Client(apiKey: $apiKey);

            $message = $client->messages->create(
                model: KonteksChat::modelClaude(),
                maxTokens: KonteksChat::MAX_TOKEN,
                system: $systemPrompt,
                messages: [
                    ['role' => 'user', 'content' => $question],
                ],
            );

            foreach ($message->content as $block) {
                if ($block->type === 'text') {
                    return KonteksChat::samarkan($block->text);
                }
            }

            return null;
        } catch (\Throwable $e) {
            Log::warning('AiChatService: gagal memanggil Claude API.', ['error' => $e->getMessage()]);

            return null;
        }
    }
}
