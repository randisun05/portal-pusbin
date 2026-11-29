{{-- POR-02: instansi dipilih dari referensi baku (pencarian). Masa transisi (referensi belum disinkron): teks bebas. --}}
@php($instansiBaku = \App\Services\Pusbin\PesertaBaku::tersedia('instansi'))
<div class="mb-3">
    <label for="instansi" class="form-label">INSTANSI</label>
    <input type="text" class="form-control @error('instansi') is-invalid @enderror" id="instansi" name="instansi" required maxlength="255"
           value="{{ old('instansi') }}" placeholder="{{ $instansiBaku ? 'Ketik minimal 3 huruf, lalu pilih dari daftar' : 'Masukkan instansi' }}"
           @if($instansiBaku) list="instansi-daftar" autocomplete="off" data-referensi="instansi" data-kode-target="instansi_kode" aria-describedby="instansi-bantuan" @endif>
    @if ($instansiBaku)
        <datalist id="instansi-daftar"></datalist>
        <input type="hidden" name="instansi_kode" id="instansi_kode" value="{{ old('instansi_kode') }}">
        <div id="instansi-bantuan" class="form-text">Nama instansi sesuai data BKN, mis. "Badan Kepegawaian Negara" atau "Pemerintah Kota Bogor".</div>
    @endif
    @error('instansi')<div class="invalid-feedback">{{ $message }}</div>@enderror
</div>
@include('public.partials.referensi-cari-skrip')
