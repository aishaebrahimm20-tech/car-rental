<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'لوحة التحكم') | {{ config('app.name') }}</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    {{-- الطباعة / حفظ PDF: الصفحة بس، من غير القوائم والأزرار --}}
    <style media="print" nonce="{{ Vite::cspNonce() }}">
        @page { size: A4 portrait; margin: 10mm; }
        body { font-size: 12px; }
        .fs-3 { font-size: 1.3rem !important; }
        nav.navbar, aside, .no-print, .pagination, .btn, .alert-dismissible .btn-close { display: none !important; }
        body, .bg-body-tertiary, .bg-light { background: #fff !important; }
        main { width: 100% !important; flex: 0 0 100% !important; max-width: 100% !important; padding: 0 !important; }
        /* ورقة A4 أضيق من شاشة الكمبيوتر: نخلّوا الأعمدة جنب بعض زي الشاشة بدل ما تنزل تحت بعض */
        main > .row > .col-md-1 { flex: 0 0 8.3333% !important; max-width: 8.3333% !important; }
        main > .row > .col-md-2 { flex: 0 0 16.6667% !important; max-width: 16.6667% !important; }
        main > .row > .col-md-3 { flex: 0 0 25.0% !important; max-width: 25.0% !important; }
        main > .row > .col-md-4 { flex: 0 0 33.3333% !important; max-width: 33.3333% !important; }
        main > .row > .col-md-5 { flex: 0 0 41.6667% !important; max-width: 41.6667% !important; }
        main > .row > .col-md-6 { flex: 0 0 50.0% !important; max-width: 50.0% !important; }
        main > .row > .col-md-7 { flex: 0 0 58.3333% !important; max-width: 58.3333% !important; }
        main > .row > .col-md-8 { flex: 0 0 66.6667% !important; max-width: 66.6667% !important; }
        main > .row > .col-md-9 { flex: 0 0 75.0% !important; max-width: 75.0% !important; }
        main > .row > .col-md-10 { flex: 0 0 83.3333% !important; max-width: 83.3333% !important; }
        main > .row > .col-md-11 { flex: 0 0 91.6667% !important; max-width: 91.6667% !important; }
        main > .row > .col-md-12 { flex: 0 0 100.0% !important; max-width: 100.0% !important; }
        main > .row > .col-lg-1 { flex: 0 0 8.3333% !important; max-width: 8.3333% !important; }
        main > .row > .col-lg-2 { flex: 0 0 16.6667% !important; max-width: 16.6667% !important; }
        main > .row > .col-lg-3 { flex: 0 0 25.0% !important; max-width: 25.0% !important; }
        main > .row > .col-lg-4 { flex: 0 0 33.3333% !important; max-width: 33.3333% !important; }
        main > .row > .col-lg-5 { flex: 0 0 41.6667% !important; max-width: 41.6667% !important; }
        main > .row > .col-lg-6 { flex: 0 0 50.0% !important; max-width: 50.0% !important; }
        main > .row > .col-lg-7 { flex: 0 0 58.3333% !important; max-width: 58.3333% !important; }
        main > .row > .col-lg-8 { flex: 0 0 66.6667% !important; max-width: 66.6667% !important; }
        main > .row > .col-lg-9 { flex: 0 0 75.0% !important; max-width: 75.0% !important; }
        main > .row > .col-lg-10 { flex: 0 0 83.3333% !important; max-width: 83.3333% !important; }
        main > .row > .col-lg-11 { flex: 0 0 91.6667% !important; max-width: 91.6667% !important; }
        main > .row > .col-lg-12 { flex: 0 0 100.0% !important; max-width: 100.0% !important; }
        .card { box-shadow: none !important; border: 1px solid #dee2e6 !important; }
        .card:not(:has(table)) { break-inside: avoid; }
        tr { break-inside: avoid; }
        .table-responsive { overflow: visible !important; }
        a { color: inherit !important; text-decoration: none !important; }
        .badge { border: 1px solid #adb5bd; }
    </style>
</head>
<body class="bg-body-tertiary">

    {{-- ===== الشريط العلوي ===== --}}
    <nav class="navbar navbar-dark bg-primary shadow-sm">
        <div class="container-fluid">
            {{-- زر القائمة: يظهر في الشاشات الصغيرة فقط --}}
            <button class="btn btn-outline-light d-lg-none" type="button"
                    data-bs-toggle="offcanvas" data-bs-target="#sidebar"
                    aria-label="فتح القائمة" aria-controls="sidebar">
                <i class="bi bi-list"></i>
            </button>

            <a class="navbar-brand fw-bold d-flex align-items-center gap-2" href="{{ route('dashboard') }}">
                @if (config('company.logo'))
                    <img src="{{ asset('storage/'.config('company.logo')) }}" alt=""
                         class="logo-h34 bg-white rounded p-1">
                @else
                    <i class="bi bi-car-front-fill"></i>
                @endif
                {{ config('company.name') }}
            </a>

                <div class="d-flex align-items-center gap-3">
                <span class="navbar-text text-white small d-none d-md-inline">
                    <i class="bi bi-calendar3"></i>
                    {{ now()->format('Y-m-d') }}
                </span>

                {{-- المستخدم الحالي + تسجيل الخروج --}}
                @auth
                    <div class="dropdown">
                        <button class="btn btn-outline-light btn-sm dropdown-toggle" type="button" data-bs-toggle="dropdown">
                            <i class="bi bi-person-circle"></i> {{ auth()->user()->name }}
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li><span class="dropdown-item-text small text-muted">{{ auth()->user()->role->label() }}</span></li>
                            <li><hr class="dropdown-divider"></li>
                            <li>
                                <a href="{{ route('password.edit') }}" class="dropdown-item">
                                    <i class="bi bi-shield-lock"></i> تغيير كلمة المرور
                                </a>
                            </li>
                            <li>
                                <form method="POST" action="{{ route('logout') }}">
                                    @csrf
                                    <button type="submit" class="dropdown-item text-danger">
                                        <i class="bi bi-box-arrow-left"></i> تسجيل الخروج
                                    </button>
                                </form>
                            </li>
                        </ul>
                    </div>
                @endauth
            </div>
        </div>
    </nav>

    <div class="container-fluid">
        <div class="row">

            {{-- ===== القائمة الجانبية ===== --}}
            <aside class="col-lg-2 p-0">
                <div class="offcanvas-lg offcanvas-start bg-white border-end min-vh-100"
                     tabindex="-1" id="sidebar">

                    <div class="offcanvas-header border-bottom">
                        <h5 class="offcanvas-title">القائمة</h5>
                        <button type="button" class="btn-close" aria-label="إغلاق"
                                data-bs-dismiss="offcanvas" data-bs-target="#sidebar"></button>
                    </div>

                    <div class="offcanvas-body p-0">
                        <nav class="nav nav-pills flex-column w-100 p-3 gap-1">
                            <a href="{{ route('dashboard') }}"
                            class="nav-link {{ request()->routeIs('dashboard') ? 'active' : 'link-body-emphasis' }}">
                                <i class="bi bi-speedometer2 me-2"></i> لوحة التحكم
                            </a>
                            <a href="{{ route('cars.index') }}"
                            class="nav-link {{ request()->routeIs('cars.*') ? 'active' : 'link-body-emphasis' }}">
                            <i class="bi bi-car-front me-2"></i> السيارات
                            </a>
                            <a href="{{ route('customers.index') }}"
                            class="nav-link {{ request()->routeIs('customers.*') ? 'active' : 'link-body-emphasis' }}">
                            <i class="bi bi-people me-2"></i> العملاء
                            </a>
                            <a href="{{ route('bookings.index') }}"
                            class="nav-link {{ request()->routeIs('bookings.*') && ! (request()->routeIs('bookings.index') && request('status') === 'active') ? 'active' : 'link-body-emphasis' }}">
                            <i class="bi bi-calendar-check me-2"></i> الحجوزات
                            </a>
                            <a href="{{ route('bookings.index', ['status' => 'active']) }}"
                            class="nav-link {{ request()->routeIs('bookings.index') && request('status') === 'active' ? 'active' : 'link-body-emphasis' }}">
                            <i class="bi bi-file-earmark-text me-2"></i> العقود الجارية
                            </a>
                            <a href="{{ route('maintenance.index') }}"
                            class="nav-link {{ request()->routeIs('maintenance.*') || request()->routeIs('cars.maintenance') ? 'active' : 'link-body-emphasis' }}">
                            <i class="bi bi-wrench-adjustable me-2"></i> الصيانة
                            </a>
                            <a href="{{ route('payments.index') }}"
                            class="nav-link {{ request()->routeIs('payments.*') ? 'active' : 'link-body-emphasis' }}">
                            <i class="bi bi-cash-coin me-2"></i> المدفوعات
                            </a>
                            @can('admin')
                            <a href="{{ route('reports.index') }}"
                            class="nav-link {{ request()->routeIs('reports.*') ? 'active' : 'link-body-emphasis' }}">
                            <i class="bi bi-bar-chart me-2"></i> التقارير
                            </a>
                            @endcan
                            @can('admin')
                            <a href="{{ route('users.index') }}"
                                class="nav-link {{ request()->routeIs('users.*') ? 'active' : 'link-body-emphasis' }}">
                                    <i class="bi bi-person-gear me-2"></i> المستخدمون
                            </a>
                            <a href="{{ route('activity.index') }}"
                                class="nav-link {{ request()->routeIs('activity.*') ? 'active' : 'link-body-emphasis' }}">
                                    <i class="bi bi-clock-history me-2"></i> سجل العمليات
                            </a>
                            <a href="{{ route('settings.edit') }}"
                                class="nav-link {{ request()->routeIs('settings.*') ? 'active' : 'link-body-emphasis' }}">
                                    <i class="bi bi-gear me-2"></i> الإعدادات
                            </a>
                            @endcan
                        </nav>
                    </div>
                </div>
            </aside>

            {{-- ===== محتوى الصفحة ===== --}}
            <main class="col-lg-10 py-4 px-4">
                {{-- رسالة النجاح (تظهر مرة وحدة بعد الحفظ) --}}
                @if (session('success'))
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <i class="bi bi-check-circle-fill me-2"></i>
                        {{ session('success') }}
                        <button type="button" class="btn-close" aria-label="إغلاق" data-bs-dismiss="alert"></button>
                    </div>
                @endif
                {{-- رسالة الخطأ --}}
                @if (session('error'))
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <i class="bi bi-exclamation-triangle-fill me-2"></i>
                        {{ session('error') }}
                        <button type="button" class="btn-close" aria-label="إغلاق" data-bs-dismiss="alert"></button>
                    </div>
                @endif
                {{-- ترويسة تظهر في الطباعة بس --}}
                <div class="d-none d-print-flex justify-content-between align-items-center border-bottom border-2 border-primary pb-2 mb-3">
                    <div class="d-flex align-items-center gap-2">
                        @if (config('company.logo'))
                            <img class="logo-h40" src="{{ asset('storage/'.config('company.logo')) }}" alt="">
                        @endif
                        <strong class="fs-5 text-primary">{{ config('company.name') }}</strong>
                    </div>
                    <div class="small text-muted">طُبع: <span dir="ltr">{{ now()->format('Y-m-d H:i') }}</span> · {{ auth()->user()?->name }}</div>
                </div>
                @yield('content')
            </main>

        </div>
    </div>
    {{-- سكربتات خاصة بكل صفحة --}}
    @stack('scripts')
</body>
</html>