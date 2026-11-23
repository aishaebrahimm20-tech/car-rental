@extends('layouts.app')

@section('title', 'السيارات')

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3 mb-0">السيارات</h1>
        {{-- يتفعّل في المهمة الجاية --}}
        <div class="d-flex gap-2">
            @can('admin')
                <a href="{{ route('export.cars', request()->query()) }}" class="btn btn-outline-success">
                    <i class="bi bi-file-earmark-excel"></i> تصدير Excel
                </a>
            @endcan
            <a href="{{ route('cars.create') }}" class="btn btn-primary">
                <i class="bi bi-plus-lg"></i> إضافة سيارة
            </a>
        </div>
    </div>

    {{-- ===== البحث والتصفية ===== --}}
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body">
            <form method="GET" action="{{ route('cars.index') }}" class="row g-2">
                <div class="col-md-6">
                    <input type="text" name="search" aria-label="بحث في السيارات" value="{{ $search }}" class="form-control"
                           placeholder="ابحث بالماركة أو الموديل أو رقم اللوحة...">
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
                    <a href="{{ route('cars.index') }}" class="btn btn-outline-secondary">مسح</a>
                </div>
            </form>
        </div>
    </div>

    {{-- ===== جدول السيارات ===== --}}
    <div class="card border-0 shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>#</th>
                        <th>السيارة</th>
                        <th>السنة</th>
                        <th>رقم اللوحة</th>
                        <th>اللون</th>
                        <th>السعر اليومي</th>
                        <th>الكيلومترات</th>
                        <th>الحالة</th>
                        <th class="text-center">إجراءات</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($cars as $car)
                        <tr>
                            <td class="text-muted">{{ $cars->firstItem() + $loop->index }}</td>
                            <td class="fw-bold">{{ $car->brand }} {{ $car->model }}</td>
                            <td>{{ $car->year }}</td>
                            <td><span class="badge text-bg-light border" dir="ltr">{{ $car->plate_number }}</span></td>
                            <td>{{ $car->color ?? '—' }}</td>
                            <td>{{ number_format($car->daily_rate, 2) }} {{ config('company.currency') }}</td>
                            <td>{{ number_format($car->mileage) }} كم</td>
                            <td>
                                <span class="badge text-bg-{{ $car->status->color() }}">
                                    {{ $car->status->label() }}
                                </span>
                            </td>
                                <td class="text-center text-nowrap">
                                {{-- سجل الصيانة --}}
                                <a href="{{ route('cars.maintenance', $car) }}" class="btn btn-sm btn-outline-secondary" title="الصيانة" aria-label="صيانة السيارة">
                                    <i class="bi bi-wrench-adjustable"></i>
                                </a>
                                {{-- زر التعديل (للكل) --}}
                                <a href="{{ route('cars.edit', $car) }}" class="btn btn-sm btn-outline-primary" title="تعديل">
                                    <i class="bi bi-pencil"></i>
                                </a>

                                {{-- زر الحذف (للمدير بس) --}}
                                @can('admin')
                                    <form method="POST" action="{{ route('cars.destroy', $car) }}" class="d-inline"
                                        onsubmit="return confirm('هل أنت متأكد من حذف هذه السيارة؟');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger" title="حذف">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                @endcan
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="text-center text-muted py-5">
                                <i class="bi bi-car-front fs-1 d-block mb-2"></i>
                                لا توجد سيارات مطابقة
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- أزرار الصفحات --}}
    <div class="mt-3">
        {{ $cars->links() }}
    </div>
@endsection