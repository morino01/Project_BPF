<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    private const MAX_ATTEMPTS = 5;

    /** Role yang boleh login */
    private const ROLES = ['kasir', 'admin'];

    public function create()
    {
        if ($user = Auth::user()) {
            return redirect()->to($this->homeFor($user));
        }

        return view('auth.login');
    }

    public function store(Request $request)
    {
        $credentials = $request->validate([
            'email'    => ['required', 'email'],
            'password' => ['required', 'string'],
        ], [
            'email.required'    => 'Email wajib diisi.',
            'email.email'       => 'Format email tidak valid.',
            'password.required' => 'Password wajib diisi.',
        ]);

        // Batasi percobaan login per email + IP
        $key = Str::lower($credentials['email']).'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($key, self::MAX_ATTEMPTS)) {
            throw ValidationException::withMessages([
                'email' => 'Terlalu banyak percobaan login. Coba lagi dalam '.RateLimiter::availableIn($key).' detik.',
            ]);
        }

        // Closure ikut jadi syarat query: hanya akun berole kasir/admin yang bisa masuk
        $conditions = $credentials + [fn ($query) => $query->whereIn('role', self::ROLES)];

        if (! Auth::attempt($conditions, $request->boolean('remember'))) {
            RateLimiter::hit($key);

            throw ValidationException::withMessages([
                'email' => 'Email atau password salah.',
            ]);
        }

        RateLimiter::clear($key);
        $request->session()->regenerate();

        return redirect()->to($this->destination($request, Auth::user()));
    }

    public function destroy(Request $request)
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }

    /** Halaman awal tiap role. */
    private function homeFor($user): string
    {
        return $user->role === 'admin'
            ? route('admin.dashboard')
            : route('kasir.index');
    }

    /**
     * Tujuan setelah login. Halaman yang tadi dituju hanya dipakai kalau memang milik role-nya
     * (kasir tidak dikirim ke /admin, admin tidak dikirim ke /kasir).
     */
    private function destination(Request $request, $user): string
    {
        $intended = $request->session()->pull('url.intended');

        if ($intended) {
            $path = parse_url($intended, PHP_URL_PATH) ?: '/';

            // area role-nya sendiri + halaman stok & pengeluaran yang dipakai bersama
            foreach ([$user->role === 'admin' ? 'admin' : 'kasir', 'stok', 'pengeluaran'] as $prefix) {
                if (Str::is(['/'.$prefix, '/'.$prefix.'/*'], $path)) {
                    return $intended;
                }
            }
        }

        return $this->homeFor($user);
    }
}
