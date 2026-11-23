@extends('layouts.app')

@section('title', 'الصيانة')

@section('content')
    @php($currency = config('company.currency'))

    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
        <h1 class="h3 mb-0"><i class="bi bi-wrench-adjustable"></i> سجل الصيانة</h1>
        <div class="d-flex gap-2 no-print">
            @can('admin')
                <a href="{{ route('export.maintenance', request()->query()) }}" class="btn btn-outline-success">
                    <i class="bi bi-file-earmark-excel"></i> تصدير Excel
                </a>
            @endcan
            <button type="button" onclick="window.print()" class="btn btn-outline-secondary">
                <i class="bi bi-printer"></i> طباعة / PDF
            </button>
        </div>
    </div>

    @if ($due->isNotEmpty())
        <div class="mb-4">@include('maintenance._due', ['due' => $due])</div>
    @endif

    {{-- ===== إضافة صيانة: نختاروا السيارة ===== --}}
    <div class="card border-0 shadow-sm mb-4 no-print">
        <div class="card-body">
            <form method="GET" onsubmit="if (this.car.value) { window.location = this.car.value; } return false;" class="row g-2 align-items-end">
                <div class="col-md-9">
                    <label for="car" class="form-label fw-semibold"><i class="bi bi-plus-circle"></i> تسجيل صيانة جديدة لسيارة</label>
                    <select id="car" name="car" class="form-select" required>
                        <option value="">اختر السيارة...</option>
                        @foreach ($cars as $car)
                            <option value="{{ route('cars.maintenance', $car) }}">{{ $car->brand }} {{ $car->model }} — {{ $car->plate_number }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <button type="submit" class="btn btn-primary w-100">متابعة <i class="bi bi-arrow-left"></i></button>
                </div>
            </form>
        </div>
    </div>

    {{-- ===== الفلاتر ===== --}}
    <div class="card border-0 shadow-sm mb-4 no-print">
        <div class="card-body">
            <form method="GET" action="{{ route('maintenance.index') }}" class="row g-2 align-items-end">
                <div class="col-md-3">
                    <label for="car_id" class="form-label">السيارة</label>
                    <select id="car_id" name="car_id" class="form-select">
                        <option value="">كل السيارات</option>
                        @foreach ($cars as $car)
                            <option value="{{ $car->id }}" @selected((string) ($filters['car_id'] ?? '') === (string) $car->id)>{{ $car->brand }} {{ $car->model }} — {{ $car->plate_number }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label for="type" class="form-label">النوع</label>
                    <select id="type" name="type" class="form-select">
                        <option value="">كل الأنواع</option>
                        @foreach ($types as $type)
                            <option value="{{ $type->value }}" @selected(($filters['type'] ?? '') === $type->value)>{{ $type->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label for="from" class="form-label">من</label>
                    <input type="date" id="from" name="from" value="{{ $filters['from'] ?? '' }}" class="form-control">
                </div>
                <div class="col-md-2">
                    <label for="to" class="form-label">إلى</label>
                    <input type="date" id="to" name="to" value="{{ $filters['to'] ?? '' }}" class="form-control @error('to') is-invalid @enderror">
                    @error('to') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-md-2 d-flex gap-1">
                    <button type="submit" class="btn btn-primary w-100"><i class="bi bi-funnel"></i> عرض</button>
                    <a href="{{ route('maintenance.index') }}" class="btn btn-outline-secondary" aria-label="مسح الفلاتر"><i class="bi bi-x-lg"></i></a>
                </div>
            </form>
        </div>
    </div>

    {{-- ===== الملخص ===== --}}
    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="text-muted small">إجمالي تكاليف الصيانة (حسب الفلتر)</div>
                    <div class="fs-3 fw-bold text-danger">{{ number_format($totalCost, 2) }} {{ $currency }}</div>
                    <div class="small text-muted">{{ $records->total() }} عملية صيانة</div>
                </div>
            </div>
        </div>
        <div class="col-md-8">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="text-muted small mb-2">حسب النوع</div>
                    <div class="d-flex flex-wrap gap-2">
                        @forelse ($byType as $row)
                            <span class="badge text-bg-light border fs-6 fw-normal">
                                <i class="bi {{ $row->type->icon() }}"></i> {{ $row->type->label() }}:
                                <strong>{{ number_format((float) $row->total, 2) }}</strong> ({{ $row->records_count }})
                            </span>
                        @empty
                            <span class="text-muted">لا توجد بيانات</span>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- ===== الجدول ===== --}}
    <div class="card border-0 shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>التاريخ</th>
                        <th>السيارة</th>
                        <th>النوع</th>
                        <th>الوصف</th>
                        <th>العداد</th>
                        <th>الورشة</th>
                        <th>التكلفة</th>
                        <th>الموعد الجاي</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($records as $record)
                        <tr>
                            <td dir="ltr" style="text-align: right;">{{ $record->performed_at->format('Y-m-d') }}</td>
                            <td>
                                <a href="{{ route('cars.maintenance', $record->car_id) }}" class="text-decoration-none">{{ $record->car->brand }} {{ $record->car->model }}</a>
                                <div><span class="badge text-bg-light border" dir="ltr">{{ $record->car->plate_number }}</span></div>
                            </td>
                            <td><i class="bi {{ $record->type->icon() }}"></i> {{ $record->type->label() }}</td>
                            <td class="small">{{ $record->description }}</td>
                            <td class="small">{{ $record->mileage ? number_format($record->mileage) : '—' }}</td>
                            <td class="small">{{ $record->garage ?: '—' }}</td>
                            <td class="fw-bold">{{ number_format((float) $record->cost, 2) }} {{ $currency }}</td>
                            <td class="small">{{ $record->nextDueLabel() ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center text-muted py-5">
                                <i class="bi bi-wrench-adjustable fs-1 d-block mb-2"></i>
                                لا توجد صيانات مسجّلة
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-3">
        {{ $records->links() }}
    </div>
@endsection
