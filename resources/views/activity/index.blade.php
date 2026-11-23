@extends('layouts.app')

@section('title', 'سجل العمليات')

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3 mb-0"><i class="bi bi-clock-history"></i> سجل العمليات</h1>
        <div class="d-flex gap-2 no-print">
            <a href="{{ route('export.activity', request()->query()) }}" class="btn btn-outline-success">
                <i class="bi bi-file-earmark-excel"></i> تصدير Excel
            </a>
            <button type="button" onclick="window.print()" class="btn btn-outline-secondary">
                <i class="bi bi-printer"></i> طباعة / PDF
            </button>
        </div>
    </div>

    {{-- ===== الفلاتر ===== --}}
    <div class="card border-0 shadow-sm mb-4 no-print">
        <div class="card-body">
            <form method="GET" action="{{ route('activity.index') }}" class="row g-2 align-items-end">
                <div class="col-md-3">
                    <label for="search" class="form-label">بحث</label>
                    <input type="text" id="search" name="search" value="{{ $filters['search'] ?? '' }}"
                           class="form-control" placeholder="اسم عميل، رقم حجز، لوحة...">
                </div>
                <div class="col-md-2">
                    <label for="user_id" class="form-label">المستخدم</label>
                    <select id="user_id" name="user_id" class="form-select">
                        <option value="">الكل</option>
                        @foreach ($users as $user)
                            <option value="{{ $user->id }}" @selected((string) ($filters['user_id'] ?? '') === (string) $user->id)>{{ $user->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label for="event" class="form-label">نوع العملية</label>
                    <select id="event" name="event" class="form-select">
                        <option value="">الكل</option>
                        @foreach (\App\Models\ActivityLog::EVENTS as $key => [$label])
                            <option value="{{ $key }}" @selected(($filters['event'] ?? '') === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label for="from" class="form-label">من</label>
                    <input type="date" id="from" name="from" value="{{ $filters['from'] ?? '' }}" class="form-control">
                </div>
                <div class="col-md-2">
                    <label for="to" class="form-label">إلى</label>
                    <input type="date" id="to" name="to" value="{{ $filters['to'] ?? '' }}"
                           class="form-control @error('to') is-invalid @enderror">
                    @error('to') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-md-1 d-flex gap-1">
                    <button type="submit" class="btn btn-primary w-100" aria-label="بحث"><i class="bi bi-search"></i></button>
                    <a href="{{ route('activity.index') }}" class="btn btn-outline-secondary" aria-label="مسح الفلاتر"><i class="bi bi-x-lg"></i></a>
                </div>
            </form>
        </div>
    </div>

    {{-- ===== الجدول ===== --}}
    <div class="card border-0 shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th style="width: 150px;">الوقت</th>
                        <th style="width: 140px;">المستخدم</th>
                        <th style="width: 130px;">العملية</th>
                        <th>التفاصيل</th>
                        <th style="width: 120px;">IP</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($logs as $log)
                        <tr>
                            <td dir="ltr" style="text-align: right;" class="small">
                                {{ $log->created_at->format('Y-m-d H:i') }}
                                <div class="text-muted">{{ $log->created_at->diffForHumans() }}</div>
                            </td>
                            <td>{{ $log->user?->name ?? 'زائر' }}</td>
                            <td><span class="badge text-bg-{{ $log->eventColor() }}">{{ $log->eventLabel() }}</span></td>
                            <td>
                                {{ $log->description }}
                                @if ($log->booking_id)
                                    <a href="{{ route('bookings.show', $log->booking_id) }}" class="small ms-1">فتح الحجز</a>
                                @endif
                                @include('activity._changes', ['log' => $log])
                            </td>
                            <td class="small text-muted" dir="ltr">{{ $log->ip_address }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center text-muted py-5">
                                <i class="bi bi-clock-history fs-1 d-block mb-2"></i>
                                لا توجد عمليات مسجّلة
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-3">
        {{ $logs->links() }}
    </div>
@endsection
