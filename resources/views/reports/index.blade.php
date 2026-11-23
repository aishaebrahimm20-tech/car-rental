@extends('layouts.app')

@section('title', 'التقارير')

@section('content')
    @php($currency = config('company.currency'))

    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3 mb-0">التقارير</h1>
        <button type="button" data-print class="btn btn-outline-secondary no-print">
            <i class="bi bi-printer"></i> طباعة / حفظ PDF
        </button>
    </div>
    <div class="d-none d-print-block mb-3 fs-5">تقرير الفترة: <strong dir="ltr">{{ $from }}</strong> ← <strong dir="ltr">{{ $to }}</strong></div>

    {{-- ===== اختيار الفترة ===== --}}
    <div class="card border-0 shadow-sm mb-4 no-print">
        <div class="card-body">
            <form method="GET" action="{{ route('reports.index') }}" class="row g-2 align-items-end">
                <div class="col-md-4">
                    <label for="from" class="form-label">من تاريخ</label>
                    <input type="date" id="from" name="from" value="{{ $from }}" class="form-control @error('from') is-invalid @enderror">
                </div>
                <div class="col-md-4">
                    <label for="to" class="form-label">إلى تاريخ</label>
                    <input type="date" id="to" name="to" value="{{ $to }}" class="form-control @error('to') is-invalid @enderror">
                    @error('to') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-md-4">
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="bi bi-funnel"></i> عرض التقرير
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- ===== الملخص ===== --}}
    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="text-muted small">الإيرادات المحصّلة في الفترة</div>
                    <div class="fs-3 fw-bold text-success">{{ number_format($collected, 2) }} {{ $currency }}</div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="text-muted small">مبالغ مستحقة على العملاء (الكل)</div>
                    <div class="fs-3 fw-bold text-danger">{{ number_format($outstanding, 2) }} {{ $currency }}</div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="text-muted small">عدد الحجوزات في الفترة</div>
                    <div class="fs-3 fw-bold">{{ $byStatus->sum('bookings_count') }}</div>
                </div>
            </div>
        </div>
    </div>

    {{-- ===== الصيانة والصافي ===== --}}
    <div class="row g-3 mb-4">
        <div class="col-md-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="text-muted small">مصاريف الصيانة في الفترة</div>
                    <div class="fs-3 fw-bold text-danger">{{ number_format($maintenanceCost, 2) }} {{ $currency }}</div>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="text-muted small">الصافي (المحصّل − الصيانة)</div>
                    <div class="fs-3 fw-bold {{ $net >= 0 ? 'text-success' : 'text-danger' }}">{{ number_format($net, 2) }} {{ $currency }}</div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4">

        {{-- ===== الحجوزات حسب الحالة ===== --}}
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white fw-bold">الحجوزات حسب الحالة</div>
                <table class="table mb-0 align-middle">
                    <thead class="table-light"><tr><th>الحالة</th><th>العدد</th><th>القيمة</th></tr></thead>
                    <tbody>
                        @forelse ($byStatus as $row)
                            <tr>
                                <td><span class="badge text-bg-{{ $row->status->color() }}">{{ $row->status->label() }}</span></td>
                                <td>{{ $row->bookings_count }}</td>
                                <td class="text-nowrap">{{ number_format($row->total, 2) }} {{ $currency }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="text-center text-muted py-4">لا توجد حجوزات في هذه الفترة</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- ===== الدفع حسب الطريقة ===== --}}
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white fw-bold">المحصّل حسب طريقة الدفع</div>
                <table class="table mb-0 align-middle">
                    <thead class="table-light"><tr><th>الطريقة</th><th>عدد الدفعات</th><th>المبلغ</th></tr></thead>
                    <tbody>
                        @forelse ($byMethod as $row)
                            <tr>
                                <td>{{ $row->method->label() }}</td>
                                <td>{{ $row->payments_count }}</td>
                                <td class="text-nowrap">{{ number_format($row->total, 2) }} {{ $currency }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="text-center text-muted py-4">لا توجد دفعات في هذه الفترة</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- ===== أكثر السيارات ربحًا ===== --}}
        <div class="col-12">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white fw-bold">🏆 أكثر 5 سيارات ربحًا</div>
                <table class="table mb-0 align-middle">
                    <thead class="table-light">
                        <tr><th>#</th><th>السيارة</th><th>رقم اللوحة</th><th>عدد الحجوزات</th><th>أيام التأجير</th><th>الإيراد</th><th>الصيانة</th><th>الصافي</th></tr>
                    </thead>
                    <tbody>
                        @forelse ($topCars as $row)
                            <tr>
                                <td>{{ $loop->iteration }}</td>
                                <td class="fw-bold">{{ $row->car->brand }} {{ $row->car->model }}</td>
                                <td><span class="badge text-bg-light border" dir="ltr">{{ $row->car->plate_number }}</span></td>
                                <td>{{ $row->bookings_count }}</td>
                                <td>{{ $row->days_count }}</td>
                                <td class="fw-bold text-nowrap">{{ number_format($row->revenue, 2) }} {{ $currency }}</td>
                                <td class="text-danger text-nowrap">{{ number_format($row->maintenance_cost, 2) }}</td>
                                <td class="fw-bold text-success text-nowrap">{{ number_format($row->revenue - $row->maintenance_cost, 2) }} {{ $currency }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="text-center text-muted py-4">لا توجد بيانات في هذه الفترة</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

    </div>
@endsection