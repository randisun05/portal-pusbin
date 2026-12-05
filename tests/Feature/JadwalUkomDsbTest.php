<?php

namespace Tests\Feature;

use App\Models\ApiConnection;
use App\Models\JadwalUkom;
use App\Models\JadwalUkomDsb;
use App\Models\Pengaturan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class JadwalUkomDsbTest extends TestCase
{
    use RefreshDatabase;

    private function sambung(): void
    {
        ApiConnection::create(['key' => 'pusbin', 'base_url' => 'https://dsb.test', 'token' => 'pusbin_rahasia', 'timeout' => 5, 'is_active' => true]);
    }

    private function baris(int $id, array $ubah = []): array
    {
        return $ubah + ['id' => $id, 'periode_ref' => "OLCT-G{$id}", 'nama' => "Ukom Periode {$id}", 'jenis_ujian_kode' => null, 'batas_daftar' => '2026-12-20',
            'tanggal_mulai' => '2027-01-11', 'tanggal_selesai' => '2027-01-15', 'status' => 'terjadwal', 'updated_at' => '2026-12-05T10:00:00+07:00'];
    }

    public function test_sinkron_bertahap_menyimpan_kursor_dan_memperbarui_baris()
    {
        $this->sambung();
        Http::fake(['https://dsb.test/api/v1/ukom/jadwal*' => Http::sequence()
            ->push(['data' => [$this->baris(1)], 'meta' => ['count' => 1, 'has_more' => true, 'next_after_id' => 1, 'generated_at' => '2026-12-05T10:00:01+07:00']])
            ->push(['data' => [$this->baris(2, ['tanggal_selesai' => null, 'batas_daftar' => null])], 'meta' => ['count' => 1, 'has_more' => false, 'next_after_id' => null, 'generated_at' => '2026-12-05T10:00:02+07:00']])
            ->push(['data' => [$this->baris(2, ['status' => 'batal'])], 'meta' => ['count' => 1, 'has_more' => false, 'next_after_id' => null, 'generated_at' => '2026-12-05T11:00:00+07:00']])]);

        $this->artisan('integrasi:sinkron-jadwal-ukom')->assertSuccessful();
        $this->assertSame(2, JadwalUkomDsb::count());
        $this->assertSame('2026-12-05T10:00:01+07:00', Pengaturan::nilai('integrasi.jadwal_ukom.disinkron_pada'));
        $this->assertNull(JadwalUkomDsb::where('dsb_id', 2)->first()->tanggal_selesai);

        $this->artisan('integrasi:sinkron-jadwal-ukom')->assertSuccessful();
        $this->assertSame(2, JadwalUkomDsb::count());
        $this->assertSame('batal', JadwalUkomDsb::where('dsb_id', 2)->first()->status);
        Http::assertSent(fn ($r) => str_contains($r->url(), 'updated_since=') && str_contains(urldecode($r->url()), '2026-12-05T10:00:01+07:00'));
    }

    public function test_gagal_tidak_memajukan_kursor_dan_tidak_galat()
    {
        $this->sambung();
        Http::fake(['https://dsb.test/*' => Http::response(['message' => "Klien ini tidak memiliki scope baca 'jadwal-ukom'."], 403)]);

        $this->artisan('integrasi:sinkron-jadwal-ukom')->assertFailed();
        $this->assertNull(Pengaturan::nilai('integrasi.jadwal_ukom.disinkron_pada'));
        $this->assertSame(0, JadwalUkomDsb::count());
    }

    public function test_admin_melihat_jadwal_dashboard_menggantikan_teks_manual_yang_jadi_cadangan()
    {
        $admin = User::factory()->create();
        JadwalUkom::create(['periode' => 'I', 'bulan' => 'Februari', 'batasdaftar' => 'Akhir Desember']);

        $this->actingAs($admin)->get('/admin/jadwalukom')->assertOk()->assertDontSee('Jadwal dari Dashboard')->assertSee('Februari');

        JadwalUkomDsb::create(['dsb_id' => 1, 'periode_ref' => 'OLCT-G1', 'nama' => 'Ukom Periode Uji', 'batas_daftar' => '2026-12-20',
            'tanggal_mulai' => '2027-01-11', 'tanggal_selesai' => '2027-01-15', 'status' => 'terjadwal']);

        $this->actingAs($admin)->get('/admin/jadwalukom')->assertOk()
            ->assertSeeInOrder(['Jadwal dari Dashboard', 'Ukom Periode Uji', '20-12-2026', '11-01-2027', 'Terjadwal', 'Isian manual lama (cadangan)', 'Februari']);
    }
}
