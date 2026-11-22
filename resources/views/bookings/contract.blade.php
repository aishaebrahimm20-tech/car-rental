<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>عقد تأجير رقم {{ $number }} | {{ config('company.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        /* ورقة A4 بالطول دايمًا، وهوامش ثابتة */
        @page { size: A4 portrait; margin: 10mm; }

        body { background: #e9ecef; }

        /* الورقة على الشاشة نفس مقاس A4 بالضبط (210 × 297 مم) */
        .sheet {
            width: 210mm; min-height: 297mm; margin: 16px auto; padding: 10mm;
            background: #fff; box-shadow: 0 2px 12px rgba(0, 0, 0, .12);
            font-size: 12px; line-height: 1.55; color: #212529;
        }

        /* الترويسة */
        .doc-head { display: flex; justify-content: space-between; align-items: flex-start;
                    border-bottom: 3px solid #0a58ca; padding-bottom: 8px; margin-bottom: 10px; }
        .doc-head .company { font-size: 19px; font-weight: 700; color: #0a58ca; }
        .doc-head .title { font-size: 17px; font-weight: 700; text-align: left; }
        .doc-head .muted { color: #6c757d; font-size: 11px; }

        /* عناوين الأقسام */
        .sec-title { font-size: 12.5px; font-weight: 700; color: #0a58ca;
                     border-bottom: 1px solid #dee2e6; padding-bottom: 2px; margin: 0 0 4px; }

        /* عمودين جنب بعض */
        .two-col { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-bottom: 10px; }
        .box { border: 1px solid #dee2e6; border-radius: 6px; padding: 6px 8px; }

        /* سطور البيانات: العنوان والقيمة */
        .kv { display: grid; grid-template-columns: 34% 1fr; row-gap: 1px; }
        .kv .k { color: #6c757d; }
        .kv .v { font-weight: 600; }

        /* شريط المبالغ */
        .money { display: grid; grid-template-columns: repeat(5, 1fr); border: 1px solid #dee2e6;
                 border-radius: 6px; overflow: hidden; margin-bottom: 10px; text-align: center; }
        .money > div { padding: 5px 4px; border-inline-start: 1px solid #dee2e6; }
        .money > div:first-child { border-inline-start: 0; }
        .money .k { color: #6c757d; font-size: 10.5px; }
        .money .v { font-weight: 700; font-size: 13px; }
        .money .total { background: #e7f1ff; }
        .money .due { background: #fff3cd; }

        /* حالة السيارة عند التسليم والإرجاع */
        .cond { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
        .cond th, .cond td { border: 1px solid #dee2e6; padding: 4px 6px; text-align: center; }
        .cond th { background: #f8f9fa; font-weight: 600; }
        .cond td:first-child, .cond th:first-child { text-align: right; width: 22%; }
        .blank { display: inline-block; min-width: 90px; border-bottom: 1px dotted #999; }

        /* البنود */
        .terms { margin: 0 0 8px; padding-inline-start: 18px; font-size: 11px; }
        .terms li { margin-bottom: 2px; }
        .ack { background: #f8f9fa; border-radius: 6px; padding: 5px 8px; font-size: 11px; margin-bottom: 12px; }

        /* التوقيعات */
        .signs { display: grid; grid-template-columns: 1fr 1fr; gap: 24px; break-inside: avoid; }
        .signs .line { height: 38px; border-bottom: 1px solid #6c757d; margin: 4px 10px 3px; }
        .signs .center { text-align: center; }

        .doc-foot { margin-top: 10px; border-top: 1px solid #dee2e6; padding-top: 5px;
                    display: flex; justify-content: space-between; color: #6c757d; font-size: 10px; }

        /* عند الطباعة: الورقة بس، من غير خلفية ولا ظل ولا أزرار */
        @media print {
            body { background: #fff; }
            .no-print { display: none !important; }
            .sheet { width: auto; min-height: 0; margin: 0; padding: 0; box-shadow: none; }
            .money .total, .money .due, .cond th, .ack { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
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

    @php($customer = $booking->customer)
    @php($car = $booking->car)
    @php($currency = config('company.currency'))

    <div class="sheet">

        {{-- ===== الترويسة ===== --}}
        <div class="doc-head">
            <div class="d-flex align-items-center gap-3">
                @if (config('company.logo'))
                    <img src="{{ asset('storage/'.config('company.logo')) }}" alt=""
                         style="height: 60px; max-width: 120px; object-fit: contain;">
                @endif
                <div>
                <div class="company">{{ config('company.name') }}</div>
                @if (config('company.address'))
                    <div class="muted">{{ config('company.address') }}</div>
                @endif
                @if (config('company.phone'))
                    <div class="muted">هاتف: <span dir="ltr">{{ config('company.phone') }}</span></div>
                @endif
                </div>
            </div>
            <div class="title">
                عقد تأجير سيارة
                <div class="muted">رقم العقد: <strong dir="ltr">{{ $number }}</strong></div>
                <div class="muted">تاريخ التحرير: <span dir="ltr">{{ $booking->created_at->format('Y-m-d') }}</span></div>
            </div>
        </div>

        {{-- ===== الطرفان ===== --}}
        <div class="two-col">
            <div class="box">
                <div class="sec-title">الطرف الأول (المؤجر)</div>
                <div class="kv">
                    <div class="k">الاسم</div><div class="v">{{ config('company.name') }}</div>
                    <div class="k">العنوان</div><div class="v">{{ config('company.address') ?: '—' }}</div>
                    <div class="k">الهاتف</div><div class="v" dir="ltr" style="text-align: right;">{{ config('company.phone') ?: '—' }}</div>
                </div>
            </div>
            <div class="box">
                <div class="sec-title">الطرف الثاني (المستأجر)</div>
                <div class="kv">
                    <div class="k">الاسم الكامل</div><div class="v">{{ $customer->full_name }}</div>
                    <div class="k">{{ $customer->national_id ? 'الرقم الوطني' : 'جواز السفر' }}</div>
                    <div class="v" dir="ltr" style="text-align: right;">{{ $customer->national_id ?? $customer->passport_number }}</div>
                    <div class="k">رخصة القيادة</div>
                    <div class="v"><span dir="ltr">{{ $customer->driving_license_number }}</span>
                        <span class="text-muted fw-normal">(حتى <span dir="ltr">{{ $customer->driving_license_expiry->format('Y-m-d') }}</span>)</span></div>
                    <div class="k">الهاتف</div><div class="v" dir="ltr" style="text-align: right;">{{ $customer->phone }}</div>
                    <div class="k">العنوان</div><div class="v">{{ $customer->address ?? '—' }}</div>
                </div>
            </div>
        </div>

        {{-- ===== السيارة والمدة ===== --}}
        <div class="two-col">
            <div class="box">
                <div class="sec-title">بيانات السيارة</div>
                <div class="kv">
                    <div class="k">السيارة</div><div class="v">{{ $car->brand }} {{ $car->model }} — {{ $car->year }}</div>
                    <div class="k">رقم اللوحة</div><div class="v" dir="ltr" style="text-align: right;">{{ $car->plate_number }}</div>
                    <div class="k">اللون</div><div class="v">{{ $car->color ?? '—' }}</div>
                </div>
            </div>
            <div class="box">
                <div class="sec-title">مدة الإيجار</div>
                <div class="kv">
                    <div class="k">من تاريخ</div><div class="v" dir="ltr" style="text-align: right;">{{ $booking->start_date->format('Y-m-d') }}</div>
                    <div class="k">إلى تاريخ</div><div class="v" dir="ltr" style="text-align: right;">{{ $booking->end_date->format('Y-m-d') }}</div>
                    <div class="k">عدد الأيام</div><div class="v">{{ $booking->days }} يوم</div>
                </div>
            </div>
        </div>

        {{-- ===== المبالغ ===== --}}
        <div class="money">
            <div><div class="k">سعر اليوم</div><div class="v">{{ number_format($booking->daily_rate, 2) }} {{ $currency }}</div></div>
            <div><div class="k">التأمين (يُسترجع)</div><div class="v">{{ number_format((float) $booking->deposit_amount, 2) }} {{ $currency }}</div></div>
            <div class="total"><div class="k">المبلغ الإجمالي</div><div class="v">{{ number_format($booking->total_amount, 2) }} {{ $currency }}</div></div>
            <div><div class="k">المدفوع</div><div class="v">{{ number_format($booking->paidAmount(), 2) }} {{ $currency }}</div></div>
            <div class="due"><div class="k">المتبقي</div><div class="v">{{ number_format($booking->remainingAmount(), 2) }} {{ $currency }}</div></div>
        </div>

        {{-- ===== حالة السيارة عند التسليم والإرجاع ===== --}}
        <div class="sec-title">حالة السيارة</div>
        <table class="cond">
            <tr><th></th><th>عند التسليم</th><th>عند الإرجاع</th></tr>
            <tr>
                <td>قراءة العداد (كم)</td>
                <td>{!! $booking->pickup_mileage !== null ? number_format($booking->pickup_mileage) : '<span class="blank"></span>' !!}</td>
                <td>{!! $booking->return_mileage !== null ? number_format($booking->return_mileage) : '<span class="blank"></span>' !!}</td>
            </tr>
            @php($checks = [
                $booking->inspection(\App\Enums\InspectionType::Pickup),
                $booking->inspection(\App\Enums\InspectionType::Return),
            ])
            <tr>
                <td>مستوى الوقود</td>
                @foreach ($checks as $check)
                    <td>
                        @if ($check && $check->fuel_level === 0)
                            ☑ فارغ
                        @else
                            @foreach ([1 => '¼', 2 => '½', 3 => '¾', 4 => 'ممتلئ'] as $level => $label)
                                {{ $check && $check->fuel_level === $level ? '☑' : '☐' }} {{ $label }}@unless ($loop->last) &nbsp; @endunless
                            @endforeach
                        @endif
                    </td>
                @endforeach
            </tr>
            <tr>
                <td>ملاحظات (خدوش، أضرار)</td>
                @foreach ($checks as $check)
                    <td style="text-align: right;">
                        @if ($check)
                            {{ \Illuminate\Support\Str::limit($check->notes ?: 'لا توجد ملاحظات', 90) }}
                            <span class="muted" style="color: #6c757d;">(فحص مصوّر)</span>
                        @else
                            <span class="blank" style="min-width: 95%;"></span>
                        @endif
                    </td>
                @endforeach
            </tr>
        </table>

        {{-- ===== الشروط ===== --}}
        <div class="sec-title">شروط العقد</div>
        <ol class="terms">
            @foreach ($terms as $term)
                <li>{{ $term }}</li>
            @endforeach
        </ol>

        <div class="ack">
            يُقرّ المستأجر بأنه اطّلع على شروط هذا العقد ووافق عليها، وأنه استلم السيارة بالحالة المبيّنة أعلاه.
        </div>

        {{-- ===== التوقيعات ===== --}}
        <div class="signs">
            <div class="center">
                <div class="fw-bold">الطرف الأول (المؤجر)</div>
                <div class="line"></div>
                <div class="text-muted">التوقيع والختم</div>
            </div>
            <div class="center">
                <div class="fw-bold">الطرف الثاني (المستأجر)</div>
                <div class="line"></div>
                <div class="text-muted">{{ $customer->full_name }}</div>
            </div>
        </div>

        <div class="doc-foot">
            <span>حُرر هذا العقد من نسختين، بيد كل طرف نسخة للعمل بموجبها.</span>
            <span>أعدّه: {{ $booking->user->name }}</span>
        </div>

    </div>

</body>
</html>
