@extends('layout.main-admin')

@section('container')

<div class="container-fluid">

    <!-- Page Heading -->
    <h1 class="h3 mb-2 mt-5 text-center">Mengubah Publikasi</h1>

    <!-- Main Content -->
    <div class="card shadow">
        <div class="card-body">
            <div class="col-lg-6">
                <form action="/admin/kegiatan/{{ $kegiatan->id }}" method="POST" class="ms-5" enctype="multipart/form-data">
                    @method('put')
                    @csrf
                    <div class="mb-3">
                      <label for="nama" class="form-label">Nama Kegiatan <span class="text-danger" aria-hidden="true">*</span></label>
                      <input type="text" class="form-control @error('nama') is-invalid @enderror" id="nama" name="nama" required aria-required="true" value="{{old('nama', $kegiatan->nama)}}">
                        @error('nama')
                            <div class="invalid-feedback">
                                {{ $message}}
                            </div>
                        @enderror
                    </div>
                    <div class="mb-3">
                        <label for="waktu" class="form-label">Waktu Pelaksanaan <span class="text-danger" aria-hidden="true">*</span></label>
                        <input type="datetime-local" class="form-control @error('waktu') is-invalid @enderror" id="waktu" name="waktu" required aria-required="true" value="{{old('waktu', $kegiatan->waktu)}}">
                        @error('waktu')
                        <div class="invalid-feedback">
                            {{ $message}}
                        </div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label for="batas_presensi" class="form-label">Batas Akhir Presensi (opsional)</label>
                        <input type="datetime-local" class="form-control @error('batas_presensi') is-invalid @enderror" id="batas_presensi" name="batas_presensi" value="{{old('batas_presensi', $kegiatan->batas_presensi)}}">
                        <div class="form-text">Kosongkan jika presensi tidak dibatasi waktu. Setelah batas ini, peserta tidak bisa lagi mengisi presensi.</div>
                        @error('batas_presensi')
                        <div class="invalid-feedback">
                            {{ $message}}
                        </div>
                        @enderror
                    </div>

                        <div class="mb-3">
                            <label for="link" class="form-label">Link Kegiatan <span class="text-danger" aria-hidden="true">*</span></label>
                            <input type="text" class="form-control @error('link') is-invalid @enderror" id="link" name="link" required aria-required="true" value="{{old('link', $kegiatan->link)}}">
                              @error('link')
                                  <div class="invalid-feedback">
                                      {{ $message}}
                                  </div>
                              @enderror
                          </div>

                    @include('admin.kegiatan._baku')


                          <div class="mb-3">
                            <label for="status" class="form-label">Status Kegiatan <span class="text-danger" aria-hidden="true">*</span></label>
                            <select class="form-select @error('status') is-invalid @enderror" id="status" name="status">
                                <option value="1" {{ old('status', $kegiatan->status) == '1' ? 'selected' : '' }}>Aktif</option>
                                <option value="2" {{ old('status', $kegiatan->status) == '2' ? 'selected' : '' }}>Kuota Penuh</option>
                                <option value="0" {{ old('status', $kegiatan->status) == '0' ? 'selected' : '' }}>Non Aktif</option>
                            </select>
                              @error('status')
                                  <div class="invalid-feedback">
                                      {{ $message}}
                                  </div>
                              @enderror
                          </div>

                          <div class="mb-3">
                            <label for="image" class="form-label">Gambar Kegiatan (kosongkan bila tidak diganti)</label>
                            <input type="file" class="form-control @error('image') is-invalid @enderror" id="image" name="image" accept=".png, .jpg, .JPG, .JPEG, .jpeg">
                              @error('image')
                                  <div class="invalid-feedback">
                                      {{ $message}}
                                  </div>
                              @enderror
                          </div>

                      <div class="col text-center mt-3">
                        <button type="submit" class="btn btn-primary">Update Kegiatan</button>
                        <a href="/admin/kegiatan" class="btn btn-primary ms-3">Batal</a>
                      </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- End of Main Content -->

@endsection
