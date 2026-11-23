<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class LoginController extends Controller
{
    // عرض صفحة تسجيل الدخول
    public function create()
    {
        return view('auth.login');
    }

    // التحقق من البيانات وتسجيل الدخول
    public function store(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ], [
            'email.required' => 'البريد الإلكتروني مطلوب.',
            'email.email' => 'صيغة البريد الإلكتروني غير صحيحة.',
            'password.required' => 'كلمة المرور مطلوبة.',
        ]);

        // حماية من تخمين كلمة المرور: 5 محاولات غلط لنفس البريد ← قفل 5 دقايق
        $key = 'login:'.Str::lower($credentials['email']).'|'.$request->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            $minutes = (int) ceil(RateLimiter::availableIn($key) / 60);
            ActivityLog::record('login_failed', 'محاولة دخول وهو مقفول (محاولات كثيرة) بالبريد: '.$credentials['email']);

            return back()
                ->withErrors(['email' => "محاولات دخول كثيرة. حاول بعد {$minutes} دقيقة."])
                ->onlyInput('email');
        }

        // نحاولوا ندخلوا، بشرط إن الحساب مفعّل
        $loggedIn = Auth::attempt(
            [...$credentials, 'is_active' => true],
            $request->boolean('remember')
        );

        if (! $loggedIn) {
            // محاولات الدخول الفاشلة مهمة للأمان (حد يجرب كلمات سر؟)
            RateLimiter::hit($key, 300);
            ActivityLog::record('login_failed', 'محاولة دخول فاشلة بالبريد: '.$credentials['email']);

            return back()
                ->withErrors(['email' => 'البريد الإلكتروني أو كلمة المرور غير صحيحة، أو الحساب موقوف.'])
                ->onlyInput('email');
        }

        // حماية: جلسة جديدة بعد الدخول
        RateLimiter::clear($key);
        $request->session()->regenerate();
        ActivityLog::record('login', 'سجّل الدخول');

        return redirect()->intended(route('dashboard'));
    }

    // تسجيل الخروج
    public function destroy(Request $request)
    {
        ActivityLog::record('logout', 'سجّل الخروج');
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
