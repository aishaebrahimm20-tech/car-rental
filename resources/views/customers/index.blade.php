@extends('layouts.app')

@section('title', 'العملاء')

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3 mb-0">العملاء</h1>
        <div class="d-flex gap-2">
            @can('admin')
                <a href="{{ route('export.customers', request()->query()) }}" class="btn btn-outline-success">
                    <i class="bi bi-file-earmark-excel"></i> تصدير Excel
                </a>
            @endcan
            <a href="{{ route('customers.create') }}" class="btn btn-primary">
                <i class="bi bi-person-plus"></i> إضافة عميل
            </a>
        </div>
    </div>

    {{-- ===== البحث ===== --}}
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body">
            <form method="GET" action="{{ route('customers.index') }}" class="row g-2">
                <div class="col-md-9">
                    <input type="text" name="search" aria-label="بحث في العملاء" value="{{ $search }}" class="form-control"
                           placeholder="ابحث بالاسم أو الهاتف أو الرقم الوطني أو رقم الرخصة...">
                </div>
                <div class="col-md-3 d-flex gap-2">
                    <button type="submit" class="btn btn-primary flex-fill">
                        <i class="bi bi-search"></i> بحث
                    </button>
                    <a href="{{ route('customers.index') }}" class="btn btn-outline-secondary">مسح</a>
                </div>
            </form>
        </div>
    </div>

    {{-- ===== جدول العملاء ===== --}}
    <div class="card border-0 shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>#</th>
                        <th>الاسم</th>
                        <th>الهاتف</th>
                        <th>الهوية</th>
                        <th>رخصة القيادة</th>
                        <th>العنوان</th>
                        <th class="text-center">إجراءات</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($customers as $customer)
                        <tr>
                            <td class="text-muted">{{ $customers->firstItem() + $loop->index }}</td>
                            <td class="fw-bold">{{ $customer->full_name }}</td>
                            <td dir="ltr" class="text-end">{{ $customer->phone }}</td>
                            <td>
                                @if ($customer->national_id)
                                    <span class="small text-muted">وطني:</span>
                                    <span dir="ltr">{{ $customer->national_id }}</span>
                                @else
                                    <span class="small text-muted">جواز:</span>
                                    <span dir="ltr">{{ $customer->passport_number }}</span>
                                @endif
                            </td>
                            <td>
                                <div dir="ltr" class="text-end small">{{ $customer->driving_license_number }}</div>
                                @if ($customer->licenseIsExpired())
                                    <span class="badge text-bg-danger">منتهية <span dir="ltr">{{ $customer->driving_license_expiry->format('Y-m-d') }}</span></span>
                                @else
                                    <span class="badge text-bg-success">صالحة حتى <span dir="ltr">{{ $customer->driving_license_expiry->format('Y-m-d') }}</span></span>
                                @endif
                            </td>
                            <td>{{ $customer->address ?? '—' }}</td>
                                <td class="text-center text-nowrap">
                                {{-- زر التعديل (للكل) --}}
                                <a href="{{ route('customers.edit', $customer) }}" class="btn btn-sm btn-outline-primary" title="تعديل">
                                    <i class="bi bi-pencil"></i>
                                </a>

                                {{-- زر الحذف (للمدير بس) --}}
                                @can('admin')
                                    <form method="POST" action="{{ route('customers.destroy', $customer) }}" class="d-inline"
                                        onsubmit="return confirm('هل أنت متأكد من حذف هذا العميل؟');">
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
                            <td colspan="7" class="text-center text-muted py-5">
                                <i class="bi bi-people fs-1 d-block mb-2"></i>
                                لا يوجد عملاء مطابقون
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-3">
        {{ $customers->links() }}
    </div>
@endsection