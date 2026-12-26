<?php

use App\Models\Post;
use App\Models\Category;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\LoginController;
use App\Http\Middleware\PreventBackHistory;
use App\Http\Controllers\RegisterController;
use App\Http\Controllers\AdminHomeController;
use App\Http\Controllers\AdminJadwalController;
use App\Http\Controllers\AdminAbsensiController;
use App\Http\Controllers\AdminKegiatanController;
use App\Http\Controllers\AdminDashboardController;
use App\Http\Controllers\Admin\HighlightController;
use App\Http\Controllers\AdminKonsultasiController;
use App\Http\Controllers\Admin\AdminSurveiController;
use App\Http\Controllers\Admin\AdminJdifjfkController;
use App\Http\Controllers\Admin\KodeKonsultasiController;
use App\Http\Controllers\Admin\AdminOrganisasiController;
use App\Http\Controllers\Admin\AdminProfilController;
use App\Http\Controllers\Admin\AdminMisiController;
use App\Http\Controllers\Admin\AdminPesanKontakController;
use App\Http\Controllers\Admin\AdminAuditLogController;
use App\Http\Controllers\Admin\AdminPengunjungController;
use App\Http\Controllers\Admin\AdminAbsensiStatController;
use App\Http\Controllers\Admin\AdminSurveiStatController;
use App\Http\Controllers\Admin\AdminCommentController;
use App\Http\Controllers\Admin\AdminFaqController;
use App\Http\Controllers\Admin\AdminSertifikatController;
use App\Http\Controllers\Admin\AdminSurveiIndikatorController;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/

