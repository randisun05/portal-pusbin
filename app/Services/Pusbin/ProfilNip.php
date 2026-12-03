<?php

namespace App\Services\Pusbin;

use App\Models\ReferensiItem;

/**
 * Isi otomatis formulir publik dari NIP (keputusan pengguna: sumbernya Dashboard GET /api/v1/jf/ringkas/{nip}, scope `jf-ringkas`, bukan SIASN).
 * Yang diteruskan ke peramban hanya nama TERSAMAR, jabatan (berikut jenjang), dan instansi. Tidak disimpan, tidak di-cache,
 * dan sengaja tidak lewat PusbinClient: path berisi NIP tidak boleh masuk log panggilan atau pesan galat Portal.
 */
class ProfilNip
{
    /** @return ?array{nama: string, instansi: ?array, jabatan: ?array} null = tidak ditemukan / tidak tersedia (isi manual) */
    public function cari(string $nip): ?array
    {
        try {
            $koneksi = ApiConnections::koneksi();
            $res = ApiConnections::http($koneksi->key)->timeout(min(5, max(1, (int) $koneksi->timeout)))->get("/api/v1/jf/ringkas/{$nip}");
        } catch (\Throwable $e) {
            return null;
        }
        if (! $res->successful()) {
            return null;
        }
        $d = (array) $res->json('data');
        if (empty($d['nama'])) {
            return null;
        }

        $jabatan = trim(($d['jabatan']['nama'] ?? '').'');
        $jenjang = trim(($d['jabatan']['jenjang'] ?? '').'');
        if ($jabatan !== '' && $jenjang !== '' && mb_stripos($jabatan, $jenjang) === false) {
            $jabatan .= ' '.$jenjang;
        }

        return [
            'nama' => self::samarkan((string) $d['nama']),
            'instansi' => $this->butir(PesertaBaku::INSTANSI, $d['instansi_siasn_id'] ?? null, $d['instansi']['nama'] ?? null),
            'jabatan' => $this->butir(PesertaBaku::JABATAN, $d['jabatan_siasn_id'] ?? null, $jabatan),
        ];
    }

    /** Tiap kata hanya menyisakan 2 huruf awal (1 untuk kata pendek). */
    public static function samarkan(string $nama): string
    {
        return collect(preg_split('/\s+/u', trim($nama), -1, PREG_SPLIT_NO_EMPTY))->map(function ($kata) {
            $sisa = mb_strlen($kata) > 2 ? 2 : 1;

            return mb_substr($kata, 0, $sisa).str_repeat('*', max(1, mb_strlen($kata) - $sisa));
        })->implode(' ');
    }

    /** Butir baku Portal bila referensi sudah ada; selama masih kosong, teks dari Dashboard. @return ?array{nama: string, kode: ?string} */
    private function butir(string $jenis, $kode, ?string $teks): ?array
    {
        if (! PesertaBaku::tersedia($jenis)) {
            return trim((string) $teks) === '' ? null : ['nama' => trim($teks), 'kode' => null];
        }
        $item = $kode ? ReferensiItem::whereHas('jenis', fn ($q) => $q->where('kode', $jenis))
            ->where('kode', (string) $kode)->where('aktif', true)->first() : null;

        return $item ? ['nama' => $item->nama, 'kode' => $item->kode] : null;
    }
}
