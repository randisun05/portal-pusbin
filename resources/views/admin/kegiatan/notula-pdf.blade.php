<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Notula</title>
    <style>
        @page { margin: 48px 54px; }
        body { margin: 0; font-family: 'DejaVu Sans', sans-serif; font-size: 11px; line-height: 1.5; color: #14172b; }
        .header { text-align: center; margin-bottom: 18px; }
        .header h1 { font-size: 17px; margin: 0 0 4px; }
        .header .sub { color: #6c7382; font-size: 10px; }
        .draf { border: 1px solid #b3261e; color: #b3261e; text-align: center; padding: 4px; margin-bottom: 14px; font-weight: bold; }
        h2 { font-size: 13px; margin: 18px 0 6px; }
        .isi h1 { font-size: 13px; }
        table { width: 100%; border-collapse: collapse; }
        .meta td { padding: 2px 0; vertical-align: top; }
        .tindak-lanjut th, .tindak-lanjut td { border: 1px solid #444; padding: 5px 7px; vertical-align: top; }
        .tindak-lanjut th { background: #eceff3; }
        .ttd { margin-top: 36px; page-break-inside: avoid; }
        .ttd td { width: 50%; text-align: center; }
        .ttd .ruang { height: 64px; }
    </style>
</head>
<body>
    <div class="header">
        <h1>Notula Kegiatan</h1>
        <div class="sub">Direktorat Jabatan Fungsional Manajemen Aparatur Sipil Negara - Badan Kepegawaian Negara</div>
    </div>

    @unless($notula->isDisahkan())
        <div class="draf">DRAF - BELUM DISAHKAN</div>
    @endunless

    <table class="meta">
        <tr><td style="width: 130px;">Nama Kegiatan</td><td>: {{ $kegiatan->nama }}</td></tr>
        <tr><td>Waktu Pelaksanaan</td><td>: {{ strtotime((string) $kegiatan->waktu) ? \Carbon\Carbon::parse($kegiatan->waktu)->locale('id')->isoFormat('dddd, D MMMM YYYY, HH.mm') : ($kegiatan->waktu ?: '-') }}</td></tr>
        <tr><td>Tempat</td><td>: {{ $notula->tempat ?: '-' }}</td></tr>
        <tr><td>Pimpinan</td><td>: {{ $notula->pimpinan ?: '-' }}</td></tr>
        <tr><td>Notulis</td><td>: {{ $notula->notulis ?: '-' }}</td></tr>
        <tr><td>Peserta Hadir</td><td>: {{ $jumlahHadir }} orang (menurut presensi)</td></tr>
    </table>

    <h2>Pembahasan dan Kesimpulan</h2>
    <div class="isi">{!! $notula->isi ?: '-' !!}</div>

    @if($notula->tindak_lanjut)
        <h2>Tindak Lanjut</h2>
        @include('admin.kegiatan._tindak-lanjut', ['baris' => $notula->tindak_lanjut])
    @endif

    <table class="ttd">
        <tr><td>Pimpinan,</td><td>Notulis,</td></tr>
        <tr><td class="ruang"></td><td class="ruang"></td></tr>
        <tr><td>{{ $notula->pimpinan ?: '........................' }}</td><td>{{ $notula->notulis ?: '........................' }}</td></tr>
    </table>
</body>
</html>
