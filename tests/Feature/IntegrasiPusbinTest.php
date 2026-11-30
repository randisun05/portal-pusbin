<?php

namespace Tests\Feature;

use App\Jobs\KirimKePusbin;
use App\Models\ApiConnection;
use App\Models\ApiRequestLog;
use App\Models\IntegrasiDataset;
use App\Models\IntegrasiOutbox;
use App\Models\Pengaturan;
use App\Models\ReferensiAlias;
use App\Models\ReferensiItem;
use App\Models\ReferensiJenis;
use App\Models\ReferensiPetaLokal;
use App\Models\Role;
use App\Models\User;
use App\Services\Pusbin\HasilSumber;
use App\Services\Pusbin\PusbinClient;
use App\Services\Pusbin\Referensi;
use App\Services\Pusbin\SumberDataset;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** POR-01: Paket Integrasi (INTEGRASI.md A7) diuji terhadap kontrak A6 dengan Http::fake(). */
class IntegrasiPusbinTest extends TestCase
{
    use RefreshDatabase;

    private const URL = 'https://dsb.test';

    private function koneksi(array $ubah = []): ApiConnection
    {
        return ApiConnection::create(array_merge(['key' => 'pusbin', 'base_url' => self::URL, 'token' => 'pusbin_rahasia', 'timeout' => 5, 'is_active' => true], $ubah));
    }

    private function dataset(): IntegrasiDataset
    {
        return IntegrasiDataset::create(['kode' => 'contoh', 'kelas_sumber' => SumberContoh::class, 'aktif' => true, 'ukuran_batch' => 2]);
    }

    // --- Koneksi dan konsol ---

    public function test_konsol_hanya_untuk_pemilik_izin()
    {
        $this->get('/admin/integrasi')->assertRedirect('/login');

        $role = Role::create(['name' => 'operator-tanpa-integrasi', 'label' => 'Operator']);
        $this->actingAs(User::factory()->create(['role_id' => $role->id]))->get('/admin/integrasi')->assertForbidden();

        $admin = User::factory()->create();
        foreach (['koneksi', 'dataset', 'outbox', 'referensi', 'log'] as $tab) {
            $this->actingAs($admin)->get("/admin/integrasi?tab={$tab}")->assertOk();
        }
    }

    public function test_simpan_koneksi_mengenkripsi_token_dan_tidak_menampilkannya()
    {
        $admin = User::factory()->create();
        $this->actingAs($admin)->put('/admin/integrasi/koneksi', [
            'base_url' => self::URL.'/api/v1', 'token' => 'pusbin_rahasia', 'timeout' => 10, 'is_active' => 1, 'log_retensi_hari' => 30,
        ])->assertRedirect('/admin/integrasi?tab=koneksi');

        $k = ApiConnection::firstWhere('key', 'pusbin');
        $this->assertSame(self::URL, $k->base_url);
        $this->assertSame('pusbin_rahasia', $k->token);
        $this->assertStringNotContainsString('pusbin_rahasia', (string) \DB::table('api_connections')->value('token'));
        $this->actingAs($admin)->get('/admin/integrasi')->assertDontSee('pusbin_rahasia');

        // Token kosong saat menyimpan ulang = token lama tetap.
        $this->actingAs($admin)->put('/admin/integrasi/koneksi', ['base_url' => self::URL, 'token' => '', 'timeout' => 10, 'log_retensi_hari' => 30]);
        $k->refresh();
        $this->assertSame('pusbin_rahasia', $k->token);
        $this->assertFalse($k->is_active);
        $this->assertSame(30, Pengaturan::nilai('integrasi.log_retensi_hari'));
    }

    public function test_uji_koneksi_memanggil_ping_dan_mencatat_log_tanpa_token()
    {
        $this->koneksi();
        Http::fake([self::URL.'/api/v1/ping' => Http::response(['status' => 'ok'])]);

        $this->actingAs(User::factory()->create())->post('/admin/integrasi/koneksi/uji')
            ->assertSessionHas('success');

        Http::assertSent(fn (Request $r) => $r->url() === self::URL.'/api/v1/ping' && $r->hasHeader('Authorization', 'Bearer pusbin_rahasia'));
        $log = ApiRequestLog::sole();
        $this->assertSame('out', $log->direction);
        $this->assertSame(200, $log->status);
        $this->assertSame('/api/v1/ping', $log->path);
        $this->assertSame(200, ApiConnection::first()->last_status);
    }

