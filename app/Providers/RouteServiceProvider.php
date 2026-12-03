<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Foundation\Support\Providers\RouteServiceProvider as ServiceProvider;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;

class RouteServiceProvider extends ServiceProvider
{
    /**
     * The path to the "home" route for your application.
     *
     * Typically, users are redirected here after authentication.
     *
     * @var string
     */
    public const HOME = '/home';

    /**
     * Define your route model bindings, pattern filters, and other route configuration.
     *
     * @return void
     */
    public function boot()
    {
        $this->configureRateLimiting();

        $this->routes(function () {
            Route::middleware('api')
                ->prefix('api')
                ->group(base_path('routes/api.php'));

            Route::middleware('web')
                ->group(base_path('routes/web.php'));
        });
    }

    /**
     * Configure the rate limiters for the application.
     *
     * @return void
     */
    protected function configureRateLimiting()
    {
        RateLimiter::for('api', function (Request $request) {
            return Limit::perMinute(60)->by($request->user()?->id ?: $request->ip());
        });

        // Presensi kegiatan (temuan E2E T-14): peserta satu kantor/wifi acara berbagi IP, jadi batas per IP longgar
        // (pengaturan `presensi.batas_per_ip_menit`, bawaan 120) dan batas ketat dikunci per NIP + kegiatan.
        // Isi otomatis dari NIP: ketat agar NIP tidak bisa ditebak-tebak. Terlampaui = isi manual.
        RateLimiter::for('isi-nip', fn (Request $request) => [
            Limit::perMinute(5)->by('isi-nip-menit:'.$request->ip()),
            Limit::perDay(300)->by('isi-nip-hari:'.$request->ip()),
        ]);

        RateLimiter::for('presensi', function (Request $request) {
            $kegiatan = $request->route('kegiatan');
            $kegiatanId = is_object($kegiatan) ? $kegiatan->getKey() : (string) $kegiatan;
            $nip = preg_replace('/\D/', '', (string) $request->input('nip')) ?: 'tanpa-nip';
            $perIp = max(5, (int) \App\Models\Pengaturan::nilai('presensi.batas_per_ip_menit', 120));

            return [
                Limit::perMinute(5)->by("presensi:{$kegiatanId}:{$nip}"),
                Limit::perMinute($perIp)->by('presensi-ip:'.$request->ip()),
            ];
        });
    }
}
