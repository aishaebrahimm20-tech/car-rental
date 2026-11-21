<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>عقد تأجير رقم {{ $number }} | {{ config('company.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        /* حجم الورقة وهوامشها عند الطباعة */
        @page { size: A4; margin: 12mm; }

        body { background: #e9ecef; }
        .contract { max-width: 210mm; margin: 20px auto; background: #fff; padding: 14mm; }
        .contract h2 {
            font-size: 1rem; font-weight: 700;
            background: #f1f3f5; padding: 6px 10px; border-radius: 4px;
            margin: 16px 0 8px;
        }
        .contract table { margin-bottom: 0; }
        .contract td { padding: 4px 8px; }
        .contract .label { width: 35%; color: #6c757d; }
        .signature-line { height: 60px; border-bottom: 1px dashed #999; }

        /* عند الطباعة: نخفوا الأزرار والخلفية */
        @media print {
            body { background: #fff; }
            .no-print { display: none !important; }
            .contract { margin: 0; padding: 0; max-width: none; box-shadow: none !important; }
        }
    </style>
</head>
<body>

    {{-- أزرار (ما تظهرش في الطباعة) --}}
    <div class="no-print text-center my-3 d-flex justify-content-center gap-2">
        <button type="button" onclick="window.print()" class="btn btn-primary">
            <i class="bi bi-printer"></i> طباعة
        </button>
        <a href="{{ route('bookings.show', $booking) }}" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-right"></i> رجوع للحجز
        </a>
    </div>

    <div class="contract shadow-sm">

        {{-- ===== الترويسة ===== --}}
        <div class="d-flex justify-content-between align-items-start border-bottom border-2 pb-3 mb-2">
            <div>
                <div class="h4 fw-bold mb-1">{{ config('company.name') }}</div>
                @if (config('company.address'))
                    <div class="small text-muted">{{ config('company.address') }}</div>
                @endif
                @if (config('company.phone'))
                    <div class="small text-muted">هاتف: <span dir="ltr">{{ config('company.phone') }}</span></div>
                @endif
            </div>
            <div class="text-start">
                <div class="h5 fw-bold mb-1">عقد تأجير سيارة</div>
                <div class="small">رقم العقد: <strong dir="ltr">{{ $number }}</strong></div>
                <div class="small">تاريخ التحرير: <span dir="ltr">{{ $booking->created_at->format('Y-m-d') }}</span></div>
            </div>
        </div>

        {{-- ===== الطرف الأول ===== --}}
        <h2>الطرف الأول (المؤجر)</h2>
        <table class="table table-bordered table-sm">
            <tr><td class="label">الاسم</td><td>{{ config('company.name') }}</td></tr>
            <tr><td class="label">العنوان</td><td>{{ config('company.address') ?: '—' }}</td></tr>
        </table>

        {{-- ===== الطرف الثاني ===== --}}
        @php($customer = $booking->customer)
        <h2>الطرف الثاني (المستأجر)</h2>
        <table class="table table-bordered table-sm">
            <tr><td class="label">الاسم الكامل</td><td class="fw-bold">{{ $customer->full_name }}</td></tr>
            <tr>
                <td class="label">{{ $customer->national_id ? 'الرقم الوطني' : 'رقم جواز السفر' }}</td>
                <td dir="ltr" style="text-align: right;">{{ $customer->national_id ?? $customer->passport_number }}</td>
            </tr>
            <tr>
                <td class="label">رخصة القيادة</td>
                <td>
                    <span dir="ltr">{{ $customer->driving_license_number }}</span>
                    — صالحة حتى <span dir="ltr">{{ $customer->driving_license_expiry->format('Y-m-d') }}</span>
                </td>
            </tr>
            <tr><td class="label">الهاتف</td><td dir="ltr" style="text-align: right;">{{ $customer->phone }}</td></tr>
            <tr><td class="label">العنوان</td><td>{{ $customer->address ?? '—' }}</td></tr>
        </table>

        {{-- ===== السيارة ===== --}}
        @php($car = $booking->car)
        <h2>بيانات السيارة</h2>
        <table class="table table-bordered table-sm">
            <tr><td class="label">السيارة</td><td class="fw-bold">{{ $car->brand }} {{ $car->model }} — {{ $car->year }}</td></tr>
            <tr><td class="label">رقم اللوحة</td><td dir="ltr" style="text-align: right;">{{ $car->plate_number }}</td></tr>
            <tr><td class="label">اللون</td><td>{{ $car->color ?? '—' }}</td></tr>
            <tr>
                <td class="label">العداد عند التسليم</td>
                <td>
                    @if ($booking->pickup_mileage !== null)
                        {{ number_format($booking->pickup_mileage) }} كم
                    @else
                        ________________ كم
                    @endif
                </td>
            </tr>
        </table>

        {{-- ===== المدة والمبالغ ===== --}}
        @php($currency = config('company.currency'))
        <h2>مدة الإيجار والمبالغ</h2>
        <table class="table table-bordered table-sm">
            <tr>
                <td class="label">مدة الإيجار</td>
                <td>
                    من <span dir="ltr">{{ $booking->start_date->format('Y-m-d') }}</span>
                    إلى <span dir="ltr">{{ $booking->end_date->format('Y-m-d') }}</span>
                    (<strong>{{ $booking->days }}</strong> يوم)
                </td>
            </tr>
            <tr><td class="label">سعر اليوم</td><td>{{ number_format($booking->daily_rate, 2) }} {{ $currency }}</td></tr>
            <tr><td class="label">المبلغ الإجمالي</td><td class="fw-bold">{{ number_format($booking->total_amount, 2) }} {{ $currency }}</td></tr>
            <tr><td class="label">المدفوع</td><td>{{ number_format($booking->paidAmount(), 2) }} {{ $currency }}</td></tr>
            <tr><td class="label">المتبقي</td><td class="fw-bold">{{ number_format($booking->remainingAmount(), 2) }} {{ $currency }}</td></tr>
        </table>

        {{-- ===== الشروط ===== --}}
        <h2>شروط العقد</h2>
        <ol class="small mb-0">
            @foreach ($terms as $term)
                <li class="mb-1">{{ $term }}</li>
            @endforeach
        </ol>

        {{-- ===== التوقيعات ===== --}}
        <div class="row mt-5 text-center">
            <div class="col-6">
                <div class="fw-bold">الطرف الأول (المؤجر)</div>
                <div class="signature-line mx-4"></div>
                <div class="small text-muted mt-1">التوقيع والختم</div>
            </div>
            <div class="col-6">
                <div class="fw-bold">الطرف الثاني (المستأجر)</div>
                <div class="signature-line mx-4"></div>
                <div class="small text-muted mt-1">{{ $customer->full_name }}</div>
            </div>
        </div>

        <div class="text-center small text-muted mt-4 border-top pt-2">
            حُرر هذا العقد من نسختين، بيد كل طرف نسخة للعمل بموجبها.
            — أعدّه: {{ $booking->user->name }}
        </div>

    </div>

</body>
</html>