    public function test_uji_koneksi_token_salah_dilaporkan()
    {
        $this->koneksi();
        Http::fake([self::URL.'/*' => Http::response(['message' => 'Token tidak valid'], 401)]);

        $this->actingAs(User::factory()->create())->post('/admin/integrasi/koneksi/uji')->assertSessionHas('error');
    }

    // --- Klien ---

    public function test_kirim_dipecah_per_500_dan_nomor_galat_global()
    {
        $this->koneksi();
        Http::fake(function (Request $r) {
            $n = count($r['items']);

            return Http::response(['status' => 'partial', 'received' => $n, 'accepted' => $n - 1, 'rejected' => 1,
                'errors' => [['item' => 0, 'field' => 'nip', 'message' => 'NIP tidak valid']], ]);
        });

        $items = array_fill(0, 501, ['nip' => '198501012010011001']);
        $hasil = app(PusbinClient::class)->kirim('contoh', $items, 'contoh:1');

        $this->assertSame(2, $hasil->kiriman);
        $this->assertSame(499, $hasil->diterima);
        $this->assertSame(2, $hasil->ditolak);
        $this->assertSame([0, 500], array_column($hasil->galat, 'item'));
        Http::assertSent(fn (Request $r) => $r->hasHeader('Idempotency-Key', 'contoh:1:1'));
    }

    // --- Outbox dan job ---

    public function test_perintah_kirim_mengisi_outbox_per_batch_lalu_mengirim()
    {
        $this->koneksi();
        $ds = $this->dataset();
        Http::fake([self::URL.'/api/v1/ingest/contoh' => Http::response(['status' => 'ok', 'received' => 2, 'accepted' => 2, 'rejected' => 0, 'errors' => []])]);

        $this->artisan('integrasi:kirim', ['dataset' => 'contoh'])->assertSuccessful();

        $this->assertSame(2, IntegrasiOutbox::count());                         // 3 item, batch 2
        $this->assertSame(['terkirim'], IntegrasiOutbox::pluck('status')->unique()->values()->all());
        $this->assertSame('3', $ds->fresh()->kursor);
        Http::assertSentCount(2);

        // Tanpa perubahan baru: tidak ada outbox baru, tidak ada kiriman ulang.
        $this->artisan('integrasi:kirim', ['dataset' => 'contoh'])->assertSuccessful();
        $this->assertSame(2, IntegrasiOutbox::count());
        Http::assertSentCount(2);
    }

    public function test_tanpa_koneksi_outbox_disimpan_dan_tidak_dikirim()
    {
        $this->dataset();
        Http::fake();

        $this->artisan('integrasi:kirim', ['dataset' => 'contoh'])->assertSuccessful();

        $this->assertSame(2, IntegrasiOutbox::where('status', 'menunggu')->count());
        Http::assertNothingSent();
    }

