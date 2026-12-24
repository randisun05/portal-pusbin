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
    public function index()
    {
        return view('admin.notula.index', [
            'notulas' => Notula::with('kegiatan:id,nama,waktu')->latest()
                ->get(['id', 'kegiatan_id', 'judul', 'waktu', 'tampil_publik', 'disahkan_pada', 'created_at']),
        ]);
    }

    /** Formulir notula rapat internal. */
    public function create()
    {
        return view('admin.notula.form', ['notula' => new Notula(), 'action' => '/admin/notula']);
    }

    public function store(Request $request)
    {
        return $this->simpan($request, new Notula());
    }

    /** Pintu dari daftar Kegiatan: buka notula yang sudah ada, atau formulir kosong. */
    public function createKegiatan(Kegiatan $kegiatan)
    {
        if ($kegiatan->notula) {
            return $this->kembali($kegiatan->notula);
        }

        return view('admin.notula.form', [
            'notula' => (new Notula(['kegiatan_id' => $kegiatan->id]))->setRelation('kegiatan', $kegiatan),
            'action' => "/admin/kegiatan/{$kegiatan->id}/notula",
        ]);
    }

    public function storeKegiatan(Request $request, Kegiatan $kegiatan)
    {
        if ($kegiatan->notula) {
            return $this->kembali($kegiatan->notula)->with('error', 'Notula kegiatan ini sudah dibuat oleh admin lain. Ini isinya.');
        }

        return $this->simpan($request, (new Notula(['kegiatan_id' => $kegiatan->id]))->setRelation('kegiatan', $kegiatan));
    }

    public function edit(Notula $notula)
    {
        return view('admin.notula.form', ['notula' => $notula, 'action' => "/admin/notula/{$notula->id}"]);
    }

    public function update(Request $request, Notula $notula)
    {
        if ($notula->isDisahkan()) {
            return $this->kembali($notula)->with('error', 'Notula sudah disahkan. Buka kembali dulu bila ingin mengubahnya.');
        }

        return $this->simpan($request, $notula);
    }

    /** Simpan draf; dengan `aksi=sahkan`, simpan sekaligus sahkan agar ketikan terakhir ikut disahkan. */
    private function simpan(Request $request, Notula $notula)
    {
        $internal = $notula->isRapatInternal();
        $sahkan = $request->input('aksi') === 'sahkan';

        $data = $request->validate(($internal ? [
            'judul' => 'required|string|max:255',
            'waktu' => 'required|date',
            'peserta' => 'nullable|string|max:5000',
        ] : []) + [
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
            'judul.required' => 'Judul rapat wajib diisi.',
            'waktu.required' => 'Waktu rapat wajib diisi.',
            'pimpinan.required' => 'Pimpinan wajib diisi sebelum disahkan.',
            'notulis.required' => 'Notulis wajib diisi sebelum disahkan.',
            'isi.required' => 'Isi notula wajib diisi sebelum disahkan.',
            'tindak_lanjut.*.uraian.required_with' => 'Uraian tindak lanjut wajib diisi.',
            'tindak_lanjut.*.tenggat.date_format' => 'Tenggat tindak lanjut tidak valid.',
        ]);

        if ($internal) {
            $notula->fill(['judul' => $data['judul'], 'waktu' => $data['waktu'], 'peserta' => $data['peserta'] ?? null]);
        }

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
        $this->catat($aksi, $notula, $sahkan ? 'disahkan' : 'disimpan sebagai draf');

        return $this->kembali($notula)->with('success', $sahkan ? 'Notula Berhasil Disahkan' : 'Draf Notula Berhasil Disimpan');
    }

    /** Kembalikan ke draf. Tampilan publik ikut dimatikan supaya revisi tidak langsung terbit. */
    public function buka(Notula $notula)
    {
        abort_unless($notula->isDisahkan(), 404);
        $notula->update(['disahkan_pada' => null, 'disahkan_oleh' => null, 'tampil_publik' => false]);
        $this->catat('updated', $notula, 'dibuka kembali');

        return $this->kembali($notula)->with('success', 'Notula Dibuka Kembali Sebagai Draf');
    }

    /** Hanya notula kegiatan yang sudah sah. Rapat internal tidak punya jalan ke publik. */
    public function tampil(Request $request, Notula $notula)
    {
        abort_if($notula->isRapatInternal() || ! $notula->isDisahkan(), 404);
        $publik = $request->validate(['tampil_publik' => 'required|boolean'])['tampil_publik'];
        $notula->update(['tampil_publik' => $publik]);
        $this->catat('updated', $notula, $publik ? 'ditampilkan ke publik' : 'dijadikan internal');

        return $this->kembali($notula)->with('success', $publik ? 'Notula Ditampilkan ke Publik' : 'Notula Dijadikan Internal');
    }

    public function destroy(Notula $notula)
    {
        if ($notula->isDisahkan()) {
            return $this->kembali($notula)->with('error', 'Notula yang sudah disahkan tidak bisa dihapus. Buka kembali dulu.');
        }

        $notula->delete();
        $this->catat('deleted', $notula, 'dihapus');

        return redirect('/admin/notula')->with('success', 'Notula Berhasil Dihapus');
    }

    public function pdf(Notula $notula)
    {
        return Pdf::loadView('admin.notula.pdf', [
            'notula' => $notula,
            'jumlahHadir' => $notula->kegiatan?->absensis->filter->sudahHadir()->count(),
        ])->setPaper('a4', 'portrait')->download('Notula-'.Str::limit(Str::slug($notula->namaAcara()), 60, '').'.pdf');
    }

    private function kembali(Notula $notula)
    {
        return redirect("/admin/notula/{$notula->id}");
    }

    private function catat(string $aksi, Notula $notula, string $kejadian): void
    {
        AuditLog::record($aksi, 'Notula "'.Str::limit($notula->namaAcara(), 60).'" '.$kejadian, 'Notula', $notula->id);
    }
}
