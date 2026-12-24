<?php

namespace App\Integrasi;

use App\Integrasi\Sumber\KegiatanPembinaan;
use App\Integrasi\Sumber\PesertaPembinaan;
use App\Models\Absensi;
use App\Models\IntegrasiDataset;
use App\Models\IntegrasiOutbox;
use App\Models\Kegiatan;
use App\Models\Konsultasi;
use App\Models\Survei;
use App\Models\SurveiIndikator;
use App\Services\Pusbin\Outbox;
use Illuminate\Database\Eloquent\Model;

/**
 * Data yang dihapus di Portal ikut dihapus di Dashboard (kontrak 1.9.0): item `{kunci, versi, dihapus: true}` masuk outbox.
 * Hanya bila dataset itu pernah dikirim. Kegagalan mencatat tidak menggagalkan penghapusan di Portal (dilaporkan ke log).
 * Hanya penghapusan lewat model Eloquent yang tertangkap; penghapusan langsung di basis data tidak.
 */
class Penghapusan
{
    public function __construct(private Outbox $outbox) {}

    public static function daftarkan(): void
    {
        $lapor = fn (string $aksi) => function (Model $m) use ($aksi) {
            try {
                app(self::class)->{$aksi}($m);
            } catch (\Throwable $e) {
                report($e);
            }
        };
        Kegiatan::deleted($lapor('kegiatan'));
        Absensi::deleted($lapor('absensi'));
        Konsultasi::deleted($lapor('konsultasi'));
        Survei::deleted($lapor('survei'));
        SurveiIndikator::deleted($lapor('indikator'));
    }

    /** Peserta kegiatan yang dihapus tidak lagi dihitung sebagai pembinaan, jadi ikut dihapus di Dashboard. */
    public function kegiatan(Kegiatan $k): void
    {
        $ref = KegiatanPembinaan::ref((int) $k->getKey());
        $this->antre('kegiatan-pembinaan', $k, [['kegiatan_ref' => $ref]]);
        $peserta = Absensi::where('kegiatan_id', $k->getKey())->distinct()->pluck('nip')->map(fn ($nip) => ['kegiatan_ref' => $ref, 'nip' => (string) $nip])->all();
        $this->antre('peserta-pembinaan', $k, $peserta);
    }

    public function absensi(Absensi $a): void
    {
        if (Absensi::where('kegiatan_id', $a->kegiatan_id)->where('nip', $a->nip)->exists()) {
            return;                                                    // masih ada presensi lain orang yang sama di kegiatan ini
        }
        $this->antre('peserta-pembinaan', $a, [['kegiatan_ref' => KegiatanPembinaan::ref((int) $a->kegiatan_id), 'nip' => (string) $a->nip]]);
    }

    public function konsultasi(Konsultasi $k): void
    {
        $this->antre('konsultasi', $k, [['konsultasi_ref' => 'POR-KON-'.$k->getKey()]]);
    }

    public function survei(Survei $s): void
    {
        $this->antre('survei-kepuasan', $s, $this->agregatTerkirim('survei_ref', "POR-SRV-{$s->getKey()}"));
    }

    public function indikator(SurveiIndikator $i): void
    {
        $this->antre('survei-kepuasan', $i, $this->agregatTerkirim('indikator_ref', "POR-IND-{$i->getKey()}"));
    }

    /** Agregat survei × indikator × bulan yang pernah dikirim dan belum dihapus (dibaca dari outbox). */
    private function agregatTerkirim(string $kolom, string $ref): array
    {
        $ada = [];
        IntegrasiOutbox::where('dataset', 'survei-kepuasan')->where('payload', 'like', '%"'.$ref.'"%')->orderBy('id')->select(['id', 'payload'])
            ->each(function (IntegrasiOutbox $o) use (&$ada, $kolom, $ref) {
                foreach ($o->payload['items'] ?? [] as $i) {
                    if (($i[$kolom] ?? null) === $ref) {
                        $ada["{$i['survei_ref']}|{$i['indikator_ref']}|{$i['periode']}"] = ! empty($i['dihapus']) ? null
                            : ['survei_ref' => $i['survei_ref'], 'indikator_ref' => $i['indikator_ref'], 'periode' => $i['periode']];
                    }
                }
            });

        return array_values(array_filter($ada));
    }

    /** @param  list<array<string, string>>  $kunci */
    private function antre(string $dataset, Model $m, array $kunci): void
    {
        $kunci = array_values(array_filter($kunci, fn ($x) => ! isset($x['nip']) || preg_match('/^\d{18}$/', $x['nip'])));
        $pernah = IntegrasiDataset::where('kode', $dataset)->whereNotNull('kursor')->exists() || IntegrasiOutbox::where('dataset', $dataset)->exists();
        if ($kunci === [] || ! $pernah) {
            return;
        }
        // lebih besar daripada versi kiriman mana pun untuk data ini (cap waktu perubahan + VERSI_KONTRAK)
        $versi = max(now()->getTimestamp(), (int) $m->updated_at?->getTimestamp()) + PesertaPembinaan::VERSI_KONTRAK + 1;
        $items = array_map(fn ($x) => $x + ['versi' => $versi, 'dihapus' => true], $kunci);
        $this->outbox->tambah($dataset, $items, "hapus:{$dataset}:".class_basename($m).":{$m->getKey()}:{$versi}");
    }
}
