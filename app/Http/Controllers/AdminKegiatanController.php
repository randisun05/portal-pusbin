<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use App\Models\Kegiatan;
use App\Models\MateriPaparan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Contracts\Service\Attribute\Required;
use App\Http\Controllers\Concerns\GeneratesKegiatanQr;
use App\Models\ReferensiItem;
use App\Services\Pusbin\Referensi;
use Illuminate\Validation\ValidationException;

class AdminKegiatanController extends Controller
{
    use GeneratesKegiatanQr;
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        return view('admin.kegiatan.index', [
            "kegiatans" => Kegiatan::with('notula:id,kegiatan_id,disahkan_pada')->latest()->get(),
        ]);
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        return view('admin.kegiatan.create', $this->opsiForm());
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {

        $request->validate([
            'nama'  => 'Required',
            'waktu' => [
                'required',
                'date',
                'after_or_equal:today', // Memastikan waktu setidaknya sama dengan hari ini
            ],
            'batas_presensi' => 'nullable|date',
            'link'  => 'Required',
            'jenis'  => 'Required',
            'image'  => 'required|image|max:5120',
        ] + $this->aturanBaku(), [
            'image.required' => 'Gambar kegiatan wajib diunggah.',
        ]);
        $baku = $this->nilaiBaku($request);

        $image = $request->file('image')->store('post-image');
        $slug = $this->slugUnik($request->nama);

        Kegiatan::create([
            'nama'  => $request->nama,
            'waktu'  => $request->waktu,
            'batas_presensi'  => $request->batas_presensi,
            'image'  => $image,
            'link'  => $request->link,
            'slug'  => $slug,
        ] + $baku);


        return redirect()->to('/admin/kegiatan')->with('success', 'Kegiatan Berhasil Ditambah');
    }

    /**
     * Display the specified resource.
     *
     * @param  \App\Models\Kegiatan  $kegiatan
     * @return \Illuminate\Http\Response
     */
    public function show(Kegiatan $kegiatan)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  \App\Models\Kegiatan  $kegiatan
     * @return \Illuminate\Http\Response
     */
    public function edit(Kegiatan $kegiatan)
    {

        return view('admin.kegiatan.edit', ['kegiatan' => $kegiatan] + $this->opsiForm());
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\Models\Kegiatan  $kegiatan
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, $id)
    {


        $request->validate([
            'nama'  => 'Required',
            'waktu' => [
                'required',
                'date',
                // Kegiatan yang sudah lewat tetap bisa disunting (mis. dibuat Non Aktif) selama waktunya tidak diubah.
                ...($this->waktuSama($request->waktu, Kegiatan::findOrFail($id)->waktu) ? [] : ['after_or_equal:today']),
            ],
            'batas_presensi' => 'nullable|date',
            'link'  => 'Required',
            'jenis'  => 'Required',
            'status'  => 'required|in:0,1,2',
        ] + $this->aturanBaku());
        $baku = $this->nilaiBaku($request);


        // Slug TIDAK diubah saat disunting: tautan & QR presensi yang sudah dibagikan memakai slug lama.
        // (Dulu slug dihitung ulang setiap simpan dan cek "sudah ada" ikut mencocokkan kegiatan ini sendiri,
        // sehingga setiap simpan menambah akhiran -1.)

        if ($request->file('image')) {
            $image = $request->file('image')->store('post-image');
            Kegiatan::where('id', $id)->update([
                'nama'  => $request->nama,
                'waktu'  => $request->waktu,
                'batas_presensi'  => $request->batas_presensi,
                'image'  => $image,
                'link'  => $request->link,
                'status'  => (string) $request->status, // enum MySQL: angka dibaca sebagai urutan, bukan nilai
            ] + $baku);
        } else {

            Kegiatan::where('id', $id)->update([
                'nama'  => $request->nama,
                'waktu'  => $request->waktu,
                'batas_presensi'  => $request->batas_presensi,
                'link'  => $request->link,
                'status'  => (string) $request->status, // enum MySQL: angka dibaca sebagai urutan, bukan nilai
            ] + $baku);
        }

        return redirect('/admin/kegiatan')->with('success', 'Kegiatan Berhasil Diupdate');
    }

    /** Sama sampai menit; format tersimpan bisa "2026-08-24 09:00:00" sedangkan formulir mengirim "2026-08-24T09:00". */
    private function waktuSama($baru, $lama): bool
    {
        try {
            return filled($baru) && filled($lama) && Carbon::parse($baru)->format('Y-m-d H:i') === Carbon::parse($lama)->format('Y-m-d H:i');
        } catch (\Throwable $e) {
            return false; // teks lama yang bukan tanggal, mis. "menyusul"
        }
    }

    /** Slug URL dari nama kegiatan (Str::slug: tanpa tanda kurung/tanda baca), unik dengan akhiran -1, -2, ... */
    private function slugUnik(string $nama): string
    {
        $dasar = \Illuminate\Support\Str::slug($nama) ?: 'kegiatan';
        $slug = $dasar;
        for ($n = 1; Kegiatan::where('slug', $slug)->exists(); $n++) {
            $slug = "{$dasar}-{$n}";
        }

        return $slug;
    }