    public function test_gagal_sementara_dijadwal_ulang_dan_gagal_permanen_berhenti()
    {
        $this->koneksi();
        $o = IntegrasiOutbox::create(['dataset' => 'contoh', 'idempotency_key' => 'k1', 'payload' => ['items' => [['a' => 1]]], 'jumlah_item' => 1, 'status' => 'menunggu']);

        Http::fake([self::URL.'/*' => Http::sequence()->push([], 503)->push(['message' => 'izin dataset'], 403)->push(['message' => 'tidak ada'], 404)
            ->push(['status' => 'conflict', 'message' => "Konflik kunci idempoten 'c'"], 409)]);

        KirimKePusbin::dispatchSync($o->id);
        $o->refresh();
        $this->assertSame('gagal', $o->status);
        $this->assertSame(1, $o->percobaan);
        $this->assertTrue($o->jadwal_berikut->between(now()->addSeconds(55), now()->addSeconds(65)));

        // T-19: 401/403 kini gagal SEMENTARA (token/izin bisa sedang diganti di DSB) -> dijadwal ulang dengan jeda bertahap.
        $o->update(['jadwal_berikut' => now()->subMinute()]);
        KirimKePusbin::dispatchSync($o->id);
        $o->refresh();
        $this->assertSame(['gagal', 2], [$o->status, $o->percobaan]);
        $this->assertNotNull($o->jadwal_berikut);
        $this->assertStringContainsString('403', $o->galat_terakhir);

        // 404 (alamat salah) tetap permanen.
        $o->update(['jadwal_berikut' => now()->subMinute()]);
        KirimKePusbin::dispatchSync($o->id);
        $o->refresh();
        $this->assertSame('ditolak', $o->status);
        $this->assertNull($o->jadwal_berikut);

        // T-18: kunci sama dipakai untuk isi berbeda -> 409, permanen (mengulang dengan kunci sama selalu 409).
        $k = IntegrasiOutbox::create(['dataset' => 'contoh', 'idempotency_key' => 'c', 'payload' => ['items' => [['a' => 3]]], 'jumlah_item' => 1, 'status' => 'menunggu']);
        KirimKePusbin::dispatchSync($k->id);
        $k->refresh();
        $this->assertSame('ditolak', $k->status);
        $this->assertStringContainsString('konflik kunci idempoten', $k->galat_terakhir);
        $this->assertNull($k->jadwal_berikut);
    }

    public function test_429_menghormati_retry_after_dan_item_ditolak_dicatat()
    {
        $this->koneksi();
        $o = IntegrasiOutbox::create(['dataset' => 'contoh', 'idempotency_key' => 'k2', 'payload' => ['items' => [['a' => 1], ['a' => 2]]], 'jumlah_item' => 2, 'status' => 'menunggu']);
        Http::fake([self::URL.'/*' => Http::sequence()
            ->push([], 429, ['Retry-After' => '120'])
            ->push(['status' => 'partial', 'received' => 2, 'accepted' => 1, 'rejected' => 1, 'errors' => [['item' => 1, 'field' => 'tanggal_mulai', 'message' => 'format tanggal']]]), ]);

        KirimKePusbin::dispatchSync($o->id);
        $this->assertTrue($o->fresh()->jadwal_berikut->between(now()->addSeconds(115), now()->addSeconds(125)));

        KirimKePusbin::dispatchSync($o->id);
        $o->refresh();
        $this->assertSame('sebagian', $o->status);
        $this->assertSame(1, $o->diterima);
        $this->assertSame(1, $o->ditolak);
        $this->assertStringContainsString('"field":"tanggal_mulai"', $o->galat_terakhir);
    }

    public function test_kirim_ulang_dari_konsol()
    {
        $this->koneksi();
        $o = IntegrasiOutbox::create(['dataset' => 'contoh', 'idempotency_key' => 'k3', 'payload' => ['items' => [['a' => 1]]], 'jumlah_item' => 1, 'status' => 'ditolak', 'percobaan' => 9]);
        Http::fake([self::URL.'/*' => Http::response(['status' => 'ok', 'received' => 1, 'accepted' => 1, 'rejected' => 0, 'errors' => []])]);

        $this->actingAs(User::factory()->create())->post("/admin/integrasi/outbox/{$o->id}/kirim-ulang")->assertSessionHas('success');

        $this->assertSame('terkirim', $o->fresh()->status);
        // DSB-08: baris ditolak diberi kunci baru agar DSB memproses ulang, bukan me-replay penolakan lama
        Http::assertSent(fn (Request $r) => str_starts_with($r->header('Idempotency-Key')[0] ?? '', 'k3:u1'));
    }

    public function test_pengaturan_dataset_memvalidasi_cron()
    {
        $ds = $this->dataset();
        $admin = User::factory()->create();

        $this->actingAs($admin)->put("/admin/integrasi/dataset/{$ds->id}", ['jadwal_cron' => 'tiap jam', 'ukuran_batch' => 100])->assertSessionHasErrors('jadwal_cron');
        $this->actingAs($admin)->put("/admin/integrasi/dataset/{$ds->id}", ['jadwal_cron' => '*/15 * * * *', 'ukuran_batch' => 100, 'aktif' => 1])->assertSessionHasNoErrors();

        $ds->refresh();
        $this->assertSame('*/15 * * * *', $ds->jadwal_cron);
        $this->assertTrue($ds->jatuhTempo(now()->setTime(10, 30)));
        $this->assertFalse($ds->jatuhTempo(now()->setTime(10, 31)));
    }

