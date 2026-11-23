@extends('layouts.app')

@section('title', 'حجز جديد')

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3 mb-0">حجز جديد</h1>
        <a href="{{ route('bookings.index') }}" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-right"></i> رجوع للقائمة
        </a>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-body p-4">
            <form method="POST" action="{{ route('bookings.store') }}" novalidate>
                @csrf

                <div class="row g-3">

                    {{-- العميل --}}
                    <div class="col-md-6">
                        <label for="customer_id" class="form-label">العميل <span class="text-danger">*</span></label>
                        <select id="customer_id" name="customer_id" class="form-select @error('customer_id') is-invalid @enderror">
                            <option value="">— اختر العميل —</option>
                            @foreach ($customers as $customer)
                                <option value="{{ $customer->id }}" @selected(old('customer_id') == $customer->id)>
                                    {{ $customer->full_name }} — {{ $customer->phone }}
                                    @if ($customer->licenseIsExpired()) (الرخصة منتهية) @endif
                                </option>
                            @endforeach
                        </select>
                        @error('customer_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    {{-- السيارة --}}
                    <div class="col-md-6">
                        <label for="car_id" class="form-label">السيارة <span class="text-danger">*</span></label>
                        <select id="car_id" name="car_id" class="form-select @error('car_id') is-invalid @enderror">
                            <option value="" data-rate="0">— اختر السيارة —</option>
                            @foreach ($cars as $car)
                                <option value="{{ $car->id }}" data-rate="{{ $car->daily_rate }}" @selected(old('car_id') == $car->id)>
                                    {{ $car->brand }} {{ $car->model }} ({{ $car->plate_number }})
                                    — {{ number_format($car->daily_rate, 2) }} {{ config('company.currency') }}/يوم
                                </option>
                            @endforeach
                        </select>
                        @error('car_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    {{-- تاريخ الاستلام --}}
                    <div class="col-md-6">
                        <label for="start_date" class="form-label">تاريخ الاستلام <span class="text-danger">*</span></label>
                        <input type="date" id="start_date" name="start_date" min="{{ today()->format('Y-m-d') }}"
                               value="{{ old('start_date', today()->format('Y-m-d')) }}"
                               class="form-control @error('start_date') is-invalid @enderror">
                        @error('start_date') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    {{-- تاريخ الإرجاع --}}
                    <div class="col-md-6">
                        <label for="end_date" class="form-label">تاريخ الإرجاع <span class="text-danger">*</span></label>
                        <input type="date" id="end_date" name="end_date"
                               value="{{ old('end_date', today()->addDay()->format('Y-m-d')) }}"
                               class="form-control @error('end_date') is-invalid @enderror">
                        @error('end_date') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    {{-- التأمين (العربون المسترد) --}}
                    <div class="col-md-6">
                        <label for="deposit_amount" class="form-label">مبلغ التأمين (يُسترجع)</label>
                        <div class="input-group has-validation">
                            <input type="number" id="deposit_amount" name="deposit_amount" min="0" step="0.01"
                                   value="{{ old('deposit_amount', 0) }}"
                                   class="form-control @error('deposit_amount') is-invalid @enderror">
                            <span class="input-group-text">{{ config('company.currency') }}</span>
                            @error('deposit_amount') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="form-text">يدفعه العميل عند الاستلام، ويُرجع له عند إرجاع السيارة سليمة. اتركه 0 لو بدون تأمين.</div>
                    </div>

                    {{-- ملخص المبلغ (يتحسب مباشرة) --}}
                    <div class="col-12">
                        <div class="alert alert-info d-flex justify-content-between align-items-center mb-0">
                            <span><i class="bi bi-calculator me-2"></i> المبلغ المتوقع:</span>
                            <strong id="total_preview">—</strong>
                        </div>
                    </div>

                    {{-- الملاحظات --}}
                    <div class="col-12">
                        <label for="notes" class="form-label">ملاحظات</label>
                        <textarea id="notes" name="notes" rows="2"
                                  class="form-control @error('notes') is-invalid @enderror">{{ old('notes') }}</textarea>
                        @error('notes') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                </div>

                <div class="mt-4 d-flex gap-2">
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-check-lg"></i> تأكيد الحجز
                    </button>
                    <a href="{{ route('bookings.index') }}" class="btn btn-light">إلغاء</a>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
<script nonce="{{ Vite::cspNonce() }}">
    // حساب المبلغ المتوقع مباشرة وانتي تختاري
    document.addEventListener('DOMContentLoaded', () => {
        const car      = document.getElementById('car_id');
        const start    = document.getElementById('start_date');
        const end      = document.getElementById('end_date');
        const preview  = document.getElementById('total_preview');
        const currency = @json(config('company.currency'));

        function updateTotal() {
            const rate = parseFloat(car.selectedOptions[0]?.dataset.rate || 0);
            const days = Math.round((new Date(end.value) - new Date(start.value)) / 86400000);

            if (!rate || !start.value || !end.value || days < 1) {
                preview.textContent = '—';
                return;
            }

            preview.textContent = days + ' يوم × ' + rate.toFixed(2) + ' = ' + (days * rate).toFixed(2) + ' ' + currency;
        }

        [car, start, end].forEach(el => el.addEventListener('change', updateTotal));
        updateTotal();
    });
</script>
@endpush