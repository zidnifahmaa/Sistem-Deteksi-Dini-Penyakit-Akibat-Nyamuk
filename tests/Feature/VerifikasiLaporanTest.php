<?php

namespace Tests\Feature;

use App\Models\Laporan;
use App\Models\Pengguna;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ViewErrorBag;
use Tests\TestCase;

class VerifikasiLaporanTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
        $this->startSession();
        $this->withCookie(config('session.cookie'), session()->getId());
        View::share('errors', new ViewErrorBag());
    }

    private function makeAdminUser(): User
    {
        $admin = new User([
            'nama' => 'Admin Medis',
            'email' => 'admin.medis@example.com',
            'role' => 'admin',
        ]);
        $admin->id_user = 99;

        return $admin;
    }

    public function test_laporan_model_supports_all_verification_fields(): void
    {
        $admin = new Pengguna(['nama' => 'Dr. Siti', 'role' => 'admin']);
        $admin->id_user = 7;

        $verifiedAt = Carbon::parse('2026-12-04 10:30:00');

        $laporan = new Laporan([
            'id_user' => 10,
            'tanggal' => '2026-12-01',
            'lokasi' => 'Jl. Mawar No. 5',
            'gejala' => 'Demam tinggi',
            'deskripsi' => 'Selokan tergenang',
            'jenis_penyakit' => 'DBD',
            'tingkat_resiko' => 'tinggi',
            'tindak_lanjut' => 'Fogging fokus dan PSN 3M Plus',
            'alasan_penolakan' => null,
            'status' => 'terverifikasi',
            'diverifikasi_oleh' => 7,
            'verified_at' => $verifiedAt,
        ]);
        $laporan->setRelation('verifikator', $admin);

        $this->assertSame('DBD', $laporan->jenis_penyakit);
        $this->assertSame('tinggi', $laporan->tingkat_resiko);
        $this->assertSame('Tinggi', $laporan->labelTingkatResiko());
        $this->assertSame('Fogging fokus dan PSN 3M Plus', $laporan->tindak_lanjut);
        $this->assertSame(7, $laporan->diverifikasi_oleh);
        $this->assertInstanceOf(Carbon::class, $laporan->verified_at);
        $this->assertSame('Dr. Siti', $laporan->verifikator->nama);
    }

    public function test_verifikasi_endpoint_validates_required_classification_fields(): void
    {
        $this->actingAs($this->makeAdminUser());

        $response = $this->from('/verifikasi-laporan')->put('/laporan/1/status', [
            'status' => 'terverifikasi',
        ]);

        $response->assertRedirect('/verifikasi-laporan');
        $response->assertSessionHasErrors([
            'jenis_penyakit',
            'tingkat_resiko',
            'tindak_lanjut',
        ]);
    }

    public function test_verifikasi_endpoint_requires_custom_disease_name_when_lainnya_selected(): void
    {
        $this->actingAs($this->makeAdminUser());

        $response = $this->from('/verifikasi-laporan')->put('/laporan/1/status', [
            'status' => 'terverifikasi',
            'jenis_penyakit' => 'Lainnya',
            'jenis_penyakit_lainnya' => '',
            'tingkat_resiko' => 'sedang',
            'tindak_lanjut' => 'Pantau kondisi warga selama 3 hari',
        ]);

        $response->assertRedirect('/verifikasi-laporan');
        $response->assertSessionHasErrors(['jenis_penyakit_lainnya']);
    }

    public function test_tolak_endpoint_requires_alasan(): void
    {
        $this->actingAs($this->makeAdminUser());

        $response = $this->from('/verifikasi-laporan')->put('/laporan/1/status', [
            'status' => 'ditolak',
            'alasan' => '',
        ]);

        $response->assertRedirect('/verifikasi-laporan');
        $response->assertSessionHasErrors(['alasan']);
    }

    public function test_admin_verifikasi_and_masyarakat_terverifikasi_views_render_new_fields(): void
    {
        $pelapor = new Pengguna(['nama' => 'Budi Warga', 'role' => 'user']);
        $pelapor->id_user = 10;

        $verifikator = new Pengguna(['nama' => 'Admin Medis', 'role' => 'admin']);
        $verifikator->id_user = 99;

        $pending = new Laporan([
            'id_user' => 10,
            'tanggal' => '2026-12-03',
            'lokasi' => 'Jl. Melati No. 1',
            'gejala' => 'Demam mendadak',
            'deskripsi' => 'Bak mandi berjentik',
            'status' => 'pending',
        ]);
        $pending->id = 1;
        $pending->setRelation('user', $pelapor);

        $verified = new Laporan([
            'id_user' => 10,
            'tanggal' => '2026-12-02',
            'lokasi' => 'Jl. Kenanga No. 8',
            'gejala' => 'Bintik merah',
            'deskripsi' => 'Genangan air di pot',
            'jenis_penyakit' => 'DBD',
            'tingkat_resiko' => 'kritis',
            'tindak_lanjut' => 'Fogging segera dan rujukan RSUD',
            'status' => 'terverifikasi',
            'diverifikasi_oleh' => 99,
            'verified_at' => Carbon::parse('2026-12-04 09:15:00'),
        ]);
        $verified->id = 2;
        $verified->setRelation('user', $pelapor);
        $verified->setRelation('verifikator', $verifikator);

        $adminHtml = view('admin.laporan.verifikasi', [
            'role' => 'admin',
            'activePage' => 'verifikasi-laporan',
            'laporan' => collect([$pending, $verified]),
            'statusFilter' => 'semua',
            'keyword' => '',
            'counts' => ['semua' => 2, 'pending' => 1, 'terverifikasi' => 1, 'ditolak' => 0],
        ])->render();

        $this->assertStringContainsString('id="modalVerifikasi"', $adminHtml);
        $this->assertStringContainsString('name="jenis_penyakit"', $adminHtml);
        $this->assertStringContainsString('name="tingkat_resiko"', $adminHtml);
        $this->assertStringContainsString('name="tindak_lanjut"', $adminHtml);
        $this->assertStringContainsString('DBD', $adminHtml);
        $this->assertStringContainsString('Resiko Kritis', $adminHtml);
        $this->assertStringContainsString('Fogging segera dan rujukan RSUD', $adminHtml);
        $this->assertStringContainsString('Admin Medis', $adminHtml);
        $this->assertStringContainsString('04 Dec 2026, 09:15', $adminHtml);

        $masyarakatHtml = view('masyarakat.laporan.terverifikasi', [
            'role' => 'masyarakat',
            'activePage' => 'laporan-terverifikasi',
            'laporan' => collect([$verified]),
        ])->render();

        $this->assertStringContainsString('DBD', $masyarakatHtml);
        $this->assertStringContainsString('Kritis', $masyarakatHtml);
        $this->assertStringContainsString('Fogging segera dan rujukan RSUD', $masyarakatHtml);
        $this->assertStringContainsString('Admin Medis', $masyarakatHtml);
    }

    public function test_admin_edit_pengguna_and_nav_fallback_render_admin_navbar(): void
    {
        $admin = $this->makeAdminUser();
        $this->actingAs($admin);

        $pengguna = new Pengguna([
            'nama' => 'Warga Edit',
            'email' => 'warga@example.com',
            'no_hp' => '081234567890',
            'alamat' => 'Jl. Test',
            'role' => 'user',
        ]);
        $pengguna->id_user = 15;

        // Bahkan jika $role tidak diteruskan ke view, nav fallback tetap memakai role admin dari auth user
        $editHtml = view('admin.pengguna.edit', [
            'pengguna' => $pengguna,
        ])->render();

        $this->assertStringContainsString('Portal Admin', $editHtml);
        $this->assertStringContainsString(route('admin.dashboard'), $editHtml);
        $this->assertStringContainsString(route('admin.pengguna.index'), $editHtml);
        $this->assertStringNotContainsString(route('masyarakat.dashboard'), $editHtml);
    }

    public function test_admin_and_masyarakat_dashboards_render_tren_laporan_bulanan(): void
    {
        $admin = $this->makeAdminUser();
        $this->actingAs($admin);

        $tren = collect([
            ['label' => 'Jul', 'jumlah' => 0, 'tinggi' => 3],
            ['label' => 'Aug', 'jumlah' => 2, 'tinggi' => 50],
            ['label' => 'Sep', 'jumlah' => 4, 'tinggi' => 100],
            ['label' => 'Oct', 'jumlah' => 1, 'tinggi' => 25],
            ['label' => 'Nov', 'jumlah' => 0, 'tinggi' => 3],
            ['label' => 'Dec', 'jumlah' => 3, 'tinggi' => 75],
        ]);

        $adminHtml = view('admin.dashboard', [
            'role' => 'admin',
            'activePage' => 'dashboard',
            'stats' => [
                'total_pengguna' => 5,
                'total_laporan' => 10,
                'pending' => 2,
                'terverifikasi' => 8,
            ],
            'tren' => $tren,
            'laporanTerbaru' => collect(),
        ])->render();

        $this->assertStringContainsString('Tren Laporan Bulanan', $adminHtml);
        $this->assertStringContainsString('4 laporan', $adminHtml);

        $masyarakat = new User([
            'nama' => 'Budi Warga',
            'email' => 'budi@example.com',
            'no_hp' => '081234567890',
            'role' => 'user',
        ]);
        $masyarakat->id_user = 10;
        $this->actingAs($masyarakat);

        $masyarakatHtml = view('masyarakat.dashboard', [
            'role' => 'masyarakat',
            'activePage' => 'dashboard',
            'user' => $masyarakat,
            'inisial' => 'BW',
            'stats' => [
                'total' => ['total' => 1, 'note' => '+1 dari bulan lalu'],
                'terverifikasi' => ['total' => 1, 'note' => '+1 dari bulan lalu'],
                'pending' => ['total' => 0, 'note' => 'Sama seperti bulan lalu'],
                'notifikasi' => 0,
            ],
            'tren' => $tren,
            'laporanTerbaru' => collect(),
        ])->render();

        $this->assertStringContainsString('Tren Laporan Bulanan', $masyarakatHtml);
        $this->assertStringContainsString('4 laporan', $masyarakatHtml);
    }

    public function test_admin_cannot_change_own_role_in_edit_view_but_can_edit_other_users_role(): void
    {
        $admin = $this->makeAdminUser();
        $this->actingAs($admin);

        $selfPengguna = new Pengguna([
            'nama' => 'Admin Medis',
            'email' => 'admin.medis@example.com',
            'no_hp' => '081234567899',
            'alamat' => 'Kantor Dinkes',
            'role' => 'admin',
        ]);
        $selfPengguna->id_user = $admin->id_user;

        $selfHtml = view('admin.pengguna.edit', [
            'role' => 'admin',
            'activePage' => 'kelola-pengguna',
            'pengguna' => $selfPengguna,
            'isSelf' => true,
        ])->render();

        $this->assertStringContainsString('<input type="hidden" name="role" value="admin">', $selfHtml);
        $this->assertStringContainsString('Anda tidak dapat mengubah role akun Anda sendiri menjadi masyarakat.', $selfHtml);
        $this->assertStringNotContainsString('<select name="role"', $selfHtml);

        $otherPengguna = new Pengguna([
            'nama' => 'Warga Biasa',
            'email' => 'warga@example.com',
            'no_hp' => '081234567891',
            'alamat' => 'Jl. Melati',
            'role' => 'user',
        ]);
        $otherPengguna->id_user = 15;

        $otherHtml = view('admin.pengguna.edit', [
            'role' => 'admin',
            'activePage' => 'kelola-pengguna',
            'pengguna' => $otherPengguna,
            'isSelf' => false,
        ])->render();

        $this->assertStringContainsString('<select name="role"', $otherHtml);
    }
}
