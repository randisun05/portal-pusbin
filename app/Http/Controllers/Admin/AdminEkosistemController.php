<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ReferensiItem;
use App\Models\ReferensiJenis;
use App\Services\Pusbin\PusbinClient;
use App\Services\Pusbin\PusbinKonfigurasiException;
use App\Services\Pusbin\PusbinTidakTersedia;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;

/**
 * Ringkasan dari Dashboard (Konsep v2, "informasi turun"), khusus admin: instansi sudah/belum dibina (GET /api/v1/pembinaan/rekap,
 * scope `pembinaan`) dan capaian MPPH (GET /api/v1/mpph/capaian, scope `mpph`). Hanya dibaca, tidak disimpan di basis data;
 * jawaban yang berhasil disimpan sementara di cache. Tiap bagian gagal sendiri-sendiri dengan pesan biasa.
 */
class AdminEkosistemController extends Controller
{
    private const CACHE_MENIT = 10;

    private const MAKS_HALAMAN = 20;   // 20 x 500 baris, jauh di atas jumlah instansi

    public function index(Request $request, PusbinClient $client)
    {
        $v = $request->validate([
            'tahun' => 'nullable|integer|min:2020|max:2100',
            'cari' => 'nullable|string|max:100',
            'segar' => 'nullable|boolean',
        ]);
        $tahun = isset($v['tahun']) ? (int) $v['tahun'] : (int) now()->year;
        $segar = $request->boolean('segar');

        $pembinaan = $this->ambil("pembinaan:{$tahun}", 'pembinaan', $segar, fn () => $this->semuaBaris($client, $tahun));
        $mpph = $this->ambil("mpph:{$tahun}", 'mpph', $segar, fn () => (array) ($client->ambil('/api/v1/mpph/capaian', ['tahun' => $tahun])['data'] ?? []));

        $sudah = collect();
        $belum = null;
        $jumlahInstansi = 0;
        if ($pembinaan['data'] !== null) {
            // Keputusan pengguna 2026-12-03: yang baru mendaftar pun dihitung dibina. Rekap DSB hanya memuat instansi yang punya
            // peserta (terdaftar/hadir) atau konsultasi; baris disamarkan (angka null) berarti pesertanya ada tetapi sedikit.
            $sudah = collect($pembinaan['data'])
                ->filter(fn ($b) => ! empty($b['disamarkan']) || ($b['peserta_terdaftar'] ?? 0) > 0 || ($b['kegiatan_diikuti'] ?? 0) > 0 || ($b['konsultasi'] ?? 0) > 0)
                ->sortBy('instansi_nama', SORT_NATURAL | SORT_FLAG_CASE)->values();
            if ($jenis = ReferensiJenis::kode('instansi')) {
                $semua = ReferensiItem::where('jenis_id', $jenis->id)->where('aktif', true);
                $jumlahInstansi = (clone $semua)->count();
                $kode = $sudah->pluck('instansi_siasn_id')->filter()->map(fn ($k) => (string) $k)->all();
                $cari = mb_strtolower(trim($v['cari'] ?? ''));
                $belum = $semua->when($kode, fn ($q) => $q->whereNotIn('kode', $kode))
                    ->when($cari !== '', fn ($q) => $q->whereRaw('lower(nama) like ?', ["%{$cari}%"]))
                    ->orderBy('nama')->paginate(25, ['kode', 'nama'])->withQueryString();
            }
        }

        return view('admin.integrasi.ekosistem', [
            'title' => 'Ringkasan dari Dashboard', 'tahun' => $tahun, 'cari' => $v['cari'] ?? '',
            'pembinaan' => $pembinaan, 'mpph' => $mpph,
            'sudah' => $this->halaman($sudah, $request), 'belum' => $belum, 'jumlahInstansi' => $jumlahInstansi,
            'sudahBaku' => $sudah->whereNotNull('instansi_siasn_id')->count(),
        ]);
    }

    /** @return array{data: ?array, waktu: ?Carbon, pesan: ?string} */
    private function ambil(string $kunci, string $scope, bool $segar, callable $tarik): array
    {
        $kunci = "ekosistem:{$kunci}";
        if ($segar) {
            Cache::forget($kunci);
        }
        if ($tersimpan = Cache::get($kunci)) {
            return $tersimpan + ['pesan' => null];
        }
        try {
            $hasil = ['data' => $tarik(), 'waktu' => now()];
        } catch (PusbinTidakTersedia|PusbinKonfigurasiException $e) {
            return ['data' => null, 'waktu' => null, 'pesan' => $this->pesan($e->getMessage(), $scope)];
        }
        Cache::put($kunci, $hasil, now()->addMinutes(self::CACHE_MENIT));

        return $hasil + ['pesan' => null];
    }

    private function pesan(string $galat, string $scope): string
    {
        return match (true) {
            str_contains($galat, 'HTTP 403') => "Portal belum diberi izin baca \"{$scope}\" di Dashboard. Minta admin Dashboard menambahkan scope \"{$scope}\" pada klien Portal (menu Manajemen API).",
            str_contains($galat, 'HTTP 401') => 'Dashboard tidak mengenali token Portal. Minta pengelola teknis memeriksa menu Integrasi: Lanjutan.',
            str_contains($galat, 'belum diatur') => 'Portal belum disambungkan ke Dashboard.',
            default => 'Data belum bisa diambil dari Dashboard. Coba lagi beberapa saat.',
        };
    }

    private function semuaBaris(PusbinClient $client, int $tahun): array
    {
        $baris = [];
        $after = 0;
        for ($i = 0; $i < self::MAKS_HALAMAN; $i++) {
            $res = $client->ambil('/api/v1/pembinaan/rekap', ['tahun' => $tahun, 'after_id' => $after, 'limit' => 500]);
            array_push($baris, ...array_values((array) ($res['data'] ?? [])));
            $after = $res['meta']['next_after_id'] ?? null;
            if (! $after) {
                break;
            }
        }

        return $baris;
    }

    private function halaman($baris, Request $request): LengthAwarePaginator
    {
        $hal = max(1, (int) $request->query('hal', 1));

        return (new LengthAwarePaginator($baris->forPage($hal, 25)->values(), $baris->count(), 25, $hal,
            ['path' => $request->url(), 'pageName' => 'hal']))->withQueryString();
    }
}
