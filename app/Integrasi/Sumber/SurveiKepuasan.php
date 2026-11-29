<?php

namespace App\Integrasi\Sumber;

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

    /** @var array<int, bool> */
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
     * Indikator rating = indikator yang SEMUA jawabannya bilangan bulat 1..5. Indikator isian bebas
     * (mis. "Nama", "No HP", "Link") tidak pernah diagregasi/dikirim (A8: tanpa data pribadi).
     */
    public function indikatorRating(int $indikatorId): bool
    {
        return $this->rating[$indikatorId] ??= ! SurveiPublic::where('indikator_id', $indikatorId)
            ->whereNotIn('velue', ['1', '2', '3', '4', '5'])->exists();
    }

    private function agregat(int $surveiId, int $indikatorId, string $periode): ?array
    {
        if (! $this->indikatorRating($indikatorId)) {
            return null;
        }

        $awal = Carbon::createFromFormat('Y-m-d H:i:s', "{$periode}-01 00:00:00");
        $jawaban = SurveiPublic::with(['survei:id,title', 'indikator:id,title'])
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
            'versi' => $jawaban->max(fn ($j) => $j->updated_at?->getTimestamp() ?? 0),
        ];
    }
}
