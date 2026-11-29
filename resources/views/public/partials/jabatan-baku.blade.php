{{-- POR-02: jabatan dipilih dari referensi jabatan-fungsional (pencarian) atau diisi bebas bila bukan jabatan fungsional. --}}
@php($jabatanBaku = \App\Services\Pusbin\PesertaBaku::tersedia('jabatan-fungsional'))
<div class="mb-3">
    <label for="jabatan" class="form-label">JABATAN</label>
    @if ($jabatanBaku)
        <input type="text" class="form-control @error('jabatan') is-invalid @enderror" id="jabatan" name="jabatan" required maxlength="255"
               value="{{ old('jabatan') }}" placeholder="Ketik minimal 3 huruf, mis. Analis Sumber Daya Manusia Aparatur Ahli Muda"
               list="jabatan-daftar" autocomplete="off" data-referensi="jabatan-fungsional" data-kode-target="jabatan_kode">
        <datalist id="jabatan-daftar"></datalist>
        <input type="hidden" name="jabatan_kode" id="jabatan_kode" value="{{ old('jabatan_kode') }}">
        <div class="form-check mt-2">
            <input class="form-check-input" type="checkbox" value="1" id="jabatan_lainnya" name="jabatan_lainnya" {{ old('jabatan_lainnya') ? 'checked' : '' }}>
            <label class="form-check-label" for="jabatan_lainnya">Jabatan saya bukan jabatan fungsional (isi bebas)</label>
        </div>
    @else
        <select class="form-control @error('jabatan') is-invalid @enderror" id="jabatan" name="jabatan" required>
            <option value="" disabled {{ old('jabatan') ? '' : 'selected' }}>Pilih Jabatan</option>
            @foreach (['Analis SDM Aparatur', 'Asesor SDM Aparatur', 'Auditor Manajemen ASN', 'Pranata SDM Aparatur'] as $j)
                <option value="{{ $j }}" {{ old('jabatan') == $j ? 'selected' : '' }}>{{ $j }}</option>
            @endforeach
        </select>
    @endif
    @error('jabatan')<div class="invalid-feedback">{{ $message }}</div>@enderror
</div>
@include('public.partials.referensi-cari-skrip')