    // --- Referensi ---

    public function test_sinkron_referensi_dengan_paginasi_dan_alias()
    {
        $this->koneksi();
        $jenis = ReferensiJenis::create(['kode' => 'instansi', 'nama' => 'Instansi']);
        ReferensiPetaLokal::create(['jenis_id' => $jenis->id, 'nilai_lokal' => 'BKN Pusat', 'nilai_normal' => 'bkn pusat', 'status' => 'menunggu', 'jumlah_kemunculan' => 4]);

        Http::fake([
            self::URL.'/api/v1/referensi' => Http::response(['data' => [['kode' => 'instansi', 'nama' => 'Instansi', 'sumber' => 'bkn', 'versi_data' => 7, 'jumlah_aktif' => 2]], 'meta' => ['generated_at' => '2026-11-28T09:30:00+07:00']]),
            self::URL.'/api/v1/referensi/instansi?*' => function (Request $r) {
                return empty($r['after_id'])
                    ? Http::response(['data' => [['kode' => 'A1', 'nama' => 'Badan Kepegawaian Negara', 'aktif' => true, 'atribut' => ['jenis' => 'P']]], 'meta' => ['next_after_id' => 1, 'has_more' => true, 'generated_at' => '2026-11-28T09:30:00+07:00']])
                    : Http::response(['data' => [['kode' => 'B2', 'nama' => 'Pemerintah Kota Bogor', 'aktif' => true]], 'meta' => ['next_after_id' => null, 'has_more' => false, 'generated_at' => '2026-11-28T09:30:01+07:00']]);
            },
            self::URL.'/api/v1/referensi/instansi/alias*' => Http::response(['data' => [['id' => 1, 'teks_asli' => '  BKN   pusat ', 'teks_normal' => 'bkn pusat', 'kode' => 'A1']], 'meta' => ['has_more' => false]]),
        ]);

        $this->artisan('integrasi:sinkron-referensi')->assertSuccessful();

        $this->assertSame(['A1', 'B2'], ReferensiItem::orderBy('kode')->pluck('kode')->all());
        $this->assertSame('bkn', $jenis->fresh()->sumber);
        $this->assertSame(7, (int) $jenis->fresh()->versi_data);
        $this->assertSame('2026-11-28 02:30:00', $jenis->fresh()->disinkron_pada->utc()->format('Y-m-d H:i:s'));
        $this->assertSame('A1', ReferensiAlias::sole()->kode);
        $peta = ReferensiPetaLokal::sole();
        $this->assertSame('terpetakan', $peta->status);
        $this->assertSame('A1', $peta->item->kode);

        // Sinkron berikutnya memakai updated_since dari generated_at.
        $this->artisan('integrasi:sinkron-referensi')->assertSuccessful();
        Http::assertSent(fn (Request $r) => str_contains($r->url(), '/referensi/instansi?') && isset($r['updated_since']));
    }

    public function test_alias_dicabut_dihapus_dari_salinan()
    {
        $this->koneksi();
        $jenis = ReferensiJenis::create(['kode' => 'instansi', 'nama' => 'Instansi', 'disinkron_pada' => now()->subDay()]);
        ReferensiAlias::create(['jenis_id' => $jenis->id, 'teks_normal' => 'bkn pusat', 'kode' => 'A1']);
        ReferensiAlias::create(['jenis_id' => $jenis->id, 'teks_normal' => 'bkn', 'kode' => 'A1']);
        $meta = ['next_after_id' => null, 'has_more' => false, 'generated_at' => '2026-11-29T08:00:00+07:00'];

        Http::fake([
            self::URL.'/api/v1/referensi' => Http::response(['data' => [['kode' => 'instansi', 'nama' => 'Instansi', 'sumber' => 'bkn', 'versi_data' => 8]], 'meta' => []]),
            self::URL.'/api/v1/referensi/instansi/alias*' => Http::response(['data' => [['id' => 1, 'teks_asli' => 'BKN Pusat', 'teks_normal' => 'bkn pusat', 'kode' => 'A1', 'aktif' => false]], 'meta' => $meta]),
            self::URL.'/api/v1/referensi/instansi?*' => Http::response(['data' => [], 'meta' => $meta]),
        ]);

        $this->artisan('integrasi:sinkron-referensi')->assertSuccessful();

        $this->assertSame(['bkn'], ReferensiAlias::pluck('teks_normal')->all());
    }