//prefix "admin"
Route::prefix('admin')->group(function() {

    //middleware "auth"
    Route::group(['middleware' => ['auth']], function () {

        Route::get('/', [AdminDashboardController::class, 'home'] )->Middleware(['prevent-back-history']);

        // Two-Factor Authentication - swakelola per admin, tidak butuh permission khusus
        Route::get('/two-factor', [\App\Http\Controllers\Admin\AdminTwoFactorController::class, 'edit'])->Middleware(['prevent-back-history']);
        Route::post('/two-factor/enable', [\App\Http\Controllers\Admin\AdminTwoFactorController::class, 'enable']);
        Route::post('/two-factor/confirm', [\App\Http\Controllers\Admin\AdminTwoFactorController::class, 'confirm']);
        Route::post('/two-factor/disable', [\App\Http\Controllers\Admin\AdminTwoFactorController::class, 'disable']);

        // Modul konten
        Route::resource('/publikasi', \App\Http\Controllers\Admin\AdminPostController::class)->parameters(['publikasi' => 'post'])->Middleware(['prevent-back-history', 'permission:manage-publikasi']);
        Route::resource('/layanan', \App\Http\Controllers\Admin\AdminLayananController::class)->Middleware(['prevent-back-history', 'permission:manage-layanan']);
        Route::resource('/layanan-halaman', \App\Http\Controllers\Admin\AdminLayananHalamanController::class)->parameters(['layanan-halaman' => 'layananHalaman'])->except('show')->Middleware(['prevent-back-history', 'permission:manage-layanan']);
        Route::resource('/kegiatan', AdminKegiatanController::class)->Middleware(['prevent-back-history', 'permission:manage-kegiatan']);
        Route::get('/kegiatan/{kegiatan}/materi', [AdminKegiatanController::class, 'materiIndex'])->Middleware(['prevent-back-history', 'permission:manage-kegiatan']);
        Route::post('/kegiatan/{kegiatan}/materi', [AdminKegiatanController::class, 'materiStore'])->Middleware(['prevent-back-history', 'permission:manage-kegiatan']);
        Route::delete('/kegiatan/{kegiatan}/materi/{materi}', [AdminKegiatanController::class, 'materiDestroy'])->Middleware(['prevent-back-history', 'permission:manage-kegiatan']);
        Route::middleware(['prevent-back-history', 'permission:manage-notula'])->controller(\App\Http\Controllers\Admin\AdminNotulaController::class)->group(function () {
            Route::get('/kegiatan/{kegiatan}/notula', 'createKegiatan');
            Route::post('/kegiatan/{kegiatan}/notula', 'storeKegiatan');
            Route::get('/notula', 'index');
            Route::get('/notula/create', 'create');
            Route::post('/notula', 'store');
            Route::get('/notula/{notula}', 'edit');
            Route::put('/notula/{notula}', 'update');
            Route::delete('/notula/{notula}', 'destroy');
            Route::post('/notula/{notula}/buka', 'buka');
            Route::post('/notula/{notula}/tampil', 'tampil');
            Route::get('/notula/{notula}/pdf', 'pdf');
        });
        Route::get('/kegiatan/{kegiatan}/qr-absensi', [AdminKegiatanController::class, 'qrAbsensi'])->Middleware(['prevent-back-history', 'permission:manage-kegiatan']);
        Route::resource('/highlight', HighlightController::class)->Middleware(['prevent-back-history', 'permission:manage-highlight']);
        Route::group(['middleware' => ['permission:manage-comment']], function () {
            Route::get('/comment', [AdminCommentController::class, 'index'])->Middleware(['prevent-back-history']);
            Route::post('/comment/{comment}/approve', [AdminCommentController::class, 'approve']);
            Route::delete('/comment/{comment}', [AdminCommentController::class, 'destroy']);
        });
        Route::resource('/faq', AdminFaqController::class)->Middleware(['prevent-back-history', 'permission:manage-faq']);
        Route::resource('/pengetahuan', \App\Http\Controllers\Admin\AdminPengetahuanController::class)->Middleware(['prevent-back-history', 'permission:manage-pengetahuan']);
        Route::group(['middleware' => ['permission:manage-chat-ai']], function () {
            Route::get('/pengaturan-chat', [\App\Http\Controllers\Admin\AdminPengaturanChatController::class, 'edit'])->Middleware(['prevent-back-history']);
            Route::put('/pengaturan-chat', [\App\Http\Controllers\Admin\AdminPengaturanChatController::class, 'update']);
        });

        // Manajemen admin & role - hanya yang memiliki permission manage-users (Super Admin selalu punya)
        Route::group(['middleware' => ['permission:manage-users']], function () {
            Route::resource('/register', RegisterController::class)->parameters(['register' => 'user'])->Middleware(['prevent-back-history']);
            Route::get('/role', [\App\Http\Controllers\Admin\AdminRoleController::class, 'index'])->Middleware(['prevent-back-history']);
            Route::get('/role/{role}/edit', [\App\Http\Controllers\Admin\AdminRoleController::class, 'edit'])->Middleware(['prevent-back-history']);
            Route::put('/role/{role}', [\App\Http\Controllers\Admin\AdminRoleController::class, 'update']);
        });

        // Status Integrasi (Konsep v2 G5): untuk admin biasa, termasuk pemetaan teks ke referensi baku
        Route::middleware('permission:lihat-status-integrasi')->group(function () {
            Route::get('/status-integrasi', [\App\Http\Controllers\Admin\AdminStatusIntegrasiController::class, 'index'])->middleware('prevent-back-history');
            Route::post('/status-integrasi/sambungkan', [\App\Http\Controllers\Admin\AdminStatusIntegrasiController::class, 'sambungkan'])->middleware(['permission:kelola-integrasi', 'throttle:60,1']);
            Route::post('/status-integrasi/uji', [\App\Http\Controllers\Admin\AdminStatusIntegrasiController::class, 'uji']);
            Route::prefix('integrasi/referensi')->controller(\App\Http\Controllers\Admin\AdminIntegrasiController::class)->group(function () {
                Route::post('/usulkan', 'usulkanSemua');
                Route::get('/{jenis}/item', 'cariItem');
                Route::put('/peta/{peta}', 'petakan');
                Route::post('/peta/{peta}/usulkan', 'usulkan');
            });
        });

        Route::get('/ekosistem', [\App\Http\Controllers\Admin\AdminEkosistemController::class, 'index'])->middleware(['prevent-back-history', 'permission:view-statistik']);

        // Integrasi PUSBIN "Lanjutan": teknis (INTEGRASI.md A7)
        Route::prefix('integrasi')->middleware('permission:kelola-integrasi')->controller(\App\Http\Controllers\Admin\AdminIntegrasiController::class)->group(function () {
            Route::get('/', 'index')->middleware('prevent-back-history');
            Route::put('/koneksi', 'updateKoneksi');
            Route::post('/koneksi/uji', 'ujiKoneksi');
            Route::post('/dataset', 'tambahDataset');
            Route::put('/dataset/{dataset}', 'updateDataset');
            Route::post('/dataset/{dataset}/kirim', 'kirimDataset');
            Route::post('/dataset/{dataset}/backfill', 'backfillDataset');
            Route::post('/outbox/{outbox}/kirim-ulang', 'kirimUlang');
            Route::post('/outbox/{outbox}/selesai', 'tandaiSelesai');
            Route::post('/referensi/sinkron', 'sinkronReferensi');
        });

        // Modul operasional
        Route::get('/konsultasi-tiket', [AdminKonsultasiController::class, 'tiketIndex'])->Middleware(['prevent-back-history', 'permission:manage-konsultasi']);
        Route::resource('/konsultasi', AdminKonsultasiController::class)->except(['create', 'store'])->Middleware(['prevent-back-history', 'permission:manage-konsultasi']);
        Route::resource('/repository', AdminJdifjfkController::class)->Middleware(['prevent-back-history', 'permission:manage-repository']);
        Route::group(['middleware' => ['permission:manage-survei']], function () {
            Route::resource('/survei', AdminSurveiController::class)->Middleware(['prevent-back-history']);
            Route::resource('/surveiindikator', AdminSurveiIndikatorController::class)->Middleware(['prevent-back-history']);
            //custom route for enrolle create
            Route::get('/survei/{survei}/create', [\App\Http\Controllers\Admin\AdminSurveiController::class, 'TambahIndikator']);
            Route::post('/survei/{survei}/store', [\App\Http\Controllers\Admin\AdminSurveiController::class, 'StoreIndikator']);
            Route::delete('/survei/{indikator}/delete', [\App\Http\Controllers\Admin\AdminSurveiController::class, 'DeleteIndikator']);
        });
        Route::group(['middleware' => ['permission:manage-formulir']], function () {
            Route::resource('/formulir', \App\Http\Controllers\Admin\AdminFormulirController::class)->except(['show'])->Middleware(['prevent-back-history']);
            Route::get('/formulir/{formulir}/field', [\App\Http\Controllers\Admin\AdminFormulirController::class, 'fieldIndex'])->Middleware(['prevent-back-history']);
            Route::post('/formulir/{formulir}/field', [\App\Http\Controllers\Admin\AdminFormulirController::class, 'fieldStore'])->Middleware(['prevent-back-history']);
            Route::delete('/formulir/{formulir}/field/{field}', [\App\Http\Controllers\Admin\AdminFormulirController::class, 'fieldDestroy'])->Middleware(['prevent-back-history']);
            Route::post('/formulir/{formulir}/field/{field}/naik', [\App\Http\Controllers\Admin\AdminFormulirController::class, 'fieldNaik'])->Middleware(['prevent-back-history']);
            Route::post('/formulir/{formulir}/field/{field}/turun', [\App\Http\Controllers\Admin\AdminFormulirController::class, 'fieldTurun'])->Middleware(['prevent-back-history']);
            Route::get('/formulir/{formulir}/submissions', [\App\Http\Controllers\Admin\AdminFormulirController::class, 'submissions'])->Middleware(['prevent-back-history']);
            Route::get('/formulir/{formulir}/export', [\App\Http\Controllers\Admin\AdminFormulirController::class, 'export'])->Middleware(['prevent-back-history']);
        });
        Route::resource('/dashboard', AdminDashboardController::class)->Middleware(['prevent-back-history', 'permission:manage-dashboard']);
        Route::resource('/jadwalukom', AdminJadwalController::class)->Middleware(['prevent-back-history', 'permission:manage-jadwalukom']);
        // Izin diperiksa di controller menurut pemilik lampiran.
        Route::get('/lampiran/{lampiran}', [\App\Http\Controllers\Admin\AdminLampiranController::class, 'show'])->middleware('prevent-back-history');
        Route::get('/absensi/export', [AdminAbsensiController::class, 'export'])->Middleware(['prevent-back-history', 'permission:manage-absensi']);
        Route::get('/absensi/daftar-hadir', [AdminAbsensiController::class, 'cetakDaftarHadir'])->Middleware(['prevent-back-history', 'permission:manage-absensi']);
        Route::resource('/absensi', AdminAbsensiController::class)->only(['index'])->Middleware(['prevent-back-history', 'permission:manage-absensi']);
        Route::resource('/kodekonsultasi', KodeKonsultasiController::class)->Middleware(['prevent-back-history', 'permission:manage-kodekonsultasi']);
        Route::resource('/organisasi', AdminOrganisasiController::class)->Middleware(['prevent-back-history', 'permission:manage-organisasi']);
        Route::group(['middleware' => ['permission:manage-profil']], function () {
            Route::get('/profil', [AdminProfilController::class, 'edit'])->Middleware(['prevent-back-history']);
            Route::put('/profil', [AdminProfilController::class, 'update']);
        });
        Route::resource('/misi', AdminMisiController::class)->Middleware(['prevent-back-history', 'permission:manage-misi']);
        Route::resource('/pesankontak', AdminPesanKontakController::class)->only(['index', 'show', 'destroy'])->Middleware(['prevent-back-history', 'permission:manage-pesankontak']);
        Route::group(['middleware' => ['permission:manage-sertifikat']], function () {
            Route::get('/sertifikat', [AdminSertifikatController::class, 'index'])->Middleware(['prevent-back-history']);
            Route::post('/sertifikat/{absensi}/issue', [AdminSertifikatController::class, 'issue']);
            Route::post('/sertifikat/{sertifikat}/send', [AdminSertifikatController::class, 'send']);
            Route::get('/sertifikat/{sertifikat}/cetak', [AdminSertifikatController::class, 'cetak']);
            Route::get('/sertifikat/{sertifikat}/download', [AdminSertifikatController::class, 'download']);
            Route::post('/sertifikat/{sertifikat}/template', [AdminSertifikatController::class, 'updateTemplate']);
        });
        Route::resource('/sertifikat-template', \App\Http\Controllers\Admin\AdminSertifikatTemplateController::class)
            ->except(['show'])->Middleware(['prevent-back-history', 'permission:manage-sertifikat-template']);
        Route::group(['middleware' => ['permission:manage-sertifikat-template']], function () {
            Route::get('/pengaturan-sertifikat', [\App\Http\Controllers\Admin\AdminPengaturanSertifikatController::class, 'edit'])->Middleware(['prevent-back-history']);
            Route::put('/pengaturan-sertifikat', [\App\Http\Controllers\Admin\AdminPengaturanSertifikatController::class, 'update']);
        });

        // Laporan & monitoring
        Route::get('/auditlog', [AdminAuditLogController::class, 'index'])->Middleware(['prevent-back-history', 'permission:view-auditlog']);
        Route::get('/data-pribadi', [\App\Http\Controllers\Admin\AdminDataPribadiController::class, 'index'])->Middleware(['prevent-back-history', 'permission:export-data-pribadi']);
        Route::post('/data-pribadi/export', [\App\Http\Controllers\Admin\AdminDataPribadiController::class, 'export'])->Middleware(['prevent-back-history', 'permission:export-data-pribadi']);
        Route::post('/data-pribadi/anonimkan', [\App\Http\Controllers\Admin\AdminDataPribadiController::class, 'anonimkan'])->Middleware(['prevent-back-history', 'permission:export-data-pribadi']);
        Route::get('/pengunjung', [AdminPengunjungController::class, 'index'])->Middleware(['prevent-back-history', 'permission:view-pengunjung']);
        Route::get('/absensi-statistik', [AdminAbsensiStatController::class, 'index'])->Middleware(['prevent-back-history', 'permission:view-statistik']);
        Route::get('/survei-statistik', [AdminSurveiStatController::class, 'index'])->Middleware(['prevent-back-history', 'permission:view-statistik']);
        Route::get('/survei-statistik/{survei}/export', [AdminSurveiStatController::class, 'export'])->Middleware(['prevent-back-history', 'permission:view-statistik']);
        Route::get('/konsultasi-statistik', [\App\Http\Controllers\Admin\AdminKonsultasiStatController::class, 'index'])->Middleware(['prevent-back-history', 'permission:view-statistik']);
        Route::get('/survei-kepuasan', [\App\Http\Controllers\Admin\AdminSurveiKepuasanController::class, 'index'])->Middleware(['prevent-back-history', 'permission:view-statistik']);
    });
});