    /** Pilihan formulir: jenis dari referensi baku `jenis-pembinaan` (POR-03) dan moda kontrak A6.1. */
    private function opsiForm(): array
    {
        return ['jenisBaku' => $this->jenisBaku(), 'modaOpsi' => Kegiatan::MODA];
    }

    private function jenisBaku()
    {
        return ReferensiItem::whereHas('jenis', fn ($q) => $q->where('kode', 'jenis-pembinaan'))
            ->where('aktif', true)->orderBy('nama')->get(['id', 'kode', 'nama']);
    }

    private function aturanBaku(): array
    {
        return [
            'tanggal_selesai' => 'required|date',
            'moda' => 'required|in:'.implode(',', array_keys(Kegiatan::MODA)),
        ];
    }

    /**
     * Kolom baku POR-03. Bila referensi jenis-pembinaan sudah tersedia, `jenis` berisi kode baku dan teks `jenis` diisi nama bakunya;
     * selama referensi masih kosong (masa transisi), `jenis` tetap teks dan dipetakan lewat antrean konsol.
     */
    private function nilaiBaku(Request $request): array
    {
        $tanggalMulai = Carbon::parse($request->waktu)->toDateString();
        if (Carbon::parse($request->tanggal_selesai)->lt(Carbon::parse($tanggalMulai))) {
            throw ValidationException::withMessages(['tanggal_selesai' => 'Tanggal selesai tidak boleh sebelum tanggal pelaksanaan.']);
        }

        $daftar = $this->jenisBaku();
        if ($daftar->isNotEmpty()) {
            $item = $daftar->firstWhere('kode', $request->jenis);
            if (! $item) {
                throw ValidationException::withMessages(['jenis' => 'Pilih jenis kegiatan dari daftar.']);
            }
            $jenis = $item->nama;
            $itemId = $item->id;
        } else {
            $jenis = $request->jenis;
            $itemId = app(Referensi::class)->cocokkan('jenis-pembinaan', $jenis)?->id;
        }

        return [
            'jenis' => $jenis,
            'jenis_item_id' => $itemId,
            'tanggal_mulai' => $tanggalMulai,
            'tanggal_selesai' => Carbon::parse($request->tanggal_selesai)->toDateString(),
            'moda' => $request->moda,
        ];
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  \App\Models\Kegiatan  $kegiatan
     * @return \Illuminate\Http\Response
     */
    public function destroy(Kegiatan $kegiatan)
    {
        Kegiatan::destroy($kegiatan->id);
        return redirect('/admin/kegiatan')->with('success', 'Kegiatan Berhasil Dihapus');
    }

    /**
     * Tampilkan QR absensi kegiatan (untuk dicetak/ditampilkan di layar saat acara).
     *
     * @param  \App\Models\Kegiatan  $kegiatan
     * @return \Illuminate\Http\Response
     */
    public function qrAbsensi(Kegiatan $kegiatan)
    {
        return view('admin.kegiatan.qr-absensi', [
            'kegiatan' => $kegiatan,
            'qrCodeDataUri' => $this->absensiQrCodeDataUri($kegiatan),
        ]);
    }

    /**
     * Display the materi paparan list for the given kegiatan.
     *
     * @param  \App\Models\Kegiatan  $kegiatan
     * @return \Illuminate\Http\Response
     */
    public function materiIndex(Kegiatan $kegiatan)
    {
        return view('admin.kegiatan.materi', [
            'kegiatan' => $kegiatan,
            'materis' => $kegiatan->materis,
        ]);
    }

    /**
     * Store a newly uploaded materi paparan for the given kegiatan.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\Models\Kegiatan  $kegiatan
     * @return \Illuminate\Http\Response
     */
    public function materiStore(Request $request, Kegiatan $kegiatan)
    {
        $request->validate([
            'judul' => 'required',
            'file' => 'required|file|mimes:pdf,ppt,pptx,doc,docx|max:20480',
            'keterangan' => 'nullable',
        ]);

        $file = $request->file('file')->store('materi-paparan');

        MateriPaparan::create([
            'kegiatan_id' => $kegiatan->id,
            'judul' => $request->judul,
            'file' => $file,
            'keterangan' => $request->keterangan,
            'urutan' => $kegiatan->materis()->count(),
        ]);

        return redirect("/admin/kegiatan/{$kegiatan->id}/materi")->with('success', 'Materi Paparan Berhasil Ditambah');
    }

    /**
     * Remove the given materi paparan.
     *
     * @param  \App\Models\Kegiatan  $kegiatan
     * @param  \App\Models\MateriPaparan  $materi
     * @return \Illuminate\Http\Response
     */
    public function materiDestroy(Kegiatan $kegiatan, MateriPaparan $materi)
    {
        if ($materi->kegiatan_id !== $kegiatan->id) {
            abort(404);
        }

        Storage::delete($materi->file);
        $materi->delete();

        return redirect("/admin/kegiatan/{$kegiatan->id}/materi")->with('success', 'Materi Paparan Berhasil Dihapus');
    }
}
