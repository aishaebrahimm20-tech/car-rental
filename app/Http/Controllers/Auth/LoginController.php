<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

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

        // نحاولوا ندخلوا، بشرط إن الحساب مفعّل
        $loggedIn = Auth::attempt(
            [...$credentials, 'is_active' => true],
            $request->boolean('remember')
        );

        if (! $loggedIn) {
            // محاولات الدخول الفاشلة مهمة للأمان (حد يجرب كلمات سر؟)
            ActivityLog::record('login_failed', 'محاولة دخول فاشلة بالبريد: '.$credentials['email']);

            return back()
                ->withErrors(['email' => 'البريد الإلكتروني أو كلمة المرور غير صحيحة، أو الحساب موقوف.'])
                ->onlyInput('email');
        }

        // حماية: جلسة جديدة بعد الدخول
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
