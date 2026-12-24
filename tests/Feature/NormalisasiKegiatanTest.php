<?php

namespace Tests\Feature;

use App\Models\Kegiatan;
use App\Models\KodeKonsultasi;
use App\Models\ReferensiItem;
use App\Models\ReferensiJenis;
use App\Models\ReferensiPetaLokal;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** POR-03: kegiatan punya tanggal, moda, dan jenis baku; data lama di-backfill lewat antrean peta. */
class NormalisasiKegiatanTest extends TestCase
{
    use RefreshDatabase;

    private function kegiatan(array $ubah = []): Kegiatan
    {
        static $n = 0;
        $n++;

        return Kegiatan::create(array_merge([
            'nama' => "Kegiatan {$n}", 'slug' => "kegiatan-{$n}", 'waktu' => '2026-08-24 09:00:00',
            'link' => 'https://zoom.example.go.id/j/1', 'jenis' => 'Bimtek', 'image' => 'post-image/a.jpg',
        ], $ubah));
    }

    private function jenisPembinaan(): ReferensiJenis
    {
        $j = ReferensiJenis::create(['kode' => 'jenis-pembinaan', 'nama' => 'Jenis Pembinaan']);
        ReferensiItem::create(['jenis_id' => $j->id, 'kode' => 'BIMTEK', 'nama' => 'Bimbingan Teknis']);
        ReferensiItem::create(['jenis_id' => $j->id, 'kode' => 'SOSIALISASI', 'nama' => 'Sosialisasi']);

        return $j;
    }

    public function test_backfill_tanggal_dan_laporan_yang_gagal_diurai()
    {
        $ok = $this->kegiatan(['waktu' => '2026-08-24 09:00:00']);
        $gagal = $this->kegiatan(['waktu' => 'menyusul']);

        $this->artisan('integrasi:normalisasi-kegiatan')
            ->expectsOutputToContain('1 gagal diurai')
            ->assertSuccessful();

        $ok->refresh();
        $this->assertSame('2026-08-24', $ok->tanggal_mulai->toDateString());
        $this->assertSame('2026-08-24', $ok->tanggal_selesai->toDateString());
        $this->assertNull($gagal->fresh()->tanggal_mulai);
        $this->assertSame('menyusul', $gagal->fresh()->waktu);              // teks asli tetap
    }

    public function test_jenis_lama_masuk_antrean_lalu_terpetakan_tanpa_menggandakan_jumlah()
    {
        $j = $this->jenisPembinaan();
        $a = $this->kegiatan(['jenis' => 'Sosialisasi']);
        $b = $this->kegiatan(['jenis' => 'Bintek']);
        $this->kegiatan(['jenis' => 'Bintek']);

        $this->artisan('integrasi:normalisasi-kegiatan')->assertSuccessful();
        $this->artisan('integrasi:normalisasi-kegiatan')->assertSuccessful();   // aman diulang

        $this->assertSame('SOSIALISASI', $a->fresh()->jenisItem->kode);       // cocok nama baku
        $this->assertNull($b->fresh()->jenis_item_id);
        $peta = ReferensiPetaLokal::where('nilai_normal', 'bintek')->sole();
        $this->assertSame('menunggu', $peta->status);
        $this->assertSame(2, $peta->jumlah_kemunculan);

        // Admin memetakan "Bintek" -> BIMTEK di konsol, backfill berikutnya menautkan kegiatan.
        $this->actingAs(User::factory()->create())->put("/admin/integrasi/referensi/peta/{$peta->id}", ['kode' => 'BIMTEK']);
        $this->artisan('integrasi:normalisasi-kegiatan')->assertSuccessful();
        $this->assertSame(2, Kegiatan::where('jenis_item_id', ReferensiItem::firstWhere('kode', 'BIMTEK')->id)->count());
    }

    public function test_kode_konsultasi_dipetakan_ke_topik_konsultasi()
    {
        $j = ReferensiJenis::create(['kode' => 'topik-konsultasi', 'nama' => 'Topik Konsultasi']);
        $item = ReferensiItem::create(['jenis_id' => $j->id, 'kode' => 'UKOM', 'nama' => 'Uji Kompetensi']);
        $kode = KodeKonsultasi::create(['jenis' => 'Uji Kompetensi', 'kode' => '002']);
        $lain = KodeKonsultasi::create(['jenis' => 'Pembinaan', 'kode' => '003']);

        $this->artisan('integrasi:normalisasi-kegiatan')->assertSuccessful();

        $this->assertSame($item->id, $kode->fresh()->topik_item_id);
        $this->assertNull($lain->fresh()->topik_item_id);
        $this->assertSame('menunggu', ReferensiPetaLokal::where('nilai_normal', 'pembinaan')->value('status'));
    }

