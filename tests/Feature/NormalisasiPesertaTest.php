<?php

namespace Tests\Feature;

use App\Models\Absensi;
use App\Models\Kegiatan;
use App\Models\KodeKonsultasi;
use App\Models\Konsultasi;
use App\Models\ReferensiAlias;
use App\Models\ReferensiItem;
use App\Models\ReferensiJenis;
use App\Models\ReferensiPetaLokal;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** POR-02: instansi dan jabatan peserta/konsultasi terhubung ke referensi baku. */
class NormalisasiPesertaTest extends TestCase
{
    use RefreshDatabase;

    private const BKN = 'A5EB03E2421FF6A0E040640A040252AD';

    private const ANALIS_MUDA = 'B0AADCFD91072D55E050640A290328BE';

    private function referensi(): void
    {
        $i = ReferensiJenis::create(['kode' => 'instansi', 'nama' => 'Instansi', 'sumber' => 'bkn']);
        ReferensiItem::create(['jenis_id' => $i->id, 'kode' => self::BKN, 'nama' => 'Badan Kepegawaian Negara']);
        ReferensiItem::create(['jenis_id' => $i->id, 'kode' => 'KOTA-BOGOR', 'nama' => 'Pemerintah Kota Bogor']);
        ReferensiItem::create(['jenis_id' => $i->id, 'kode' => 'LAMA', 'nama' => 'Kementerian Lama', 'aktif' => false]);
        ReferensiAlias::create(['jenis_id' => $i->id, 'teks_normal' => 'bkn', 'kode' => self::BKN]);

        $j = ReferensiJenis::create(['kode' => 'jabatan-fungsional', 'nama' => 'Jabatan Fungsional', 'sumber' => 'bkn']);
        ReferensiItem::create(['jenis_id' => $j->id, 'kode' => self::ANALIS_MUDA, 'nama' => 'Analis Sumber Daya Manusia Aparatur Ahli Muda']);
    }

    private function kegiatan(): Kegiatan
    {
        return Kegiatan::create([
            'nama' => 'Sosialisasi JF', 'slug' => 'sosialisasi-jf-'.uniqid(), 'waktu' => now()->toDateTimeString(),
            'link' => 'https://zoom.us/j/1', 'jenis' => 'Sosialisasi', 'image' => '', 'status' => '1',
        ]);
    }

    private function absensi(Kegiatan $k, array $ubah = []): \Illuminate\Testing\TestResponse
    {
        return $this->post("/absensi/{$k->slug}/store", array_merge([
            'nip' => '199001012020011001', 'nama' => 'Peserta Uji', 'kegiatan_id' => $k->id, 'email' => 'peserta@example.com',
            'jabatan' => 'Analis Sumber Daya Manusia Aparatur Ahli Muda', 'instansi' => 'Badan Kepegawaian Negara', 'rating' => 3,
        ], $ubah));
    }

    public function test_absensi_menyimpan_instansi_dan_jabatan_baku()
    {
        $this->referensi();
        $k = $this->kegiatan();

        $this->absensi($k, ['instansi' => 'Pemerintah Kota Bogor', 'instansi_kode' => 'KOTA-BOGOR', 'jabatan_kode' => self::ANALIS_MUDA])
            ->assertSessionHasNoErrors();

        $a = Absensi::sole();
        $this->assertSame('KOTA-BOGOR', ReferensiItem::find($a->instansi_item_id)->kode);
        $this->assertSame(self::ANALIS_MUDA, ReferensiItem::find($a->jabatan_item_id)->kode);
    }

    public function test_teks_yang_sama_dengan_nama_atau_alias_baku_diterima_tanpa_kode()
    {
        $this->referensi();
        $k = $this->kegiatan();

        $this->absensi($k, ['instansi' => '  bkn ', 'jabatan' => 'analis sumber daya manusia aparatur ahli muda'])->assertSessionHasNoErrors();

        $a = Absensi::sole();
        $this->assertSame('Badan Kepegawaian Negara', $a->instansi);           // teks diseragamkan ke nama baku
        $this->assertSame(self::BKN, ReferensiItem::find($a->instansi_item_id)->kode);
        $this->assertNotNull($a->jabatan_item_id);
    }

