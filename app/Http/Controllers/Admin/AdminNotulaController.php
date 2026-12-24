<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Kegiatan;
use App\Models\Notula;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class AdminNotulaController extends Controller
{
    public function edit(Kegiatan $kegiatan)
    {
        return view('admin.kegiatan.notula', [
            'kegiatan' => $kegiatan,
            'notula' => $kegiatan->notula ?? new Notula(),
        ]);
    }

    /** Simpan draf; dengan `aksi=sahkan`, simpan sekaligus sahkan agar ketikan terakhir ikut disahkan. */
    public function update(Request $request, Kegiatan $kegiatan)
    {
        $notula = $kegiatan->notula ?? new Notula(['kegiatan_id' => $kegiatan->id]);

        if ($notula->isDisahkan()) {
            return $this->kembali($kegiatan)->with('error', 'Notula sudah disahkan. Buka kembali dulu bila ingin mengubahnya.');
        }

        $sahkan = $request->input('aksi') === 'sahkan';

        $data = $request->validate([
            'tempat' => 'nullable|string|max:255',
            'pimpinan' => ($sahkan ? 'required' : 'nullable').'|string|max:255',
            'notulis' => ($sahkan ? 'required' : 'nullable').'|string|max:255',
            'isi' => ['bail', $sahkan ? 'required' : 'nullable', 'string', 'max:500000', function ($atribut, $nilai, $gagal) use ($sahkan) {
                if ($sahkan && Notula::isiKosong($nilai)) {
                    $gagal('Isi notula wajib diisi sebelum disahkan.');
                }
            }],
            'tindak_lanjut' => 'nullable|array|max:50',
            'tindak_lanjut.*.uraian' => 'nullable|required_with:tindak_lanjut.*.penanggung_jawab,tindak_lanjut.*.tenggat|string|max:500',
            'tindak_lanjut.*.penanggung_jawab' => 'nullable|string|max:255',
            'tindak_lanjut.*.tenggat' => 'nullable|date_format:Y-m-d',
        ], [
            'pimpinan.required' => 'Pimpinan wajib diisi sebelum disahkan.',
            'notulis.required' => 'Notulis wajib diisi sebelum disahkan.',
            'isi.required' => 'Isi notula wajib diisi sebelum disahkan.',
            'tindak_lanjut.*.uraian.required_with' => 'Uraian tindak lanjut wajib diisi.',
            'tindak_lanjut.*.tenggat.date_format' => 'Tenggat tindak lanjut tidak valid.',
        ]);

        $notula->fill([
            'tempat' => $data['tempat'] ?? null,
            'pimpinan' => $data['pimpinan'] ?? null,
            'notulis' => $data['notulis'] ?? null,
            'isi' => $data['isi'] ?? null,
            'tindak_lanjut' => collect($data['tindak_lanjut'] ?? [])
                ->filter(fn ($baris) => filled($baris['uraian'] ?? null))
                ->map(fn ($baris) => [
                    'uraian' => $baris['uraian'],
                    'penanggung_jawab' => $baris['penanggung_jawab'] ?? null,
                    'tenggat' => $baris['tenggat'] ?? null,
                ])->values()->all(),
        ]);

        if ($sahkan) {
            $notula->fill(['disahkan_pada' => now(), 'disahkan_oleh' => $request->user()->id]);
        }

        $aksi = $notula->exists ? 'updated' : 'created';
        $notula->save();
        $this->catat($aksi, $kegiatan, $notula, $sahkan ? 'disahkan' : 'disimpan sebagai draf');

        return $this->kembali($kegiatan)->with('success', $sahkan ? 'Notula Berhasil Disahkan' : 'Draf Notula Berhasil Disimpan');
    }

    /** Kembalikan ke draf. Tampilan publik ikut dimatikan supaya revisi tidak langsung terbit. */
    public function buka(Kegiatan $kegiatan)
    {
        $notula = $this->notulaDisahkan($kegiatan);
        $notula->update(['disahkan_pada' => null, 'disahkan_oleh' => null, 'tampil_publik' => false]);
        $this->catat('updated', $kegiatan, $notula, 'dibuka kembali');

        return $this->kembali($kegiatan)->with('success', 'Notula Dibuka Kembali Sebagai Draf');
    }

    public function tampil(Request $request, Kegiatan $kegiatan)
    {
        $notula = $this->notulaDisahkan($kegiatan);
        $publik = $request->validate(['tampil_publik' => 'required|boolean'])['tampil_publik'];
        $notula->update(['tampil_publik' => $publik]);
        $this->catat('updated', $kegiatan, $notula, $publik ? 'ditampilkan ke publik' : 'dijadikan internal');

        return $this->kembali($kegiatan)->with('success', $publik ? 'Notula Ditampilkan ke Publik' : 'Notula Dijadikan Internal');
    }

    public function pdf(Kegiatan $kegiatan)
    {
        abort_unless($kegiatan->notula, 404);

        return Pdf::loadView('admin.kegiatan.notula-pdf', [
            'kegiatan' => $kegiatan,
            'notula' => $kegiatan->notula,
            'jumlahHadir' => $kegiatan->absensis->filter->sudahHadir()->count(),
        ])->setPaper('a4', 'portrait')->download('Notula-'.Str::limit(Str::slug($kegiatan->nama), 60, '').'.pdf');
    }

    private function notulaDisahkan(Kegiatan $kegiatan): Notula
    {
        abort_unless($kegiatan->notula?->isDisahkan(), 404);

        return $kegiatan->notula;
    }

    private function kembali(Kegiatan $kegiatan)
    {
        return redirect("/admin/kegiatan/{$kegiatan->id}/notula");
    }

    private function catat(string $aksi, Kegiatan $kegiatan, Notula $notula, string $kejadian): void
    {
        AuditLog::record($aksi, 'Notula "'.Str::limit($kegiatan->nama, 60).'" '.$kejadian, 'Notula', $notula->id);
    }
}