// route login
Route::get('/login', [LoginController::class, 'index'] )->name('login')->Middleware('guest');
Route::get('/login/sso', [LoginController::class, 'sso'])->Middleware('guest');
Route::post('/login', [LoginController::class, 'authenticate'] )->middleware('throttle:5,1,login');
Route::get('/login/sso/redirect', [LoginController::class, 'ssoRedirect'])->middleware(['guest', 'throttle:10,1,sso-redirect']);
Route::get('/login/sso/callback', [LoginController::class, 'ssoCallback'])->middleware(['guest', 'throttle:10,1,sso-callback']);
Route::post('/logout', [LoginController::class, 'logout'] );
Route::get('/login/verifikasi-2fa', [LoginController::class, 'showTwoFactorChallenge']);
Route::post('/login/verifikasi-2fa', [LoginController::class, 'verifyTwoFactor'])->middleware('throttle:5,1,login-2fa');

//ROUTE PUBLIC
//route halaman awal web
Route::redirect('/', '/webpusbin');
Route::get('/webpusbin', [\App\Http\Controllers\Public\PublicController::class, 'web'] );



//route publikasi
Route::get('/publikasi', [\App\Http\Controllers\Public\PostController::class, 'index']);       //daftar publikasi
Route::get('/publikasi/{post:slug}', [\App\Http\Controllers\Public\PostController::class, 'show'] );    //halaman single post
Route::post('/publikasi/{post:slug}/komentar', [\App\Http\Controllers\Public\PostController::class, 'storeComment'])->middleware('throttle:5,1,komentar');
Route::post('/publikasi/{post:slug}/react', [\App\Http\Controllers\Public\PostController::class, 'react'])->middleware('throttle:30,1,react');
Route::get('/categories/{category:slug}', function(Category $category ) {
    return view('public.berita.category', [
        'title' => $category -> name,
        'posts' => $category -> posts,
        'category' => $category -> name,
    ]);
});                                                                 //halaman categori post

