<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AuthController extends Controller
{
    private const MAX_LOGIN_ATTEMPTS = 5;

    public function create(Request $request): View|RedirectResponse
    {
        if ($request->user()) {
            return $this->redirectForRole($request->user()->role);
        }

        return view('login');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string'],
        ]);

        $loginInput = trim($validated['email']);
        $normalizedInput = Str::lower($loginInput);
        $remember = $request->boolean('remember');
        $key = Str::transliterate($normalizedInput.'|'.$request->ip());

        if (RateLimiter::tooManyAttempts($key, self::MAX_LOGIN_ATTEMPTS)) {
            throw ValidationException::withMessages([
                'email' => 'Terlalu banyak percobaan masuk. Coba kembali beberapa saat lagi.',
            ]);
        }

        $authenticated = false;

        // 1. Jika input format email, langsung gunakan Auth::attempt standar
        if (filter_var($loginInput, FILTER_VALIDATE_EMAIL)) {
            $authenticated = Auth::attempt([
                'email' => $normalizedInput,
                'password' => $validated['password'],
            ], $remember);
        } else {
            // 2. Jika input berupa nama, cek kolom 'nama' (atau 'name')
            $nameColumn = Schema::hasColumn('users', 'nama') ? 'nama' : 'name';

            $candidates = User::query()
                ->whereRaw("LOWER(TRIM({$nameColumn})) = ?", [$normalizedInput])
                ->get();

            foreach ($candidates as $candidate) {
                if (Auth::attempt([
                    'email' => $candidate->email,
                    'password' => $validated['password'],
                ], $remember)) {
                    $authenticated = true;
                    break;
                }
            }
        }

        if (! $authenticated) {
            RateLimiter::hit($key, 60);

            throw ValidationException::withMessages([
                'email' => 'Email/nama atau kata sandi tidak sesuai.',
            ]);
        }

        RateLimiter::clear($key);
        $request->session()->regenerate();

        $defaultUrl = route($request->user()->role === 'admin' ? 'admin.dashboard' : 'dashboard');

        return redirect()->intended($defaultUrl);
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    private function redirectForRole(string $role): RedirectResponse
    {
        return redirect()->route($role === 'admin' ? 'admin.dashboard' : 'dashboard');
    }
}