<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\ReferensiAlias;
use App\Models\ReferensiItem;
use App\Models\ReferensiJenis;
use App\Services\Pusbin\Referensi;
use Illuminate\Http\Request;

/**
 * Pencarian referensi baku untuk formulir publik (POR-02). Hanya jenis yang diizinkan route dan hanya kode + nama.
 * Mencari pada nama baku DAN alias yang disetujui DSB (mis. "Pemerintah Kabupaten Sleman" → "Pemerintah Kab. Sleman").
 * Butir yang cocok persis dengan teks (aturan sama dengan server: kode → nama → alias → peta manual) ditandai `persis`
 * dan diletakkan pertama, agar formulir bisa mengisi kode baku walau teks yang diketik adalah alias.
 */
class ReferensiCariController extends Controller
{
    public function __invoke(Request $request, string $jenis, Referensi $referensi)
    {
        $q = Referensi::normal(mb_substr((string) $request->query('q'), 0, 100));
        $j = ReferensiJenis::kode($jenis);
        if (mb_strlen($q) < 3 || ! $j) {
            return response()->json([]);
        }

        $pola = '%'.str_replace(['%', '_'], ['\%', '\_'], $q).'%';
        $kodeAlias = ReferensiAlias::where('jenis_id', $j->id)->where('teks_normal', 'like', $pola)->limit(15)->pluck('kode');

        $hasil = ReferensiItem::where('jenis_id', $j->id)->where('aktif', true)
            ->where(fn ($w) => $w->whereRaw('lower(nama) like ?', [$pola])->orWhereIn('kode', $kodeAlias))
            ->orderByRaw('length(nama)')->orderBy('nama')
            ->limit(15)->get(['kode', 'nama'])
            ->map(fn ($i) => ['kode' => $i->kode, 'nama' => $i->nama]);

        $persis = $referensi->cocokkan($jenis, $q);
        if ($persis && $persis->aktif) {
            $hasil = $hasil->reject(fn ($i) => $i['kode'] === $persis->kode)
                ->prepend(['kode' => $persis->kode, 'nama' => $persis->nama, 'persis' => true]);
        }

        return response()->json($hasil->values());
    }
}
