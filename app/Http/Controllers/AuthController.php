<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    // Batas login gagal sebelum dikunci, dan lama cooldown (detik)
    private const MAX_PERCOBAAN  = 3;
    private const COOLDOWN_DETIK = 60;

    public function showLogin()
    {
        return view('auth.login', [
            'pageTitle' => 'Login — Deteksi Dini Penyakit Akibat Nyamuk'
        ]);
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'identitas' => 'required|string',
            'password'  => 'required|string',
        ]);

        $kunci = $this->kunciLogin($request);

        // Cek cooldown SEBELUM memeriksa password, supaya password benar
        // pun tetap ditolak selama masa tunggu.
        if (RateLimiter::tooManyAttempts($kunci, self::MAX_PERCOBAAN)) {
            return $this->responTerkunci($kunci);
        }

        $rawIdentitas = trim($credentials['identitas']);

        // Deteksi login menggunakan Email atau No HP, lalu samakan formatnya
        if (filter_var($rawIdentitas, FILTER_VALIDATE_EMAIL)) {
            $fieldType = 'email';
            $identitas = mb_strtolower($rawIdentitas);
        } else {
            $fieldType = 'no_hp';
            $identitas = $this->normalisasiNoHp($rawIdentitas);
        }

        if (Auth::attempt([$fieldType => $identitas, 'password' => $credentials['password']])) {
            RateLimiter::clear($kunci); // login berhasil -> hitungan gagal direset

            $request->session()->regenerate();
            $request->session()->forget('url.intended');

            $userRole = strtolower(trim(Auth::user()->role));

            if ($userRole === 'admin') {
                return redirect()->route('admin.dashboard');
            } elseif ($userRole === 'user') {
                return redirect()->route('masyarakat.dashboard');
            }

            Auth::logout();
            return back()->withErrors(['identitas' => 'Role pengguna tidak valid.']);
        }

        // Login gagal -> catat percobaan
        RateLimiter::hit($kunci, self::COOLDOWN_DETIK);

        // Kalau percobaan gagal ini yang mencapai batas, langsung kunci
        if (RateLimiter::tooManyAttempts($kunci, self::MAX_PERCOBAAN)) {
            return $this->responTerkunci($kunci);
        }

        return back()
            ->withErrors(['identitas' => 'Email/No HP atau password salah'])
            ->onlyInput('identitas');
    }

    /**
     * Kunci hitungan = identitas (email/no HP) + IP.
     * Jadi satu orang yang salah password tidak mengunci orang lain.
     */
    private function kunciLogin(Request $request): string
    {
        return 'login|' . sha1(mb_strtolower(trim($request->input('identitas'))) . '|' . $request->ip());
    }

    private function responTerkunci(string $kunci)
    {
        $detik = RateLimiter::availableIn($kunci);

        return back()
            ->withErrors(['identitas' => "Terlalu banyak percobaan login. Coba lagi dalam {$detik} detik."])
            ->with('cooldown', $detik)
            ->onlyInput('identitas');
    }

    public function showRegister()
    {
        return view('auth.register', [
            'pageTitle' => 'Registrasi — Deteksi Dini Penyakit Akibat Nyamuk'
        ]);
    }

    public function register(Request $request)
    {
        // Normalisasi email dan no_hp sebelum masuk proses validasi
        $request->merge([
            'email' => mb_strtolower(trim((string) $request->input('email'))),
            'no_hp' => $this->normalisasiNoHp((string) $request->input('no_hp')),
        ]);

        $validated = $request->validate([
            'nama'     => 'required|string|max:100',
            'email'    => 'required|email|unique:pengguna,email',
            'no_hp'    => 'required|string|digits_between:10,15|unique:pengguna,no_hp',
            'alamat'   => 'required|string',
            'password' => 'required|string|min:8',
        ], [
            'email.unique'         => 'Email ini sudah terdaftar.',
            'no_hp.unique'         => 'Nomor HP ini sudah terdaftar, Gunakan nomor lain.',
            'no_hp.digits_between' => 'Nomor HP harus terdiri dari 10 sampai 15 digit angka.',
        ]);

        User::create([
            'nama'     => trim($validated['nama']),
            'email'    => $validated['email'],
            'no_hp'    => $validated['no_hp'],
            'alamat'   => trim($validated['alamat']),
            'password' => Hash::make($validated['password']),
            'role'     => 'user',
        ]);

        return redirect()->route('login')->with('success', 'Registrasi berhasil. Silakan login.');
    }

    /**
     * Menghapus spasi/tanda hubung dan menyeragamkan awalan +62 / 62 menjadi 0
     */
    private function normalisasiNoHp(string $noHp): string
    {
        $angka = preg_replace('/[^0-9]/', '', $noHp);

        if (str_starts_with($angka, '62')) {
            return '0' . substr($angka, 2);
        }

        return $angka;
    }

    public function logout(Request $request)
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('success', 'Anda telah berhasil keluar');
    }
}