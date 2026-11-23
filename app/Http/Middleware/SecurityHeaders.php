<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;

// رؤوس أمان على كل صفحة (حماية من XSS، Clickjacking، تسريب الروابط...)
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        // ما نكشفوش إصدار PHP
        if (! headers_sent()) {
            header_remove('X-Powered-By');
        }
        $response->headers->remove('X-Powered-By');

        $headers = [
            'X-Content-Type-Options' => 'nosniff',                // المتصفح ما يخمّنش نوع الملف
            'X-Frame-Options' => 'DENY',                          // المنظومة ما تنفتحش داخل موقع ثاني
            'Referrer-Policy' => 'same-origin',                   // روابط المنظومة ما تتسرّبش لمواقع برا
            'Permissions-Policy' => 'camera=(self), microphone=(), geolocation=(), payment=(), usb=()',
            'Cross-Origin-Opener-Policy' => 'same-origin',
        ];

        // سياسة المحتوى: كل الملفات من المنظومة نفسها بس
        // (وقت التطوير بـ npm run dev نوقفوها، لأن Vite يشتغل من بورت ثاني)
        if (! Vite::isRunningHot()) {
            $headers['Content-Security-Policy'] = implode('; ', [
                "default-src 'self'",
                "script-src 'self' 'unsafe-inline'",
                "style-src 'self' 'unsafe-inline'",
                "img-src 'self' data: blob:",
                "font-src 'self' data:",
                "connect-src 'self'",
                "object-src 'none'",
                "base-uri 'self'",
                "form-action 'self'",
                "frame-ancestors 'none'",
            ]);
        }

        // لو المنظومة شغالة على HTTPS، المتصفح يلتزم بيه دايمًا
        if ($request->isSecure()) {
            $headers['Strict-Transport-Security'] = 'max-age=31536000';
        }

        foreach ($headers as $name => $value) {
            if (! $response->headers->has($name)) {
                $response->headers->set($name, $value);
            }
        }

        return $response;
    }
}
