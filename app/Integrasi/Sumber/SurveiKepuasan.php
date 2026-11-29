<?php

namespace App\Integrasi\Sumber;

use App\Models\Survei;
use App\Models\SurveiPublic;
use App\Services\Pusbin\HasilSumber;
use App\Services\Pusbin\SumberDataset;
use Illuminate\Support\Carbon;

/**
 * Dataset `survei-kepuasan` (A6.1): AGREGAT per survei × indikator × bulan, tanpa NIP.
 * Kursor = jawaban (`survei_publics`) terakhir yang sudah diproses; setiap kelompok yang tersentuh dihitung ulang penuh.
 */
class SurveiKepuasan implements SumberDataset
{
    use KursorWaktu;

    /** Jawaban yang dibaca per putaran (kelompok dibatasi $batas). */
    private const JAWABAN_PER_PUTARAN = 5000;

    /** @var array<string, bool> */
    private array $rating = [];

    public function kode(): string
    {
        return 'survei-kepuasan';
    }

    public function ambilPerubahan(?string $kursor, int $batas): HasilSumber
    {
        $baris = $this->setelahKursor(SurveiPublic::query()->select(['id', 'survei_id', 'indikator_id', 'created_at', 'updated_at']), $kursor, 'survei_publics')
            ->limit(self::JAWABAN_PER_PUTARAN)->get();

        $kelompok = [];
        $terakhir = null;
        foreach ($baris as $b) {
            $kunci = $b->survei_id.'|'.$b->indikator_id.'|'.$b->created_at->format('Y-m');
            if (! isset($kelompok[$kunci]) && count($kelompok) >= $batas) {
                break;                                     // sisanya diproses putaran berikutnya
            }
            $kelompok[$kunci] = true;
            $terakhir = $b;
        }

        $items = [];
        foreach (array_keys($kelompok) as $kunci) {
            [$surveiId, $indikatorId, $periode] = explode('|', $kunci);
            if ($item = $this->agregat((int) $surveiId, (int) $indikatorId, $periode)) {
                $items[] = $item;
            }
        }

        return new HasilSumber($items, $this->kursorDari($terakhir, $kursor));
    }

    /**
     * Tipe survei (`surveis.type`) yang berupa skala kepuasan => nilai maksimum skalanya. Sama dengan dasbor
     * Admin > Survei Kepuasan: 3 = Skala Tiga (1..3), 4 = Skala Likert (1..4). Tipe lain tidak dikirim:
     * 1 = Teks dan 5 = "Skala Lima" (di formulir publik tampil sebagai kotak teks) berisi isian bebas, 2 = Ya/Tidak.
     */
    public const SKALA = [3 => 3, 4 => 4];

    /**
     * Ditambahkan ke `versi` (cap waktu jawaban terbaru) dan dinaikkan setiap kontrak payload berubah, agar DSB menerima
     * kiriman ulang data lama (versi sama diabaikan DSB). 1 = kontrak v2 (`skala_maks`, openapi 1.5.0). Kolom versi DSB
     * unsignedInteger, jadi tidak dikalikan; selisih tetap kecil sehingga perubahan jawaban berikutnya selalu lebih besar.
     */
    public const VERSI_KONTRAK = 1;

    /**
     * Indikator dikirim hanya bila surveinya bertipe skala DAN semua jawabannya di survei itu bilangan bulat 1..maks
     * (penjaga tambahan: isian bebas seperti "Nama"/"No HP" tidak pernah diagregasi; A8 tanpa data pribadi).
     */
    public function indikatorRating(int $surveiId, int $indikatorId): bool
    {
        return $this->rating["{$surveiId}|{$indikatorId}"] ??= (function () use ($surveiId, $indikatorId) {
            $maks = self::SKALA[(int) Survei::whereKey($surveiId)->value('type')] ?? null;

            return $maks !== null && ! SurveiPublic::where('survei_id', $surveiId)->where('indikator_id', $indikatorId)
                ->whereNotIn('velue', array_map('strval', range(1, $maks)))->exists();
        })();
    }

    private function agregat(int $surveiId, int $indikatorId, string $periode): ?array
    {
        if (! $this->indikatorRating($surveiId, $indikatorId)) {
            return null;
        }

        $awal = Carbon::createFromFormat('Y-m-d H:i:s', "{$periode}-01 00:00:00");
        $jawaban = SurveiPublic::with(['survei:id,title,type', 'indikator:id,title'])
            ->where('survei_id', $surveiId)->where('indikator_id', $indikatorId)
            ->whereBetween('created_at', [$awal, $awal->copy()->endOfMonth()])
            ->get(['id', 'survei_id', 'indikator_id', 'velue', 'updated_at']);
        $pertama = $jawaban->first();
        if (! $pertama || ! $pertama->survei || ! $pertama->indikator) {
            return null;
        }

        return [
            'survei_ref' => "POR-SRV-{$surveiId}",
            'indikator_ref' => "POR-IND-{$indikatorId}",
            'periode' => $periode,
            'survei_nama' => mb_substr((string) $pertama->survei->title, 0, 255),
            'indikator_nama' => mb_substr((string) $pertama->indikator->title, 0, 255),
            'jumlah_responden' => $jawaban->count(),
            'rata_rata' => round($jawaban->avg(fn ($j) => (float) $j->velue), 2),
            'skala_maks' => self::SKALA[(int) $pertama->survei->type],          // kontrak v2: DSB menghitung nilai_normal 0..100
            'versi' => $jawaban->max(fn ($j) => $j->updated_at?->getTimestamp() ?? 0) + self::VERSI_KONTRAK,
        ];
    }
}