    public function test_referensi_catat_dan_cocokkan()
    {
        $jenis = ReferensiJenis::create(['kode' => 'instansi', 'nama' => 'Instansi']);
        ReferensiItem::create(['jenis_id' => $jenis->id, 'kode' => 'A1', 'nama' => 'Badan Kepegawaian Negara']);
        $ref = app(Referensi::class);

        $this->assertSame('A1', $ref->catat('instansi', ' badan  KEPEGAWAIAN negara')->kode);
        $this->assertNull($ref->catat('instansi', 'Dinas X'));
        $ref->catat('instansi', 'dinas x');

        $menunggu = ReferensiPetaLokal::where('status', 'menunggu')->sole();
        $this->assertSame(2, $menunggu->jumlah_kemunculan);
        $this->assertSame('Dinas X', $menunggu->nilai_lokal);
    }

    public function test_petakan_manual_dan_usulkan_alias_dari_konsol()
    {
        $jenis = ReferensiJenis::create(['kode' => 'instansi', 'nama' => 'Instansi']);
        ReferensiItem::create(['jenis_id' => $jenis->id, 'kode' => 'A1', 'nama' => 'Badan Kepegawaian Negara']);
        $p1 = ReferensiPetaLokal::create(['jenis_id' => $jenis->id, 'nilai_lokal' => 'BKN', 'nilai_normal' => 'bkn', 'status' => 'menunggu', 'jumlah_kemunculan' => 3]);
        $p2 = ReferensiPetaLokal::create(['jenis_id' => $jenis->id, 'nilai_lokal' => 'Kanreg X', 'nilai_normal' => 'kanreg x', 'status' => 'menunggu', 'jumlah_kemunculan' => 5]);
        $admin = User::factory()->create();

        $this->actingAs($admin)->getJson("/admin/integrasi/referensi/{$jenis->id}/item?q=kepegawaian")->assertJson([['kode' => 'A1']]);
        $this->actingAs($admin)->put("/admin/integrasi/referensi/peta/{$p1->id}", ['kode' => 'ZZ'])->assertSessionHasErrors('kode');
        $this->actingAs($admin)->put("/admin/integrasi/referensi/peta/{$p1->id}", ['kode' => 'A1'])->assertSessionHas('success');
        $this->assertSame('terpetakan', $p1->fresh()->status);

        $this->actingAs($admin)->post("/admin/integrasi/referensi/peta/{$p2->id}/usulkan")->assertSessionHas('success');
        $this->assertSame('diusulkan', $p2->fresh()->status);
        $o = IntegrasiOutbox::sole();
        $this->assertSame('referensi-usulan', $o->dataset);
        $this->assertSame(['jenis' => 'instansi', 'teks' => 'Kanreg X', 'aplikasi' => 'POR', 'contoh_konteks' => 'Muncul 5 kali di data Portal Pusbin'], $o->payload['items'][0]);

        // T-18: usulan ditolak lalu "Kirim ulang" (kunci -> :u1), kemudian teks yang sama diusulkan lagi dengan isi berbeda:
        // kunci baru dari isi, bukan kunci lama yang akan dijawab 409 oleh DSB.
        $kunciAwal = $o->idempotency_key;
        $o->update(['status' => 'ditolak']);
        app(\App\Services\Pusbin\Outbox::class)->siapkanUlang($o->fresh());
        $p2->update(['status' => 'menunggu', 'jumlah_kemunculan' => 7]);
        $this->actingAs($admin)->post("/admin/integrasi/referensi/peta/{$p2->id}/usulkan", ['kode' => 'A1'])->assertSessionHas('success');
        $this->assertSame(2, IntegrasiOutbox::count());
        $kunci = IntegrasiOutbox::pluck('idempotency_key');
        $this->assertNotContains($kunciAwal, $kunci);                                         // kunci yang sudah dipakai DSB tidak dipakai ulang untuk isi lain
        $this->assertSame($kunci->count(), $kunci->unique()->count());
        $this->assertSame('A1', IntegrasiOutbox::latest('id')->first()->payload['items'][0]['usulan_kode']);
        $this->actingAs($admin)->post("/admin/integrasi/referensi/peta/{$p2->id}/usulkan", ['kode' => 'A1']);
        $this->assertSame(2, IntegrasiOutbox::count());                                       // isi identik: tetap satu kiriman
    }

