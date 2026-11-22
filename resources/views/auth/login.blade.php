<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>تسجيل الدخول | {{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-body-tertiary">

        <main class="min-vh-100 d-flex align-items-center justify-content-center p-3">
        <div class="card border-0 shadow-sm w-100" style="max-width: 420px;">
            <div class="card-body p-4 p-md-5">

                <div class="text-center mb-4">
                    @if (config('company.logo'))
                        <img src="{{ asset('storage/'.config('company.logo')) }}" alt=""
                             style="max-height: 80px; max-width: 200px; object-fit: contain;">
                    @else
                        <i class="bi bi-car-front-fill text-primary" style="font-size: 3rem;"></i>
                    @endif
                    <h1 class="h4 fw-bold mt-2">{{ config('company.name') }}</h1>
                    <p class="text-muted mb-0">سجّل الدخول للمتابعة</p>
                </div>

                <form method="POST" action="{{ route('login') }}" novalidate>
                    @csrf

                    {{-- البريد --}}
                    <div class="mb-3">
                        <label for="email" class="form-label">البريد الإلكتروني</label>
                        <input type="email" id="email" name="email" dir="ltr" value="{{ old('email') }}"
                               class="form-control @error('email') is-invalid @enderror" autofocus>
                        @error('email') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                                        {{-- كلمة المرور --}}
                    <div class="mb-3">
                        <label for="password" class="form-label">كلمة المرور</label>
                        <div class="input-group has-validation">
                            <input type="password" id="password" name="password" dir="ltr"
                                class="form-control @error('password') is-invalid @enderror">
                            <button type="button" class="btn btn-outline-secondary"
                                    data-toggle-password="password" aria-label="إظهار كلمة المرور">
                                <i class="bi bi-eye"></i>
                            </button>
                            @error('password') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                    </div>

                    {{-- تذكرني --}}
                    <div class="form-check mb-4">
                        <input type="checkbox" id="remember" name="remember" class="form-check-input">
                        <label for="remember" class="form-check-label">تذكرني</label>
                    </div>

                    <button type="submit" class="btn btn-primary w-100">
                        <i class="bi bi-box-arrow-in-left"></i> تسجيل الدخول
                    </button>
                </form>

            </div>
        </div>
        </main>

</body>
</html>