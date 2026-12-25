<?php

namespace Tests\Feature;

use App\Models\Absensi;
use App\Models\Category;
use App\Models\Faq;
use App\Models\Kegiatan;
use App\Models\Post;
use App\Models\SertifikatTemplate;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Regression tests untuk temuan audit: memastikan celah keamanan yang
 * sudah diperbaiki (kredensial bocor, route admin yang crash) tidak
 * diam-diam muncul kembali di kemudian hari.
 */
class SecurityRegressionTest extends TestCase
{
    use RefreshDatabase;

    public function test_debug_routes_with_hardcoded_bkn_credentials_are_removed()
    {
        foreach (['/get', '/getapi', '/getauth', '/getpublic'] as $path) {
            $this->get($path)->assertNotFound();
        }
    }

    public function test_admin_konsultasi_create_route_no_longer_crashes()
    {
        $admin = User::factory()->create();

        $response = $this->actingAs($admin)->get('/admin/konsultasi/create');

        $response->assertNotFound();
    }

    public function test_admin_konsultasi_create_redirects_guest_to_login_rather_than_crashing()
    {
        $response = $this->get('/admin/konsultasi/create');

        $response->assertRedirect('/login');
    }

    public function test_chat_ask_is_rate_limited()
    {
        config(['services.anthropic.api_key' => null]);
        Faq::create(['pertanyaan' => 'Tes?', 'jawaban' => 'Jawaban.']);

        for ($i = 1; $i <= 12; $i++) {
            $this->postJson('/chat/ask', ['question' => 'Tes'])->assertOk();
        }

        $this->postJson('/chat/ask', ['question' => 'Tes'])->assertStatus(429);
    }

    public function test_kontak_form_is_rate_limited()
    {
        for ($i = 1; $i <= 5; $i++) {
            $this->post('/about/kontak-kami', [
                'nama' => "Tester $i",
                'email' => "tester{$i}@example.com",
                'pesan' => 'Tes rate limit.',
            ])->assertRedirect('/about/kontak-kami');
        }

        $this->post('/about/kontak-kami', [
            'nama' => 'Tester Kelebihan',
            'email' => 'lebih@example.com',
            'pesan' => 'Tes rate limit.',
        ])->assertStatus(429);
    }

    public function test_login_is_rate_limited()
    {
        $admin = User::factory()->create(['password' => bcrypt('password-benar')]);

        for ($i = 1; $i <= 5; $i++) {
            $this->post('/login', [
                'email' => $admin->email,
                'password' => 'salah',
            ]);
        }

        $response = $this->post('/login', [
            'email' => $admin->email,
            'password' => 'salah',
        ]);

        $response->assertStatus(429);
    }

    public function test_certificate_keterangan_escapes_public_submitted_name()
    {
        $template = SertifikatTemplate::create([
            'nama' => 'Template Uji',
            'teks_keterangan' => 'Kepada {nama}, NIP {nip}.',
        ]);

        $kegiatan = Kegiatan::create([
            'nama' => 'Kegiatan Uji',
            'slug' => 'kegiatan-uji-xss',
            'waktu' => now()->toDateTimeString(),
            'link' => 'https://zoom.us/j/123',
            'jenis' => 'Sosialisasi',
            'image' => '',
            'status' => '1',
        ]);

        $absensi = Absensi::create([
            'nip' => '199001012020011001',
            'nama' => '<script>alert(1)</script>',
            'kegiatan_id' => $kegiatan->id,
            'email' => 'peserta@example.com',
            'jabatan' => 'Analis',
            'instansi' => 'BKN',
        ]);

        $keterangan = $template->renderKeterangan($absensi);

        $this->assertStringNotContainsString('<script>', $keterangan);
        $this->assertStringContainsString('&lt;script&gt;', $keterangan);
    }

    public function test_post_body_is_sanitized_against_script_injection()
    {
        $admin = User::factory()->create();
        $category = Category::create(['name' => 'Kategori Uji', 'slug' => 'kategori-uji']);

        $post = Post::create([
            'category_id' => $category->id,
            'user_id' => $admin->id,
            'title' => 'Judul Uji XSS',
            'slug' => 'judul-uji-xss',
            'excerpt' => 'Ringkasan',
            'body' => '<p>Teks aman</p><script>alert(1)</script><img src=x onerror=alert(2)>',
            'publish_at' => now(),
        ]);

        $post->refresh();

        $this->assertStringNotContainsString('<script>', $post->body);
        $this->assertStringNotContainsString('onerror', $post->body);
        $this->assertStringContainsString('Teks aman', $post->body);
    }

    public function test_security_headers_are_present_on_response()
    {
        $response = $this->get('/');

        $response->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
    }

    public function test_content_security_policy_allows_known_third_party_assets_only()
    {
        $response = $this->get('/');
        $response->assertHeader('Content-Security-Policy');

        $csp = $response->headers->get('Content-Security-Policy');

        // Satu-satunya pihak ketiga yang masih dipakai adalah reCAPTCHA...
        foreach (['www.google.com', 'www.gstatic.com'] as $domain) {
            $this->assertStringContainsString($domain, $csp);
        }

        // ...karena huruf, ikon, dan dialog disimpan di server sendiri (public/vendor).
        foreach (['cdn.jsdelivr.net', 'fonts.googleapis.com', 'fonts.gstatic.com', 'cdnjs.cloudflare.com'] as $domain) {
            $this->assertStringNotContainsString($domain, $csp);
        }

        // ...tapi origin sembarangan tidak didaftarkan di mana pun.
        $this->assertStringNotContainsString('evil.example.com', $csp);
        $this->assertStringContainsString("object-src 'none'", $csp);
        $this->assertStringContainsString("base-uri 'self'", $csp);
        $this->assertStringContainsString("form-action 'self'", $csp);
    }

    public function test_huruf_dan_ikon_dimuat_dari_server_sendiri()
    {
        foreach (['main-main', 'main-admin', 'admin'] as $tata) {
            $isi = file_get_contents(resource_path("views/layout/{$tata}.blade.php"));
            $this->assertDoesNotMatchRegularExpression('#fonts\.(googleapis|gstatic)|cdnjs|jsdelivr#', $isi, $tata);
            $this->assertStringContainsString('vendor/huruf/huruf.css', $isi, $tata);
        }

        // Semua berkas yang dirujuk CSS harus benar-benar ada.
        foreach (['vendor/huruf/huruf.css', 'vendor/fontawesome/css/all.min.css'] as $css) {
            preg_match_all('#url\("?([^")]+)#', file_get_contents(public_path($css)), $m);
            $this->assertNotEmpty($m[1], $css);
            foreach ($m[1] as $berkas) {
                $this->assertFileExists(dirname(public_path($css)).'/'.$berkas);
            }
        }
    }

    public function test_unsafe_eval_is_allowed_only_on_admin_routes()
    {
        $publik = $this->get('/webpusbin')->headers->get('Content-Security-Policy');
        $this->assertStringNotContainsString("'unsafe-eval'", $publik);

        $admin = $this->get('/admin')->headers->get('Content-Security-Policy');
        $this->assertStringContainsString("'unsafe-eval'", $admin);
    }
}
