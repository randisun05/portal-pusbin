@extends('layout.main-main')
@section('container')
@include('layout.web.nav')
@include('layout.web.header-detail')

<main>
    <section class="section">
    <div class="container">
        <div class="alert alert-light border d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4">
            <span>Ingin bertanya langsung? Ajukan konsultasi dan dapatkan nomor tiket untuk memantau jawaban.</span>
            <span>
                <a href="/konsultasi/usul" class="btn btn-primary btn-sm">Ajukan Konsultasi</a>
                <a href="/konsultasi/cari" class="btn btn-outline-secondary btn-sm">Cari Tiket</a>
            </span>
        </div>
        @if ($kegiatans->count())
        <div class="row gy-4">
            @foreach ($kegiatans as $kegiatan)
            <div class="col-lg-4 col-md-6" data-aos="fade-up" data-aos-delay="{{ 100 * (($loop->index % 6) + 1) }}">
                <article>
                    <div class="post-img">
                        @if($kegiatan->image && \Illuminate\Support\Facades\Storage::disk('public')->exists($kegiatan->image))
                            <img src="{{ asset('storage/' . $kegiatan->image) }}" alt="{{ $kegiatan->nama }}" class="img-fluid">
                        @else
                            <div class="d-flex align-items-center justify-content-center bg-light" style="height: 200px;">
                                <i class="bi bi-calendar-event fs-1 text-muted"></i>
                            </div>
                        @endif
                    </div>
                    <h2 class="title"><a href="/konsultasi/{{ $kegiatan->slug }}">{{ $kegiatan->nama }}</a></h2>
                    <div class="d-flex align-items-center">
                        <i class="bi bi-calendar-event flex-shrink-0 me-2"></i>
                        <div class="post-meta">
                            <p class="post-date mb-0">{{ $kegiatan->waktu }}</p>
                        </div>
                    </div>
                    @if($kegiatan->isKuotaPenuh())
                        <span class="badge bg-secondary mt-2">Kuota Penuh</span>
                    @else
                    <a href="/konsultasi/{{ $kegiatan->slug }}" class="more-btn mt-2"><span>Ikuti</span> <i class="bi bi-chevron-right"></i></a>
                    @endif
                </article>
            </div>
            @endforeach
        </div>
        <div class="d-flex justify-content-center mt-4">
            {{ $kegiatans->links() }}
        </div>
        @else
        <p class="text-center fs-4 text-muted">Belum ada jadwal konsultasi ditemukan.</p>
        @endif
    </div>
    </section>
</main>

@include('layout.web.footer')
@endsection
