<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Jobs\KirimKePusbin;
use App\Models\ApiConnection;
use App\Models\ApiRequestLog;
use App\Models\IntegrasiDataset;
use App\Models\IntegrasiOutbox;
use App\Models\Pengaturan;
use App\Models\ReferensiItem;
use App\Models\ReferensiJenis;
use App\Models\ReferensiPetaLokal;
use App\Services\Pusbin\Outbox;
use App\Services\Pusbin\PusbinClient;
use App\Services\Pusbin\Referensi;
use App\Services\Pusbin\SumberDataset;
use Cron\CronExpression;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;

/** Konsol Integrasi PUSBIN (INTEGRASI.md A7): Koneksi, Dataset Kirim, Outbox, Referensi, Log. Izin: kelola-integrasi. */
class AdminIntegrasiController extends Controller
{
    private const TAB = ['koneksi', 'dataset', 'outbox', 'referensi', 'log'];

    public function index(Request $request)
    {
        $tab = in_array($request->query('tab'), self::TAB, true) ? $request->query('tab') : 'koneksi';
        $data = [
            'title' => 'Integrasi PUSBIN', 'tab' => $tab,
            'koneksi' => ApiConnection::firstWhere('key', 'pusbin'),
            'retensi' => (int) Pengaturan::nilai('integrasi.log_retensi_hari', 90),
        ];

        if ($tab === 'dataset') {
            $data['datasets'] = IntegrasiDataset::orderBy('kode')->get();
            $data['rekonsiliasi'] = Pengaturan::nilai('integrasi.rekonsiliasi');
        } elseif ($tab === 'outbox') {
            $status = $request->query('status');
            $data['status'] = $status;
            $data['ringkas'] = IntegrasiOutbox::selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status');
            $data['outbox'] = IntegrasiOutbox::when($status, fn ($q) => $q->where('status', $status))
                ->latest('id')->paginate(25, ['id', 'dataset', 'idempotency_key', 'jumlah_item', 'status', 'percobaan', 'jadwal_berikut', 'diterima', 'ditolak', 'galat_terakhir', 'terkirim_pada', 'created_at'])
                ->withQueryString();
        } elseif ($tab === 'referensi') {
            $data['jenis'] = ReferensiJenis::withCount(['items', 'alias'])->orderBy('kode')->get();
            $data['antrean'] = ReferensiPetaLokal::with('jenis', 'item')
                ->whereIn('status', [ReferensiPetaLokal::MENUNGGU, ReferensiPetaLokal::DIUSULKAN])
                ->orderByDesc('jumlah_kemunculan')->paginate(25)->withQueryString();
            // POR-03: kegiatan yang tanggalnya gagal diurai atau kolom bakunya belum lengkap.
            $data['kegiatanBelumLengkap'] = \App\Models\Kegiatan::where(fn ($q) => $q->whereNull('tanggal_mulai')->orWhereNull('moda')->orWhereNull('jenis_item_id'))
                ->orderByDesc('id')->limit(100)->get(['id', 'nama', 'waktu', 'jenis', 'tanggal_mulai', 'moda', 'jenis_item_id']);
        } elseif ($tab === 'log') {
            $data['logs'] = ApiRequestLog::where('direction', 'out')->latest('id')->paginate(50)->withQueryString();
        }

        return view('admin.integrasi.index', $data);
    }

    public function updateKoneksi(Request $request)
    {
        $v = $request->validate([
            'base_url' => 'required|url|max:255',
            'token' => 'nullable|string|max:500',
            'timeout' => 'required|integer|min:1|max:120',
            'is_active' => 'nullable|boolean',
            'log_retensi_hari' => 'required|integer|min:1|max:3650',
        ]);
        Pengaturan::simpan('integrasi.log_retensi_hari', (int) $v['log_retensi_hari'], 'angka', $request->user()->id);

        $k = ApiConnection::firstOrNew(['key' => 'pusbin']);
        $k->base_url = rtrim(preg_replace('#/api/v1/?$#', '', $v['base_url']), '/');
        $k->timeout = $v['timeout'];
        $k->is_active = $request->boolean('is_active');
        $k->updated_by = $request->user()->id;
        if (filled($v['token'] ?? null)) {               // kosong = token lama tetap
            $k->token = trim($v['token']);
        }
        $k->save();

        return redirect('/admin/integrasi?tab=koneksi')->with('success', 'Koneksi PUSBIN disimpan.');
    }

    public function ujiKoneksi(PusbinClient $client)
    {
        try {
            $p = $client->ping();

            return redirect('/admin/integrasi?tab=koneksi')->with('success', 'Terhubung ke PUSBIN sebagai "'.($p['client'] ?? '?').'". Dataset yang boleh dikirim: '
                .(implode(', ', (array) ($p['datasets'] ?? [])) ?: '-').'.');
        } catch (\Throwable $e) {
            return redirect('/admin/integrasi?tab=koneksi')->with('error', 'Uji koneksi gagal: '.$e->getMessage());
        }
    }

