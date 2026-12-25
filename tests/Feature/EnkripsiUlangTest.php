<?php

namespace Tests\Feature;

use App\Console\Commands\EnkripsiUlang;
use App\Models\ApiConnection;
use App\Models\User;
use Illuminate\Encryption\Encrypter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

/** Mengganti APP_KEY tidak menghilangkan token Dashboard dan 2FA, dan sesudahnya kunci lama bisa dibuang. */
class EnkripsiUlangTest extends TestCase
{
    use RefreshDatabase;

    private function pakaiKunci(string $kunci, array $lama = []): void
    {
        $e = (new Encrypter($kunci, 'AES-256-CBC'))->previousKeys($lama);
        $this->app->instance('encrypter', $e);
        Crypt::clearResolvedInstances();
    }

    public function test_ganti_kunci_lalu_buang_kunci_lama(): void
    {
        [$a, $b] = [random_bytes(32), random_bytes(32)];
        $this->pakaiKunci($a);
        $c = ApiConnection::updateOrCreate(['key' => 'pusbin'], ['base_url' => 'https://dsb.test', 'token' => 'token-uji', 'is_active' => true]);
        $u = User::factory()->create();
        $u->forceFill(['two_factor_secret' => 'RAHASIAUJI', 'two_factor_recovery_codes' => ['kode-1', 'kode-2']])->save();

        // Kunci lama lupa dicantumkan: berhenti, tidak ada yang berubah.
        $semula = DB::table('api_connections')->value('token');
        $this->pakaiKunci($b);
        $this->artisan('kunci:enkripsi-ulang')->expectsOutputToContain('Tidak ada yang diubah')->assertFailed();
        $this->assertSame($semula, DB::table('api_connections')->value('token'));

        $this->pakaiKunci($b, [$a]);
        $this->artisan('kunci:enkripsi-ulang --periksa')->expectsOutputToContain('Jangan hapus')->assertFailed();
        $this->assertSame($semula, DB::table('api_connections')->value('token'));
        $this->artisan('kunci:enkripsi-ulang')->expectsOutputToContain('3 data dienkripsi ulang')->assertSuccessful();

        $this->pakaiKunci($b);
        $this->artisan('kunci:enkripsi-ulang --periksa')->expectsOutputToContain('boleh dihapus')->assertSuccessful();
        $this->assertSame('token-uji', $c->fresh()->token);
        $this->assertSame('RAHASIAUJI', $u->fresh()->two_factor_secret);
        $this->assertSame(['kode-1', 'kode-2'], $u->fresh()->two_factor_recovery_codes);
    }

    public function test_semua_model_dengan_kolom_terenkripsi_ikut_diperiksa(): void
    {
        $ada = collect(File::files(app_path('Models')))->map(fn ($f) => 'App\\Models\\'.$f->getFilenameWithoutExtension())
            ->filter(fn ($k) => is_subclass_of($k, \Illuminate\Database\Eloquent\Model::class))
            ->filter(fn ($k) => collect((new $k)->getCasts())->contains(fn ($c) => is_string($c) && str_starts_with($c, 'encrypted')))->sort()->values()->all();
        $this->assertSame($ada, collect(EnkripsiUlang::MODEL)->sort()->values()->all());
    }
}
