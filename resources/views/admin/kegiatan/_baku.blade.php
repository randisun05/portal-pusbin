{{-- Kolom baku kegiatan (POR-03): tanggal selesai, moda, dan jenis dari referensi baku jenis-pembinaan. --}}
@php
    $k = $kegiatan ?? null;
    $jenisNow = old('jenis', $k ? ($k->jenisItem->kode ?? $k->jenis) : null);
@endphp
<div class="mb-3">
    <label for="tanggal_selesai" class="form-label">Tanggal Selesai</label>
    <input type="date" class="form-control @error('tanggal_selesai') is-invalid @enderror" id="tanggal_selesai" name="tanggal_selesai"
           value="{{ old('tanggal_selesai', $k?->tanggal_selesai?->toDateString()) }}" required>
    <div class="form-text">Sama dengan tanggal pelaksanaan bila kegiatan selesai dalam satu hari.</div>
    @error('tanggal_selesai') <div class="invalid-feedback">{{ $message }}</div> @enderror
</div>

<div class="mb-3">
    <label for="moda" class="form-label">Moda</label>
    <select class="form-select @error('moda') is-invalid @enderror" id="moda" name="moda" required>
        <option value="">Pilih moda</option>
        @foreach ($modaOpsi as $nilai => $label)
            <option value="{{ $nilai }}" {{ old('moda', $k?->moda) === $nilai ? 'selected' : '' }}>{{ $label }}</option>
        @endforeach
    </select>
    @error('moda') <div class="invalid-feedback">{{ $message }}</div> @enderror
</div>

<div class="mb-3">
    <label for="jenis" class="form-label">Jenis Kegiatan</label>
    <select class="form-select @error('jenis') is-invalid @enderror" id="jenis" name="jenis" required>
        <option value="">Pilih jenis kegiatan</option>
        @if ($jenisBaku->isNotEmpty())
            @foreach ($jenisBaku as $j)
                <option value="{{ $j->kode }}" {{ $jenisNow === $j->kode ? 'selected' : '' }}>{{ $j->nama }}</option>
            @endforeach
        @else
            {{-- Masa transisi: referensi jenis-pembinaan dari PUSBIN belum tersedia. --}}
            @php($pilihan = collect(['Konsultasi', 'Uji Kompetensi', 'Sosialisasi', 'Lainnya'])->when($jenisNow, fn ($c) => $c->push($jenisNow))->unique())
            @foreach ($pilihan as $p)
                <option value="{{ $p }}" {{ $jenisNow === $p ? 'selected' : '' }}>{{ $p }}</option>
            @endforeach
        @endif
    </select>
    @error('jenis') <div class="invalid-feedback">{{ $message }}</div> @enderror
</div>
