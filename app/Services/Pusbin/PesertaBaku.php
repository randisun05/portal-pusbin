<?php

namespace App\Services\Pusbin;

use App\Models\ReferensiItem;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * POR-02: menyelesaikan isian instansi/jabatan formulir publik ke butir referensi baku.
 *
 * - Bila salinan referensi sudah ada: instansi wajib cocok dengan butir baku (dipilih dari daftar, atau teks yang sama persis dengan
 *   nama/alias baku); jabatan wajib cocok dengan `jabatan-fungsional`, kecuali peserta mencentang "bukan jabatan fungsional".
 * - Selama salinan referensi masih kosong (masa transisi): teks diterima apa adanya dan dipetakan kemudian lewat backfill.
 */
class PesertaBaku
{
    public const INSTANSI = 'instansi';

    public const JABATAN = 'jabatan-fungsional';

    public function __construct(private Referensi $referensi)
    {
    }

    public static function tersedia(string $jenisKode): bool
    {
        return ReferensiItem::whereHas('jenis', fn ($q) => $q->where('kode', $jenisKode))->where('aktif', true)->exists();
    }

    /** Aturan validasi tambahan untuk kolom bantu formulir. */
    public static function aturan(): array
    {
        return [
            'instansi_kode' => 'nullable|string|max:64',
            'jabatan_kode' => 'nullable|string|max:64',
            'jabatan_lainnya' => 'nullable|boolean',
        ];
    }

    /** @return array{instansi: string, instansi_item_id: ?int} */
    public function instansi(Request $request): array
    {
        $item = $this->cari(self::INSTANSI, $request->input('instansi_kode'), $request->input('instansi'));
        if ($item) {
            return ['instansi' => $item->nama, 'instansi_item_id' => $item->id];
        }
        if (self::tersedia(self::INSTANSI)) {
            throw ValidationException::withMessages(['instansi' => 'Pilih instansi dari daftar yang muncul saat mengetik.']);
        }

        return ['instansi' => trim((string) $request->input('instansi')), 'instansi_item_id' => null];
    }

    /**
     * `jabatan_bukan_jf` = peserta mencentang "bukan jabatan fungsional": teksnya tidak dipetakan/diusulkan ke referensi JF (T-16).
     *
     * @return array{jabatan: string, jabatan_item_id: ?int, jabatan_bukan_jf: bool}
     */
    public function jabatan(Request $request): array
    {
        $teks = trim((string) $request->input('jabatan'));
        if ($request->boolean('jabatan_lainnya')) {
            return ['jabatan' => $teks, 'jabatan_item_id' => null, 'jabatan_bukan_jf' => true];
        }

        $item = $this->cari(self::JABATAN, $request->input('jabatan_kode'), $teks);
        if ($item) {
            return ['jabatan' => $item->nama, 'jabatan_item_id' => $item->id, 'jabatan_bukan_jf' => false];
        }
        if (self::tersedia(self::JABATAN)) {
            throw ValidationException::withMessages(['jabatan' => 'Pilih jabatan dari daftar, atau centang "Jabatan saya bukan jabatan fungsional".']);
        }

        return ['jabatan' => $teks, 'jabatan_item_id' => null, 'jabatan_bukan_jf' => false];
    }

    private function cari(string $jenisKode, ?string $kode, ?string $teks): ?ReferensiItem
    {
        if ($kode) {
            $item = ReferensiItem::whereHas('jenis', fn ($q) => $q->where('kode', $jenisKode))
                ->where('kode', $kode)->where('aktif', true)->first();
            if ($item) {
                return $item;
            }
        }
        $item = $this->referensi->cocokkan($jenisKode, $teks);

        return $item && $item->aktif ? $item : null;
    }
}
