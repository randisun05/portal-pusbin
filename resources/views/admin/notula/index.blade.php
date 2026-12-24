@extends('layout.main-admin')

@section('container')

<div class="container-fluid">
    <h1 class="h3 mb-2 mt-5 text-center">Daftar Notula</h1>

    @if (session()->has('success'))
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        {{ session('success') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
    @endif

    <div class="card shadow">
        <div class="card-header py-3 mt-2">
            <a class="btn btn-primary" href="/admin/notula/create">Buat Notula Rapat Internal</a>
            <span class="text-muted small ms-2">Untuk notula kegiatan, klik Notula di <a href="/admin/kegiatan">daftar Kegiatan</a>.</span>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered" id="dataTable" width="100%" cellspacing="0">
                    <thead>
                        <tr>
                            <th class="text-center">No</th>
                            <th class="text-center">Judul</th>
                            <th class="text-center">Waktu</th>
                            <th class="text-center">Jenis</th>
                            <th class="text-center">Status</th>
                            <th class="text-center">Tampilan</th>
                            <th class="text-center">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($notulas as $notula)
                        <tr>
                            <td class="text-center">{{ $loop->iteration }}</td>
                            <td>{{ $notula->namaAcara() }}</td>
                            <td>{{ $notula->waktuAcara() }}</td>
                            <td class="text-center">{{ $notula->isRapatInternal() ? 'Rapat Internal' : 'Kegiatan' }}</td>
                            <td class="text-center"><span class="badge {{ $notula->isDisahkan() ? 'bg-success' : 'bg-secondary' }}">{{ $notula->isDisahkan() ? 'Disahkan' : 'Draf' }}</span></td>
                            <td class="text-center">{{ $notula->isTampilPublik() ? 'Publik' : 'Internal' }}</td>
                            <td class="text-center">
                                <a href="/admin/notula/{{ $notula->id }}" class="badge bg-warning">Buka</a>
                                <a href="/admin/notula/{{ $notula->id }}/pdf" class="badge bg-info">PDF</a>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

@endsection
