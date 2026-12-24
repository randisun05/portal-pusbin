<?php

namespace Tests\Feature;

use App\Models\ApiConnection;
use App\Models\IntegrasiOutbox;
use App\Models\ReferensiItem;
use App\Models\ReferensiJenis;
use App\Models\ReferensiPetaLokal;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class StatusIntegrasiTest extends TestCase
{
    use RefreshDatabase;

    private function pengguna(array $izin): User
    {
        $role = Role::firstOrCreate(['name' => Role::ADMIN], ['label' => 'Admin']);
        $role->permissions()->sync(DB::table('permissions')->whereIn('slug', $izin)->pluck('id'));

        return User::factory()->create(['role_id' => $role->id]);
    }

    public function test_admin_biasa_melihat_status_tanpa_akses_lanjutan()
    {
        $this->get('/admin/status-integrasi')->assertRedirect('/login');
        $this->actingAs($this->pengguna([]))->get('/admin/status-integrasi')->assertForbidden();

        $admin = $this->pengguna(['lihat-status-integrasi']);
        $this->actingAs($admin)->get('/admin/status-integrasi')->assertOk()
            ->assertSee('Terputus')->assertSee('Minta pengelola teknis menyambungkan Portal')->assertDontSee('id="sambungkan"', false)->assertDontSee('href="/admin/integrasi"', false);
        $this->actingAs($admin)->get('/admin/integrasi')->assertForbidden();
        $this->actingAs($admin)->put('/admin/integrasi/koneksi', [])->assertForbidden();
        $this->actingAs($admin)->postJson('/admin/status-integrasi/sambungkan', ['langkah' => 'koneksi'])->assertForbidden();
    }

    public function test_perlu_tindakan_dalam_bahasa_biasa_dan_admin_bisa_memetakan()
    {
        ApiConnection::create(['key' => 'pusbin', 'base_url' => 'https://dsb.test', 'token' => 'pusbin_rahasia', 'timeout' => 5, 'is_active' => true, 'last_status' => 200]);
        $jenis = ReferensiJenis::create(['kode' => 'instansi', 'nama' => 'Instansi']);
        ReferensiItem::create(['jenis_id' => $jenis->id, 'kode' => 'A1', 'nama' => 'Badan Kepegawaian Negara']);
        $peta = ReferensiPetaLokal::create(['jenis_id' => $jenis->id, 'nilai_lokal' => 'BKN Pusat', 'nilai_normal' => 'bkn pusat', 'status' => 'menunggu', 'jumlah_kemunculan' => 3]);
        $dasar = ['payload' => ['items' => []], 'jumlah_item' => 1];
        IntegrasiOutbox::create($dasar + ['dataset' => 'kegiatan-pembinaan', 'idempotency_key' => 'a', 'status' => 'terkirim', 'diterima' => 7, 'terkirim_pada' => now()]);
        IntegrasiOutbox::create($dasar + ['dataset' => 'konsultasi', 'idempotency_key' => 'b', 'status' => 'sebagian', 'diterima' => 0, 'ditolak' => 1,
            'galat_terakhir' => json_encode([['item' => 0, 'field' => 'status', 'message' => "nilai status tidak dikenal"]]), 'terkirim_pada' => now()]);
        $admin = $this->pengguna(['lihat-status-integrasi']);

        $this->actingAs($admin)->get('/admin/status-integrasi')->assertOk()
            ->assertSee('Perlu tindakan</span>', false)
            ->assertSee('Sebagian data konsultasi belum diterima Dashboard (1 kiriman): nilai status tidak dikenal')
            ->assertSee('1 nama instansi/jabatan belum dikenali Dashboard')
            ->assertSee('BKN Pusat')
            ->assertSeeInOrder(['Hari ini diterima Dashboard', '7', '1 ditolak'])
            ->assertDontSee('pusbin_rahasia');

        $this->actingAs($admin)->getJson("/admin/integrasi/referensi/{$jenis->id}/item?q=kepegawaian")->assertJson([['kode' => 'A1']]);
        $this->actingAs($admin)->put("/admin/integrasi/referensi/peta/{$peta->id}", ['kode' => 'A1'])->assertSessionHas('success');
        $this->assertSame('terpetakan', $peta->fresh()->status);
    }

    public function test_peringatan_kiriman_lama_bila_ada_yang_tertahan()
    {
        ApiConnection::create(['key' => 'pusbin', 'base_url' => 'https://dsb.test', 'token' => 'x', 'timeout' => 5, 'is_active' => true, 'last_status' => 200]);
        $dasar = ['payload' => ['items' => []], 'jumlah_item' => 1, 'diterima' => 1];
        IntegrasiOutbox::create($dasar + ['dataset' => 'konsultasi', 'idempotency_key' => 'lama', 'status' => 'terkirim', 'terkirim_pada' => now()->subDays(19)]);
        IntegrasiOutbox::create($dasar + ['dataset' => 'konsultasi', 'idempotency_key' => 'baru', 'status' => 'menunggu']);
        $admin = $this->pengguna(['lihat-status-integrasi']);

        $this->actingAs($admin)->get('/admin/status-integrasi')->assertOk()
            ->assertSee('Data terakhir terkirim 19 hari lalu. Klik Sambungkan untuk mengirim sekarang; bila berulang, minta pengelola teknis memeriksa penjadwal.')
            ->assertSee('ada 1 hal yang perlu Anda kerjakan')
            ->assertSee('bg-warning', false);
    }

    public function test_tanpa_peringatan_bila_tidak_ada_yang_tertahan()
    {
        ApiConnection::create(['key' => 'pusbin', 'base_url' => 'https://dsb.test', 'token' => 'x', 'timeout' => 5, 'is_active' => true, 'last_status' => 200]);
        IntegrasiOutbox::create(['payload' => ['items' => []], 'jumlah_item' => 1, 'diterima' => 1, 'dataset' => 'konsultasi', 'idempotency_key' => 'lama', 'status' => 'terkirim', 'terkirim_pada' => now()->subDays(19)]);

        $this->actingAs($this->pengguna(['lihat-status-integrasi']))->get('/admin/status-integrasi')->assertOk()
            ->assertDontSee('periksa penjadwal')->assertSee('Tidak ada yang perlu dikerjakan');
    }

    public function test_batas_hari_dapat_diatur_dan_kiriman_baru_tidak_diperingatkan()
    {
        ApiConnection::create(['key' => 'pusbin', 'base_url' => 'https://dsb.test', 'token' => 'x', 'timeout' => 5, 'is_active' => true, 'last_status' => 200]);
        $dasar = ['payload' => ['items' => []], 'jumlah_item' => 1, 'diterima' => 1];
        IntegrasiOutbox::create($dasar + ['dataset' => 'konsultasi', 'idempotency_key' => 'a', 'status' => 'terkirim', 'terkirim_pada' => now()->subDays(5)]);
        IntegrasiOutbox::create($dasar + ['dataset' => 'konsultasi', 'idempotency_key' => 'b', 'status' => 'menunggu']);
        $admin = $this->pengguna(['lihat-status-integrasi', 'kelola-integrasi']);

        $this->actingAs($admin)->get('/admin/status-integrasi')->assertSee('5 hari lalu');
        $this->actingAs($admin)->put('/admin/integrasi/koneksi', ['base_url' => 'https://dsb.test', 'timeout' => 5, 'log_retensi_hari' => 90, 'peringatan_kirim_hari' => 10])->assertSessionHasNoErrors();
        $this->assertSame(10, (int) \App\Models\Pengaturan::nilai('integrasi.peringatan_kirim_hari'));
        $this->actingAs($admin)->get('/admin/status-integrasi')->assertDontSee('periksa penjadwal');
    }

    public function test_uji_sambungan_gagal_tanpa_galat_teknis()
    {
        ApiConnection::create(['key' => 'pusbin', 'base_url' => 'https://dsb.test', 'token' => 'pusbin_rahasia', 'timeout' => 5, 'is_active' => true]);
        Http::fake(['https://dsb.test/*' => Http::response(['message' => 'token tidak sah'], 401)]);

        $this->actingAs($this->pengguna(['lihat-status-integrasi']))->post('/admin/status-integrasi/uji')
            ->assertRedirect('/admin/status-integrasi')->assertSessionHas('error', fn ($p) => ! str_contains($p, '401'));
    }

    public function test_tombol_sambungkan_hanya_menyimpan_koneksi_yang_terbukti_jalan()
    {
        $jawab = ['ok' => true, 'client' => 'Portal Pusbin', 'datasets' => array_keys(config('sambungan.kirim')), 'read_scopes' => config('sambungan.baca')];
        Http::fake(['https://dsb.test/*' => Http::response($jawab), '*' => Http::response(['message' => 'Token tidak valid'], 401)]);
        $admin = $this->pengguna(['lihat-status-integrasi', 'kelola-integrasi']);
        $kirim = fn ($url) => $this->actingAs($admin)->postJson('/admin/status-integrasi/sambungkan', ['langkah' => 'koneksi', 'base_url' => $url, 'token' => 'pusbin_rahasia'])->assertOk();

        $this->actingAs($admin)->get('/admin/status-integrasi')->assertOk()->assertSee('id="sambungkan"', false)->assertSee('Sambungkan dulu ke Dashboard');
        $kirim('https://salah.test')->assertJson(['status' => 'gagal']);
        $this->assertSame(0, ApiConnection::count());
        $kirim('https://dsb.test')->assertJson(['status' => 'selesai']);
        $this->assertSame('pusbin_rahasia', ApiConnection::sole()->token);
        $this->actingAs($admin)->get('/admin/status-integrasi')->assertOk()->assertDontSee('pusbin_rahasia')->assertSee('kosongkan bila tidak diganti');
    }

    public function test_migrasi_memberi_izin_status_ke_role_admin()
    {
        $role = Role::firstOrCreate(['name' => Role::ADMIN], ['label' => 'Admin']);
        (require database_path('migrations/2026_12_02_000001_tambah_izin_status_integrasi.php'))->up();

        $this->assertTrue($role->permissions()->where('slug', 'lihat-status-integrasi')->exists());
        $this->assertFalse($role->permissions()->where('slug', 'kelola-integrasi')->exists());
    }
}