Route::get('/categories', function( ) {
return view('public.berita.categories', [
    'title' => 'Kategori Publikasi',
    'categories' => Category::all()

    ]);
});                                                                 //halaman categori


// Isi otomatis dari NIP (data Dashboard, nama tersamar), batas ketat per IP
Route::post('/referensi/nip', \App\Http\Controllers\Public\ProfilNipController::class)->middleware('throttle:isi-nip');

//ROUTE KONSULTASI
// Pencarian referensi baku untuk formulir publik (POR-02)
Route::get('/referensi/{jenis}/cari', \App\Http\Controllers\Public\ReferensiCariController::class)
    ->whereIn('jenis', ['instansi', 'jabatan-fungsional'])->middleware('throttle:60,1');

Route::get('/konsultasi', [\App\Http\Controllers\Public\KonsultasiController::class, 'index'])->name('public.konsultasi.index');
Route::get('/konsultasi/cari', function () {
    return view('public.konsultasi.cari',[
        'title' => "Cari Konsultasi"
    ]);
});
Route::get('/konsultasi/jadwal', [AdminKonsultasiController::class, 'search'])->middleware('throttle:20,1,konsultasi-jadwal');
Route::get('/konsultasi/tiket', [AdminKonsultasiController::class, 'tiket']);
Route::get('/konsultasi/usul', [\App\Http\Controllers\Public\KonsultasiController::class, 'createTiket']);
Route::post('/konsultasi/usul', [\App\Http\Controllers\Public\KonsultasiController::class, 'storeTiket'])->middleware('throttle:5,1,konsultasi-usul');
Route::get('/konsultasi/{kegiatan:slug}', [\App\Http\Controllers\Public\KonsultasiController::class, 'create']);
Route::post('/konsultasi/{kegiatan:slug}/store', [\App\Http\Controllers\Public\KonsultasiController::class, 'store'])->middleware('throttle:5,1,konsultasi-store');

