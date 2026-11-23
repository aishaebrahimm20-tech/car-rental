@extends('layouts.app')

@section('title', 'الحجوزات')

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3 mb-0">الحجوزات</h1>
        <div class="d-flex gap-2">
            @can('admin')
                <a href="{{ route('export.bookings', request()->query()) }}" class="btn btn-outline-success">
                    <i class="bi bi-file-earmark-excel"></i> تصدير Excel
                </a>
            @endcan
            <a href="{{ route('bookings.create') }}" class="btn btn-primary">
                <i class="bi bi-calendar-plus"></i> حجز جديد
            </a>
        </div>
    </div>

    {{-- ===== البحث والتصفية ===== --}}
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body">
            <form method="GET" action="{{ route('bookings.index') }}" class="row g-2">
                <div class="col-md-6">
                    <input type="text" name="search" aria-label="بحث في الحجوزات" value="{{ $search }}" class="form-control"
                           placeholder="ابحث باسم العميل أو هاتفه أو رقم لوحة السيارة...">
                </div>
                <div class="col-md-3">
                    <select name="status" class="form-select" aria-label="تصفية حسب الحالة" onchange="this.form.submit()">
                        <option value="">كل الحالات</option>
                        @foreach ($statuses as $status)
                            <option value="{{ $status->value }}" @selected($selectedStatus === $status->value)>
                                {{ $status->label() }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3 d-flex gap-2">
                    <button type="submit" class="btn btn-primary flex-fill">
                        <i class="bi bi-search"></i> بحث
                    </button>
                    <a href="{{ route('bookings.index') }}" class="btn btn-outline-secondary">مسح</a>
                </div>
            </form>
        </div>
    </div>

    {{-- ===== جدول الحجوزات ===== --}}
    <div class="card border-0 shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>رقم الحجز</th>
                        <th>العميل</th>
                        <th>السيارة</th>
                        <th>الاستلام</th>
                        <th>الإرجاع</th>
                        <th>الأيام</th>
                        <th>المبلغ</th>
                        <th>الحالة</th>
                        <th>الدفع</th>
                        <th>بواسطة</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($bookings as $booking)
                        <tr>
                            <td class="fw-bold">
                            <a href="{{ route('bookings.show', $booking) }}" class="text-decoration-none">#{{ $booking->id }}</a>
                            </td>
                            <td>
                                <div class="fw-bold">{{ $booking->customer->full_name }}</div>
                                <div class="small text-muted" dir="ltr" style="text-align: right;">{{ $booking->customer->phone }}</div>
                            </td>
                            <td>
                                <div>{{ $booking->car->brand }} {{ $booking->car->model }}</div>
                                <span class="badge text-bg-light border" dir="ltr">{{ $booking->car->plate_number }}</span>
                            </td>
                            <td dir="ltr" style="text-align: right;">{{ $booking->start_date->format('Y-m-d') }}</td>
                            <td dir="ltr" style="text-align: right;">{{ $booking->end_date->format('Y-m-d') }}</td>
                            <td>{{ $booking->days }}</td>
                            <td class="text-nowrap">{{ number_format($booking->total_amount, 2) }} {{ config('company.currency') }}</td>
                            <td>
                                <span class="badge text-bg-{{ $booking->status->color() }}">
                                    {{ $booking->status->label() }}
                                </span>
                            </td>
                                <td>
                                @if ($booking->isCancelled())
                                    <span class="text-muted">—</span>
                                @else
                                    @php([$payLabel, $payColor] = $booking->paymentBadge())
                                    <span class="badge text-bg-{{ $payColor }}">{{ $payLabel }}</span>
                                @endif
                            </td>
                            <td class="small text-muted">{{ $booking->user->name }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" class="text-center text-muted py-5">
                                <i class="bi bi-calendar-x fs-1 d-block mb-2"></i>
                                لا توجد حجوزات
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-3">
        {{ $bookings->links() }}
    </div>
@endsection