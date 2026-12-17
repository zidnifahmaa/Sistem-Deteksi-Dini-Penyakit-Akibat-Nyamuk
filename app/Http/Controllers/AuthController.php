<?php

namespace App\Http\Controllers;

use App\Models\Pengguna;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;

class AuthController extends Controller
{
    private const MAX_PERCOBAAN  = 3;
    private const COOLDOWN_DETIK = 60;

    public function showLogin()
    {
        return view('auth.login', [
            'pageTitle' => 'Login — Deteksi Dini Penyakit Akibat Nyamuk',
        ]);
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'identitas' => 'required|string',
            'password'  => 'required|string',
        ]);

        $kunci = $this->kunciLogin($request);

        if (RateLimiter::tooManyAttempts($kunci, self::MAX_PERCOBAAN)) {
            return $this->responTerkunci($kunci);
        }

        $attemptData = User::resolveLoginCredentials($credentials['identitas'], $credentials['password']);

        if (Auth::attempt($attemptData)) {
            RateLimiter::clear($kunci);

            $request->session()->regenerate();
            $request->session()->forget('url.intended');

            /** @var User $user */
            $user = Auth::user();

            if ($user->isAdmin()) {
                return redirect()->route('admin.dashboard');
            }

            if ($user->isMasyarakat()) {
                return redirect()->route('masyarakat.dashboard');
            }

            Auth::logout();

            return back()->withErrors(['identitas' => 'Role pengguna tidak valid.']);
        }

        RateLimiter::hit($kunci, self::COOLDOWN_DETIK);

        if (RateLimiter::tooManyAttempts($kunci, self::MAX_PERCOBAAN)) {
            return $this->responTerkunci($kunci);
        }

        return back()
            ->withErrors(['identitas' => 'Email/No HP atau password salah'])
            ->onlyInput('identitas');
    }

    public function showRegister()
    {
        return view('auth.register', [
            'pageTitle' => 'Registrasi — Deteksi Dini Penyakit Akibat Nyamuk',
        ]);
    }

    public function register(Request $request)
    {
        $request->merge([
            'email' => Pengguna::normalisasiEmail((string) $request->input('email')),
            'no_hp' => Pengguna::normalisasiNoHp((string) $request->input('no_hp')),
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

        User::registrasiMasyarakat($validated);

        return redirect()->route('login')->with('success', 'Registrasi berhasil. Silakan login.');
    }

    public function logout(Request $request)
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('success', 'Anda telah berhasil keluar');
    }

    private function kunciLogin(Request $request): string
    {
        return 'login|' . sha1(Pengguna::normalisasiEmail((string) $request->input('identitas')) . '|' . $request->ip());
    }

    private function responTerkunci(string $kunci)
    {
        $detik = RateLimiter::availableIn($kunci);

        return back()
            ->withErrors(['identitas' => "Terlalu banyak percobaan login. Coba lagi dalam {$detik} detik."])
            ->with('cooldown', $detik)
            ->onlyInput('identitas');
    }
}
