@extends('layout.main-admin')

@section('container')
<div class="container-fluid">
    <h1 class="h3 mb-2 mt-5 text-center">Status Integrasi</h1>
    <p class="text-center text-muted">Apakah data Portal sampai ke Dashboard, dan apa yang perlu Anda lakukan.</p>

    @foreach (['success' => 'success', 'error' => 'danger'] as $kunci => $warna)
        @if (session()->has($kunci))
            <div class="alert alert-{{ $warna }} alert-dismissible fade show" role="alert">
                {{ session($kunci) }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
            </div>
        @endif
    @endforeach
    @if ($errors->any())
        <div class="alert alert-danger" role="alert">
            @foreach ($errors->all() as $e) <div>{{ $e }}</div> @endforeach
        </div>
    @endif

    <div class="card shadow mb-3" id="kartu-keadaan" data-segar><div class="card-body">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
            <h2 class="h5 mb-0" data-uji="keadaan"><span class="badge bg-{{ ['lancar' => 'success', 'tindakan' => 'warning', 'terputus' => 'danger'][$keadaan['kode']] }}">{{ $keadaan['judul'] }}</span></h2>
            <div class="d-flex gap-2">
                @if ($koneksi)
                    <form action="/admin/status-integrasi/uji" method="POST">@csrf<button class="btn btn-sm btn-outline-primary">Uji sambungan</button></form>
                @endif
                @if (auth()->user()->hasPermission('kelola-integrasi'))
                    <a href="/admin/integrasi" class="btn btn-sm btn-outline-secondary">Lanjutan</a>
                @endif
            </div>
        </div>
        <p class="mt-2 mb-0">{{ $keadaan['kalimat'] }}</p>
        <ul class="mt-3 mb-0">
            <li>Data terakhir terkirim: <strong>{{ $terakhir?->format('d-m-Y H:i') ?? 'belum pernah' }}</strong></li>
            <li>Hari ini diterima Dashboard: <strong>{{ $diterima }}</strong> data{{ $ditolak ? ", {$ditolak} ditolak" : '' }}</li>
            <li>Daftar nama resmi dari Dashboard diperbarui: <strong>{{ $diperbarui?->format('d-m-Y H:i') ?? 'belum pernah' }}</strong></li>
            @if ($tertunda)
                <li>{{ $tertunda }} kiriman tertunda dan akan dicoba lagi otomatis.</li>
            @endif
        </ul>
    </div></div>

    @includeWhen($sambungkan, 'admin.integrasi._sambungkan')

    <div class="card shadow mb-3" id="kartu-tindakan" data-segar><div class="card-body">
        <h2 class="h5">Perlu tindakan</h2>
        @if ($tindakan)
            <ul class="mb-0">
                @foreach ($tindakan as $t) <li>{{ $t }}</li> @endforeach
            </ul>
        @else
            <p class="text-muted mb-0">{{ $keadaan['kode'] === 'terputus' ? ($sambungkan ? 'Sambungkan dulu ke Dashboard.' : 'Minta pengelola teknis menyambungkan Portal ke Dashboard.') : 'Tidak ada yang perlu dikerjakan.' }}</p>
        @endif
    </div></div>

    <div class="card shadow"><div class="card-body">
        @if ($antrean->contains('status', 'menunggu'))
            <form action="/admin/integrasi/referensi/usulkan" method="POST" class="float-end">@csrf<button class="btn btn-sm btn-outline-secondary">Usulkan semua yang perlu dipilih</button></form>
        @endif
            <h2 class="h5">Nama yang belum dikenali Dashboard</h2>
            <p class="text-muted small">Pilih padanan resminya (ketik minimal 3 huruf). Bila tidak ada padanan, usulkan sebagai nama baru; dipakai setelah disetujui admin Dashboard.</p>
            <div class="table-responsive">
            <table class="table table-bordered table-sm align-middle">
                <thead><tr><th>Jenis</th><th>Tertulis di Portal</th><th>Muncul</th><th>Keadaan</th><th>Padanan resmi</th><th>Aksi</th></tr></thead>
                <tbody>
                @forelse ($antrean as $p)
                    <tr>
                        <td>{{ $p->jenis->nama }}</td>
                        <td>{{ $p->nilai_lokal }}</td>
                        <td>{{ $p->jumlah_kemunculan }}</td>
                        <td>{{ $p->status === 'menunggu' ? 'perlu dipilih' : 'sudah diusulkan' }}{{ $p->diusulkan_pada ? ' ('.$p->diusulkan_pada->format('d-m-Y').')' : '' }}</td>
                        <td>
                            <form id="peta{{ $p->id }}" action="/admin/integrasi/referensi/peta/{{ $p->id }}" method="POST">@method('put') @csrf</form>
                            <input form="peta{{ $p->id }}" name="kode" class="form-control form-control-sm js-cari-referensi" list="dl{{ $p->id }}"
                                   data-url="/admin/integrasi/referensi/{{ $p->jenis_id }}/item" aria-label="Kode baku untuk {{ $p->nilai_lokal }}" placeholder="ketik nama untuk mencari" autocomplete="off">
                            <datalist id="dl{{ $p->id }}"></datalist>
                        </td>
                        <td class="text-nowrap">
                            <button form="peta{{ $p->id }}" class="btn btn-sm btn-primary">Simpan padanan</button>
                            @if ($p->status !== 'diusulkan')
                                <form action="/admin/integrasi/referensi/peta/{{ $p->id }}/usulkan" method="POST" class="d-inline">@csrf<button class="btn btn-sm btn-outline-secondary">Usulkan nama baru</button></form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted">Tidak ada antrean.</td></tr>
                @endforelse
                </tbody>
            </table>
            </div>
            {{ $antrean->links() }}

            <h2 class="h5 mt-4">Kegiatan yang belum lengkap ({{ $kegiatanBelumLengkap->count() }})</h2>
            <p class="text-muted small">Tanggal, moda, atau jenis kegiatan belum terisi dengan benar. Tekan "Ubah" untuk melengkapi.</p>
            <div class="table-responsive">
            <table class="table table-bordered table-sm align-middle">
                <thead><tr><th>Kegiatan</th><th>Waktu (teks)</th><th>Tanggal</th><th>Moda</th><th>Jenis</th><th>Aksi</th></tr></thead>
                <tbody>
                @forelse ($kegiatanBelumLengkap as $kg)
                    <tr>
                        <td>{{ $kg->nama }}</td>
                        <td>{{ $kg->waktu }}</td>
                        <td>{!! $kg->tanggal_mulai ? e($kg->tanggal_mulai->format('d-m-Y')) : '<span class="text-danger">gagal diurai</span>' !!}</td>
                        <td>{!! $kg->moda ? e($kg->moda) : '<span class="text-danger">kosong</span>' !!}</td>
                        <td>{{ $kg->jenis }}@if (! $kg->jenis_item_id) <span class="text-danger small">(belum dikenali)</span>@endif</td>
                        <td><a href="/admin/kegiatan/{{ $kg->id }}/edit" class="btn btn-sm btn-outline-primary">Ubah</a></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted">Semua kegiatan sudah lengkap.</td></tr>
                @endforelse
                </tbody>
            </table>
            </div>
            <script>
                document.querySelectorAll('.js-cari-referensi').forEach(function (input) {
                    var tunda;
                    input.addEventListener('input', function () {
                        clearTimeout(tunda);
                        if (input.value.length < 3) return;
                        tunda = setTimeout(function () {
                            fetch(input.dataset.url + '?q=' + encodeURIComponent(input.value), {headers: {'Accept': 'application/json'}})
                                .then(function (r) { return r.ok ? r.json() : []; })
                                .then(function (rows) {
                                    var dl = document.getElementById(input.getAttribute('list'));
                                    dl.innerHTML = '';
                                    rows.forEach(function (row) {
                                        var opt = document.createElement('option');
                                        opt.value = row.kode;
                                        opt.textContent = row.nama;
                                        dl.appendChild(opt);
                                    });
                                });
                        }, 300);
                    });
                });
            </script>
    </div></div>
</div>
@endsection
