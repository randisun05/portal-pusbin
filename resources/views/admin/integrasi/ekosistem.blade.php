@extends('layout.main-admin')

@section('container')
<div class="container-fluid">
    <h1 class="h3 mb-2 mt-5 text-center">Ringkasan dari Dashboard</h1>
    <p class="text-center text-muted">Angka olahan Dashboard PUSBIN, hanya dibaca. Tidak tampil di halaman publik.</p>

    <form method="GET" action="/admin/ekosistem" class="row g-2 justify-content-center mb-3">
        <div class="col-auto">
            <label for="tahun" class="visually-hidden">Tahun</label>
            <input type="number" class="form-control form-control-sm" id="tahun" name="tahun" min="2020" max="2100" value="{{ $tahun }}">
        </div>
        <div class="col-auto"><button class="btn btn-sm btn-primary">Tampilkan tahun</button></div>
        <div class="col-auto"><a class="btn btn-sm btn-outline-secondary" href="/admin/ekosistem?tahun={{ $tahun }}&segar=1">Muat ulang</a></div>
    </form>

    <div class="card shadow mb-3"><div class="card-body">
        <h2 class="h5">Pembinaan instansi {{ $tahun }}</h2>
        @if ($pembinaan['pesan'])
            <div class="alert alert-warning mb-0" role="alert">{{ $pembinaan['pesan'] }}</div>
        @else
            <p class="text-muted small">
                Data per {{ $pembinaan['waktu']->format('d-m-Y H:i') }}. "Sudah dibina" = ada peserta yang mendaftar atau hadir di kegiatan, atau ada konsultasi.
                Angka peserta yang sangat kecil disamarkan oleh Dashboard.
            </p>
            @if ($belum)
                <p><strong>{{ $sudahBaku }}</strong> dari <strong>{{ $jumlahInstansi }}</strong> instansi resmi sudah dibina.</p>
            @endif

            <h3 class="h6">Sudah dibina ({{ $sudah->total() }})</h3>
            <div class="table-responsive">
            <table class="table table-bordered table-sm">
                <thead><tr><th>Instansi</th><th>Peserta terdaftar</th><th>Kegiatan diikuti</th><th>Peserta hadir</th><th>Konsultasi</th><th>Terakhir dibina</th></tr></thead>
                <tbody>
                @forelse ($sudah as $b)
                    <tr>
                        <td>{{ $b['instansi_nama'] ?? $b['instansi_siasn_id'] ?? '-' }}@if (empty($b['instansi_siasn_id'])) <span class="text-muted small">(nama belum dikenali)</span>@endif</td>
                        <td>{{ ! empty($b['disamarkan']) ? 'disamarkan' : ($b['peserta_terdaftar'] ?? 0) }}</td>
                        <td>{{ $b['kegiatan_diikuti'] ?? 0 }}</td>
                        <td>{{ ! empty($b['disamarkan']) ? 'disamarkan' : ($b['peserta_hadir'] ?? 0) }}</td>
                        <td>{{ $b['konsultasi'] ?? 0 }}</td>
                        <td>{{ ! empty($b['disamarkan']) ? 'disamarkan' : ($b['terakhir_dibina'] ?? '-') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted">Belum ada instansi yang tercatat dibina pada {{ $tahun }}.</td></tr>
                @endforelse
                </tbody>
            </table>
            </div>
            {{ $sudah->links() }}

            <h3 class="h6 mt-3">Belum dibina @if ($belum)({{ $belum->total() }}{{ $cari !== '' ? ' cocok' : '' }})@endif</h3>
            @if (! $belum)
                <p class="text-muted mb-0">Daftar instansi resmi belum ada di Portal. Minta pengelola teknis menyinkronkan referensi.</p>
            @else
                <form method="GET" action="/admin/ekosistem" class="row g-2 mb-2">
                    <input type="hidden" name="tahun" value="{{ $tahun }}">
                    <div class="col-md-4">
                        <label for="cari" class="visually-hidden">Cari instansi</label>
                        <input class="form-control form-control-sm" id="cari" name="cari" value="{{ $cari }}" placeholder="Cari nama instansi">
                    </div>
                    <div class="col-auto"><button class="btn btn-sm btn-outline-primary">Cari</button></div>
                </form>
                <div class="table-responsive">
                <table class="table table-bordered table-sm">
                    <thead><tr><th>Instansi</th></tr></thead>
                    <tbody>
                    @forelse ($belum as $i)
                        <tr><td>{{ $i->nama }}</td></tr>
                    @empty
                        <tr><td class="text-center text-muted">Tidak ada.</td></tr>
                    @endforelse
                    </tbody>
                </table>
                </div>
                {{ $belum->links() }}
            @endif
        @endif
    </div></div>

    <div class="card shadow"><div class="card-body">
        <h2 class="h5">Capaian MPPH {{ $tahun }}</h2>
        @if ($mpph['pesan'])
            <div class="alert alert-warning mb-0" role="alert">{{ $mpph['pesan'] }}</div>
        @else
            <p class="text-muted small">Data per {{ $mpph['waktu']->format('d-m-Y H:i') }}.</p>
            @forelse ($mpph['data'] as $t)
                <h3 class="h6 mt-3">{{ $t['nama'] ?? $t['tujuan'] ?? '-' }}
                    <span class="badge bg-secondary">{{ isset($t['capaian_rata']) ? 'rata-rata '.$t['capaian_rata'].'%' : 'belum ada capaian' }}</span></h3>
                <div class="table-responsive">
                <table class="table table-bordered table-sm">
                    <thead><tr><th>Indikator</th><th>Target</th><th>Realisasi</th><th>Periode</th><th>Capaian</th></tr></thead>
                    <tbody>
                    @forelse ($t['indikator'] ?? [] as $i)
                        <tr>
                            <td>{{ $i['nama'] ?? '-' }}</td>
                            <td>{{ $i['target'] ?? '-' }} {{ isset($i['target']) ? ($i['satuan'] ?? '') : '' }}</td>
                            <td>{{ $i['realisasi'] ?? '-' }}</td>
                            <td>{{ $i['periode'] ?? '-' }}</td>
                            <td>{{ isset($i['capaian']) ? $i['capaian'].'%' : '-' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-muted">Belum ada indikator.</td></tr>
                    @endforelse
                    </tbody>
                </table>
                </div>
            @empty
                <p class="text-muted mb-0">Dashboard belum memuat indikator MPPH untuk {{ $tahun }}.</p>
            @endforelse
        @endif
    </div></div>
</div>
@endsection