    public function test_form_admin_memakai_referensi_baku_bila_tersedia()
    {
        Storage::fake('public');
        $this->jenisPembinaan();
        $admin = User::factory()->create();

        $this->actingAs($admin)->get('/admin/kegiatan/create')->assertOk()
            ->assertSee('value="BIMTEK"', false)->assertSee('name="moda"', false);

        $data = [
            'nama' => 'Bimtek Analis SDM', 'waktu' => now()->addDays(3)->format('Y-m-d\TH:i'), 'link' => 'https://zoom.example.go.id/j/2',
            'image' => UploadedFile::fake()->image('a.jpg'), 'tanggal_selesai' => now()->addDays(4)->toDateString(), 'moda' => 'daring',
        ];
        $this->actingAs($admin)->post('/admin/kegiatan', $data + ['jenis' => 'Lainnya'])->assertSessionHasErrors('jenis');
        $this->actingAs($admin)->post('/admin/kegiatan', array_merge($data, ['jenis' => 'BIMTEK', 'moda' => 'udara']))->assertSessionHasErrors('moda');
        $this->actingAs($admin)->post('/admin/kegiatan', ['tanggal_selesai' => now()->addDay()->toDateString()] + $data + ['jenis' => 'BIMTEK'])
            ->assertSessionHasErrors('tanggal_selesai');

        $this->actingAs($admin)->post('/admin/kegiatan', $data + ['jenis' => 'BIMTEK'])->assertRedirect('/admin/kegiatan');

        $k = Kegiatan::firstWhere('nama', 'Bimtek Analis SDM');
        $this->assertSame('Bimbingan Teknis', $k->jenis);
        $this->assertSame('BIMTEK', $k->jenisItem->kode);
        $this->assertSame(now()->addDays(3)->toDateString(), $k->tanggal_mulai->toDateString());
        $this->assertSame(now()->addDays(4)->toDateString(), $k->tanggal_selesai->toDateString());
        $this->assertSame('daring', $k->moda);
    }

    /** Temuan E2E T-08/T-09: slug memakai Str::slug, tidak berubah saat disunting; gambar wajib dan label terhubung. */
    public function test_slug_rapi_tetap_saat_disunting_dan_gambar_wajib()
    {
        Storage::fake('public');
        $this->jenisPembinaan();
        $admin = User::factory()->create();
        $data = [
            'nama' => 'Bimtek Uji E2E Integrasi PUSBIN (data uji)', 'waktu' => now()->addDays(3)->format('Y-m-d\TH:i'),
            'link' => 'https://zoom.example.go.id/j/3', 'jenis' => 'BIMTEK', 'moda' => 'daring',
            'tanggal_selesai' => now()->addDays(4)->toDateString(),
        ];

        $this->actingAs($admin)->post('/admin/kegiatan', $data)->assertSessionHasErrors(['image' => 'Gambar kegiatan wajib diunggah.']);
        $this->actingAs($admin)->post('/admin/kegiatan', $data + ['image' => UploadedFile::fake()->image('a.jpg')])->assertRedirect('/admin/kegiatan');
        $this->actingAs($admin)->post('/admin/kegiatan', $data + ['image' => UploadedFile::fake()->image('b.jpg')])->assertRedirect('/admin/kegiatan');

        $this->assertSame(['bimtek-uji-e2e-integrasi-pusbin-data-uji', 'bimtek-uji-e2e-integrasi-pusbin-data-uji-1'],
            Kegiatan::where('nama', $data['nama'])->orderBy('id')->pluck('slug')->all());

        $k = Kegiatan::where('nama', $data['nama'])->orderBy('id')->first();
        foreach (['Nama Baru (revisi)', 'Nama Baru (revisi)'] as $nama) {          // dua kali simpan: slug tidak berubah
            $this->actingAs($admin)->put("/admin/kegiatan/{$k->id}", ['nama' => $nama, 'status' => '1'] + $data)->assertRedirect('/admin/kegiatan');
        }
        $this->assertSame(['Nama Baru (revisi)', 'bimtek-uji-e2e-integrasi-pusbin-data-uji'], [$k->fresh()->nama, $k->fresh()->slug]);

        $html = $this->actingAs($admin)->get('/admin/kegiatan/create')->assertOk()->getContent();
        foreach (['nama', 'waktu', 'link', 'image'] as $id) {
            $this->assertStringContainsString("<label for=\"{$id}\"", $html);
        }
        $this->assertMatchesRegularExpression('/id="image" name="image"[^>]*required/', $html);
    }

