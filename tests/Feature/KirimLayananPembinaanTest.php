<?php

namespace Tests\Feature;

use App\Integrasi\Sumber\KegiatanPembinaan;
use App\Integrasi\Sumber\KonsultasiLayanan;
use App\Integrasi\Sumber\PesertaPembinaan;
use App\Integrasi\Sumber\SurveiKepuasan;
use App\Models\Absensi;
use App\Models\ApiConnection;
use App\Models\IntegrasiDataset;
use App\Models\IntegrasiOutbox;
use App\Models\Kegiatan;
use App\Models\KodeKonsultasi;
use App\Models\Konsultasi;
use App\Models\Pengaturan;
use App\Models\ReferensiItem;
use App\Models\ReferensiJenis;
use App\Models\Sertifikat;
use App\Models\Survei;
use App\Models\SurveiIndikator;
use App\Models\SurveiPublic;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** POR-04: kirim data layanan pembinaan ke DSB sesuai kontrak A6.1 / DSB-06, tanpa data pribadi yang dilarang (A8). */
class KirimLayananPembinaanTest extends TestCase
{
    use RefreshDatabase;

    private const NIP = '199001012020011001';

    private function kegiatan(array $ubah = []): Kegiatan
    {
        return Kegiatan::create(array_merge([
            'nama' => 'Bimtek Analis SDM', 'slug' => 'bimtek-'.uniqid(), 'waktu' => '2026-11-10 09:00:00', 'tanggal_mulai' => '2026-11-10',
            'tanggal_selesai' => '2026-11-11', 'moda' => 'daring', 'link' => 'https://zoom.us/j/1', 'jenis' => 'Bimtek', 'image' => '', 'status' => '1',
        ], $ubah));
    }

    private function absensi(Kegiatan $k, array $ubah = []): Absensi
    {
        return Absensi::create(array_merge([
            'nip' => self::NIP, 'nama' => 'Peserta Rahasia', 'kegiatan_id' => $k->id, 'email' => 'rahasia@example.com',
            'jabatan' => 'Analis SDM Aparatur', 'instansi' => 'Pemkot X', 'rating' => 4, 'saran' => 'Saran pribadi', 'status' => '0',
        ], $ubah));
    }

    public function test_migrasi_mendaftarkan_empat_dataset_nonaktif()
    {
        $this->assertSame(
            ['kegiatan-pembinaan' => KegiatanPembinaan::class, 'konsultasi' => KonsultasiLayanan::class, 'peserta-pembinaan' => PesertaPembinaan::class, 'survei-kepuasan' => SurveiKepuasan::class],
            IntegrasiDataset::orderBy('kode')->pluck('kelas_sumber', 'kode')->all()
        );
        $this->assertSame(0, IntegrasiDataset::where('aktif', true)->count());
    }

    public function test_kegiatan_pembinaan_kode_baku_atau_teks()
    {
        $j = ReferensiJenis::create(['kode' => 'jenis-pembinaan', 'nama' => 'Jenis Pembinaan', 'sumber' => 'internal']);
        $item = ReferensiItem::create(['jenis_id' => $j->id, 'kode' => 'BIMTEK', 'nama' => 'Bimbingan Teknis', 'aktif' => true]);
        $a = $this->kegiatan(['jenis_item_id' => $item->id]);
        $b = $this->kegiatan(['jenis' => 'Webinar', 'status' => '2', 'moda' => null]);

        $hasil = app(KegiatanPembinaan::class)->ambilPerubahan(null, 500);

        $this->assertSame([
            'kegiatan_ref' => "POR-KEG-{$a->id}", 'nama' => 'Bimtek Analis SDM', 'jenis_pembinaan_kode' => 'BIMTEK',
            'tanggal_mulai' => '2026-11-10', 'tanggal_selesai' => '2026-11-11', 'moda' => 'daring', 'status' => 'aktif', 'versi' => $a->updated_at->getTimestamp(),
        ], $hasil->items[0]);
        $this->assertSame(['Webinar', 'kuota_penuh'], [$hasil->items[1]['jenis_pembinaan_teks'], $hasil->items[1]['status']]);
        $this->assertArrayNotHasKey('moda', $hasil->items[1]);
        $this->assertSame($b->updated_at->format('Y-m-d H:i:s')."|{$b->id}", $hasil->kursor);
    }

