<?php

namespace Tests\Feature;

use App\Models\ApiConnection;
use App\Models\ReferensiItem;
use App\Models\ReferensiJenis;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class EkosistemTest extends TestCase
{
    use RefreshDatabase;

    private function siapkan(): void
    {
        ApiConnection::create(['key' => 'pusbin', 'base_url' => 'https://dsb.test', 'token' => 'pusbin_rahasia', 'timeout' => 5, 'is_active' => true]);
        $j = ReferensiJenis::create(['kode' => 'instansi', 'nama' => 'Instansi']);
        foreach (['A1' => 'Instansi Alfa', 'B2' => 'Instansi Beta', 'C3' => 'Instansi Gama'] as $kode => $nama) {
            ReferensiItem::create(['jenis_id' => $j->id, 'kode' => $kode, 'nama' => $nama]);
        }
    }

    private function baris(array $ubah): array
    {
        return $ubah + ['instansi_siasn_id' => null, 'instansi_nama' => null, 'kegiatan_diikuti' => 0, 'peserta_hadir' => 0, 'peserta_terdaftar' => 0,
            'konsultasi' => 0, 'terakhir_dibina' => null, 'disamarkan' => false];
    }

    public function test_instansi_sudah_dan_belum_dibina_serta_capaian_mpph()
    {
        $this->siapkan();
        Http::fake([
            'https://dsb.test/api/v1/pembinaan/rekap*' => Http::sequence()
                ->push(['data' => [$this->baris(['id' => 1, 'instansi_siasn_id' => 'A1', 'instansi_nama' => 'Instansi Alfa', 'kegiatan_diikuti' => 2, 'peserta_hadir' => null, 'terakhir_dibina' => null, 'disamarkan' => true])],
                    'meta' => ['next_after_id' => 1]])
                // baru mendaftar (belum hadir, tanpa konsultasi) tetap dihitung dibina
                ->push(['data' => [$this->baris(['id' => 2, 'instansi_siasn_id' => 'B2', 'instansi_nama' => 'Instansi Beta', 'peserta_terdaftar' => 9])],
                    'meta' => ['next_after_id' => null]]),
            'https://dsb.test/api/v1/mpph/capaian*' => Http::response(['tahun' => 2026, 'data' => [['tujuan' => 'T1', 'nama' => 'Tujuan Satu', 'capaian_rata' => 80.5,
                'indikator' => [['kode' => 'I1', 'nama' => 'Indikator Uji', 'satuan' => '%', 'target' => 100, 'realisasi' => 80.5, 'periode' => '2026-11', 'capaian' => 80.5]]]]]),
        ]);

        $this->actingAs(User::factory()->create())->get('/admin/ekosistem?tahun=2026')->assertOk()
            ->assertSeeInOrder(['2', 'dari', '3', 'instansi resmi sudah dibina'])
            ->assertSeeInOrder(['Sudah dibina (2)', 'Instansi Alfa', 'disamarkan', 'Instansi Beta', 'Belum dibina', 'Instansi Gama'])
            ->assertSeeInOrder(['Tujuan Satu', 'rata-rata 80.5%', 'Indikator Uji'])
            ->assertDontSee('pusbin_rahasia');

        // dipakai ulang dari cache: pencarian tidak memanggil Dashboard lagi
        $this->actingAs(User::factory()->create())->get('/admin/ekosistem?tahun=2026&cari=gama')->assertOk()->assertSee('Belum dibina (1 cocok)');
        Http::assertSentCount(3);
    }

    public function test_scope_belum_ada_tampil_sebagai_pesan_dan_tiap_bagian_terpisah()
    {
        $this->siapkan();
        Http::fake([
            'https://dsb.test/api/v1/pembinaan/rekap*' => Http::response(['message' => "Klien ini tidak memiliki scope baca 'pembinaan'."], 403),
            'https://dsb.test/api/v1/mpph/capaian*' => Http::response(['tahun' => 2026, 'data' => []]),
        ]);

        $this->actingAs(User::factory()->create())->get('/admin/ekosistem')->assertOk()
            ->assertSee('belum diberi izin baca "pembinaan"')->assertSee('belum memuat indikator MPPH')->assertDontSee('HTTP 403');
    }

    public function test_dashboard_mati_atau_belum_disambungkan_tidak_galat()
    {
        $this->actingAs(User::factory()->create())->get('/admin/ekosistem')->assertOk()->assertSee('belum disambungkan ke Dashboard');

        $this->siapkan();
        Http::fake(['https://dsb.test/*' => Http::response([], 500)]);
        $this->actingAs(User::factory()->create())->get('/admin/ekosistem')->assertOk()->assertSee('belum bisa diambil dari Dashboard');
    }

    public function test_hanya_admin_berizin_statistik()
    {
        $this->get('/admin/ekosistem')->assertRedirect('/login');
        $role = Role::create(['name' => 'tanpa-statistik', 'label' => 'Operator']);
        $this->actingAs(User::factory()->create(['role_id' => $role->id]))->get('/admin/ekosistem')->assertForbidden();
    }
}
