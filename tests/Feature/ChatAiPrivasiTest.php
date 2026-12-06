<?php

namespace Tests\Feature;

use App\Models\Jdihjfk;
use App\Services\AiChatService;
use App\Services\Chat\KonteksChat;
use App\Services\GeminiChatService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Tests\TestCase;

class ChatAiPrivasiTest extends TestCase
{
    use RefreshDatabase;

    public function test_samarkan_nip_dan_surel()
    {
        $t = KonteksChat::samarkan('NIP 199001012015011001 atau 19900101 201501 1 001, surel budi.x@contoh.id ya');

        $this->assertStringNotContainsString('199001012015011001', $t);
        $this->assertStringNotContainsString('201501 1 001', $t);
        $this->assertStringNotContainsString('@contoh.id', $t);
        $this->assertStringContainsString('[NIP disamarkan]', $t);
        $this->assertStringContainsString('[surel disamarkan]', $t);
    }

    public function test_angka_biasa_tidak_disamarkan()
    {
        $this->assertSame('Kuota 2026 ada 120 orang', KonteksChat::samarkan('Kuota 2026 ada 120 orang'));
    }

    public function test_prompt_sama_untuk_dua_penyedia_dan_satu_sumber()
    {
        $p = KonteksChat::promptSistem(collect(), collect(), collect());
        $this->assertStringContainsString('Direktorat JF MASN', $p);
        $this->assertSame(512, KonteksChat::MAX_TOKEN);
    }

    public function test_hanya_dokumen_terbit_dikirim_ke_ai()
    {
        config(['services.anthropic.api_key' => 'x', 'services.gemini.api_key' => null]);
        $this->mock(AiChatService::class, function ($m) use (&$dikirim) {
            $m->shouldReceive('answer')->once()->andReturnUsing(function ($q, $f, Collection $repo) use (&$dikirim) {
                $dikirim = $repo->pluck('title')->all();

                return 'ok';
            });
        });

        Jdihjfk::unguard();
        Jdihjfk::create(['title' => 'Dok Terbit', 'deskripsi' => 'a', 'status' => 'published']);
        Jdihjfk::create(['title' => 'Dok Internal', 'deskripsi' => 'b', 'status' => 'internal']);

        $this->postJson('/chat/ask', ['question' => 'Halo'])->assertOk()->assertJson(['answer' => 'ok']);
        $this->assertSame(['Dok Terbit'], $dikirim);
    }

    public function test_fallback_ke_penyedia_lain_di_server()
    {
        $this->mock(AiChatService::class, fn ($m) => $m->shouldReceive('answer')->once()->andReturn(null));
        $this->mock(GeminiChatService::class, fn ($m) => $m->shouldReceive('answer')->once()->andReturn('dari gemini'));

        $this->postJson('/chat/ask', ['question' => 'Halo'])->assertOk()->assertJson(['answer' => 'dari gemini']);
    }

    public function test_semua_penyedia_gagal_mengembalikan_null()
    {
        $this->mock(AiChatService::class, fn ($m) => $m->shouldReceive('answer')->once()->andReturn(null));
        $this->mock(GeminiChatService::class, fn ($m) => $m->shouldReceive('answer')->once()->andReturn(null));

        $this->postJson('/chat/ask', ['question' => 'Halo'])->assertOk()->assertJson(['answer' => null]);
    }
}
