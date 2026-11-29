<?php

namespace Tests\Feature;

use App\Models\Absensi;
use App\Models\Kegiatan;
use App\Models\Sertifikat;
use App\Models\User;
use App\Services\JfManagementService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** POR-05: jalur "Manajemen JF" (.env JF_MANAGEMENT_API_URL) dihapus; MyASN tetap; tidak ada lagi gagal_kirim karena endpoint kosong. */
class JalurSertifikatTest extends TestCase
{
    use RefreshDatabase;

    private function sertifikat(array $ubah = []): Sertifikat
    {
        $k = Kegiatan::create(['nama' => 'K', 'slug' => 'k-'.uniqid(), 'waktu' => now()->toDateTimeString(), 'link' => 'https://zoom.us/j/1', 'jenis' => 'Sosialisasi', 'image' => '', 'status' => '1']);
        $a = Absensi::create(['nip' => '199001012020011001', 'nama' => 'P', 'kegiatan_id' => $k->id, 'email' => 'p@x.id', 'jabatan' => 'A', 'instansi' => 'BKN']);

        return Sertifikat::create(['absensi_id' => $a->id, 'nomor_sertifikat' => 'NO/'.uniqid().'/2026'] + $ubah);
    }

    public function test_tanpa_myasn_status_tidak_berubah_dan_tidak_ada_panggilan_http()
    {
        config(['services.myasn.url' => null]);
        Http::fake();
        $s = $this->sertifikat();

        $hasil = app(JfManagementService::class)->send($s);

        $this->assertSame('diterbitkan', $hasil->fresh()->status);
        $this->assertNull($hasil->fresh()->sent_response);
        Http::assertNothingSent();
        $this->assertNull(config('services.jf_management'));
    }

    public function test_tombol_kirim_tanpa_myasn_memberi_penjelasan_dan_halaman_tanpa_istilah_manajemen_jf()
    {
        config(['services.myasn.url' => null]);
        $s = $this->sertifikat();
        $admin = User::factory()->create();

        $this->actingAs($admin)->post("/admin/sertifikat/{$s->id}/send")->assertSessionHas('error');
        $this->assertSame('diterbitkan', $s->fresh()->status);

        $this->actingAs($admin)->get("/admin/sertifikat?kegiatan_id={$s->absensi->kegiatan_id}")->assertOk()
            ->assertDontSee('Manajemen JF')->assertDontSee('JF_MANAGEMENT_API_URL')
            ->assertDontSee('>Kirim ke MyASN</button>', false)->assertSee('peserta-pembinaan');
    }

    public function test_dengan_myasn_tombol_tampil()
    {
        config(['services.myasn.url' => 'https://gateway.test/pusbin/1']);
        $s = $this->sertifikat();

        $this->actingAs(User::factory()->create())->get("/admin/sertifikat?kegiatan_id={$s->absensi->kegiatan_id}")->assertOk()->assertSee('>Kirim ke MyASN</button>', false);
    }

    public function test_migrasi_memulihkan_status_gagal_karena_endpoint_kosong_saja()
    {
        $lama = $this->sertifikat(['status' => 'gagal_kirim', 'sent_response' => 'Endpoint Manajemen JF belum dikonfigurasi (JF_MANAGEMENT_API_URL kosong). Payload telah disiapkan: {}']);
        $myasn = $this->sertifikat(['status' => 'gagal_kirim', 'sent_response' => 'MyASN HTTP 500: galat']);

        $migrasi = require database_path('migrations/2026_11_29_000004_pulihkan_status_sertifikat_jf_management.php');
        $migrasi->up();

        $this->assertSame(['diterbitkan', null], [$lama->fresh()->status, $lama->fresh()->sent_response]);
        $this->assertSame('gagal_kirim', $myasn->fresh()->status);
        $this->assertSame(0, DB::table('sertifikats')->where('sent_response', 'like', 'Endpoint Manajemen JF%')->count());
    }
}