    public function test_peserta_tanpa_data_pribadi_dan_sertifikat_menaikkan_versi()
    {
        $j = ReferensiJenis::create(['kode' => 'instansi', 'nama' => 'Instansi', 'sumber' => 'bkn']);
        $bkn = ReferensiItem::create(['jenis_id' => $j->id, 'kode' => 'A5EB03E2421FF6A0E040640A040252AD', 'nama' => 'Badan Kepegawaian Negara', 'aktif' => true]);
        $jj = ReferensiJenis::create(['kode' => 'jabatan-fungsional', 'nama' => 'Jabatan Fungsional', 'sumber' => 'bkn']);
        $jf = ReferensiItem::create(['jenis_id' => $jj->id, 'kode' => 'JF-UJI-1', 'nama' => 'Analis SDM Aparatur Ahli Muda', 'aktif' => true, 'atribut' => ['jenjang' => 'MU']]);
        $k = $this->kegiatan();
        Carbon::setTestNow('2026-11-12 10:00:00');
        $hadir = $this->absensi($k, ['instansi_item_id' => $bkn->id, 'instansi' => 'Badan Kepegawaian Negara', 'jabatan_item_id' => $jf->id]);
        $daftar = $this->absensi($k, ['nip' => '199001012020011002', 'rating' => null]);

        $sumber = app(PesertaPembinaan::class);
        $hasil = $sumber->ambilPerubahan(null, 500);
        $this->assertSame([
            'kegiatan_ref' => "POR-KEG-{$k->id}", 'nip' => self::NIP, 'instansi_siasn_id' => $bkn->kode, 'instansi_teks' => 'Badan Kepegawaian Negara',
            'jabatan_siasn_id' => 'JF-UJI-1', 'jenjang_kode' => 'MU',
            'hadir' => true, 'rating' => 4, 'versi' => Carbon::parse('2026-11-12 10:00:00')->getTimestamp() + PesertaPembinaan::VERSI_KONTRAK,
        ], $hasil->items[0]);
        $this->assertFalse($hasil->items[1]['hadir']);
        // tanpa jabatan baku (kiriman lama / bukan JF): field tidak ikut terkirim
        $this->assertArrayNotHasKey('jabatan_siasn_id', $hasil->items[1]);
        $this->assertArrayNotHasKey('jenjang_kode', $hasil->items[1]);
        $json = json_encode($hasil->items);
        foreach (['rahasia@example.com', 'Peserta Rahasia', 'Saran pribadi', 'Analis SDM Aparatur'] as $pribadi) {
            $this->assertStringNotContainsString($pribadi, $json);
        }

        // Sertifikat terbit kemudian: absensi tersentuh -> muncul lagi setelah kursor dengan versi lebih besar dan nomor sertifikat.
        Carbon::setTestNow('2026-11-13 08:00:00');
        Sertifikat::create(['absensi_id' => $hadir->id, 'nomor_sertifikat' => 'POR/2026/001', 'status' => 'draft']);
        $lagi = $sumber->ambilPerubahan($hasil->kursor, 500);
        $this->assertCount(1, $lagi->items);
        $this->assertSame(['POR/2026/001', Carbon::parse('2026-11-13 08:00:00')->getTimestamp() + PesertaPembinaan::VERSI_KONTRAK], [$lagi->items[0]['sertifikat_nomor'], $lagi->items[0]['versi']]);
        Carbon::setTestNow();
    }

    public function test_konsultasi_tanpa_email_dan_isi_pertanyaan()
    {
        $j = ReferensiJenis::create(['kode' => 'topik-konsultasi', 'nama' => 'Topik', 'sumber' => 'internal']);
        $ukom = ReferensiItem::create(['jenis_id' => $j->id, 'kode' => 'UKOM', 'nama' => 'Uji Kompetensi', 'aktif' => true]);
        $kode1 = KodeKonsultasi::create(['kode' => '002', 'jenis' => 'Uji Kompetensi', 'topik_item_id' => $ukom->id]);
        $kode2 = KodeKonsultasi::create(['kode' => '003', 'jenis' => 'Pembinaan']);
        $base = ['nama' => 'Pemohon Rahasia', 'email' => 'pemohon@example.com', 'instansi' => 'Pemkot X', 'deskripsi' => 'Pertanyaan pribadi saya', 'jadwal' => '2026-11-20 09:00:00'];
        $a = Konsultasi::create($base + ['nip' => self::NIP, 'kode_id' => $kode1->id, 'tiket' => 'TIKET-RAHASIA-1', 'jawab' => 1, 'jadwalfix' => '2026-11-20 10:00:00', 'keterangan' => 'Jawaban rahasia']);
        Konsultasi::create($base + ['nip' => '199001012020011002', 'kode_id' => $kode2->id, 'tiket' => 'TIKET-RAHASIA-2']);

        $items = app(KonsultasiLayanan::class)->ambilPerubahan(null, 500)->items;

        $this->assertSame(['POR-KON-'.$a->id, self::NIP, 'UKOM', 'dijawab'], [$items[0]['konsultasi_ref'], $items[0]['nip'], $items[0]['topik_konsultasi_kode'], $items[0]['status']]);
        $this->assertStringStartsWith('2026-11-20T10:00:00', $items[0]['dijadwalkan_pada']);
        $this->assertSame(['Pembinaan', 'diajukan'], [$items[1]['topik_konsultasi_teks'], $items[1]['status']]);
        $this->assertArrayNotHasKey('dijadwalkan_pada', $items[1]);
        $json = json_encode($items);
        foreach (['pemohon@example.com', 'Pemohon Rahasia', 'Pertanyaan pribadi', 'Jawaban rahasia', 'TIKET-RAHASIA'] as $pribadi) {
            $this->assertStringNotContainsString($pribadi, $json);
        }
        $this->assertEqualsCanonicalizing(['konsultasi_ref', 'nip', 'instansi_teks', 'topik_konsultasi_kode', 'diajukan_pada', 'dijadwalkan_pada', 'status', 'versi'], array_keys($items[0]));
    }

