<?php

namespace App\Services\Pusbin;

use App\Models\JadwalUkomDsb;
use App\Models\Pengaturan;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Menyalin jadwal uji kompetensi dari Dashboard (G6): GET /api/v1/ukom/jadwal?updated_since=&after_id=&limit=, scope `jadwal-ukom`.
 * meta.generated_at halaman pertama disimpan dan dipakai sebagai updated_since berikutnya (hanya bila seluruh halaman berhasil).
 * Baris berstatus `batal` tetap disalin agar tampilan ikut berubah. Tanpa data pribadi.
 */
class SinkronJadwalUkom
{
    public const KUNCI = 'integrasi.jadwal_ukom.disinkron_pada';

    public const MAKS_HALAMAN = 100;

    public function __construct(private PusbinClient $client)
    {
    }

    /** @return int jumlah baris yang diterima dari Dashboard */
    public function jalankan(bool $penuh = false): int
    {
        $sejak = $penuh ? null : Pengaturan::nilai(self::KUNCI);
        $after = 0;
        $jumlah = 0;
        $tanda = null;
        for ($i = 0; $i < self::MAKS_HALAMAN; $i++) {
            $res = $this->client->ambil('/api/v1/ukom/jadwal', array_filter(['updated_since' => $sejak, 'after_id' => $after, 'limit' => 500], fn ($v) => $v !== null));
            $tanda ??= $res['meta']['generated_at'] ?? now()->toIso8601String();
            $data = (array) ($res['data'] ?? []);
            DB::transaction(fn () => array_map(fn ($b) => $this->simpan((array) $b), $data));
            $jumlah += count($data);
            $berikut = $res['meta']['next_after_id'] ?? null;
            if (! ($res['meta']['has_more'] ?? false) || $berikut === null || (int) $berikut <= $after) {
                break;
            }
            $after = (int) $berikut;
        }
        Pengaturan::simpan(self::KUNCI, $tanda);

        return $jumlah;
    }

    private function simpan(array $b): void
    {
        if (empty($b['id']) || empty($b['periode_ref'])) {
            return;
        }
        JadwalUkomDsb::updateOrCreate(['dsb_id' => (int) $b['id']], [
            'periode_ref' => mb_substr((string) $b['periode_ref'], 0, 64),
            'nama' => mb_substr((string) ($b['nama'] ?? $b['periode_ref']), 0, 255),
            'jenis_ujian_kode' => $b['jenis_ujian_kode'] ?? null,
            'batas_daftar' => $b['batas_daftar'] ?? null,
            'tanggal_mulai' => $b['tanggal_mulai'] ?? null,
            'tanggal_selesai' => $b['tanggal_selesai'] ?? null,
            'status' => (string) ($b['status'] ?? 'terjadwal'),
            'diperbarui_pusat_pada' => isset($b['updated_at']) ? Carbon::parse($b['updated_at'])->setTimezone(config('app.timezone')) : null,
        ]);
    }
}
