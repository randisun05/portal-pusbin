<?php

namespace Tests\Feature;

use App\Models\ApiConnection;
use App\Models\ApiRequestLog;
use App\Models\Kegiatan;
use App\Models\ReferensiItem;
use App\Models\ReferensiJenis;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class IsiOtomatisNipTest extends TestCase
{
    use RefreshDatabase;

    private const NIP = '199001012020011001';   // tiruan

    private function siapkan(): void
    {
        ApiConnection::create(['key' => 'pusbin', 'base_url' => 'https://dsb.test', 'token' => 'pusbin_rahasia', 'timeout' => 5, 'is_active' => true]);
        foreach (['instansi' => ['I1', 'Instansi Uji'], 'jabatan-fungsional' => ['J1', 'Analis Uji Ahli Muda']] as $jenis => [$kode, $nama]) {
            $j = ReferensiJenis::create(['kode' => $jenis, 'nama' => $jenis]);
            ReferensiItem::create(['jenis_id' => $j->id, 'kode' => $kode, 'nama' => $nama]);
        }
    }

    public function test_hanya_nama_tersamar_jabatan_dan_instansi_tanpa_jejak()
    {
        $this->siapkan();
        Http::fake(['https://dsb.test/api/v1/jf/ringkas/*' => Http::response(['data' => [
            'nip' => self::NIP, 'nama' => 'Budi Santoso', 'jenis_kelamin' => 'Pria', 'golongan' => 'III/c',
            'instansi' => ['nama' => 'INSTANSI UJI'], 'instansi_siasn_id' => 'I1',
            'jabatan' => ['nama' => 'Analis Uji', 'jenjang' => 'Ahli Muda'], 'jabatan_siasn_id' => 'J1',
        ]])]);

        $res = $this->postJson('/referensi/nip', ['nip' => self::NIP])->assertOk();

        $this->assertSame([
            'ditemukan' => true, 'nama' => 'Bu** Sa*****',
            'instansi' => ['nama' => 'Instansi Uji', 'kode' => 'I1'],
            'jabatan' => ['nama' => 'Analis Uji Ahli Muda', 'kode' => 'J1'],
        ], $res->json());
        $this->assertStringContainsString('no-store', $res->headers->get('Cache-Control'));
        $this->assertSame(0, ApiRequestLog::count());
        Http::assertSent(fn ($r) => $r->url() === 'https://dsb.test/api/v1/jf/ringkas/'.self::NIP && $r->hasHeader('Authorization', 'Bearer pusbin_rahasia'));
    }

    public function test_tidak_ditemukan_scope_belum_ada_atau_belum_tersambung_dijawab_sama()
    {
        $this->postJson('/referensi/nip', ['nip' => self::NIP])->assertOk()->assertExactJson(['ditemukan' => false]);

        $this->siapkan();
        Http::fake(['https://dsb.test/*' => Http::sequence()->push([], 404)->push(['message' => 'scope'], 403)->push([], 500)]);
        foreach (range(1, 3) as $i) {
            $this->postJson('/referensi/nip', ['nip' => self::NIP])->assertOk()->assertExactJson(['ditemukan' => false]);
        }
        $this->postJson('/referensi/nip', ['nip' => '123/../../ping'])->assertOk()->assertExactJson(['ditemukan' => false]);
        Http::assertSentCount(3);
    }

    public function test_dibatasi_ketat_per_ip()
    {
        foreach (range(1, 5) as $i) {
            $this->postJson('/referensi/nip', ['nip' => self::NIP])->assertOk();
        }
        $this->postJson('/referensi/nip', ['nip' => self::NIP])->assertStatus(429);
    }

    public function test_formulir_publik_memuat_isi_otomatis()
    {
        $k = Kegiatan::create(['nama' => 'Kegiatan Uji', 'slug' => 'kegiatan-uji', 'waktu' => now()->toDateTimeString(), 'jenis' => 'Webinar',
            'link' => 'https://zoom.us/j/1', 'image' => 'post-image/dummy.png', 'status' => '1']);
        foreach (["/absensi/{$k->slug}", "/kegiatan/{$k->slug}/create", "/konsultasi/{$k->slug}", '/konsultasi/usul'] as $url) {
            $this->get($url)->assertOk()->assertSee('id="nip-info"', false);
        }
    }
}