    public function test_survei_agregat_per_bulan_tanpa_nip()
    {
        $s = Survei::create(['title' => 'Survei Layanan 2026', 'type' => 4, 'status' => '1']);
        $ind = SurveiIndikator::create(['title' => 'Kecepatan layanan']);
        Carbon::setTestNow('2026-10-15 10:00:00');
        SurveiPublic::create(['survei_id' => $s->id, 'indikator_id' => $ind->id, 'nip' => self::NIP, 'velue' => '4']);
        Carbon::setTestNow('2026-11-02 10:00:00');
        SurveiPublic::create(['survei_id' => $s->id, 'indikator_id' => $ind->id, 'nip' => self::NIP, 'velue' => '3']);
        SurveiPublic::create(['survei_id' => $s->id, 'indikator_id' => $ind->id, 'nip' => '199001012020011002', 'velue' => '4']);
        Carbon::setTestNow();

        $sumber = app(SurveiKepuasan::class);
        $hasil = $sumber->ambilPerubahan(null, 500);

        $this->assertSame([
            ['survei_ref' => "POR-SRV-{$s->id}", 'indikator_ref' => "POR-IND-{$ind->id}", 'periode' => '2026-10', 'survei_nama' => 'Survei Layanan 2026',
                'indikator_nama' => 'Kecepatan layanan', 'jumlah_responden' => 1, 'rata_rata' => 4.0, 'skala_maks' => 4, 'versi' => Carbon::parse('2026-10-15 10:00:00')->getTimestamp() + 1, ],
            ['survei_ref' => "POR-SRV-{$s->id}", 'indikator_ref' => "POR-IND-{$ind->id}", 'periode' => '2026-11', 'survei_nama' => 'Survei Layanan 2026',
                'indikator_nama' => 'Kecepatan layanan', 'jumlah_responden' => 2, 'rata_rata' => 3.5, 'skala_maks' => 4, 'versi' => Carbon::parse('2026-11-02 10:00:00')->getTimestamp() + 1, ],
        ], $hasil->items);
        $this->assertStringNotContainsString('1990010120200110', json_encode($hasil->items));
        $this->assertSame([], $sumber->ambilPerubahan($hasil->kursor, 500)->items);
    }

