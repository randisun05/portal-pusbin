<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ApiConnection;
use App\Models\IntegrasiOutbox;
use App\Models\Kegiatan;
use App\Models\ReferensiJenis;
use App\Models\ReferensiPetaLokal;
use App\Services\Pusbin\PusbinClient;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * Konsep v2 G5, lapis 1: status integrasi dalam bahasa biasa + daftar "perlu tindakan" (pemetaan teks, kegiatan belum lengkap).
 * Hal teknis (token, dataset, outbox, log) ada di konsol "Lanjutan" (AdminIntegrasiController).
 */
class AdminStatusIntegrasiController extends Controller
{
    private const NAMA_DATA = [
        'kegiatan-pembinaan' => 'data kegiatan', 'peserta-pembinaan' => 'data peserta', 'konsultasi' => 'data konsultasi',
        'survei-kepuasan' => 'hasil survei', 'referensi-usulan' => 'usulan nama baru',
    ];

    public function index()
    {
        $koneksi = ApiConnection::firstWhere('key', 'pusbin');
        $menunggu = ReferensiPetaLokal::where('status', ReferensiPetaLokal::MENUNGGU)->count();
        $belumLengkap = Kegiatan::where(fn ($q) => $q->whereNull('tanggal_mulai')->orWhereNull('moda')->orWhereNull('jenis_item_id'));
        $jumlahBelumLengkap = (clone $belumLengkap)->count();

        // Kiriman bermasalah 7 hari terakhir; yang lebih lama sudah digantikan kiriman data terbaru.
        $bermasalah = IntegrasiOutbox::where('updated_at', '>=', now()->subDays(7))
            ->where(fn ($q) => $q->whereIn('status', ['ditolak', 'sebagian'])->orWhere(fn ($w) => $w->where('status', 'gagal')->whereNull('jadwal_berikut')))
            ->latest('id')->get(['id', 'dataset', 'status', 'galat_terakhir']);
        $tertunda = IntegrasiOutbox::where('status', 'gagal')->whereNotNull('jadwal_berikut')->count();

        $hariIni = IntegrasiOutbox::whereDate('terkirim_pada', today());
        $terakhir = IntegrasiOutbox::max('terkirim_pada');
        $diperbarui = ReferensiJenis::max('disinkron_pada');

        $tindakan = [];
        foreach ($bermasalah->groupBy('dataset') as $kode => $baris) {
            $tindakan[] = 'Sebagian '.(self::NAMA_DATA[$kode] ?? $kode).' belum diterima Dashboard ('.$baris->count().' kiriman)'
                .$this->alasan($baris->first()->galat_terakhir).'. Perbaiki datanya, atau minta pengelola teknis memeriksa menu Lanjutan.';
        }
        if ($menunggu) {
            $tindakan[] = "{$menunggu} nama instansi/jabatan belum dikenali Dashboard: pilih padanannya di bawah.";
        }
        if ($jumlahBelumLengkap) {
            $tindakan[] = "{$jumlahBelumLengkap} kegiatan belum lengkap (tanggal, moda, atau jenis): lengkapi di bawah.";
        }

        return view('admin.integrasi.status', [
            'title' => 'Status Integrasi',
            'lampu' => $this->lampu($koneksi),
            'koneksi' => $koneksi,
            'terakhir' => $terakhir ? Carbon::parse($terakhir) : null,
            'diterima' => (int) (clone $hariIni)->sum('diterima'),
            'ditolak' => (int) (clone $hariIni)->sum('ditolak'),
            'diperbarui' => $diperbarui ? Carbon::parse($diperbarui) : null,
            'tertunda' => $tertunda,
            'tindakan' => $tindakan,
            'antrean' => ReferensiPetaLokal::with('jenis')->whereIn('status', [ReferensiPetaLokal::MENUNGGU, ReferensiPetaLokal::DIUSULKAN])
                ->orderByDesc('jumlah_kemunculan')->paginate(25),
            'kegiatanBelumLengkap' => $belumLengkap->orderByDesc('id')->limit(100)
                ->get(['id', 'nama', 'waktu', 'jenis', 'tanggal_mulai', 'moda', 'jenis_item_id']),
        ]);
    }

    public function uji(PusbinClient $client)
    {
        try {
            $client->ping();

            return redirect('/admin/status-integrasi')->with('success', 'Terhubung ke Dashboard.');
        } catch (\Throwable $e) {
            return redirect('/admin/status-integrasi')->with('error', 'Belum bisa terhubung ke Dashboard. Minta pengelola teknis memeriksa menu Lanjutan.');
        }
    }

    /** @return array{0: string, 1: string} [warna Bootstrap, kalimat] — dari catatan panggilan terakhir, tanpa memanggil Dashboard. */
    private function lampu(?ApiConnection $k): array
    {
        if (! $k || ! $k->base_url || ! $k->token) {
            return ['danger', 'Belum disambungkan ke Dashboard'];
        }
        if (! $k->is_active) {
            return ['danger', 'Sambungan ke Dashboard sedang dimatikan'];
        }
        if (is_null($k->last_status)) {
            return ['warning', 'Belum pernah dicoba: tekan "Uji sambungan"'];
        }

        return $k->last_status >= 200 && $k->last_status < 300
            ? ['success', 'Terhubung ke Dashboard']
            : ['danger', 'Panggilan terakhir ke Dashboard gagal'];
    }

    /** Alasan singkat dari jawaban Dashboard (hanya bila berupa daftar galat per data). */
    private function alasan(?string $galat): string
    {
        $pesan = json_decode((string) $galat, true)[0]['message'] ?? null;

        return is_string($pesan) ? ': '.Str::limit(rtrim($pesan, '.'), 120) : '';
    }
}
