@extends('layout.main-admin')

@section('container')

<!-- Begin Page Content -->
<div class="container-fluid">

    <!-- Page Heading -->
    <h1 class="h3 mb-2 mt-5 text-center">Sertifikat Kegiatan</h1>
        @if (session()->has('success'))
            <div class="alert alert-success alert-dismissible fade show" role="alert">
             {{ session('success') }}
             <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif
        @if (session()->has('error'))
            <div class="alert alert-warning alert-dismissible fade show" role="alert">
             {{ session('error') }}
             <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        <div class="alert alert-info">
            Nomor sertifikat otomatis terkirim ke Dashboard PUSBIN bersama data peserta (menu Integrasi, dataset <code>peserta-pembinaan</code>).
            @unless($myasnConfigured)
                Pengiriman ke MyASN belum dikonfigurasi, sehingga tombol "Kirim ke MyASN" tidak ditampilkan.
            @endunless
        </div>

        @if($templates->isEmpty())
            <div class="alert alert-warning">
                Belum ada template sertifikat. Sertifikat akan memakai desain bawaan.
                <a href="/admin/sertifikat-template/create">Buat template sertifikat</a> untuk kop, warna, dan tanda tangan yang bisa diatur sendiri.
            </div>
        @endif

    <!-- Main Content -->
    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <form class="row g-2" method="GET" action="/admin/sertifikat">
                <div class="col-auto">
                    <select name="kegiatan_id" class="form-select" onchange="this.form.submit()">
                        <option value="">-- Pilih Kegiatan --</option>
                        @foreach ($kegiatans as $kegiatan)
                            <option value="{{ $kegiatan->id }}" {{ (string) $kegiatanId === (string) $kegiatan->id ? 'selected' : '' }}>{{ $kegiatan->nama }}</option>
                        @endforeach
                    </select>
                </div>
            </form>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered mb-0">
                    <thead>
                        <tr>
                            <th class="text-center">No</th>
                            <th>Nama</th>
                            <th>NIP</th>
                            <th>Instansi</th>
                            <th class="text-center">No. Sertifikat</th>
                            <th class="text-center">Status Kirim</th>
                            <th class="text-center">Action</th>
                        </tr>
                    </thead>
                    @forelse ($absensis as $absensi)
                        <tr>
                            <td class="text-center">{{ $loop->iteration }}</td>
                            <td>{{ $absensi->nama }}<br><span class="badge {{ $absensi->sudahHadir() ? 'bg-success' : 'bg-secondary' }}">{{ $absensi->sudahHadir() ? 'Hadir' : 'Terdaftar' }}</span></td>
                            <td>{{ $absensi->nip }}</td>
                            <td>{{ $absensi->instansi }}</td>
                            <td class="text-center">{{ optional($absensi->sertifikat)->nomor_sertifikat ?? '-' }}</td>
                            <td class="text-center">
                                @if($absensi->sertifikat)
                                    @php
                                        $badge = match($absensi->sertifikat->status) {
                                            'terkirim' => 'bg-success',
                                            'gagal_kirim' => 'bg-warning',
                                            default => 'bg-secondary',
                                        };
                                    @endphp
                                    <span class="badge {{ $badge }}">{{ $absensi->sertifikat->status }}</span>
                                @else
                                    <span class="badge bg-light text-dark">Belum diterbitkan</span>
                                @endif
                            </td>
                            <td class="text-nowrap">
                                @if(!$absensi->sertifikat)
                                    <form action="/admin/sertifikat/{{ $absensi->id }}/issue" method="POST" class="d-flex gap-1 align-items-center justify-content-center"
                                        @unless($absensi->sudahHadir()) onsubmit="return confirm('Peserta ini baru mendaftar dan belum mengisi presensi. Tetap terbitkan sertifikat?')" @endunless>
                                        @csrf
                                        @if($templates->isNotEmpty())
                                            <select name="template_id" class="form-select form-select-sm" style="width: auto;">
                                                @foreach($templates as $tpl)
                                                    <option value="{{ $tpl->id }}" {{ $tpl->is_default ? 'selected' : '' }}>{{ $tpl->nama }}</option>
                                                @endforeach
                                            </select>
                                        @endif
                                        <button class="badge bg-primary border-0">Terbitkan</button>
                                    </form>
                                @else
                                    <div class="d-flex flex-wrap gap-1 align-items-center justify-content-center">
                                        <a href="/admin/sertifikat/{{ $absensi->sertifikat->id }}/cetak" class="badge bg-info" target="_blank">Pratinjau</a>
                                        <a href="/admin/sertifikat/{{ $absensi->sertifikat->id }}/download" class="badge bg-primary">Unduh PDF</a>
                                        @if($myasnConfigured)
                                        <form action="/admin/sertifikat/{{ $absensi->sertifikat->id }}/send" method="POST" class="d-inline">
                                            @csrf
                                            <button class="badge bg-dark border-0">Kirim ke MyASN</button>
                                        </form>
                                        @endif
                                    </div>
                                    @if($templates->isNotEmpty())
                                        <form action="/admin/sertifikat/{{ $absensi->sertifikat->id }}/template" method="POST" class="d-flex gap-1 align-items-center justify-content-center mt-1">
                                            @csrf
                                            <select name="template_id" class="form-select form-select-sm" style="width: auto;" onchange="this.form.submit()">
                                                @foreach($templates as $tpl)
                                                    <option value="{{ $tpl->id }}" {{ (int) $absensi->sertifikat->template_id === $tpl->id ? 'selected' : '' }}>{{ $tpl->nama }}</option>
                                                @endforeach
                                            </select>
                                        </form>
                                    @endif
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center">
                                {{ $kegiatanId ? 'Belum ada data absensi untuk kegiatan ini.' : 'Pilih kegiatan terlebih dahulu.' }}
                            </td>
                        </tr>
                    @endforelse
                </table>
            </div>
        </div>
    </div>
</div>

<!-- End of Main Content -->

@endsection
