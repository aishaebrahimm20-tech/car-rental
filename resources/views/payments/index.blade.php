@extends('layouts.app')

@section('title', 'المدفوعات')

@section('content')
    @php($currency = config('company.currency'))

    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3 mb-0">سجل المدفوعات</h1>
        <div class="d-flex align-items-center gap-3 flex-wrap">
            <div class="fs-5">المجموع: <strong class="text-success">{{ number_format($total, 2) }} {{ $currency }}</strong></div>
            <div class="d-flex gap-2 no-print">
                @can('admin')
                    <a href="{{ route('export.payments', ['from' => $from, 'to' => $to]) }}" class="btn btn-outline-success">
                        <i class="bi bi-file-earmark-excel"></i> تصدير Excel
                    </a>
                @endcan
                <button type="button" onclick="window.print()" class="btn btn-outline-secondary">
                    <i class="bi bi-printer"></i> طباعة / PDF
                </button>
            </div>
        </div>
    </div>
    <div class="d-none d-print-block mb-2">الفترة: <span dir="ltr">{{ $from }}</span> ← <span dir="ltr">{{ $to }}</span></div>

    {{-- ===== الفترة ===== --}}
    <div class="card border-0 shadow-sm mb-4 no-print">
        <div class="card-body">
            <form method="GET" action="{{ route('payments.index') }}" class="row g-2 align-items-end">
                <div class="col-md-4">
                    <label for="from" class="form-label">من تاريخ</label>
                    <input type="date" id="from" name="from" value="{{ $from }}" class="form-control">
                </div>
                <div class="col-md-4">
                    <label for="to" class="form-label">إلى تاريخ</label>
                    <input type="date" id="to" name="to" value="{{ $to }}" class="form-control @error('to') is-invalid @enderror">
                    @error('to') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-md-4">
                    <button type="submit" class="btn btn-primary w-100"><i class="bi bi-funnel"></i> عرض</button>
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
                        <th>التاريخ</th>
                        <th>الحجز</th>
                        <th>العميل</th>
                        <th>المبلغ</th>
                        <th>الطريقة</th>
                        <th>استلمها</th>
                        <th>ملاحظات</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($payments as $payment)
                        <tr>
                            <td dir="ltr" style="text-align: right;">{{ $payment->paid_at->format('Y-m-d') }}</td>
                            <td><a href="{{ route('bookings.show', $payment->booking) }}">#{{ $payment->booking_id }}</a></td>
                            <td>{{ $payment->booking->customer->full_name }}</td>
                            <td class="fw-bold">{{ number_format($payment->amount, 2) }} {{ $currency }}</td>
                            <td>{{ $payment->method->label() }}</td>
                            <td class="small text-muted">{{ $payment->user->name }}</td>
                            <td class="small">{{ $payment->notes ?? '—' }}</td>
                            <td class="text-end">
                                <a href="{{ route('bookings.payments.receipt', [$payment->booking_id, $payment]) }}" target="_blank"
                                   class="btn btn-sm btn-outline-primary" title="طباعة الإيصال" aria-label="طباعة إيصال الدفعة">
                                    <i class="bi bi-receipt"></i>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center text-muted py-5">
                                <i class="bi bi-cash-coin fs-1 d-block mb-2"></i>
                                لا توجد دفعات في هذه الفترة
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-3">
        {{ $payments->links() }}
    </div>
@endsection