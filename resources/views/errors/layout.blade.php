<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('code') | {{ config('app.name') }}</title>
    @vite(['resources/css/app.css'])
</head>
<body class="bg-body-tertiary">
        <main class="min-vh-100 d-flex align-items-center justify-content-center p-3 text-center">
        <div>
            <div class="display-1 fw-bold text-primary">@yield('code')</div>
            <h1 class="h4 mt-3">@yield('title')</h1>
            <p class="text-muted">@yield('message')</p>
            <a href="{{ url('/') }}" class="btn btn-primary mt-2">
                <i class="bi bi-house"></i> العودة للرئيسية
            </a>
        </div>
        </main>
</body>
</html>