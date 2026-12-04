<?php

namespace Tests\Feature;

use App\Models\Laporan;
use App\Models\Pengguna;
use App\Support\SubmissionToken;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class PreventDuplicateSubmissionTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
        $this->startSession();
        $this->withCookie(config('session.cookie'), session()->getId());
    }

    private function extractSubmissionToken(string $html): string
    {
        preg_match('/name="_submission_token" value="([^"]+)"/', $html, $matches);
        $this->assertNotEmpty($matches[1] ?? null, 'Expected _submission_token hidden field in rendered form.');

        return html_entity_decode($matches[1], ENT_QUOTES);
    }

    public function test_submission_token_generation_and_verification(): void
    {
        $token = SubmissionToken::generate('session-abc');

        $this->assertNotNull(SubmissionToken::verify($token, 'session-abc'));
        $this->assertNull(SubmissionToken::verify($token, 'session-other'));
        $this->assertNull(SubmissionToken::verify($token . 'tampered', 'session-abc'));
        $this->assertNull(SubmissionToken::verify('invalid-token', 'session-abc'));
    }

    public function test_all_state_changing_views_render_submission_token(): void
    {
        $this->get('/login')->assertOk()->assertSee('name="_submission_token"', false);
        $this->get('/register')->assertOk()->assertSee('name="_submission_token"', false);

        $pengguna = new Pengguna([
            'nama' => 'Budi Warga',
            'email' => 'budi@example.com',
            'no_hp' => '081234567890',
            'alamat' => 'Jl. Melati No. 1',
            'role' => 'user',
        ]);
        $pengguna->id_user = 10;

        $laporan = new Laporan([
            'id_user' => 10,
            'tanggal' => '2026-12-01',
            'lokasi' => 'RT 01 RW 02',
            'gejala' => 'Demam tinggi',
            'deskripsi' => 'Genangan air di selokan',
            'status' => 'pending',
        ]);
        $laporan->id = 5;
        $laporan->setRelation('user', $pengguna);

        $viewChecks = [
            view('masyarakat.laporan.create', ['role' => 'masyarakat', 'activePage' => 'buat-laporan'])->render(),
            view('masyarakat.laporan.notifikasi', [
                'role' => 'masyarakat',
                'activePage' => 'notifikasi',
                'notifikasi' => collect(),
                'jumlahBelumDibaca' => 0,
            ])->render(),
            view('admin.pengguna.create', ['role' => 'admin', 'activePage' => 'kelola-pengguna'])->render(),
            view('admin.pengguna.edit', [
                'role' => 'admin',
                'activePage' => 'kelola-pengguna',
                'pengguna' => $pengguna,
            ])->render(),
            view('admin.pengguna.index', [
                'role' => 'admin',
                'activePage' => 'kelola-pengguna',
                'data_pengguna' => collect([$pengguna]),
            ])->render(),
            view('admin.notifikasi', [
                'role' => 'admin',
                'activePage' => 'notifikasi',
                'notifikasi' => collect(),
                'jumlahBelumDibaca' => 0,
            ])->render(),
        ];

        foreach ($viewChecks as $html) {
            $this->assertStringContainsString('name="_submission_token"', $html);
        }

        // verifikasi.blade.php memiliki 2 form (Terima & Tolak modal)
        $verifikasiHtml = view('admin.laporan.verifikasi', [
            'role' => 'admin',
            'activePage' => 'verifikasi-laporan',
            'laporan' => collect([$laporan]),
        ])->render();
        $this->assertGreaterThanOrEqual(2, substr_count($verifikasiHtml, 'name="_submission_token"'));

        // partials/nav.blade.php memiliki form logout
        $navHtml = view('partials.nav', ['role' => 'admin', 'activePage' => 'dashboard'])->render();
        $this->assertStringContainsString('name="_submission_token"', $navHtml);
    }

    public function test_duplicate_submission_with_same_token_is_blocked(): void
    {
        $executions = 0;

        Route::middleware('web')->group(function () use (&$executions) {
            Route::get('/_test-form', fn () => response(view('auth.register')->render()));
            Route::post('/_test-form', function () use (&$executions) {
                $executions++;

                return redirect('/_test-form')->with('success', 'Berhasil.');
            });
        });

        $page = $this->get('/_test-form');
        $token = $this->extractSubmissionToken($page->getContent());

        $payload = [
            '_submission_token' => $token,
            'nama' => 'Siti Pelapor',
            'lokasi' => 'Jl. Kenanga No. 10',
        ];

        $first = $this->from('/_test-form')->post('/_test-form', $payload);
        $first->assertRedirect('/_test-form');
        $first->assertSessionHas('success');

        $second = $this->from('/_test-form')->post('/_test-form', $payload);
        $second->assertRedirect('/_test-form');
        $second->assertSessionHas('error');

        $this->assertSame(1, $executions);
    }

    public function test_duplicate_submission_without_token_is_blocked_within_cooldown_and_json_returns_409(): void
    {
        $executions = 0;

        Route::middleware('web')->post('/_test-no-token', function () use (&$executions) {
            $executions++;

            return redirect('/login')->with('success', 'Tersimpan.');
        });

        $payload = [
            'lokasi' => 'Jl. Anggrek No. 5',
            'gejala' => 'Demam tinggi',
        ];

        $first = $this->from('/login')->post('/_test-no-token', $payload);
        $first->assertRedirect('/login');
        $first->assertSessionHas('success');

        $second = $this->from('/login')->post('/_test-no-token', $payload);
        $second->assertRedirect('/login');
        $second->assertSessionHas('error');

        $jsonDuplicate = $this->withCredentials()->postJson('/_test-no-token', $payload);
        $jsonDuplicate->assertStatus(409);

        $this->assertSame(1, $executions);
    }

    public function test_tampered_submission_token_is_rejected(): void
    {
        $executions = 0;

        Route::middleware('web')->post('/_test-tamper', function () use (&$executions) {
            $executions++;

            return redirect('/register')->with('success', 'OK');
        });

        $response = $this->from('/register')->post('/_test-tamper', [
            '_submission_token' => '00000000-0000-0000-0000-000000000000.invalid-signature',
            'nama' => 'Test Tamper',
        ]);

        $response->assertRedirect('/register');
        $response->assertSessionHas('error');
        $this->assertSame(0, $executions);
    }

    public function test_validation_error_allows_retry_and_distinct_payloads_with_fresh_tokens_succeed(): void
    {
        $executions = 0;

        Route::middleware('web')->group(function () use (&$executions) {
            Route::get('/_test-retry', fn () => response(\App\Support\SubmissionToken::field()));
            Route::post('/_test-retry', function (Request $request) use (&$executions) {
                $request->validate(['lokasi' => 'required|string']);
                $executions++;

                return redirect('/_test-retry')->with('success', 'Laporan masuk.');
            });
        });

        // 1. Submit invalid data -> fails validation, does not permanently lock retries
        $token1 = $this->extractSubmissionToken($this->get('/_test-retry')->getContent());
        $invalid = $this->from('/_test-retry')->post('/_test-retry', [
            '_submission_token' => $token1,
            'lokasi' => '',
        ]);
        $invalid->assertRedirect('/_test-retry');
        $invalid->assertSessionHasErrors('lokasi');

        // 2. Fresh token with valid data succeeds
        $token2 = $this->extractSubmissionToken($this->get('/_test-retry')->getContent());
        $valid1 = $this->from('/_test-retry')->post('/_test-retry', [
            '_submission_token' => $token2,
            'lokasi' => 'Lokasi Pertama',
        ]);
        $valid1->assertRedirect('/_test-retry');
        $valid1->assertSessionHas('success');

        // 3. Another distinct submission with fresh token succeeds immediately
        $token3 = $this->extractSubmissionToken($this->get('/_test-retry')->getContent());
        $valid2 = $this->from('/_test-retry')->post('/_test-retry', [
            '_submission_token' => $token3,
            'lokasi' => 'Lokasi Kedua',
        ]);
        $valid2->assertRedirect('/_test-retry');
        $valid2->assertSessionHas('success');

        $this->assertSame(2, $executions);
    }
}
