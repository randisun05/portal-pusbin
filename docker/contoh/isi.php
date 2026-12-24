<?php

use App\Models\Absensi;
use App\Models\Kegiatan;
use App\Models\KodeKonsultasi;
use App\Models\Konsultasi;
use App\Models\Survei;
use App\Models\SurveiIndikator;
use App\Models\SurveiPublic;

/** Data contoh Portal: satu bimtek dengan 12 peserta, 3 konsultasi, dan satu survei. Data TIRUAN: nama, NIP, dan instansi karangan. */
require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
if (! $app->environment('local') || getenv('DATA_CONTOH') !== '1') {
    fwrite(STDERR, "Ditolak: hanya untuk APP_ENV=local dengan DATA_CONTOH=1.\n");
    exit(1);
}

if (Kegiatan::where('slug', 'bimtek-contoh')->exists()) {
    exit("Data contoh sudah ada.\n");
}
$nip = fn (int $i) => '19900101201501'.sprintf('%04d', 1000 + $i);
$kegiatan = Kegiatan::create(['nama' => 'Bimtek Analis SDM (data contoh)', 'slug' => 'bimtek-contoh', 'waktu' => '2026-12-10 09:00:00', 'tanggal_mulai' => '2026-12-10', 'tanggal_selesai' => '2026-12-11',
    'moda' => 'daring', 'link' => 'https://example.test/rapat', 'jenis' => 'Bimtek', 'image' => '', 'status' => '1']);
for ($i = 1; $i <= 12; $i++) {
    Absensi::create(['nip' => $nip($i <= 7 ? $i : 30 + $i), 'nama' => "Peserta Tiruan $i", 'kegiatan_id' => $kegiatan->id, 'email' => "peserta$i@example.test",
        'jabatan' => 'Analis Sumber Daya Manusia Aparatur Ahli Pertama', 'instansi' => $i <= 7 ? 'Badan Kepegawaian Negara' : 'Pemerintah Kota Madani', 'rating' => 4, 'saran' => '-', 'status' => '0']);
}
$topik = KodeKonsultasi::create(['kode' => '002', 'jenis' => 'Uji Kompetensi']);
foreach ([1, 2, 3] as $i) {
    Konsultasi::create(['nip' => $nip($i), 'nama' => "Pemohon $i", 'email' => "pemohon$i@example.test", 'instansi' => 'Badan Kepegawaian Negara', 'deskripsi' => 'Pertanyaan tiruan',
        'jadwal' => '2026-12-20 09:00:00', 'kode_id' => $topik->id, 'tiket' => "CONTOH-$i", 'jawab' => 1, 'jadwalfix' => '2026-12-20 10:00:00', 'keterangan' => '-']);
}
$survei = Survei::create(['title' => 'Survei Layanan (data contoh)', 'type' => 4, 'status' => '1']);
$indikator = SurveiIndikator::create(['title' => 'Kecepatan layanan']);
foreach ([4, 3, 4, 4, 2, 3] as $i => $nilai) {
    SurveiPublic::create(['survei_id' => $survei->id, 'indikator_id' => $indikator->id, 'nip' => $nip($i), 'velue' => (string) $nilai]);
}
echo 'Portal: '.Absensi::count()." peserta, 3 konsultasi, 6 jawaban survei.\n";
