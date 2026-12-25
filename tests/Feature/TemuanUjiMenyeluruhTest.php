<?php

namespace Tests\Feature;

use App\Models\Faq;
use App\Models\MisiItem;
use App\Models\Pengetahuan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Temuan uji menyeluruh 25 Des 2026. Getaran halaman dan posisi layar HP hanya bisa diuji di browser. */
class TemuanUjiMenyeluruhTest extends TestCase
{
    use RefreshDatabase;

    public function test_alamat_detail_membuka_halaman_ubah(): void
    {
        $this->actingAs(User::factory()->create());
        $faq = Faq::create(['pertanyaan' => 'Uji?', 'jawaban' => 'Ya']);
        $misi = MisiItem::create(['isi' => 'Misi uji']);
        $materi = Pengetahuan::create(['judul' => 'Uji', 'isi' => 'Isi']);

        foreach (["faq/{$faq->id}", "misi/{$misi->id}", "pengetahuan/{$materi->id}"] as $alamat) {
            $this->get("/admin/$alamat")->assertRedirect("/admin/$alamat/edit");
            $this->get("/admin/$alamat/edit")->assertOk();
        }
        $this->get('/admin/publikasi/checkSlug')->assertNotFound();
    }

    public function test_saringan_get_tidak_membawa_token(): void
    {
        $this->actingAs(User::factory()->create());

        foreach (['absensi', 'konsultasi'] as $menu) {
            $html = $this->get("/admin/$menu")->assertOk()->getContent();
            $this->assertSame(1, preg_match('#<form[^>]*action="/admin/'.$menu.'">(.*?)</form>#s', $html, $form));
            $this->assertStringNotContainsString('_token', $form[1]);
        }
    }

    public function test_tinggi_bilah_atas_tidak_berubah_saat_digulir(): void
    {
        $css = file_get_contents(public_path('assets-flexor/css/main.css'));
        $this->assertSame(1, preg_match('/\.scrolled \.header \.topbar \{(.*?)\}/s', $css, $aturan));
        $this->assertStringNotContainsString('height', $aturan[1]);
    }
}
