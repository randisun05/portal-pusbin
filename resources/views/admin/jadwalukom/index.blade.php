@extends('layout.main-admin')

@section('container')

 <!-- Begin Page Content -->
<div class="container-fluid">

    <!-- Page Heading -->
    <h1 class="h3 mb-2 mt-5 text-center">Jadwal Ujikom</h1>
    @if (session()->has('success'))
    <div class="alert alert-success alert-dismissible fade show" role="alert">
     {{ session('success') }}
     <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
    @endif

    @if ($jadwalDsb->isNotEmpty())
    <div class="card shadow mb-4">
        <div class="card-header py-3"><strong>Jadwal dari Dashboard</strong> <span class="text-muted small">(hanya dibaca; tanggal dan status diubah di Dashboard)</span></div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered" width="100%" cellspacing="0">
                    <thead><tr><th>Periode</th><th>Batas pendaftaran</th><th>Mulai</th><th>Selesai</th><th>Status</th></tr></thead>
                    <tbody>
                    @foreach ($jadwalDsb as $d)
                        <tr>
                            <td>{{ $d->nama }}</td>
                            <td>{{ $d->batas_daftar?->format('d-m-Y') ?? '-' }}</td>
                            <td>{{ $d->tanggal_mulai?->format('d-m-Y') ?? '-' }}</td>
                            <td>{{ $d->tanggal_selesai?->format('d-m-Y') ?? '-' }}</td>
                            <td>{{ $d->labelStatus() }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <details class="mb-3"><summary class="text-muted">Isian manual lama (cadangan)</summary>
    @endif

    <!-- Main Content -->
    <div class="card shadow">
        <div class="card-header py-3 mt-2">
          <a class="btn btn-primary" href="/admin/jadwalukom/create">Tambah Jadwal</a>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered" id="dataTable" width="100%" cellspacing="0">
                    <thead>
                        <tr>
                            <th class="text-center">Periode</th>
                            <th class="text-center">Bulan</th>
                            <th class="text-center">Batas Pendaftaran</th>
                            <th class="text-center">Action</th>
                        </tr>
                    </thead>
                    @foreach ($jadwals as $jadwal )
                    <tr>
                        <td>{{$jadwal->periode}}</td>
                        <td>{{$jadwal->bulan}}</td>
                        <td>{{$jadwal->batasdaftar}}</td>
                        <td class="text-center">
                            <a href="/admin/jadwalukom/{{$jadwal->id}}/edit" class="badge bg-warning"><svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" fill="currentColor" class="bi bi-pencil-square" viewBox="0 0 16 16">
                            <path d="M15.502 1.94a.5.5 0 0 1 0 .706L14.459 3.69l-2-2L13.502.646a.5.5 0 0 1 .707 0l1.293 1.293zm-1.75 2.456-2-2L4.939 9.21a.5.5 0 0 0-.121.196l-.805 2.414a.25.25 0 0 0 .316.316l2.414-.805a.5.5 0 0 0 .196-.12l6.813-6.814z"/>
                            <path fill-rule="evenodd" d="M1 13.5A1.5 1.5 0 0 0 2.5 15h11a1.5 1.5 0 0 0 1.5-1.5v-6a.5.5 0 0 0-1 0v6a.5.5 0 0 1-.5.5h-11a.5.5 0 0 1-.5-.5v-11a.5.5 0 0 1 .5-.5H9a.5.5 0 0 0 0-1H2.5A1.5 1.5 0 0 0 1 2.5v11z"/>
                            </svg></a>
                            <form action="/admin/jadwalukom/{{$jadwal->id}}" method="POST" class="d-inline">
                                @method('delete')
                                @csrf
                                <button class="badge bg-danger border-0" onclick="return confirm('Lanjutkan Hapus Jadwal')"><svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" fill="currentColor" class="bi bi-trash-fill" viewBox="0 0 16 16">
                                <path d="M2.5 1a1 1 0 0 0-1 1v1a1 1 0 0 0 1 1H3v9a2 2 0 0 0 2 2h6a2 2 0 0 0 2-2V4h.5a1 1 0 0 0 1-1V2a1 1 0 0 0-1-1H10a1 1 0 0 0-1-1H7a1 1 0 0 0-1 1H2.5zm3 4a.5.5 0 0 1 .5.5v7a.5.5 0 0 1-1 0v-7a.5.5 0 0 1 .5-.5zM8 5a.5.5 0 0 1 .5.5v7a.5.5 0 0 1-1 0v-7A.5.5 0 0 1 8 5zm3 .5v7a.5.5 0 0 1-1 0v-7a.5.5 0 0 1 1 0z"/>
                                </svg></button>
                            </form>
                        </td>
                    </tr>
                    @endforeach
                    <tfoot>
                        <tr>
                            <th class="text-center">Periode</th>
                            <th class="text-center">Bulan</th>
                            <th class="text-center">Batas Pendaftaran</th>
                            <th class="text-center">Action</th>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>
    @if ($jadwalDsb->isNotEmpty())
    </details>
    @endif
</div>

<!-- End of Main Content -->

@endsection