    public function test_instansi_atau_jabatan_di_luar_daftar_ditolak_kecuali_non_jf()
    {
        $this->referensi();
        $k = $this->kegiatan();

        $this->absensi($k, ['instansi' => 'Dinas Antah Berantah'])->assertSessionHasErrors('instansi');
        $this->absensi($k, ['instansi' => 'Kementerian Lama'])->assertSessionHasErrors('instansi');      // butir nonaktif
        $this->absensi($k, ['jabatan' => 'Analis SDM Aparatur'])->assertSessionHasErrors('jabatan');
        $this->assertSame(0, Absensi::count());

        $this->absensi($k, ['jabatan' => 'Kepala Subbagian Kepegawaian', 'jabatan_lainnya' => 1])->assertSessionHasNoErrors();
        $a = Absensi::sole();
        $this->assertSame('Kepala Subbagian Kepegawaian', $a->jabatan);
        $this->assertNull($a->jabatan_item_id);
        $this->assertNotNull($a->instansi_item_id);
    }

    /** Temuan E2E T-16: jabatan "bukan JF" tidak masuk antrean peta dan tidak pernah diusulkan sebagai jabatan-fungsional. */
    public function test_jabatan_bukan_jf_tidak_masuk_antrean_maupun_usulan()
    {
        $this->referensi();
        $k = $this->kegiatan();
        $this->absensi($k, ['nip' => '199001012020011001', 'jabatan' => 'Operator Data Uji (bukan JF)', 'jabatan_lainnya' => 1])->assertSessionHasNoErrors();
        $this->absensi($k, ['nip' => '199001012020011002'])->assertSessionHasNoErrors();
        $this->assertTrue((bool) Absensi::firstWhere('nip', '199001012020011001')->jabatan_bukan_jf);
        $this->assertFalse((bool) Absensi::firstWhere('nip', '199001012020011002')->jabatan_bukan_jf);

        // Sisa antrean lama (sebelum perbaikan) untuk teks yang kini dinyatakan bukan JF ikut dibuang.
        $j = ReferensiJenis::kode('jabatan-fungsional');
        ReferensiPetaLokal::create(['jenis_id' => $j->id, 'nilai_lokal' => 'Operator Data Uji (bukan JF)', 'nilai_normal' => 'operator data uji (bukan jf)', 'status' => 'menunggu', 'jumlah_kemunculan' => 1]);

        $this->artisan('integrasi:normalisasi-peserta')
            ->expectsOutputToContain('Jabatan: 1/2 baris terpetakan (50%), 1 teks unik, 0 teks di antrean, 0 ditolak DSB (dibiarkan tanpa kode), 1 baris bukan JF (tidak dipetakan), 1 teks lama dibuang dari antrean')
            ->assertSuccessful();

        $this->assertSame(0, ReferensiPetaLokal::where('jenis_id', $j->id)->whereIn('status', ['menunggu', 'diusulkan'])->count());
        $this->assertSame(0, app(\App\Services\Pusbin\Referensi::class)->usulkan('POR'));
    }

    public function test_masa_transisi_tanpa_referensi_tetap_menerima_teks()
    {
        $k = $this->kegiatan();

        $this->absensi($k, ['instansi' => 'BKN', 'jabatan' => 'Analis SDM Aparatur'])->assertSessionHasNoErrors();

        $a = Absensi::sole();
        $this->assertSame('BKN', $a->instansi);
        $this->assertNull($a->instansi_item_id);
    }

    public function test_tiket_konsultasi_dan_pendaftaran_kegiatan_memakai_instansi_baku()
    {
        $this->referensi();
        $kode = KodeKonsultasi::create(['kode' => '001', 'jenis' => 'Jabatan Fungsional Kepegawaian']);

        $this->post('/konsultasi/usul', [
            'nip' => '199001012020011001', 'nama' => 'Pemohon', 'email' => 'p@example.com', 'instansi' => 'BKN',
            'kode_id' => $kode->id, 'deskripsi' => 'Pertanyaan', 'jadwal' => now()->addDays(3)->toDateString(),
        ])->assertSessionHasNoErrors();
        $this->assertSame(self::BKN, ReferensiItem::find(Konsultasi::sole()->instansi_item_id)->kode);

        $k = $this->kegiatan();
        $this->post("/kegiatan/{$k->slug}/store", [
            'nip' => '199001012020011002', 'nama' => 'Peserta', 'kegiatan_id' => $k->id, 'email' => 'q@example.com',
            'jabatan' => 'Analis Sumber Daya Manusia Aparatur Ahli Muda', 'instansi' => 'Pemerintah Kota Bogor',
        ])->assertSessionHasNoErrors();
        $this->assertNotNull(Absensi::firstWhere('nip', '199001012020011002')->instansi_item_id);
    }

    public function test_formulir_publik_menampilkan_pencarian_referensi()
    {
        $this->referensi();
        $k = $this->kegiatan();

        $this->get("/absensi/{$k->slug}")->assertOk()
            ->assertSee('data-referensi="instansi"', false)->assertSee('name="instansi_kode"', false)
            ->assertSee('name="jabatan_lainnya"', false);
        $this->get('/konsultasi/usul')->assertOk()->assertSee('data-referensi="instansi"', false);
    }

