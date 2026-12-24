<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Kegiatan;
use App\Models\Notula;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NotulaKegiatanTest extends TestCase
{
    use RefreshDatabase;

    private function kegiatan(string $status = '1'): Kegiatan
    {
        return Kegiatan::create(['nama' => 'Bimtek Uji', 'slug' => 'bimtek-uji', 'waktu' => '2026-12-10 09:00:00', 'link' => 'https://zoom.example.go.id/j/1',
            'jenis' => 'Bimtek', 'image' => 'post-image/x.png', 'status' => $status]);
    }

    private function isian(array $ubah = []): array
    {
        return $ubah + ['tempat' => 'Ruang Uji', 'pimpinan' => 'Pimpinan Uji', 'notulis' => 'Notulis Uji', 'isi' => '<div>Pembahasan rahasia-uji</div>',
            'tindak_lanjut' => [['uraian' => 'Susun panduan', 'penanggung_jawab' => 'Tim Uji', 'tenggat' => '2026-12-31'], ['uraian' => '', 'penanggung_jawab' => '', 'tenggat' => '']]];
    }

    private function url(Kegiatan $k): string
    {
        $id = $k->notula()->value('id');

        return $id ? "/admin/notula/{$id}" : "/admin/kegiatan/{$k->id}/notula";
    }

    private function kirim(Kegiatan $k, array $ubah = [])
    {
        return $this->actingAs(User::factory()->create())->{$k->notula()->exists() ? 'put' : 'post'}($this->url($k), $this->isian($ubah));
    }

    public function test_draf_tersimpan_dan_tidak_tampil_ke_publik(): void
    {
        $k = $this->kegiatan();
        $this->kirim($k)->assertSessionHasNoErrors()->assertRedirect($this->url($k));

        $n = $k->notula()->first();
        $this->assertFalse($n->isDisahkan());
        // assertEquals: MySQL menyusun ulang urutan kunci JSON.
        $this->assertEquals([['uraian' => 'Susun panduan', 'penanggung_jawab' => 'Tim Uji', 'tenggat' => '2026-12-31']], $n->tindak_lanjut);
        $this->get("/admin/kegiatan/{$k->id}/notula")->assertRedirect($this->url($k));
        $this->get($this->url($k))->assertOk()->assertSee('rahasia-uji')->assertSee('Susun panduan');
        $this->get('/admin/kegiatan')->assertOk()->assertSee('Notula (Draf)')->assertSee('beserta notulanya');

        // Draf tidak bisa ditampilkan, dan nilai yang dipaksakan pun tetap disembunyikan.
        $this->post($this->url($k)."/tampil", ['tampil_publik' => 1])->assertNotFound();
        $n->update(['tampil_publik' => true]);
        $this->get('/kegiatan/bimtek-uji')->assertOk()->assertDontSee('rahasia-uji');
    }

    public function test_alur_sahkan_tampil_publik_dan_buka_kembali(): void
    {
        $k = $this->kegiatan();
        $this->kirim($k, ['aksi' => 'sahkan'])->assertSessionHasNoErrors();
        $this->assertTrue($k->notula()->first()->isDisahkan());
        $this->get('/kegiatan/bimtek-uji')->assertDontSee('rahasia-uji');

        $this->kirim($k, ['isi' => 'diubah'])->assertSessionHas('error');
        $this->assertStringContainsString('rahasia-uji', $k->notula()->first()->isi);

        $this->post($this->url($k)."/tampil", ['tampil_publik' => 1]);
        $this->get('/kegiatan/bimtek-uji')->assertSee('rahasia-uji')->assertSee('Susun panduan')->assertSee('31 Desember 2026');

        $this->post($this->url($k)."/buka");
        $n = $k->notula()->first();
        $this->assertFalse($n->isDisahkan());
        $this->assertFalse($n->tampil_publik);
        $this->get('/kegiatan/bimtek-uji')->assertDontSee('rahasia-uji');
    }

    public function test_sahkan_menolak_notula_yang_belum_lengkap(): void
    {
        $k = $this->kegiatan();
        $this->kirim($k, ['aksi' => 'sahkan', 'isi' => '<div>&nbsp;<br></div>', 'notulis' => ''])->assertSessionHasErrors(['isi', 'notulis']);
        $this->kirim($k, ['tindak_lanjut' => [['uraian' => '', 'penanggung_jawab' => 'Tim', 'tenggat' => '']]])->assertSessionHasErrors('tindak_lanjut.0.uraian');
        $this->assertSame(0, Notula::count());
    }

    public function test_isi_dibersihkan_dan_tidak_masuk_jejak_audit(): void
    {
        $k = $this->kegiatan();
        $this->kirim($k, ['isi' => '<div>rahasia-uji<script>alert(1)</script></div>']);
        $this->kirim($k, ['aksi' => 'sahkan']);

        $this->assertStringNotContainsString('<script', $k->notula()->first()->isi);
        $catatan = AuditLog::where('model', 'Notula')->get();
        $this->assertCount(2, $catatan);
        $this->assertStringNotContainsString('rahasia-uji', $catatan->toJson());
    }

    public function test_pdf_bisa_diunduh(): void
    {
        $k = $this->kegiatan();
        $this->kirim($k);
        $this->get($this->url($k)."/pdf")->assertOk()->assertHeader('content-type', 'application/pdf');
    }

    public function test_notula_kedua_untuk_kegiatan_yang_sama_tidak_menimpa(): void
    {
        $k = $this->kegiatan();
        $this->kirim($k);
        $this->post("/admin/kegiatan/{$k->id}/notula", $this->isian(['isi' => 'tertimpa']))->assertSessionHas('error');
        $this->assertStringContainsString('rahasia-uji', $k->notula()->first()->isi);
        $this->assertSame(1, Notula::count());
    }

    public function test_perlu_izin_kelola_notula(): void
    {
        $k = $this->kegiatan();
        $this->get("/admin/kegiatan/{$k->id}/notula")->assertRedirect();

        $peran = Role::create(['name' => 'uji-notula', 'label' => 'Uji']);
        $izin = fn (string $slug) => Permission::firstOrCreate(['slug' => $slug], ['label' => $slug, 'grup' => 'Uji'])->id;
        $peran->permissions()->sync([$izin('manage-kegiatan')]);
        $user = User::factory()->create(['role_id' => $peran->id]);
        $this->actingAs($user)->get("/admin/kegiatan/{$k->id}/notula")->assertForbidden();
        $this->get('/admin/kegiatan')->assertOk()->assertDontSee("/admin/kegiatan/{$k->id}/notula");

        $peran->permissions()->attach($izin('manage-notula'));
        $this->actingAs(User::find($user->id))->get("/admin/kegiatan/{$k->id}/notula")->assertOk();
    }
}