//ROUTE ABSENSI
Route::get('/absensi', [\App\Http\Controllers\Public\PublicAbsensiController::class, 'index'])->name('public.absensi.index');
Route::get('/absensi/{kegiatan:slug}', [\App\Http\Controllers\Public\PublicAbsensiController::class, 'create']);
Route::post('/absensi/{kegiatan:slug}/store', [\App\Http\Controllers\Public\PublicAbsensiController::class, 'store'])->middleware('throttle:presensi');

//ROUTE KEGIATAN
Route::get('/kegiatan', [\App\Http\Controllers\Public\PublicKegiatanController::class, 'index'])->name('public.kegiatan.index');
Route::get('/kegiatan/{kegiatan:slug}', [\App\Http\Controllers\Public\PublicKegiatanController::class, 'show']);
Route::get('/kegiatan/{kegiatan:slug}/create', [\App\Http\Controllers\Public\PublicKegiatanController::class, 'create']);
Route::post('/kegiatan/{kegiatan:slug}/store', [\App\Http\Controllers\Public\PublicKegiatanController::class, 'store'])->middleware('throttle:5,1,kegiatan-store');


//ROUTE REPOSITORY
Route::get('/repository', [\App\Http\Controllers\Public\JdihController::class, 'index']);

//ROUTE VERIFIKASI SERTIFIKAT
Route::get('/verifikasi-sertifikat', [\App\Http\Controllers\Public\SertifikatVerifikasiController::class, 'index'])
    ->name('public.sertifikat.verifikasi')
    ->middleware('throttle:10,1,verifikasi-sertifikat');