    public function test_konsol_mendaftarkan_dataset_dan_mengusulkan_semua_antrean()
    {
        $admin = User::factory()->create();

        $this->actingAs($admin)->post('/admin/integrasi/dataset', ['kode' => 'contoh', 'kelas_sumber' => 'Tidak\\Ada'])->assertSessionHasErrors('kelas_sumber');
        $this->actingAs($admin)->post('/admin/integrasi/dataset', ['kode' => 'Bukan Kode', 'kelas_sumber' => SumberContoh::class])->assertSessionHasErrors('kode');
        $this->actingAs($admin)->post('/admin/integrasi/dataset', ['kode' => 'contoh', 'kelas_sumber' => SumberContoh::class])->assertSessionHasNoErrors();
        $ds = IntegrasiDataset::where('kode', 'contoh')->sole();
        $this->assertSame([SumberContoh::class, false, 500], [$ds->kelas_sumber, $ds->aktif, (int) $ds->ukuran_batch]);

        $jenis = ReferensiJenis::create(['kode' => 'instansi', 'nama' => 'Instansi', 'sumber' => 'bkn']);
        ReferensiPetaLokal::create(['jenis_id' => $jenis->id, 'nilai_lokal' => 'Pemkot X', 'nilai_normal' => 'pemkot x', 'status' => 'menunggu']);
        ReferensiPetaLokal::create(['jenis_id' => $jenis->id, 'nilai_lokal' => 'Pemkab Y', 'nilai_normal' => 'pemkab y', 'status' => 'menunggu']);

        $this->actingAs($admin)->post('/admin/integrasi/referensi/usulkan')->assertSessionHas('success');

        $o = IntegrasiOutbox::sole();
        $this->assertSame(['referensi-usulan', 2, 'POR'], [$o->dataset, $o->jumlah_item, $o->payload['items'][0]['aplikasi']]);
        $this->assertSame(2, ReferensiPetaLokal::where('status', 'diusulkan')->count());
    }

    public function test_pangkas_log_memakai_retensi_dari_pengaturan()
    {
        $k = $this->koneksi();
        ApiRequestLog::create(['direction' => 'out', 'api_connection_id' => $k->id, 'method' => 'GET', 'path' => 'x', 'status' => 200, 'created_at' => now()->subDays(100)]);
        ApiRequestLog::create(['direction' => 'out', 'api_connection_id' => $k->id, 'method' => 'GET', 'path' => 'x', 'status' => 200, 'created_at' => now()->subDays(5)]);

        $this->assertSame(90, Pengaturan::nilai('integrasi.log_retensi_hari'));   // bawaan dari migrasi
        ApiRequestLog::create(['direction' => 'out', 'api_connection_id' => $k->id, 'method' => 'GET', 'path' => 'x', 'status' => 200, 'created_at' => now()->subDays(40)]);
        Pengaturan::simpan('integrasi.log_retensi_hari', 30, 'angka');
        $this->artisan('integrasi:pangkas-log')->assertSuccessful();

        $this->assertSame(1, ApiRequestLog::count());
    }
}

/** Sumber contoh: 3 item, kursor = nomor item terakhir. */
class SumberContoh implements SumberDataset
{
    public function kode(): string
    {
        return 'contoh';
    }

    public function ambilPerubahan(?string $kursor, int $batas): HasilSumber
    {
        $mulai = (int) $kursor;
        $items = [];
        for ($i = $mulai + 1; $i <= min(3, $mulai + $batas); $i++) {
            $items[] = ['contoh_ref' => "POR-C-{$i}", 'versi' => 1];
        }

        return new HasilSumber($items, (string) ($mulai + count($items)));
    }
}
