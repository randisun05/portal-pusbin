<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Lampiran;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/** Unduh lampiran kiriman pengguna. Berkas disimpan di disk privat, jadi ini satu-satunya jalan membukanya. */
class AdminLampiranController extends Controller
{
    public function show(Request $request, Lampiran $lampiran)
    {
        $izin = Lampiran::IZIN[$lampiran->lampirable_type] ?? null;
        abort_unless($izin && $request->user()->hasPermission($izin), 403, 'Anda tidak memiliki izin untuk membuka lampiran ini.');

        // Berkas lama yang belum dipindahkan (lampiran:amankan) masih berada di disk publik.
        $disk = collect([Lampiran::DISK, 'public'])->first(fn ($d) => Storage::disk($d)->exists($lampiran->path));
        abort_unless($disk, 404, 'Berkas lampiran tidak ditemukan.');

        // Selalu diunduh, tidak ditampilkan: isi dan jenis berkas berasal dari pengirim.
        return Storage::disk($disk)->download($lampiran->path, str_replace(['/', '\\', '%'], '-', $lampiran->nama_asli), [
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }
}
