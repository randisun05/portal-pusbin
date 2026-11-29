<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\ReferensiItem;
use App\Services\Pusbin\Referensi;
use Illuminate\Http\Request;

/** Pencarian referensi baku untuk formulir publik (POR-02). Hanya jenis yang diizinkan route dan hanya kode + nama. */
class ReferensiCariController extends Controller
{
    public function __invoke(Request $request, string $jenis)
    {
        $q = Referensi::normal(mb_substr((string) $request->query('q'), 0, 100));
        if (mb_strlen($q) < 3) {
            return response()->json([]);
        }

        return ReferensiItem::whereHas('jenis', fn ($w) => $w->where('kode', $jenis))
            ->where('aktif', true)
            ->whereRaw('lower(nama) like ?', ['%'.str_replace(['%', '_'], ['\%', '\_'], $q).'%'])
            ->orderByRaw('length(nama)')->orderBy('nama')
            ->limit(15)->get(['kode', 'nama']);
    }
}
