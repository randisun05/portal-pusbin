@extends('layout.main-admin')

@section('container')

<div class="container-fluid">
    <h1 class="h3 mb-2 mt-5 text-center">{{ $notula->isRapatInternal() ? 'Notula Rapat Internal' : 'Notula: '.$notula->namaAcara() }}</h1>

    @foreach (['success' => 'success', 'error' => 'danger'] as $kunci => $warna)
        @if (session()->has($kunci))
        <div class="alert alert-{{ $warna }} alert-dismissible fade show" role="alert">
            {{ session($kunci) }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
        @endif
    @endforeach
    @if ($errors->any())
        <div class="alert alert-danger" role="alert">
            Notula belum tersimpan:
            <ul class="mb-0">
                @foreach (array_unique($errors->all()) as $pesan)
                    <li>{{ $pesan }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="card shadow mb-4">
        <div class="card-header py-3 mt-2 d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div>
                @if($notula->isDisahkan())
                    <span class="badge bg-success">Disahkan</span>
                    <span class="badge {{ $notula->tampil_publik ? 'bg-info' : 'bg-secondary' }}">{{ $notula->isRapatInternal() ? 'Rapat Internal' : ($notula->isTampilPublik() ? 'Tampil Publik' : 'Internal') }}</span>
                    <span class="text-muted small ms-2">{{ $notula->disahkan_pada->format('d/m/Y H:i') }}{{ $notula->pengesah ? ' oleh '.$notula->pengesah->name : '' }}</span>
                @else
                    <span class="badge bg-secondary">{{ $notula->exists ? 'Draf' : 'Belum ada notula' }}</span>
                    <span class="text-muted small ms-2">{{ $notula->isRapatInternal() ? 'Rapat internal: hanya terlihat oleh admin dan tidak bisa dipublikasikan.' : 'Hanya terlihat oleh admin. Bisa ditampilkan ke publik setelah disahkan.' }}</span>
                @endif
            </div>
            <div>
                @if($notula->exists)
                    <a href="/admin/notula/{{ $notula->id }}/pdf" class="btn btn-outline-secondary btn-sm">Unduh PDF</a>
                @endif
                <a href="/admin/notula" class="btn btn-outline-secondary btn-sm">Daftar Notula</a>
            </div>
        </div>
        <div class="card-body">
        @if($notula->isDisahkan())
            <dl class="row">
                @if($notula->isRapatInternal())
                <dt class="col-md-2">Judul Rapat</dt><dd class="col-md-10">{{ $notula->judul }}</dd>
                <dt class="col-md-2">Peserta</dt><dd class="col-md-10" style="white-space: pre-line;">{{ $notula->peserta ?: '-' }}</dd>
                @endif
                <dt class="col-md-2">Waktu</dt><dd class="col-md-10">{{ $notula->waktuAcara() }}</dd>
                <dt class="col-md-2">Tempat</dt><dd class="col-md-10">{{ $notula->tempat ?: '-' }}</dd>
                <dt class="col-md-2">Pimpinan</dt><dd class="col-md-10">{{ $notula->pimpinan }}</dd>
                <dt class="col-md-2">Notulis</dt><dd class="col-md-10">{{ $notula->notulis }}</dd>
            </dl>
            <h2 class="h5">Pembahasan dan Kesimpulan</h2>
            <div class="border rounded p-3 mb-4">{!! $notula->isi !!}</div>
            @if($notula->tindak_lanjut)
                <h2 class="h5">Tindak Lanjut</h2>
                <div class="table-responsive">@include('admin.notula._tindak-lanjut', ['baris' => $notula->tindak_lanjut])</div>
            @endif
            <div class="d-flex flex-wrap gap-2 mt-3">
                @unless($notula->isRapatInternal())
                <form action="/admin/notula/{{ $notula->id }}/tampil" method="POST">
                    @csrf
                    <input type="hidden" name="tampil_publik" value="{{ $notula->tampil_publik ? 0 : 1 }}">
                    @if($notula->tampil_publik)
                        <button class="btn btn-warning">Jadikan Internal</button>
                    @else
                        <button class="btn btn-primary" onclick="return confirm('Isi notula dan tindak lanjut, termasuk nama penanggung jawab, akan bisa dibaca siapa saja di halaman kegiatan. Lanjutkan?')">Tampilkan ke Publik</button>
                    @endif
                </form>
                @endunless
                <form action="/admin/notula/{{ $notula->id }}/buka" method="POST">
                    @csrf
                    <button class="btn btn-outline-danger" onclick="return confirm('Notula kembali menjadi draf internal dan harus disahkan ulang. Lanjutkan?')">Buka Kembali untuk Diubah</button>
                </form>
            </div>
        @else
            @php
                $baris = array_values(old('tindak_lanjut', $errors->any() ? [] : ($notula->tindak_lanjut ?? []))) ?: [[]];
            @endphp
            <form action="{{ $action }}" method="POST">
                @if($notula->exists) @method('put') @endif
                @csrf
                @if($notula->isRapatInternal())
                <div class="row g-3 mb-3">
                    <div class="col-md-8">
                        <label for="judul" class="form-label">Judul Rapat</label>
                        <input type="text" class="form-control @error('judul') is-invalid @enderror" id="judul" name="judul" maxlength="255" value="{{ old('judul', $notula->judul) }}">
                    </div>
                    <div class="col-md-4">
                        <label for="waktu" class="form-label">Waktu</label>
                        <input type="datetime-local" class="form-control @error('waktu') is-invalid @enderror" id="waktu" name="waktu" value="{{ old('waktu', $notula->waktu?->format('Y-m-d\TH:i')) }}">
                    </div>
                </div>
                @endif
                <div class="row g-3 mb-4">
                    @foreach (['tempat' => 'Tempat', 'pimpinan' => 'Pimpinan', 'notulis' => 'Notulis'] as $nama => $label)
                    <div class="col-md-4">
                        <label for="{{ $nama }}" class="form-label">{{ $label }}</label>
                        <input type="text" class="form-control @error($nama) is-invalid @enderror" id="{{ $nama }}" name="{{ $nama }}" maxlength="255" value="{{ old($nama, $notula->$nama) }}">
                    </div>
                    @endforeach
                </div>

                @if($notula->isRapatInternal())
                <div class="mb-4">
                    <label for="peserta" class="form-label">Peserta (satu nama per baris)</label>
                    <textarea class="form-control @error('peserta') is-invalid @enderror" id="peserta" name="peserta" rows="4" maxlength="5000">{{ old('peserta', $notula->peserta) }}</textarea>
                </div>
                @endif

                {{-- Lampiran tidak didukung dan coretan dibuang HtmlSanitizer, jadi tombolnya disembunyikan. --}}
                <style>.trix-button-group--file-tools, .trix-button--icon-strike { display: none !important; }</style>
                <label class="form-label">Pembahasan dan Kesimpulan</label>
                <input id="isi" type="hidden" name="isi" value="{{ old('isi', $notula->isi) }}">
                <trix-editor input="isi" placeholder="Tulis pokok pembahasan dan kesimpulan" style="min-height: 260px;"></trix-editor>

                <h2 class="h5 mt-4">Tindak Lanjut</h2>
                <div class="table-responsive">
                    <table class="table table-bordered">
                        <thead>
                            <tr>
                                <th>Uraian</th>
                                <th style="width: 26%;">Penanggung Jawab</th>
                                <th style="width: 18%;">Tenggat</th>
                                <th style="width: 8%;"></th>
                            </tr>
                        </thead>
                        <tbody id="baris-tindak-lanjut">
                            @foreach ($baris as $i => $item)
                            <tr>
                                <td><input type="text" class="form-control @error("tindak_lanjut.$i.uraian") is-invalid @enderror" name="tindak_lanjut[{{ $i }}][uraian]" maxlength="500" aria-label="Uraian" value="{{ $item['uraian'] ?? '' }}"></td>
                                <td><input type="text" class="form-control" name="tindak_lanjut[{{ $i }}][penanggung_jawab]" maxlength="255" aria-label="Penanggung jawab" value="{{ $item['penanggung_jawab'] ?? '' }}"></td>
                                <td><input type="date" class="form-control" name="tindak_lanjut[{{ $i }}][tenggat]" aria-label="Tenggat" value="{{ $item['tenggat'] ?? '' }}"></td>
                                <td class="text-center"><button type="button" class="btn btn-outline-danger btn-sm" data-hapus-baris>Hapus</button></td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <button type="button" class="btn btn-outline-secondary btn-sm" id="tambah-baris">Tambah Tindak Lanjut</button>

                <div class="mt-4">
                    <button type="submit" class="btn btn-primary">Simpan Draf</button>
                    <button type="submit" name="aksi" value="sahkan" class="btn btn-success ms-2" onclick="return confirm('Simpan dan sahkan notula ini? Setelah disahkan, isinya terkunci.')">Simpan &amp; Sahkan</button>
                </div>
            </form>
            @if($notula->exists)
            <form action="/admin/notula/{{ $notula->id }}" method="POST" class="mt-3">
                @method('delete')
                @csrf
                <button class="btn btn-outline-danger btn-sm" onclick="return confirm('Hapus draf notula ini? Isinya tidak bisa dikembalikan.')">Hapus Draf</button>
            </form>
            @endif
            <script>
                (function () {
                    var badan = document.getElementById('baris-tindak-lanjut');
                    var nomor = badan.rows.length;
                    document.addEventListener('trix-file-accept', function (e) { e.preventDefault(); });
                    document.getElementById('tambah-baris').addEventListener('click', function () {
                        var baru = badan.rows[0].cloneNode(true);
                        baru.querySelectorAll('input').forEach(function (input) {
                            input.value = '';
                            input.classList.remove('is-invalid');
                            input.name = input.name.replace(/\[\d+\]/, '[' + nomor + ']');
                        });
                        nomor++;
                        badan.appendChild(baru);
                        baru.querySelector('input').focus();
                    });
                    badan.addEventListener('click', function (e) {
                        if (!e.target.matches('[data-hapus-baris]')) return;
                        var baris = e.target.closest('tr');
                        if (badan.rows.length > 1) { baris.remove(); return; }
                        baris.querySelectorAll('input').forEach(function (input) { input.value = ''; });
                    });
                })();
            </script>
        @endif
        </div>
    </div>
</div>

@endsection
