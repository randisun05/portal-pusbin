<?php

namespace Tests\Feature;

use App\Models\IntegrasiOutbox;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** POR-M5: tombol "Tandai selesai" di konsol Lanjutan (Blade) dan izinnya. */
class OutboxTandaiSelesaiTest extends TestCase
{
    use RefreshDatabase;

    private function pengguna(array $izin): User
    {
        $role = Role::firstOrCreate(['name' => Role::ADMIN], ['label' => 'Admin']);
        $role->permissions()->sync(DB::table('permissions')->whereIn('slug', $izin)->pluck('id'));

        return User::factory()->create(['role_id' => $role->id]);
    }

    private function baris(string $status): IntegrasiOutbox
    {
        return IntegrasiOutbox::create(['dataset' => 'konsultasi', 'idempotency_key' => uniqid('k'), 'payload' => ['items' => []], 'jumlah_item' => 3, 'status' => $status, 'diterima' => 1, 'ditolak' => 2]);
    }

    public function test_tanpa_izin_kelola_integrasi_ditolak_dan_baris_tidak_berubah()
    {
        $b = $this->baris('sebagian');
        $this->post("/admin/integrasi/outbox/{$b->id}/selesai", ['catatan' => 'Sudah dikonfirmasi dengan tim'])->assertRedirect('/login');
        $this->actingAs($this->pengguna(['lihat-status-integrasi']))->post("/admin/integrasi/outbox/{$b->id}/selesai", ['catatan' => 'Sudah dikonfirmasi dengan tim'])->assertForbidden();
        $this->assertNull($b->fresh()->diselesaikan_pada);
    }

    public function test_catatan_pendek_ditolak_dan_catatan_cukup_menandai_tanpa_ubah_status()
    {
        $b = $this->baris('sebagian');
        $admin = $this->pengguna(['kelola-integrasi']);

        $this->actingAs($admin)->from('/admin/integrasi?tab=outbox')->post("/admin/integrasi/outbox/{$b->id}/selesai", ['catatan' => 'pendek'])->assertSessionHasErrors('catatan');
        $this->assertNull($b->fresh()->diselesaikan_pada);

        $this->actingAs($admin)->post("/admin/integrasi/outbox/{$b->id}/selesai", ['catatan' => 'Riwayat uji lama, sudah digantikan kiriman baru'])->assertSessionHas('success');
        $baru = $b->fresh();
        $this->assertSame('sebagian', $baru->status);
        $this->assertNotNull($baru->diselesaikan_pada);
        $this->assertSame($admin->name, $baru->diselesaikan_oleh);
    }

    public function test_status_terkirim_tidak_bisa_ditandai()
    {
        $b = $this->baris('terkirim');
        $this->actingAs($this->pengguna(['kelola-integrasi']))->post("/admin/integrasi/outbox/{$b->id}/selesai", ['catatan' => 'Catatan yang cukup panjang'])->assertSessionHasErrors('catatan');
        $this->assertNull($b->fresh()->diselesaikan_pada);
    }

    public function test_tampilan_outbox_label_selesai_hitungan_dan_tombol()
    {
        $perlu = $this->baris('sebagian');
        $ditandai = $this->baris('gagal');
        $ditandai->forceFill(['diselesaikan_pada' => now(), 'diselesaikan_oleh' => 'Admin Uji', 'catatan_selesai' => 'Ditutup sengaja oleh admin'])->save();
        $admin = $this->pengguna(['kelola-integrasi']);

        $this->actingAs($admin)->get('/admin/integrasi?tab=outbox')->assertOk()
            ->assertSee("/admin/integrasi/outbox/{$perlu->id}/selesai", false)
            ->assertDontSee("/admin/integrasi/outbox/{$ditandai->id}/selesai", false)
            ->assertSee('selesai (Ditutup sengaja oleh admin)')
            ->assertSee('Sebagian (1)')->assertSee('Gagal (0)')->assertSee('Ditandai selesai (1)');
        $this->actingAs($admin)->get('/admin/integrasi?tab=outbox&status=selesai')->assertOk()->assertSee('Ditutup sengaja oleh admin');
    }

    public function test_status_integrasi_tidak_menghitung_baris_yang_ditandai()
    {
        $b = $this->baris('sebagian');
        $b->forceFill(['diselesaikan_pada' => now(), 'diselesaikan_oleh' => 'Admin', 'catatan_selesai' => 'Ditutup sengaja oleh admin'])->save();

        $this->actingAs($this->pengguna(['lihat-status-integrasi']))->get('/admin/status-integrasi')->assertOk()
            ->assertDontSee('ditolak')->assertDontSee('belum diterima Dashboard')->assertSee('Minta pengelola teknis menyambungkan Portal');
    }
}