    public function test_form_admin_masa_transisi_tanpa_referensi_tetap_berjalan()
    {
        Storage::fake('public');
        $admin = User::factory()->create();
        $lama = $this->kegiatan(['jenis' => 'Bimtek', 'waktu' => now()->addDays(2)->format('Y-m-d H:i:s')]);

        $this->actingAs($admin)->get("/admin/kegiatan/{$lama->id}/edit")->assertOk()->assertSee('value="Bimtek" selected', false);

        $this->actingAs($admin)->put("/admin/kegiatan/{$lama->id}", [
            'nama' => $lama->nama, 'waktu' => now()->addDays(2)->format('Y-m-d\TH:i'), 'link' => $lama->link, 'jenis' => 'Bimtek', 'status' => '1',
            'tanggal_selesai' => now()->addDays(2)->toDateString(), 'moda' => 'luring',
        ])->assertRedirect('/admin/kegiatan');

        $lama->refresh();
        $this->assertSame('Bimtek', $lama->jenis);
        $this->assertNull($lama->jenis_item_id);
        $this->assertSame('luring', $lama->moda);
    }

    public function test_status_kegiatan_tersimpan_saat_disunting()
    {
        Storage::fake('public');
        $admin = User::factory()->create();
        $k = $this->kegiatan(['jenis' => 'Bimtek', 'waktu' => now()->addDays(2)->format('Y-m-d H:i:s')]);
        $data = [
            'nama' => $k->nama, 'waktu' => now()->addDays(2)->format('Y-m-d\TH:i'), 'link' => $k->link, 'jenis' => 'Bimtek',
            'tanggal_selesai' => now()->addDays(2)->toDateString(), 'moda' => 'daring',
        ];

        foreach (['0' => 'Non Aktif', '2' => 'Kuota Penuh', '1' => 'Aktif'] as $status => $label) {
            $this->actingAs($admin)->put("/admin/kegiatan/{$k->id}", $data + ['status' => $status])->assertRedirect('/admin/kegiatan');
            $this->assertSame((string) $status, (string) $k->fresh()->status);
            $this->actingAs($admin)->get("/admin/kegiatan/{$k->id}/edit")->assertSee("value=\"{$status}\" selected>{$label}", false);
        }

        // cabang dengan gambar baru juga menyimpan status
        $this->actingAs($admin)->put("/admin/kegiatan/{$k->id}", $data + ['status' => '0', 'image' => UploadedFile::fake()->image('c.jpg')])->assertRedirect('/admin/kegiatan');
        $this->assertSame('0', (string) $k->fresh()->status);

        $this->actingAs($admin)->put("/admin/kegiatan/{$k->id}", $data + ['status' => '9'])->assertSessionHasErrors('status');
    }

    public function test_migrasi_mengisi_moda_daring_hanya_kegiatan_lama_bertautan_zoom()
    {
        $zoom = $this->kegiatan();
        $lain = $this->kegiatan(['link' => 'https://meet.example.go.id/abc']);
        $luring = $this->kegiatan(['moda' => 'luring']);

        (require database_path('migrations/2026_11_30_000001_isi_moda_daring_kegiatan_lama.php'))->up();

        $this->assertSame(['daring', null, 'luring'], [$zoom->fresh()->moda, $lain->fresh()->moda, $luring->fresh()->moda]);
    }

    public function test_konsol_menampilkan_kegiatan_belum_lengkap()
    {
        $this->kegiatan(['nama' => 'Kegiatan Tanpa Tanggal', 'waktu' => 'menyusul']);

        $this->actingAs(User::factory()->create())->get('/admin/status-integrasi')
            ->assertOk()->assertSee('Kegiatan Tanpa Tanggal')->assertSee('gagal diurai');
    }
}
