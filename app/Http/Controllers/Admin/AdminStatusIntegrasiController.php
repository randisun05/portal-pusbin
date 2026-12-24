<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ApiConnection;
use App\Models\IntegrasiOutbox;
use App\Models\Kegiatan;
use App\Models\ReferensiJenis;
use App\Models\Pengaturan;
use App\Models\ReferensiPetaLokal;
use App\Services\Pusbin\PusbinClient;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Konsep v2 G5, lapis 1: status integrasi dalam bahasa biasa + daftar "perlu tindakan" (pemetaan teks, kegiatan belum lengkap).
 * Hal teknis (token, dataset, outbox, log) ada di konsol "Lanjutan" (AdminIntegrasiController).
 */
class AdminStatusIntegrasiController extends Controller
{
    private const BATAS_KIRIM_HARI = 3;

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
        $bermasalah = IntegrasiOutbox::whereNull('diselesaikan_pada')->where('updated_at', '>=', now()->subDays(7))
            ->where(fn ($q) => $q->whereIn('status', ['ditolak', 'sebagian'])->orWhere(fn ($w) => $w->where('status', 'gagal')->whereNull('jadwal_berikut')))
            ->latest('id')->get(['id', 'dataset', 'status', 'galat_terakhir']);
        $tertunda = IntegrasiOutbox::whereNull('diselesaikan_pada')->where('status', 'gagal')->whereNotNull('jadwal_berikut')->count();

        $hariIni = IntegrasiOutbox::whereDate('terkirim_pada', today());
        $terakhir = IntegrasiOutbox::max('terkirim_pada');
        $diperbarui = ReferensiJenis::max('disinkron_pada');

        $tindakan = [];
        foreach ($bermasalah->groupBy('dataset') as $kode => $baris) {
            $tindakan[] = 'Sebagian '.(self::NAMA_DATA[$kode] ?? $kode).' belum diterima Dashboard ('.$baris->count().' kiriman)'
                .$this->alasan($baris->first()->galat_terakhir).'. Perbaiki datanya, atau minta pengelola teknis memeriksa menu Lanjutan.';
        }
        $kirimLama = $this->peringatanKirimLama($terakhir ? Carbon::parse($terakhir) : null);
        if ($kirimLama) {
            array_unshift($tindakan, $kirimLama);
        }
        if ($menunggu) {
            $tindakan[] = "{$menunggu} nama instansi/jabatan belum dikenali Dashboard: pilih padanannya di bawah.";
        }
        if ($jumlahBelumLengkap) {
            $tindakan[] = "{$jumlahBelumLengkap} kegiatan belum lengkap (tanggal, moda, atau jenis): lengkapi di bawah.";
        }

        return view('admin.integrasi.status', [
            'title' => 'Status Integrasi',
            'lampu' => $this->lampu($koneksi, (bool) $kirimLama),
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
    private function lampu(?ApiConnection $k, bool $kirimLama = false): array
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

        if ($k->last_status >= 200 && $k->last_status < 300) {
            return $kirimLama ? ['warning', 'Terhubung ke Dashboard, tetapi data lama belum terkirim'] : ['success', 'Terhubung ke Dashboard'];
        }

        return ['danger', 'Panggilan terakhir ke Dashboard gagal'];
    }

    /**
     * Peringatan bila ada yang perlu dikirim tetapi kiriman berhasil terakhir sudah lebih tua dari batas hari
     * (pengaturan `integrasi.peringatan_kirim_hari`, bawaan 3). "Perlu dikirim" = ada kiriman menunggu/gagal di outbox,
     * atau ada data kegiatan/peserta/konsultasi yang diubah setelah kiriman berhasil terakhir. Outbox kosong dan tidak
     * ada perubahan baru = tidak ada peringatan (tidak ada yang tertahan).
     */
    private function peringatanKirimLama(?Carbon $terakhir): ?string
    {
        $batas = max(1, (int) Pengaturan::nilai('integrasi.peringatan_kirim_hari', self::BATAS_KIRIM_HARI));
        if ($terakhir && $terakhir->gt(now()->subDays($batas))) {
            return null;
        }
        $antre = IntegrasiOutbox::whereNull('diselesaikan_pada')->whereIn('status', ['menunggu', 'gagal'])->exists();
        $perubahan = collect(['kegiatans', 'absensis', 'konsultasis'])->map(fn ($t) => DB::table($t)->max('updated_at'))->filter()->max();
        $adaPerubahan = $perubahan && (! $terakhir || Carbon::parse($perubahan)->gt($terakhir));
        if (! $antre && ! $adaPerubahan) {
            return null;
        }

        return $terakhir
            ? 'Data terakhir terkirim '.(int) $terakhir->diffInDays(now()).' hari lalu; periksa penjadwal (integrasi:kirim).'
            : 'Belum ada data yang pernah terkirim ke Dashboard; periksa penjadwal (integrasi:kirim).';
    }

    /** Alasan singkat dari jawaban Dashboard (hanya bila berupa daftar galat per data). */
    private function alasan(?string $galat): string
    {
        $pesan = json_decode((string) $galat, true)[0]['message'] ?? null;

        return is_string($pesan) ? ': '.Str::limit(rtrim($pesan, '.'), 120) : '';
    }
}
