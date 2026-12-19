@extends('layout.main-admin')

@section('container')
<div class="container-fluid">
    <h1 class="h3 mb-2 mt-5 text-center">Integrasi: Lanjutan</h1>
    <p class="text-center text-muted">Pertukaran data Portal Pusbin dengan Dashboard PUSBIN: koneksi, dataset yang dikirim, antrean kiriman, referensi baku, dan log. Halaman teknis; ringkasannya ada di <a href="/admin/status-integrasi">Status Integrasi</a>.</p>

    @if (session()->has('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
        </div>
    @endif
    @if (session()->has('error'))
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
        </div>
    @endif
    @if ($errors->any())
        <div class="alert alert-danger" role="alert">
            @foreach ($errors->all() as $e) <div>{{ $e }}</div> @endforeach
        </div>
    @endif

    @php($labelTab = ['koneksi' => 'Koneksi', 'dataset' => 'Dataset Kirim', 'outbox' => 'Outbox', 'referensi' => 'Referensi', 'log' => 'Log'])
    <ul class="nav nav-tabs mb-3 flex-nowrap overflow-auto" role="tablist">
        @foreach ($labelTab as $k => $label)
            <li class="nav-item">
                <a class="nav-link {{ $tab === $k ? 'active' : '' }}" href="/admin/integrasi?tab={{ $k }}" @if($tab === $k) aria-current="page" @endif>{{ $label }}</a>
            </li>
        @endforeach
    </ul>

    <div class="card shadow">
        <div class="card-body">

        @if ($tab === 'koneksi')
            <form action="/admin/integrasi/koneksi" method="POST" style="max-width: 640px">
                @method('put') @csrf
                <div class="mb-3">
                    <label for="base_url" class="form-label">Alamat Dashboard PUSBIN</label>
                    <input type="url" class="form-control" id="base_url" name="base_url" required placeholder="https://dashboard.example.go.id"
                           value="{{ old('base_url', $koneksi->base_url ?? '') }}">
                    <div class="form-text">Tanpa <code>/api/v1</code>.</div>
                </div>
                <div class="mb-3">
                    <label for="token" class="form-label">Token API</label>
                    <input type="password" class="form-control" id="token" name="token" autocomplete="new-password"
                           placeholder="{{ $koneksi && $koneksi->token ? 'Token tersimpan. Kosongkan bila tidak diganti.' : 'pusbin_...' }}">
                    <div class="form-text">Dibuat admin PUSBIN di menu Manajemen API. Disimpan terenkripsi dan tidak ditampilkan ulang.</div>
                </div>
                <div class="mb-3">
                    <label for="timeout" class="form-label">Batas waktu (detik)</label>
                    <input type="number" class="form-control" id="timeout" name="timeout" min="1" max="120" required value="{{ old('timeout', $koneksi->timeout ?? 15) }}">
                </div>
                <div class="mb-3">
                    <label for="log_retensi_hari" class="form-label">Simpan log dan outbox terkirim selama (hari)</label>
                    <input type="number" class="form-control" id="log_retensi_hari" name="log_retensi_hari" min="1" max="3650" required value="{{ old('log_retensi_hari', $retensi) }}">
                </div>
                <div class="mb-3">
                    <label for="peringatan_kirim_hari" class="form-label">Beri peringatan di Status Integrasi bila data terakhir terkirim lebih dari (hari)</label>
                    <input type="number" class="form-control" id="peringatan_kirim_hari" name="peringatan_kirim_hari" min="1" max="365" value="{{ old('peringatan_kirim_hari', $batasKirim) }}">
                </div>
                <div class="form-check form-switch mb-3">
                    <input class="form-check-input" type="checkbox" id="is_active" name="is_active" value="1" {{ old('is_active', $koneksi->is_active ?? true) ? 'checked' : '' }}>
                    <label class="form-check-label" for="is_active">Aktif (matikan untuk menghentikan semua kiriman)</label>
                </div>
                <button type="submit" class="btn btn-primary">Simpan</button>
            </form>
            @if ($koneksi)
                <hr>
                <form action="/admin/integrasi/koneksi/uji" method="POST" class="d-inline">
                    @csrf
                    <button type="submit" class="btn btn-outline-primary">Uji koneksi</button>
                </form>
                <span class="ms-2 text-muted small">
                    Panggilan terakhir: {{ $koneksi->last_called_at?->format('d-m-Y H:i') ?? 'belum ada' }}
                    @if (! is_null($koneksi->last_status)) (status {{ $koneksi->last_status ?: 'tidak terhubung' }}) @endif
                </span>
            @endif

        @elseif ($tab === 'dataset')
            <form action="/admin/integrasi/dataset" method="POST" class="row g-2 align-items-end mb-4">
                @csrf
                <div class="col-md-3">
                    <label for="kode" class="form-label">Kode dataset PUSBIN</label>
                    <input class="form-control form-control-sm" id="kode" name="kode" placeholder="kegiatan-pembinaan" value="{{ old('kode') }}" required>
                </div>
                <div class="col-md-6">
                    <label for="kelas_sumber" class="form-label">Kelas sumber (SumberDataset)</label>
                    <input class="form-control form-control-sm" id="kelas_sumber" name="kelas_sumber" placeholder="App\Integrasi\Sumber\KegiatanPembinaan" value="{{ old('kelas_sumber') }}" required>
                </div>
                <div class="col-md-3"><button class="btn btn-sm btn-primary">Daftarkan dataset</button></div>
            </form>
            @if ($datasets->isEmpty())
                <p class="text-muted mb-0">Belum ada dataset terdaftar. Dataset layanan pembinaan (kegiatan, peserta, konsultasi, survei) ditambahkan pada tahap pengiriman data.</p>
            @else
            <div class="table-responsive">
            <table class="table table-bordered align-middle">
                <thead><tr><th>Dataset</th><th>Aktif</th><th>Jadwal (cron)</th><th>Batch</th><th>Terakhir berhasil</th><th>Galat terakhir</th><th>Aksi</th></tr></thead>
                <tbody>
                @foreach ($datasets as $d)
                    <tr>
                        <td><code>{{ $d->kode }}</code><form id="ds{{ $d->id }}" action="/admin/integrasi/dataset/{{ $d->id }}" method="POST">@method('put') @csrf</form></td>
                        <td><input form="ds{{ $d->id }}" class="form-check-input" type="checkbox" name="aktif" value="1" aria-label="Aktif {{ $d->kode }}" {{ $d->aktif ? 'checked' : '' }}></td>
                        <td><input form="ds{{ $d->id }}" class="form-control form-control-sm" name="jadwal_cron" aria-label="Jadwal {{ $d->kode }}" placeholder="manual" value="{{ $d->jadwal_cron }}"></td>
                        <td><input form="ds{{ $d->id }}" class="form-control form-control-sm" type="number" min="1" max="500" name="ukuran_batch" aria-label="Ukuran batch {{ $d->kode }}" value="{{ $d->ukuran_batch }}" style="width: 90px"></td>
                        <td>{{ $d->terakhir_berhasil_pada?->format('d-m-Y H:i') ?? '-' }}</td>
                        <td class="small text-danger">{{ $d->terakhir_galat }}</td>
                        <td class="text-nowrap">
                            <button form="ds{{ $d->id }}" type="submit" class="btn btn-sm btn-primary">Simpan</button>
                            <form action="/admin/integrasi/dataset/{{ $d->id }}/kirim" method="POST" class="d-inline">@csrf<button class="btn btn-sm btn-outline-primary">Kirim sekarang</button></form>
                            <form action="/admin/integrasi/dataset/{{ $d->id }}/backfill" method="POST" class="d-inline">@csrf<button class="btn btn-sm btn-outline-secondary">Kirim ulang semua</button></form>
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
            </div>
            @if (! empty($rekonsiliasi['dataset']))
                <h2 class="h6 mt-3">Rekonsiliasi terakhir ({{ \Illuminate\Support\Carbon::parse($rekonsiliasi['waktu'])->format('d-m-Y H:i') }})</h2>
                <div class="table-responsive">
                <table class="table table-bordered table-sm">
                    <thead><tr><th>Dataset</th><th>Diterima menurut PUSBIN</th><th>Diterima menurut outbox POR</th><th>Ditolak PUSBIN</th><th>Hasil</th></tr></thead>
                    <tbody>
                    @foreach ($rekonsiliasi['dataset'] as $kodeDs => $r)
                        <tr>
                            <td><code>{{ $kodeDs }}</code></td>
                            <td>{{ $r['dsb_diterima'] ?? '-' }}</td>
                            <td>{{ $r['por_diterima'] ?? '-' }}</td>
                            <td>{{ $r['dsb_ditolak'] ?? '-' }}</td>
                            <td>{!! $r['cocok'] ? '<span class="text-success">cocok</span>' : '<span class="text-danger">'.e($r['pesan'] ?? 'selisih').'</span>' !!}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
                </div>
            @endif
            <p class="text-muted small mb-0">Contoh jadwal: <code>*/15 * * * *</code> (tiap 15 menit), <code>0 2 * * *</code> (setiap pukul 02.00). Kosong = hanya manual.</p>
            @endif

        @elseif ($tab === 'outbox')
            <div class="mb-3">
                <a href="/admin/integrasi?tab=outbox" class="btn btn-sm {{ $status ? 'btn-outline-secondary' : 'btn-secondary' }}">Semua</a>
                @foreach (['menunggu', 'terkirim', 'sebagian', 'gagal', 'ditolak'] as $s)
                    <a href="/admin/integrasi?tab=outbox&status={{ $s }}" class="btn btn-sm {{ $status === $s ? 'btn-secondary' : 'btn-outline-secondary' }}">{{ ucfirst($s) }} ({{ $ringkas[$s] ?? 0 }})</a>
                @endforeach
                <a href="/admin/integrasi?tab=outbox&status=selesai" class="btn btn-sm {{ $status === 'selesai' ? 'btn-secondary' : 'btn-outline-secondary' }}">Ditandai selesai ({{ $jumlahSelesai ?? 0 }})</a>
                @if ($jumlahSelesai ?? 0)
                    <span class="small text-muted ms-2">{{ $jumlahSelesai }} ditandai selesai (riwayat, tidak diperingatkan)</span>
                @endif
            </div>
            <div class="table-responsive">
            <table class="table table-bordered table-sm align-middle">
                <thead><tr><th>#</th><th>Dataset</th><th>Item</th><th>Status</th><th>Percobaan</th><th>Diterima/ditolak</th><th>Jadwal berikut</th><th>Galat</th><th>Aksi</th></tr></thead>
                <tbody>
                @forelse ($outbox as $o)
                    <tr>
                        <td>{{ $o->id }}</td>
                        <td><code>{{ $o->dataset }}</code></td>
                        <td>{{ $o->jumlah_item }}</td>
                        <td>{{ $o->status }}@if ($o->ditandaiSelesai())
                            <div class="text-success small">selesai ({{ $o->catatan_selesai }})<div class="text-muted">{{ $o->diselesaikan_oleh }} · {{ $o->diselesaikan_pada?->format('d-m-Y H:i') }}</div></div>@endif</td>
                        <td>{{ $o->percobaan }}</td>
                        <td>{{ $o->diterima ?? '-' }} / {{ $o->ditolak ?? '-' }}</td>
                        <td>{{ $o->jadwal_berikut?->format('d-m-Y H:i') ?? '-' }}</td>
                        <td class="small" style="white-space: pre-line; max-width: 360px">{{ \Illuminate\Support\Str::limit($o->galat_terakhir, 400) }}</td>
                        <td>
                            @if ($o->bolehDikirimUlang() && ! $o->ditandaiSelesai())
                                <form action="/admin/integrasi/outbox/{{ $o->id }}/kirim-ulang" method="POST">@csrf<button class="btn btn-sm btn-outline-primary">Kirim ulang</button></form>
                            @endif
                            @if (in_array($o->status, \App\Models\IntegrasiOutbox::STATUS_BOLEH_SELESAI, true) && ! $o->ditandaiSelesai())
                                <form action="/admin/integrasi/outbox/{{ $o->id }}/selesai" method="POST" class="mt-1" onsubmit="return confirm('Tandai batch #{{ $o->id }} selesai? Peringatannya akan tertutup; baris tetap tersimpan dan tidak dikirim ulang.')">@csrf
                                    <label for="catatan{{ $o->id }}" class="form-label small mb-1">Alasan menandai selesai (wajib, minimal 10 huruf)</label>
                                    <input type="text" id="catatan{{ $o->id }}" name="catatan" class="form-control form-control-sm mb-1 @if ($errors->has('catatan') && old('_outbox') == $o->id) is-invalid @endif" maxlength="500" required>
                                    <input type="hidden" name="_outbox" value="{{ $o->id }}">
                                    @if ($errors->has('catatan') && old('_outbox') == $o->id)<div class="text-danger small">{{ $errors->first('catatan') }}</div>@endif
                                    <button class="btn btn-sm btn-outline-success">Tandai selesai</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="9" class="text-center text-muted">Outbox kosong.</td></tr>
                @endforelse
                </tbody>
            </table>
            </div>
            {{ $outbox->links() }}

        @elseif ($tab === 'referensi')
            <div class="d-flex flex-wrap justify-content-between align-items-center mb-2 gap-2">
                <h2 class="h5 mb-0">Salinan referensi baku</h2>
                <div class="d-flex gap-2">
                    <form action="/admin/integrasi/referensi/sinkron" method="POST">@csrf<button class="btn btn-sm btn-primary">Sinkron sekarang</button></form>
                    <form action="/admin/integrasi/referensi/usulkan" method="POST">@csrf<button class="btn btn-sm btn-outline-secondary">Usulkan semua yang menunggu</button></form>
                </div>
            </div>
            <div class="table-responsive mb-4">
            <table class="table table-bordered table-sm">
                <thead><tr><th>Jenis</th><th>Nama</th><th>Butir</th><th>Alias</th><th>Disinkron</th></tr></thead>
                <tbody>
                @forelse ($jenis as $j)
                    <tr><td><code>{{ $j->kode }}</code></td><td>{{ $j->nama }}</td><td>{{ $j->items_count }}</td><td>{{ $j->alias_count }}</td><td>{{ $j->disinkron_pada?->format('d-m-Y H:i') ?? '-' }}</td></tr>
                @empty
                    <tr><td colspan="5" class="text-center text-muted">Belum pernah disinkron. Atur koneksi lalu tekan "Sinkron sekarang".</td></tr>
                @endforelse
                </tbody>
            </table>
            </div>

            <p class="text-muted small mb-0">Pemetaan teks instansi/jabatan dan daftar kegiatan yang belum lengkap ada di <a href="/admin/status-integrasi">Status Integrasi</a>.</p>

        @elseif ($tab === 'log')
            <p class="text-muted small">Panggilan keluar ke PUSBIN (tanpa token dan tanpa isi data).</p>
            <div class="table-responsive">
            <table class="table table-bordered table-sm">
                <thead><tr><th>Waktu</th><th>Metode</th><th>Tujuan</th><th>Status</th><th>Durasi</th><th>Galat</th></tr></thead>
                <tbody>
                @forelse ($logs as $l)
                    <tr>
                        <td class="text-nowrap">{{ $l->created_at?->format('d-m-Y H:i:s') }}</td>
                        <td>{{ $l->method }}</td>
                        <td><code>{{ $l->path }}</code></td>
                        <td>{{ $l->status ?: 'tidak terhubung' }}</td>
                        <td>{{ $l->duration_ms }} ms</td>
                        <td class="small">{{ $l->error }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted">Belum ada panggilan.</td></tr>
                @endforelse
                </tbody>
            </table>
            </div>
            {{ $logs->links() }}
        @endif

        </div>
    </div>
</div>
@endsection
