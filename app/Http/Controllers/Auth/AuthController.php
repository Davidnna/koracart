<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Password as PasswordBroker;
use Illuminate\Support\Str;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Validation\Rules\Password;

class AuthController extends Controller
{
    public function showRegister() { return view('auth.register'); }
    public function showLogin() { return view('auth.login'); }


    public function showForgotPassword() { return view('auth.forgot-password'); }

    public function sendResetLink(Request $request)
    {
        $request->validate(['email' => ['required', 'email']]);
        if (!config('mail.delivery_enabled', false)) {
            return back()->withErrors(['email' => 'Password reset emails are not enabled yet. Please contact KoraCart support.']);
        }
        $status = PasswordBroker::sendResetLink($request->only('email'));
        return $status === PasswordBroker::RESET_LINK_SENT
            ? back()->with('success', __($status))
            : back()->withErrors(['email' => __($status)]);
    }

    public function showResetPassword(Request $request, string $token)
    {
        return view('auth.reset-password', ['token' => $token, 'email' => $request->query('email')]);
    }

    public function resetPassword(Request $request)
    {
        $data = $request->validate([
            'token' => ['required'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
        ]);
        $status = PasswordBroker::reset($data, function (User $user, string $password) {
            $user->forceFill(['password' => $password])->save();
            $user->setRememberToken(Str::random(60));
            $user->save();
            event(new PasswordReset($user));
        });
        return $status === PasswordBroker::PASSWORD_RESET
            ? redirect()->route('login')->with('success', __($status))
            : back()->withErrors(['email' => __($status)]);
    }

    public function register(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:30'],
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
        ]);
        $user = User::create($data);
        $user->assignRole('customer');
        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('storefront.home')->with('success', 'Your KoraCart account has been created.');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate(['email' => ['required', 'email'], 'password' => ['required', 'string']]);
        if (!Auth::attempt($credentials, $request->boolean('remember'))) {
            return back()->withErrors(['email' => 'The supplied login details are incorrect.'])->onlyInput('email');
        }
        if (!Auth::user()->is_active) {
            Auth::logout();
            return back()->withErrors(['email' => 'This account has been suspended. Contact KoraCart support.']);
        }
        $request->session()->regenerate();
        $user = Auth::user();

        if ($user->hasRole('admin')) return redirect()->route('admin.dashboard');
        if ($user->hasRole('delivery')) return redirect()->route('delivery.dashboard');
        if ($user->hasRole('vendor')) return redirect()->route('vendor.dashboard');
        return redirect()->intended(route('storefront.home'));
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('storefront.home')->with('success', 'You have been signed out.');
    }
}
