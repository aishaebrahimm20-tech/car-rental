<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Response;

// رؤوس أمان على كل رد (حماية من XSS، Clickjacking، تسريب الروابط...)
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        // رقم عشوائي جديد لكل صفحة (nonce): أي كود JavaScript أو CSS داخل الصفحة ما يشتغلش إلا لو عنده هالرقم
        // باش لو حد قدر يدسّ كود خبيث (XSS)، المتصفح يرفضه
        Vite::useCspNonce();

        $response = $next($request);

        // ما نكشفوش إصدار PHP
        if (! headers_sent()) {
            header_remove('X-Powered-By');
        }
        $response->headers->remove('X-Powered-By');

        // كوكي XSRF-TOKEN مخصصة لطلبات JavaScript (axios)، والمنظومة ما تستعملهاش:
        // النماذج محمية بـ @csrf، فنشيلوها باش ما تبقاش كوكي قابلة للقراءة من JavaScript
        $response->headers->removeCookie('XSRF-TOKEN', config('session.path', '/'), config('session.domain'));

        // صفحة التحويل ما تحتاجش محتوى (المتصفح يتبع رابط Location)
        if ($response instanceof RedirectResponse) {
            $response->setContent('');
        }

        $headers = [
            'X-Content-Type-Options' => 'nosniff',                // المتصفح ما يخمّنش نوع الملف
            'X-Frame-Options' => 'DENY',                          // المنظومة ما تنفتحش داخل موقع ثاني
            'Referrer-Policy' => 'same-origin',                   // روابط المنظومة ما تتسرّبش لمواقع برا
            'Permissions-Policy' => 'camera=(self), microphone=(), geolocation=(), payment=(), usb=()',
            'Cross-Origin-Opener-Policy' => 'same-origin',
            // HTTPS إجباري لمدة سنة (المتصفحات تتجاهله على HTTP حسب المعيار، ويخدم تلقائيًا لما تتنشر على HTTPS)
            'Strict-Transport-Security' => 'max-age=31536000; includeSubDomains',
        ];

        if ($this->shouldApplyCsp($response)) {
            $nonce = Vite::cspNonce();
            $headers['Content-Security-Policy'] = implode('; ', [
                "default-src 'self'",
                "script-src 'self' 'nonce-{$nonce}'",
                "style-src 'self' 'nonce-{$nonce}'",
                "img-src 'self' data: blob:",
                "font-src 'self' data:",
                "connect-src 'self'",
                "object-src 'none'",
                "base-uri 'self'",
                "form-action 'self'",
                "frame-ancestors 'none'",
            ]);
        }

        foreach ($headers as $name => $value) {
            if (! $response->headers->has($name)) {
                $response->headers->set($name, $value);
            }
        }

        return $response;
    }

    private function shouldApplyCsp(Response $response): bool
    {
        // وقت التطوير بـ npm run dev: Vite يشتغل من بورت ثاني
        if (Vite::isRunningHot()) {
            return false;
        }

        // صفحة الخطأ التفصيلية في وضع التطوير (APP_DEBUG) فيها أكواد داخلية
        return ! (config('app.debug') && $response->getStatusCode() >= 500);
    }
}
