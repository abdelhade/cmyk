<?php

namespace App\Http\Controllers;

use App\View\Pages\Auth\Login;
use App\View\Pages\Landing;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function showHome(): Landing|RedirectResponse
    {
        if (Auth::check()) {
            return Auth::user()->isStaff()
                ? redirect()->route('admin.dashboard')
                : redirect()->route('portal.dashboard');
        }

        return new Landing;
    }

    public function showLogin(): Login|RedirectResponse
    {
        if (Auth::check()) {
            return Auth::user()->isStaff()
                ? redirect()->route('admin.dashboard')
                : redirect()->route('portal.dashboard');
        }

        return new Login;
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'username' => ['required', 'string'],
            'password' => ['required', 'string'],
        ], [
            'username.required' => 'يرجى إدخال اسم المستخدم.',
            'password.required' => 'يرجى إدخال كلمة المرور.',
        ]);

        $loginField = filter_var($credentials['username'], FILTER_VALIDATE_EMAIL) ? 'email' : 'username';

        $attempt = Auth::attempt([
            $loginField => $credentials['username'],
            'password' => $credentials['password'],
            'is_active' => true,
        ], $request->boolean('remember'));

        if (! $attempt) {
            return back()
                ->withErrors(['username' => 'اسم المستخدم أو كلمة المرور غير صحيحة.'])
                ->onlyInput('username');
        }

        $request->session()->regenerate();

        return Auth::user()->isStaff()
            ? redirect()->intended(route('admin.dashboard'))
            : redirect()->intended(route('portal.dashboard'));
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
