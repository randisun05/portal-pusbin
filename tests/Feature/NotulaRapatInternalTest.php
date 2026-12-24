<?php

namespace Tests\Feature;

use App\Models\Kegiatan;
use App\Models\Notula;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Notula rapat internal berdiri sendiri dan tidak punya jalan ke publik. */
class NotulaRapatInternalTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->create());
    }

    private function isian(array $ubah = []): array
    {
        return $ubah + ['judul' => 'Rapat Uji', 'waktu' => '2026-12-22T10:00', 'peserta' => "Peserta Satu\nPeserta Dua", 'pimpinan' => 'Pimpinan Uji',
            'notulis' => 'Notulis Uji', 'isi' => '<div>rahasia-uji</div>'];
    }

    public function test_dibuat_tanpa_kegiatan_dan_muncul_di_daftar(): void
    {
        $this->get('/admin/notula/create')->assertOk()->assertSee('tidak bisa dipublikasikan');
        $this->post('/admin/notula', $this->isian(['judul' => '', 'waktu' => '']))->assertSessionHasErrors(['judul', 'waktu']);
        $this->post('/admin/notula', $this->isian())->assertSessionHasNoErrors();
        $this->post('/admin/notula', $this->isian(['judul' => 'Rapat Kedua']))->assertSessionHasNoErrors();

        $this->assertSame(2, Notula::count());
        $this->assertSame(0, Kegiatan::count());
        $this->get('/admin/notula')->assertOk()->assertSee('Rapat Uji')->assertSee('Rapat Kedua')->assertSee('22 Desember 2026, 10.00');
        $this->get('/admin/notula/'.Notula::first()->id.'/pdf')->assertOk()->assertHeader('content-type', 'application/pdf');
    }

    public function test_tidak_bisa_dipublikasikan_walau_dipaksa(): void
    {
        $this->post('/admin/notula', $this->isian(['aksi' => 'sahkan', 'tampil_publik' => 1, 'kegiatan_id' => 1]))->assertSessionHasNoErrors();
        $n = Notula::first();
        $this->assertTrue($n->isDisahkan());
        $this->assertTrue($n->isRapatInternal());
        $this->assertFalse($n->tampil_publik);

        $this->get("/admin/notula/{$n->id}")->assertOk()->assertDontSee('Tampilkan ke Publik');
        $this->post("/admin/notula/{$n->id}/tampil", ['tampil_publik' => 1])->assertNotFound();

        $n->update(['tampil_publik' => true]);
        $this->assertFalse($n->fresh()->isTampilPublik());
    }

    public function test_hanya_draf_yang_bisa_dihapus(): void
    {
        $this->post('/admin/notula', $this->isian(['aksi' => 'sahkan']));
        $id = Notula::first()->id;
        $this->delete("/admin/notula/{$id}")->assertSessionHas('error');
        $this->assertSame(1, Notula::count());

        $this->post("/admin/notula/{$id}/buka");
        $this->delete("/admin/notula/{$id}")->assertRedirect('/admin/notula');
        $this->assertSame(0, Notula::count());
    }

    public function test_tamu_tidak_bisa_membuka(): void
    {
        $this->post('/admin/notula', $this->isian());
        auth()->logout();
        foreach (['', '/'.Notula::first()->id, '/'.Notula::first()->id.'/pdf'] as $jalur) {
            $this->get('/admin/notula'.$jalur)->assertRedirect();
        }
    }
}
