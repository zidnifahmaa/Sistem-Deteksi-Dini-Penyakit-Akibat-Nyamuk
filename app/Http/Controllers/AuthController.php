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

        // Deteksi login menggunakan Email atau No HP
        $fieldType = filter_var($credentials['identitas'], FILTER_VALIDATE_EMAIL) ? 'email' : 'no_hp';

        if (Auth::attempt([$fieldType => $credentials['identitas'], 'password' => $credentials['password']])) {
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

        $sisa = self::MAX_PERCOBAAN - RateLimiter::attempts($kunci);

        return back()
            ->withErrors(['identitas' => "Email/No HP atau password salah. Sisa percobaan: {$sisa}."])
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
        $validated = $request->validate([
            'nama' => 'required|string|max:100',
            'email' => 'required|email|unique:pengguna,email',
            'no_hp' => 'required|string|max:20',
            'alamat' => 'required|string',
            'password' => 'required|string|min:8',
        ]);

        User::create([
            'nama' => $validated['nama'],
            'email' => $validated['email'],
            'no_hp' => $validated['no_hp'],
            'alamat' => $validated['alamat'],
            'password' => Hash::make($validated['password']),
            'role' => 'user', // Ubah dari 'masyarakat' menjadi 'user'
        ]);

        return redirect()->route('login')->with('success', 'Registrasi berhasil. Silakan login.');
    }

    public function logout(Request $request)
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('success', 'Anda telah berhasil keluar.');
    }
}