    /** Daftarkan dataset kirim (kode dataset DSB + kelas SumberDataset), seperti konsol paket v2. */
    public function tambahDataset(Request $request)
    {
        $v = $request->validate([
            'kode' => ['required', 'regex:/^[a-z0-9][a-z0-9\-]{1,59}$/', 'unique:integrasi_dataset,kode'],
            'kelas_sumber' => ['required', 'string', 'max:255', function ($attr, $nilai, $gagal) {
                if (! class_exists($nilai) || ! is_subclass_of($nilai, SumberDataset::class)) {
                    $gagal('Kelas tidak ada atau tidak mengimplementasikan SumberDataset.');
                }
            }],
        ]);
        IntegrasiDataset::create($v + ['aktif' => false, 'ukuran_batch' => 500]);

        return redirect('/admin/integrasi?tab=dataset')->with('success', "Dataset {$v['kode']} didaftarkan (belum aktif).");
    }

    public function updateDataset(Request $request, IntegrasiDataset $dataset)
    {
        $v = $request->validate([
            'jadwal_cron' => ['nullable', 'string', 'max:60', function ($attr, $nilai, $gagal) {
                if ($nilai && ! CronExpression::isValidExpression($nilai)) {
                    $gagal('Format jadwal cron tidak valid (contoh: */15 * * * *).');
                }
            }],
            'ukuran_batch' => 'required|integer|min:1|max:500',
        ]);
        $dataset->update($v + ['aktif' => $request->boolean('aktif')]);

        return redirect('/admin/integrasi?tab=dataset')->with('success', "Dataset {$dataset->kode} disimpan.");
    }

    public function kirimDataset(IntegrasiDataset $dataset)
    {
        Artisan::queue('integrasi:kirim', ['dataset' => $dataset->kode]);

        return redirect('/admin/integrasi?tab=dataset')->with('success', "Pengiriman {$dataset->kode} diantrekan.");
    }

    public function backfillDataset(IntegrasiDataset $dataset)
    {
        $dataset->update(['kursor' => null]);
        Artisan::queue('integrasi:kirim', ['dataset' => $dataset->kode]);

        return redirect('/admin/integrasi?tab=dataset')->with('success', "Kirim ulang semua data {$dataset->kode} diantrekan.");
    }

    public function kirimUlang(IntegrasiOutbox $outbox, Outbox $layanan)
    {
        if (! $outbox->bolehDikirimUlang()) {
            return back()->with('error', 'Batch ini tidak perlu dikirim ulang.');
        }
        $layanan->siapkanUlang($outbox);
        KirimKePusbin::dispatch($outbox->id);

        return back()->with('success', "Batch #{$outbox->id} diantrekan ulang.");
    }

    public function sinkronReferensi()
    {
        Artisan::queue('integrasi:sinkron-referensi');

        return redirect('/admin/integrasi?tab=referensi')->with('success', 'Sinkron referensi diantrekan.');
    }

    public function cariItem(Request $request, ReferensiJenis $jenis)
    {
        $q = Referensi::normal($request->query('q'));

        return ReferensiItem::where('jenis_id', $jenis->id)->where('aktif', true)
            ->when($q !== '', fn ($w) => $w->where(fn ($x) => $x->whereRaw('lower(nama) like ?', ["%{$q}%"])->orWhere('kode', $request->query('q'))))
            ->orderBy('nama')->limit(20)->get(['kode', 'nama']);
    }

    public function petakan(Request $request, ReferensiPetaLokal $peta)
    {
        $v = $request->validate(['kode' => 'required|string|max:64']);
        $item = ReferensiItem::where('jenis_id', $peta->jenis_id)->where('kode', $v['kode'])->first();
        if (! $item) {
            return back()->withErrors(['kode' => 'Kode tidak ada pada referensi '.$peta->jenis->kode.'.']);
        }
        $peta->update(['referensi_item_id' => $item->id, 'status' => ReferensiPetaLokal::TERPETAKAN]);

        return back()->with('success', "\"{$peta->nilai_lokal}\" dipetakan ke {$item->nama}.");
    }

    /** Usulan alias ke PUSBIN lewat outbox (dataset referensi-usulan, A5). Hanya teks dan jumlah, tanpa data pribadi. */
    public function usulkan(Request $request, ReferensiPetaLokal $peta, Outbox $outbox)
    {
        $v = $request->validate(['kode' => 'nullable|string|max:64']);
        $item = [
            'jenis' => $peta->jenis->kode,
            'teks' => $peta->nilai_lokal,
            'aplikasi' => 'POR',
            'contoh_konteks' => "Muncul {$peta->jumlah_kemunculan} kali di data Portal Pusbin",
        ];
        if (filled($v['kode'] ?? null)) {
            $item['usulan_kode'] = $v['kode'];
        }
        // T-18: kunci dari isi usulan (bukan hanya teks). Isi berbeda (jumlah kemunculan / kode usulan berubah) = kunci baru,
        // sehingga tidak dijawab 409 "konflik kunci idempoten" oleh DSB; isi identik tetap satu kiriman.
        $outbox->tambah('referensi-usulan', [$item], 'usulan:'.$peta->jenis->kode.':'.sha1((string) json_encode($item)));
        $peta->update(['status' => ReferensiPetaLokal::DIUSULKAN, 'diusulkan_pada' => now()]);

        return back()->with('success', "Usulan alias \"{$peta->nilai_lokal}\" masuk outbox.");
    }

    /** Usulkan semua nilai lokal yang menunggu sekaligus (Referensi::usulkan paket v2). */
    public function usulkanSemua(Referensi $referensi)
    {
        $n = $referensi->usulkan('POR', 'Data Portal Pusbin');

        return redirect('/admin/integrasi?tab=referensi')->with('success', "{$n} nilai lokal diusulkan ke PUSBIN (masuk outbox).");
    }
}
