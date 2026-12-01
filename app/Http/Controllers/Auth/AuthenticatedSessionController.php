<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    /**
     * Display the login view.
     */
    public function create(): View
    {
        return view('login-belfinance');
    }

    /**
     * Handle an incoming authentication request.
     */
    public function store(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();

        if ($request->filled('remember')) {
            Auth::login(Auth::user(), $request->boolean('remember'));
        }

        $request->session()->regenerate();

        // Redirect sesuai role (keuangan, owner, kasir)
        if ($home = Auth::user()->homeRoute()) {
            return redirect()->route($home);
        }

        // Role tidak dikenali: jangan biarkan tetap login
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login-belfinance')
            ->withInput($request->except(['_token']))
            ->withErrors(['name' => 'Role akun tidak dikenali.']);
    }

    /**
     * Destroy an authenticated session.
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect()->route('login-belfinance');
    }
}
