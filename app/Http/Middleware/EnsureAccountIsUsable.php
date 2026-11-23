<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

// على كل طلب:
// - لو الحساب توقّف وهو داخل ← نطلعوه فورًا
// - لو عنده كلمة مرور مؤقتة ← لازم يغيّرها قبل أي حاجة
class EnsureAccountIsUsable
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && ! $user->is_active) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors(['email' => 'تم إيقاف حسابك. تواصل مع المدير.']);
        }

        if ($user && $user->must_change_password
            && ! $request->routeIs('password.edit', 'password.update', 'logout')) {
            return redirect()
                ->route('password.edit')
                ->with('warning', 'لأمان حسابك، لازم تغيّر كلمة المرور المؤقتة قبل ما تكمل.');
        }

        return $next($request);
    }
}