    public function test_survei_hanya_tipe_skala_dan_tanpa_isian_seperti_nama_dan_no_hp()
    {
        $skala = Survei::create(['title' => 'Survei Pelatihan', 'type' => 3, 'status' => '1']);
        $rating = SurveiIndikator::create(['title' => 'Kualitas materi']);
        $hp = SurveiIndikator::create(['title' => 'No HP']);
        foreach (['3', '2'] as $v) {
            SurveiPublic::create(['survei_id' => $skala->id, 'indikator_id' => $rating->id, 'nip' => self::NIP, 'velue' => $v]);
        }
        SurveiPublic::create(['survei_id' => $skala->id, 'indikator_id' => $hp->id, 'nip' => self::NIP, 'velue' => '082173090220']);
        SurveiPublic::create(['survei_id' => $skala->id, 'indikator_id' => $hp->id, 'nip' => self::NIP, 'velue' => '1']);
        // tipe 1 Teks dan 2 Ya/Tidak: tidak dikirim walau nilainya angka
        foreach ([1 => '4', 2 => 'Ya'] as $tipe => $v) {
            $lain = Survei::create(['title' => "Survei tipe {$tipe}", 'type' => $tipe, 'status' => '1']);
            SurveiPublic::create(['survei_id' => $lain->id, 'indikator_id' => $rating->id, 'nip' => self::NIP, 'velue' => $v]);
        }

        $lima = Survei::create(['title' => 'Survei Skala Lima', 'type' => 5, 'status' => '1']);
        SurveiPublic::create(['survei_id' => $lima->id, 'indikator_id' => $rating->id, 'nip' => self::NIP, 'velue' => '5']);

        $items = app(SurveiKepuasan::class)->ambilPerubahan(null, 500)->items;

        $this->assertSame([["POR-SRV-{$skala->id}", "POR-IND-{$rating->id}", 2.5, 3], ["POR-SRV-{$lima->id}", "POR-IND-{$rating->id}", 5.0, 5]],
            array_map(fn ($i) => [$i['survei_ref'], $i['indikator_ref'], $i['rata_rata'], $i['skala_maks']], $items));
        $this->assertStringNotContainsString('No HP', json_encode($items));
    }

    public function test_migrasi_kontrak_v2_mengirim_ulang_semua_agregat_survei_dengan_versi_lebih_tinggi()
    {
        $s = Survei::create(['title' => 'Survei Kepuasan', 'type' => 4, 'status' => '1']);
        $ind = SurveiIndikator::create(['title' => 'Kecepatan']);
        $j = SurveiPublic::create(['survei_id' => $s->id, 'indikator_id' => $ind->id, 'nip' => self::NIP, 'velue' => '3']);
        $ds = IntegrasiDataset::where('kode', 'survei-kepuasan')->sole();
        $ds->forceFill(['kursor' => $j->updated_at->format('Y-m-d H:i:s').'|'.$j->id])->save();    // sudah terkirim (v1)
        $this->assertSame([], app(SurveiKepuasan::class)->ambilPerubahan($ds->fresh()->kursor, 500)->items);

        (require database_path('migrations/2026_11_30_000002_kirim_ulang_survei_kepuasan_kontrak_v2.php'))->up();

        $items = app(SurveiKepuasan::class)->ambilPerubahan($ds->fresh()->kursor, 500)->items;
        $this->assertCount(1, $items);
        $this->assertSame([4, $j->updated_at->getTimestamp() + SurveiKepuasan::VERSI_KONTRAK], [$items[0]['skala_maks'], $items[0]['versi']]);
    }

    public function test_survei_dan_indikator_yang_dihapus_ikut_dihapus_di_dashboard()
    {
        $s = Survei::create(['title' => 'Survei Layanan', 'type' => 4, 'status' => '1']);
        [$a, $b] = [SurveiIndikator::create(['title' => 'Kecepatan']), SurveiIndikator::create(['title' => 'Keramahan'])];
        foreach ([$a, $b] as $i) {
            SurveiPublic::create(['survei_id' => $s->id, 'indikator_id' => $i->id, 'nip' => self::NIP, 'velue' => '4']);
        }
        app(\App\Services\Pusbin\Outbox::class)->antrekan(IntegrasiDataset::where('kode', 'survei-kepuasan')->first());
        $hapus = fn () => IntegrasiOutbox::where('dataset', 'survei-kepuasan')->orderBy('id')->get()->flatMap(fn ($o) => $o->payload['items'])
            ->filter(fn ($i) => ! empty($i['dihapus']))->values();
        $terkirim = IntegrasiOutbox::where('dataset', 'survei-kepuasan')->first()->payload['items'][0];

        SurveiIndikator::destroy($a->id);
        $this->assertSame([["POR-IND-{$a->id}", now()->format('Y-m')]], $hapus()->map(fn ($i) => [$i['indikator_ref'], $i['periode']])->all());
        $this->assertGreaterThan($terkirim['versi'], $hapus()[0]['versi']);

        Survei::destroy($s->id);
        $this->assertSame(["POR-IND-{$a->id}", "POR-IND-{$b->id}"], $hapus()->pluck('indikator_ref')->all(), 'yang sudah dihapus tidak dikirim lagi');
        $this->assertSame(["POR-SRV-{$s->id}"], $hapus()->pluck('survei_ref')->unique()->values()->all());
    }

