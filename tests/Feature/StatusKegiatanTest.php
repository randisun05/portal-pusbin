<?php

namespace Tests\Feature;

use App\Models\Absensi;
use App\Models\Kegiatan;
use App\Models\Sertifikat;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Aturan status kegiatan (keputusan pengguna 2026-12-24): Aktif, Kuota Penuh, Non Aktif. */
class StatusKegiatanTest extends TestCase
{
    use RefreshDatabase;

    private const NIP = '199001012020011001';

    private function kegiatan(string $status, string $jenis = 'Bimtek'): Kegiatan
    {
        return Kegiatan::create([
            'nama' => "Kegiatan Uji {$jenis} {$status}", 'slug' => 'uji-'.strtolower($jenis)."-{$status}", 'waktu' => now()->toDateTimeString(),
            'link' => 'https://zoom.example.go.id/j/1', 'jenis' => $jenis, 'image' => 'post-image/x.png', 'status' => $status,
        ]);
    }

    private function peserta(Kegiatan $k, array $lain = []): array
    {
        return $lain + ['nip' => self::NIP, 'nama' => 'Peserta Uji', 'kegiatan_id' => $k->id, 'email' => 'peserta@example.test',
            'jabatan' => 'Analis SDM Aparatur', 'instansi' => 'Instansi Uji'];
    }

    public function test_nonaktif_disembunyikan_dan_menutup_pendaftaran_serta_presensi(): void
    {
        $k = $this->kegiatan('0');
        $konsultasi = $this->kegiatan('0', 'Konsultasi');

        foreach (['/webpusbin', '/kegiatan', '/absensi'] as $url) {
            $this->get($url)->assertOk()->assertDontSee($k->nama);
        }
        $this->get('/konsultasi')->assertOk()->assertDontSee($konsultasi->nama);
        foreach (["/kegiatan/{$k->slug}", "/kegiatan/{$k->slug}/create", "/konsultasi/{$konsultasi->slug}"] as $url) {
            $this->get($url)->assertNotFound();
        }
        // QR yang sudah dicetak tetap memberi penjelasan, bukan formulir
        $this->get("/absensi/{$k->slug}")->assertOk()->assertSee('sudah tidak aktif')->assertDontSee('id="form-absensi"', false);

        $this->post("/kegiatan/{$k->slug}/store", $this->peserta($k))->assertSessionHas('error');
        $this->post("/konsultasi/{$konsultasi->slug}/store", $this->peserta($konsultasi))->assertSessionHas('error');
        $this->postJson("/absensi/{$k->slug}/store", $this->peserta($k, ['rating' => 4]))->assertStatus(422)
            ->assertJsonFragment(['message' => 'Kegiatan ini sudah tidak aktif, presensi ditutup.']);
        $this->assertSame(0, Absensi::count());
    }

    public function test_kuota_penuh_tampil_menolak_pendaftaran_tetapi_menerima_presensi(): void
    {
        $k = $this->kegiatan('2');
        $konsultasi = $this->kegiatan('2', 'Konsultasi');

        foreach (['/webpusbin', '/kegiatan'] as $url) {
            $this->get($url)->assertOk()->assertSee($k->nama)->assertSee('Kuota Penuh');
        }
        $this->get('/konsultasi')->assertSee('Kuota Penuh')->assertDontSee('<span>Ikuti</span>', false);
        $this->get("/kegiatan/{$k->slug}")->assertOk()->assertSee('Kuota sudah penuh')->assertDontSee('Rencana Hadir');
        $this->get("/kegiatan/{$k->slug}/create")->assertRedirect("/kegiatan/{$k->slug}")->assertSessionHas('error');
        $this->get("/konsultasi/{$konsultasi->slug}")->assertRedirect('/konsultasi')->assertSessionHas('error');

        $this->post("/kegiatan/{$k->slug}/store", $this->peserta($k))->assertSessionHas('error');
        $this->post("/konsultasi/{$konsultasi->slug}/store", $this->peserta($konsultasi))->assertSessionHas('error');
        $this->assertSame(0, Absensi::count());

        $this->postJson("/absensi/{$k->slug}/store", $this->peserta($k, ['rating' => 4]))->assertOk();
        $this->assertSame(1, Absensi::count());
    }

    public function test_aktif_pendaftar_bisa_presensi_sekali_tanpa_baris_ganda(): void
    {
        $k = $this->kegiatan('1');

        $this->get("/kegiatan/{$k->slug}")->assertOk()->assertSee('Rencana Hadir');
        $this->post("/kegiatan/{$k->slug}/store", $this->peserta($k))->assertSessionMissing('error');
        $this->assertNull(Absensi::sole()->rating);

        $this->postJson("/absensi/{$k->slug}/store", $this->peserta($k, ['rating' => 4]))->assertOk();
        $this->assertSame(4, (int) Absensi::sole()->rating);

        $this->postJson("/absensi/{$k->slug}/store", $this->peserta($k, ['rating' => 1]))->assertStatus(422);
        $this->assertSame(4, (int) Absensi::sole()->rating);
    }

    public function test_sertifikat_kegiatan_nonaktif_tetap_bisa_diunduh(): void
    {
        $k = $this->kegiatan('0');
        $absensi = Absensi::create($this->peserta($k, ['rating' => 4]));
        Sertifikat::create(['absensi_id' => $absensi->id, 'nomor_sertifikat' => 'UJI/2026/0001']);

        $this->get('/sertifikat/unduh')->assertOk()->assertSee($k->nama);
        $this->post('/sertifikat/unduh', ['nip' => self::NIP, 'email' => 'peserta@example.test', 'kegiatan_id' => $k->id])
            ->assertOk()->assertHeader('content-type', 'application/pdf');
    }
}
