@extends('layouts.app')

@section('title', 'لوحة التحكم')

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3 mb-0">لوحة التحكم</h1>
        <span class="text-muted">مرحبًا، {{ auth()->user()->name }}</span>
    </div>

    {{-- ===== البطاقات ===== --}}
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
                            <div class="fs-4 fw-bold">{{ $stat['value'] }}</div>
                        </div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    {{-- ===== تنبيه المتأخرين ===== --}}
    @if ($overdue->isNotEmpty())
        <div class="alert alert-danger mt-4 mb-0">
            <div class="fw-bold mb-2">
                <i class="bi bi-exclamation-octagon-fill"></i>
                سيارات متأخرة عن موعد الإرجاع ({{ $overdue->count() }})
            </div>
            <ul class="mb-0">
                @foreach ($overdue as $booking)
                    <li>
                        <a href="{{ route('bookings.show', $booking) }}" class="alert-link">#{{ $booking->id }}</a>
                        — {{ $booking->customer->full_name }}
                        — {{ $booking->car->brand }} {{ $booking->car->model }}
                        (متأخر {{ $booking->lateDays() }} يوم)
                    </li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- ===== تنبيه: عملاء ما جوش يستلموا السيارة في موعدهم ===== --}}
    @if ($noShows->isNotEmpty())
        <div class="alert alert-warning mt-4 mb-0">
            <div class="fw-bold mb-2">
                <i class="bi bi-clock-history"></i>
                حجوزات فات موعد استلامها ({{ $noShows->count() }})
            </div>
            <ul class="mb-2">
                @foreach ($noShows as $booking)
                    <li>
                        <a href="{{ route('bookings.show', $booking) }}" class="alert-link">#{{ $booking->id }}</a>
                        — {{ $booking->customer->full_name }}
                        (<span dir="ltr">{{ $booking->customer->phone }}</span>)
                        — {{ $booking->car->brand }} {{ $booking->car->model }}
                        — كان الموعد <span dir="ltr">{{ $booking->start_date->format('Y-m-d') }}</span>
                    </li>
                @endforeach
            </ul>
            <div class="small">اتصل بالعميل، أو ألغِ الحجز لتصبح السيارة متاحة لغيره.</div>
        </div>
    @endif

    {{-- ===== تنبيه: صيانات موعدها قرّب ===== --}}
    @if ($maintenanceDue->isNotEmpty())
        <div class="mt-4">
            @include('maintenance._due', ['due' => $maintenanceDue])
        </div>
    @endif

    {{-- ===== مهام اليوم ===== --}}
    @php
        $lists = [
            ['title' => 'تسليمات اليوم', 'icon' => 'bi-box-arrow-up', 'items' => $todayPickups, 'empty' => 'لا توجد سيارات للتسليم اليوم.'],
            ['title' => 'إرجاعات اليوم', 'icon' => 'bi-box-arrow-in-down', 'items' => $todayReturns, 'empty' => 'لا توجد سيارات للإرجاع اليوم.'],
        ];
    @endphp

    <div class="row g-4 mt-1">
        @foreach ($lists as $list)
            <div class="col-lg-6">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-header bg-white fw-bold">
                        <i class="bi {{ $list['icon'] }}"></i> {{ $list['title'] }}
                        <span class="badge text-bg-secondary">{{ $list['items']->count() }}</span>
                    </div>
                    <div class="list-group list-group-flush">
                        @forelse ($list['items'] as $booking)
                            <a href="{{ route('bookings.show', $booking) }}" class="list-group-item list-group-item-action">
                                <div class="d-flex justify-content-between">
                                    <span class="fw-bold">{{ $booking->customer->full_name }}</span>
                                    <span class="text-muted small">#{{ $booking->id }}</span>
                                </div>
                                <div class="small text-muted">
                                    {{ $booking->car->brand }} {{ $booking->car->model }}
                                    — <span dir="ltr">{{ $booking->car->plate_number }}</span>
                                </div>
                            </a>
                        @empty
                            <div class="list-group-item text-muted text-center py-4">{{ $list['empty'] }}</div>
                        @endforelse
                    </div>
                </div>
            </div>
        @endforeach
    </div>
@endsection