    /** Data yang dihapus di Portal ikut dihapus di DSB (kontrak 1.9.0), hanya bila datasetnya pernah dikirim. */
    public function test_penghapusan_masuk_outbox()
    {
        $k = $this->kegiatan();
        $a = $this->absensi($k);
        $lain = $this->absensi($k, ['nip' => '199001012020011002']);
        $this->absensi($k, ['nip' => 'BUKAN-NIP']);
        $kon = Konsultasi::create(['nama' => 'Pemohon', 'email' => 'x@example.com', 'nip' => self::NIP, 'instansi' => 'Pemkot X', 'deskripsi' => 'isi',
            'jadwal' => '2026-11-20 09:00:00', 'tiket' => 'T-1', 'kode_id' => KodeKonsultasi::create(['kode' => '009', 'jenis' => 'Karier'])->id]);

        $lain->delete();
        $this->assertSame(0, IntegrasiOutbox::count(), 'belum pernah dikirim: tidak ada yang perlu dihapus di DSB');

        IntegrasiDataset::query()->update(['kursor' => '2026-01-01 00:00:00|1']);
        $ref = KegiatanPembinaan::ref($k->id);
        Kegiatan::destroy($k->id);
        $this->assertSame(['kegiatan-pembinaan', 'peserta-pembinaan'], IntegrasiOutbox::orderBy('id')->pluck('dataset')->all());
        [$kegiatan, $peserta] = IntegrasiOutbox::orderBy('id')->get()->map(fn ($b) => $b->payload['items'])->all();
        $this->assertSame([$ref, true], [$kegiatan[0]['kegiatan_ref'], $kegiatan[0]['dihapus']]);
        $this->assertCount(1, $peserta);
        $this->assertSame(['kegiatan_ref' => $ref, 'nip' => self::NIP], array_intersect_key($peserta[0], ['kegiatan_ref' => 1, 'nip' => 1]));
        $terkirim = app(PesertaPembinaan::class)->ambilPerubahan(null, 10)->items[0]['versi'];
        $this->assertGreaterThan($terkirim, $peserta[0]['versi'], 'kalah versi = tidak terhapus');

        $id = $kon->id;
        $kon->delete();
        $item = IntegrasiOutbox::where('dataset', 'konsultasi')->sole()->payload['items'][0];
        $this->assertSame(["POR-KON-{$id}", true], [$item['konsultasi_ref'], $item['dihapus']]);
    }

    public function test_alur_penuh_lewat_outbox_ke_dsb_dan_rekonsiliasi()
    {
        ApiConnection::create(['key' => 'pusbin', 'base_url' => 'https://dsb.test', 'token' => 'pusbin_rahasia', 'timeout' => 5, 'is_active' => true]);
        IntegrasiDataset::query()->update(['aktif' => true]);
        $k = $this->kegiatan();
        $this->absensi($k);
        $dikirim = [];
        Http::fake(function (Request $r) use (&$dikirim) {
            $path = parse_url($r->url(), PHP_URL_PATH);
            if (str_ends_with($path, '/status')) {
                return Http::response(['dataset' => 'x', 'item_diterima_total' => 1, 'item_ditolak_total' => 0, 'terakhir' => null]);
            }
            $dikirim[basename($path)] = $r['items'];

            return Http::response(['status' => 'ok', 'received' => count($r['items']), 'accepted' => count($r['items']), 'rejected' => 0, 'errors' => []]);
        });

        foreach (['kegiatan-pembinaan', 'peserta-pembinaan', 'konsultasi', 'survei-kepuasan'] as $ds) {
            $this->artisan('integrasi:kirim', ['dataset' => $ds])->assertSuccessful();
        }

        $this->assertSame(['kegiatan-pembinaan', 'peserta-pembinaan'], array_keys($dikirim));     // konsultasi & survei kosong
        $this->assertSame(['terkirim'], IntegrasiOutbox::pluck('status')->unique()->values()->all());
        $this->assertStringNotContainsString('rahasia@example.com', json_encode($dikirim));

        // Kirim ulang tanpa perubahan: tidak ada outbox baru.
        $this->artisan('integrasi:kirim', ['dataset' => 'peserta-pembinaan'])->assertSuccessful();
        $this->assertSame(2, IntegrasiOutbox::count());

        IntegrasiDataset::whereNotIn('kode', ['kegiatan-pembinaan', 'peserta-pembinaan'])->update(['aktif' => false]);
        $this->artisan('integrasi:rekonsiliasi')->assertSuccessful();
        $r = Pengaturan::nilai('integrasi.rekonsiliasi');
        $this->assertTrue($r['dataset']['peserta-pembinaan']['cocok']);
        $this->assertSame([1, 1], [$r['dataset']['kegiatan-pembinaan']['dsb_diterima'], $r['dataset']['kegiatan-pembinaan']['por_diterima']]);
    }
}
