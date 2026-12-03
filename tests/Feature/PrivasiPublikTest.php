<?php

namespace Tests\Feature;

use App\Models\KodeKonsultasi;
use App\Models\Konsultasi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PrivasiPublikTest extends TestCase
{
    use RefreshDatabase;

    public function test_cek_tiket_hanya_menampilkan_4_digit_akhir_nip()
    {
        $kode = KodeKonsultasi::create(['kode' => 'UJI', 'jenis' => 'Uji']);
        $k = Konsultasi::create(['nip' => '199001012020011001', 'nama' => 'Nama Tiruan', 'email' => 'uji@contoh.test', 'instansi' => 'Instansi Uji',
            'kode_id' => $kode->id, 'deskripsi' => 'uji', 'jadwal' => now()->toDateString(), 'tiket' => 'UJI00000001', 'jawab' => 1]);

        $this->get('/konsultasi/jadwal?search='.$k->tiket)->assertOk()
            ->assertSee('**************1001')->assertDontSee('199001');
    }
}