//ROUTE UNDUH SERTIFIKAT MANDIRI
Route::get('/sertifikat/unduh', [\App\Http\Controllers\Public\SertifikatUnduhController::class, 'index'])->name('public.sertifikat.unduh');
Route::post('/sertifikat/unduh', [\App\Http\Controllers\Public\SertifikatUnduhController::class, 'unduh'])->middleware('throttle:10,1,sertifikat-unduh');

//ROUTE PENCARIAN
Route::get('/cari', [\App\Http\Controllers\Public\SearchController::class, 'index'])->name('public.search.index');

//ROUTE FAQ
Route::get('/faq', [\App\Http\Controllers\Public\FaqController::class, 'index']);
Route::post('/chat/ask', [\App\Http\Controllers\Public\FaqController::class, 'ask'])->middleware('throttle:12,1,chat');

//ROUTE SURVEI
Route::get('/survei', [\App\Http\Controllers\Public\SurveiPublicController::class, 'index'])->name('public.survei.index');
Route::get('/survei/{survei}/create', [\App\Http\Controllers\Public\SurveiPublicController::class, 'create']);
Route::post('/survei/{survei}', [\App\Http\Controllers\Public\SurveiPublicController::class, 'store'])->middleware('throttle:5,1,survei-store');

//ROUTE FORMULIR
Route::get('/form', [\App\Http\Controllers\Public\PublicFormulirController::class, 'index'])->name('public.formulir.index');
Route::get('/form/{formulir:slug}', [\App\Http\Controllers\Public\PublicFormulirController::class, 'create']);
Route::post('/form/{formulir:slug}', [\App\Http\Controllers\Public\PublicFormulirController::class, 'store'])->middleware('throttle:5,1,formulir-store');

//ROUTE ABOUT
Route::get('/layanan/{slug}', [\App\Http\Controllers\Public\PublicController::class, 'layananHalaman']);
Route::get('/about/tentang-kami', [\App\Http\Controllers\Public\PublicController::class, 'about']);
Route::get('/about/kontak-kami', [\App\Http\Controllers\Public\PublicController::class, 'kontak']);
Route::post('/about/kontak-kami', [\App\Http\Controllers\Public\PublicController::class, 'kontakStore'])->middleware('throttle:5,1,kontak');
Route::get('/about/kepala-pusat', [\App\Http\Controllers\Public\PublicController::class, 'kapus']);
Route::get('/about/visi-misi', [\App\Http\Controllers\Public\PublicController::class, 'visimisi']);
Route::get('/about/struktur-organisasi', [\App\Http\Controllers\Public\PublicController::class, 'struktur']);














