@extends('layouts.app')

@section('title', 'لوحة التحكم')

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3 mb-0">لوحة التحكم</h1>
        <span class="text-muted">مرحبًا بك في {{ config('app.name') }}</span>
    </div>

    {{-- بطاقات الإحصائيات --}}
    <div class="row g-3">
        @foreach ($stats as $stat)
            <div class="col-sm-6 col-xl-3">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body d-flex align-items-center">
                        <div class="rounded-3 p-3 me-3 bg-{{ $stat['color'] }}-subtle text-{{ $stat['color'] }}">
                            <i class="bi {{ $stat['icon'] }} fs-3"></i>
                        </div>
                        <div>
                            <div class="text-muted small">{{ $stat['title'] }}</div>
                            <div class="fs-3 fw-bold">{{ $stat['value'] }}</div>
                        </div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="card border-0 shadow-sm mt-4">
        <div class="card-body">
            <h2 class="h5">ملاحظة</h2>
            <p class="text-muted mb-0">
                سيتم ربط هذه الأرقام بقاعدة البيانات بعد إنشاء جداول السيارات والعملاء والحجوزات.
            </p>
        </div>
    </div>
@endsection