    public function test_endpoint_cari_hanya_butir_aktif_dan_jenis_yang_diizinkan()
    {
        $this->referensi();

        $this->getJson('/referensi/instansi/cari?q=kepegawaian')->assertOk()->assertExactJson([['kode' => self::BKN, 'nama' => 'Badan Kepegawaian Negara']]);
        $this->getJson('/referensi/instansi/cari?q=kementerian')->assertOk()->assertExactJson([]);
        $this->getJson('/referensi/instansi/cari?q=ba')->assertOk()->assertExactJson([]);
        $this->getJson('/referensi/golongan/cari?q=abc')->assertNotFound();
    }

    /** Temuan E2E T-11: alias yang disetujui DSB harus ikut ditemukan, dan butir yang cocok persis ditandai agar kode terisi di peramban. */
    public function test_endpoint_cari_menemukan_lewat_alias_dan_menandai_yang_persis()
    {
        $this->referensi();
        $i = \App\Models\ReferensiJenis::kode('instansi');
        ReferensiAlias::create(['jenis_id' => $i->id, 'teks_normal' => 'badan kepegawaian pusat', 'kode' => self::BKN]);

        $this->getJson('/referensi/instansi/cari?q=Badan%20Kepegawaian%20Pusat')->assertOk()
            ->assertExactJson([['kode' => self::BKN, 'nama' => 'Badan Kepegawaian Negara', 'persis' => true]]);
        $this->getJson('/referensi/instansi/cari?q=kepegawaian%20pusat')->assertOk()
            ->assertExactJson([['kode' => self::BKN, 'nama' => 'Badan Kepegawaian Negara']]);       // ditemukan lewat alias, belum persis
        $this->getJson('/referensi/instansi/cari?q=badan%20%20KEPEGAWAIAN%20negara')->assertOk()
            ->assertJsonPath('0.persis', true);                                                    // normalisasi sama dengan server
    }

    public function test_backfill_data_lama_dan_antrean_dengan_persentase()
    {
        $k = $this->kegiatan();
        foreach (['BKN', 'bkn', 'Pemkot Bogor', 'Badan Kepegawaian Negara'] as $n => $instansi) {
            Absensi::create(['nip' => '19900101202001100'.$n, 'nama' => "P{$n}", 'kegiatan_id' => $k->id, 'email' => "p{$n}@x.id",
                'jabatan' => $n < 2 ? 'Analis SDM Aparatur' : 'Analis Sumber Daya Manusia Aparatur Ahli Muda', 'instansi' => $instansi, ]);
        }
        Konsultasi::create(['nip' => '199001012020011009', 'nama' => 'K', 'email' => 'k@x.id', 'instansi' => 'Pemkot Bogor',
            'kode_id' => KodeKonsultasi::create(['kode' => '002', 'jenis' => 'Uji Kompetensi'])->id, 'deskripsi' => 'x', 'jadwal' => now()->toDateString(), 'tiket' => 'T-1', ]);

        $this->artisan('integrasi:normalisasi-peserta')->expectsOutputToContain('belum disinkron')->assertSuccessful();

        $this->referensi();
        $this->artisan('integrasi:normalisasi-peserta')
            ->expectsOutputToContain('Instansi: 3/5 baris terpetakan (60%)')
            ->expectsOutputToContain('Jabatan: 2/4 baris terpetakan (50%)')
            ->assertSuccessful();
        $this->artisan('integrasi:normalisasi-peserta')->assertSuccessful();        // aman diulang

        $antre = ReferensiPetaLokal::where('status', 'menunggu')->pluck('jumlah_kemunculan', 'nilai_normal')->all();
        $this->assertSame(['pemkot bogor' => 2, 'analis sdm aparatur' => 2], $antre);
        $this->assertSame('Pemkot Bogor', Absensi::firstWhere('nama', 'P2')->instansi);          // teks asli tidak diubah

        // Admin memetakan "Pemkot Bogor" di konsol -> backfill berikutnya menautkan absensi dan konsultasi.
        $peta = ReferensiPetaLokal::firstWhere('nilai_normal', 'pemkot bogor');
        $peta->update(['referensi_item_id' => ReferensiItem::firstWhere('kode', 'KOTA-BOGOR')->id, 'status' => 'terpetakan']);
        $this->artisan('integrasi:normalisasi-peserta')->expectsOutputToContain('Instansi: 5/5 baris terpetakan (100%)')->assertSuccessful();
    }
}
