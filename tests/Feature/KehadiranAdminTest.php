<?php

namespace Tests\Feature;

use App\Exports\AbsensiExport;
use App\Models\Absensi;
use App\Models\Kegiatan;
use App\Models\Sertifikat;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Admin membedakan yang hadir dari yang baru mendaftar, dan bisa menyunting kegiatan yang sudah lewat. */
class KehadiranAdminTest extends TestCase
{
    use RefreshDatabase;

    private const KONFIRMASI = 'belum mengisi presensi. Tetap terbitkan';

    private function kegiatan(string $waktu = '2026-01-10 09:00:00'): Kegiatan
    {
        return Kegiatan::create(['nama' => 'Bimtek Uji', 'slug' => 'bimtek-uji', 'waktu' => $waktu, 'link' => 'https://zoom.example.go.id/j/1',
            'jenis' => 'Bimtek', 'image' => 'post-image/x.png', 'status' => '1']);
    }

    private function peserta(Kegiatan $k, string $nip, ?int $rating): Absensi
    {
        return Absensi::create(['nip' => $nip, 'nama' => 'Peserta Uji', 'kegiatan_id' => $k->id, 'email' => 'p@example.test',
            'jabatan' => 'Analis SDM Aparatur', 'instansi' => 'Instansi Uji', 'rating' => $rating]);
    }

    private function simpan(Kegiatan $k, array $ubah)
    {
        return $this->actingAs(User::factory()->create())->put("/admin/kegiatan/{$k->id}", $ubah + ['nama' => $k->nama, 'waktu' => '2026-01-10T09:00',
            'tanggal_selesai' => '2026-01-10', 'moda' => 'daring', 'link' => $k->link, 'jenis' => 'Bimtek', 'status' => '1']);
    }

    public function test_daftar_absensi_dan_excel_menandai_kehadiran(): void
    {
        $k = $this->kegiatan();
        $daftar = $this->peserta($k, '199001012020011001', null);
        $hadir = $this->peserta($k, '199001012020011002', 4);

        $this->actingAs(User::factory()->create())->get('/admin/absensi')->assertOk()
            ->assertSee('bg-success">Hadir</span>', false)->assertSee('bg-secondary">Terdaftar</span>', false);

        $ekspor = new AbsensiExport((string) $k->id);
        $kolom = array_search('Kehadiran', $ekspor->headings(), true);
        $this->assertSame('Terdaftar', $ekspor->map($daftar)[$kolom]);
        $this->assertSame('Hadir', $ekspor->map($hadir)[$kolom]);
    }

    public function test_terbitkan_sertifikat_minta_konfirmasi_hanya_untuk_yang_belum_presensi(): void
    {
        $k = $this->kegiatan();
        $admin = User::factory()->create();
        $this->peserta($k, '199001012020011002', 4);
        $this->actingAs($admin)->get("/admin/sertifikat?kegiatan_id={$k->id}")->assertOk()->assertDontSee(self::KONFIRMASI);

        $daftar = $this->peserta($k, '199001012020011001', null);
        $this->actingAs($admin)->get("/admin/sertifikat?kegiatan_id={$k->id}")->assertOk()->assertSee(self::KONFIRMASI)->assertSee('Terdaftar');
        $this->actingAs($admin)->post("/admin/sertifikat/{$daftar->id}/issue");      // peringatan, bukan larangan
        $this->assertSame(1, Sertifikat::where('absensi_id', $daftar->id)->count());
    }

    public function test_kegiatan_lampau_bisa_dinonaktifkan_bila_waktunya_tidak_diubah(): void
    {
        $k = $this->kegiatan();

        $this->simpan($k, ['status' => '0'])->assertRedirect('/admin/kegiatan')->assertSessionHasNoErrors();
        $this->assertSame('0', (string) $k->fresh()->status);

        $this->simpan($k, ['waktu' => '2026-01-11T09:00', 'tanggal_selesai' => '2026-01-11'])->assertSessionHasErrors('waktu');
        $this->assertStringStartsWith('2026-01-10', $k->fresh()->waktu);
    }

    public function test_kegiatan_baru_tetap_menolak_tanggal_lampau(): void
    {
        $this->actingAs(User::factory()->create())->post('/admin/kegiatan', ['nama' => 'Baru', 'waktu' => '2026-01-10T09:00'])->assertSessionHasErrors('waktu');
    }
}
