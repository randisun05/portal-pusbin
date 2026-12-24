@extends('layout.main-admin')

@section('container')

<div class="container-fluid">
    <h1 class="h3 mb-2 mt-5 text-center">Notula: {{ $kegiatan->nama }}</h1>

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
                    <span class="badge {{ $notula->tampil_publik ? 'bg-info' : 'bg-secondary' }}">{{ $notula->tampil_publik ? 'Tampil Publik' : 'Internal' }}</span>
                    <span class="text-muted small ms-2">{{ $notula->disahkan_pada->format('d/m/Y H:i') }}{{ $notula->pengesah ? ' oleh '.$notula->pengesah->name : '' }}</span>
                @else
                    <span class="badge bg-secondary">{{ $notula->exists ? 'Draf' : 'Belum ada notula' }}</span>
                    <span class="text-muted small ms-2">Hanya terlihat oleh admin. Bisa ditampilkan ke publik setelah disahkan.</span>
                @endif
            </div>
            <div>
                @if($notula->exists)
                    <a href="/admin/kegiatan/{{ $kegiatan->id }}/notula/pdf" class="btn btn-outline-secondary btn-sm">Unduh PDF</a>
                @endif
                <a href="/admin/kegiatan" class="btn btn-outline-secondary btn-sm">Kembali ke Daftar Kegiatan</a>
            </div>
        </div>
        <div class="card-body">
        @if($notula->isDisahkan())
            <dl class="row">
                <dt class="col-md-2">Tempat</dt><dd class="col-md-10">{{ $notula->tempat ?: '-' }}</dd>
                <dt class="col-md-2">Pimpinan</dt><dd class="col-md-10">{{ $notula->pimpinan }}</dd>
                <dt class="col-md-2">Notulis</dt><dd class="col-md-10">{{ $notula->notulis }}</dd>
            </dl>
            <h2 class="h5">Pembahasan dan Kesimpulan</h2>
            <div class="border rounded p-3 mb-4">{!! $notula->isi !!}</div>
            @if($notula->tindak_lanjut)
                <h2 class="h5">Tindak Lanjut</h2>
                <div class="table-responsive">@include('admin.kegiatan._tindak-lanjut', ['baris' => $notula->tindak_lanjut])</div>
            @endif
            <div class="d-flex flex-wrap gap-2 mt-3">
                <form action="/admin/kegiatan/{{ $kegiatan->id }}/notula/tampil" method="POST">
                    @csrf
                    <input type="hidden" name="tampil_publik" value="{{ $notula->tampil_publik ? 0 : 1 }}">
                    @if($notula->tampil_publik)
                        <button class="btn btn-warning">Jadikan Internal</button>
                    @else
                        <button class="btn btn-primary" onclick="return confirm('Isi notula dan tindak lanjut, termasuk nama penanggung jawab, akan bisa dibaca siapa saja di halaman kegiatan. Lanjutkan?')">Tampilkan ke Publik</button>
                    @endif
                </form>
                <form action="/admin/kegiatan/{{ $kegiatan->id }}/notula/buka" method="POST">
                    @csrf
                    <button class="btn btn-outline-danger" onclick="return confirm('Notula kembali menjadi draf internal dan harus disahkan ulang. Lanjutkan?')">Buka Kembali untuk Diubah</button>
                </form>
            </div>
        @else
            @php
                $baris = array_values(old('tindak_lanjut', $errors->any() ? [] : ($notula->tindak_lanjut ?? []))) ?: [[]];
            @endphp
            <form action="/admin/kegiatan/{{ $kegiatan->id }}/notula" method="POST">
                @method('put')
                @csrf
                <div class="row g-3 mb-4">
                    @foreach (['tempat' => 'Tempat', 'pimpinan' => 'Pimpinan', 'notulis' => 'Notulis'] as $nama => $label)
                    <div class="col-md-4">
                        <label for="{{ $nama }}" class="form-label">{{ $label }}</label>
                        <input type="text" class="form-control @error($nama) is-invalid @enderror" id="{{ $nama }}" name="{{ $nama }}" maxlength="255" value="{{ old($nama, $notula->$nama) }}">
                    </div>
                    @endforeach
                </div>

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
