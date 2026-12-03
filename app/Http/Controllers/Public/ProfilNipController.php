<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Services\Pusbin\ProfilNip;
use Illuminate\Http\Request;

/** POST (NIP tidak masuk URL/log akses). Semua kegagalan dijawab sama: {ditemukan:false}. */
class ProfilNipController extends Controller
{
    public function __invoke(Request $request, ProfilNip $profil)
    {
        $nip = (string) $request->input('nip');
        $hasil = preg_match('/^[0-9]{18}$/D', $nip) ? $profil->cari($nip) : null;

        return response()->json($hasil ? ['ditemukan' => true] + $hasil : ['ditemukan' => false])
            ->header('Cache-Control', 'no-store');
    }
}
