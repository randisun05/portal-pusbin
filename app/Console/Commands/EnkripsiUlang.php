<?php

namespace App\Console\Commands;

use App\Models\ApiConnection;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Encryption\Encrypter;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

/**
 * Setelah APP_KEY diganti (kunci lama ditaruh di APP_PREVIOUS_KEYS), tulis ulang semua kolom terenkripsi dengan kunci baru
 * supaya kunci lama bisa dibuang. Langkah lengkap: docs/GANTI-APP-KEY.md. Aman diulang; nilai rahasia tidak pernah ditampilkan.
 */
class EnkripsiUlang extends Command
{
    protected $signature = 'kunci:enkripsi-ulang {--periksa : Hanya hitung, tanpa mengubah data}';

    protected $description = 'Enkripsi ulang data rahasia dengan APP_KEY yang berlaku sekarang';

    /** Model yang diperiksa; kolomnya dibaca dari cast `encrypted*` supaya kolom baru ikut sendiri. */
    public const MODEL = [ApiConnection::class, User::class];

    public function handle(): int
    {
        $kini = new Encrypter(Crypt::getKey(), config('app.cipher'));
        $periksa = (bool) $this->option('periksa');
        $lama = $rusak = $sudah = 0;

        DB::beginTransaction();
        try {
            foreach (self::MODEL as $kelas) {
                $model = new $kelas;
                foreach (array_keys(array_filter($model->getCasts(), fn ($c) => is_string($c) && str_starts_with($c, 'encrypted'))) as $kolom) {
                    foreach (DB::table($model->getTable())->whereNotNull($kolom)->where($kolom, '!=', '')->lockForUpdate()->pluck($kolom, 'id') as $id => $sandi) {
                        try {
                            $kini->decryptString($sandi);
                            $sudah++;

                            continue;
                        } catch (DecryptException) {
                            // Bukan kunci sekarang: coba kunci lama di bawah.
                        }
                        try {
                            $isi = Crypt::decryptString($sandi);
                        } catch (DecryptException) {
                            $rusak++;
                            $this->error("Tidak terbaca: {$model->getTable()} #{$id} kolom {$kolom}");

                            continue;
                        }
                        $lama++;
                        $periksa || DB::table($model->getTable())->where('id', $id)->update([$kolom => $kini->encryptString($isi)]);
                    }
                }
            }
            // Ada yang tidak terbaca berarti kunci lama belum lengkap: jangan simpan sebagian.
            $periksa || $rusak ? DB::rollBack() : DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            throw $e;
        }

        if ($rusak) {
            $this->error("{$rusak} data tidak terbaca dengan kunci mana pun. Tidak ada yang diubah. Periksa APP_PREVIOUS_KEYS.");

            return self::FAILURE;
        }
        if ($periksa && $lama) {
            $this->warn("{$lama} data masih memakai kunci lama, {$sudah} sudah memakai kunci sekarang. Jangan hapus APP_PREVIOUS_KEYS dulu.");

            return self::FAILURE;
        }
        $this->info(($lama ? "{$lama} data dienkripsi ulang. " : '')."Semua ".($lama + $sudah).' data memakai kunci sekarang. APP_PREVIOUS_KEYS boleh dihapus.');

        return self::SUCCESS;
    }
}
