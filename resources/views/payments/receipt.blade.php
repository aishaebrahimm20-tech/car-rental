<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>إيصال {{ $number }} | {{ config('company.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        /* ورقة A4 فيها نسختين من الإيصال، بينهم خط قص */
        @page { size: A4 portrait; margin: 8mm; }
        body { background: #e9ecef; }

        .page { width: 210mm; margin: 16px auto; padding: 8mm; background: #fff;
                box-shadow: 0 2px 12px rgba(0, 0, 0, .12); }

        .receipt { height: 130mm; border: 1.5px solid #0a58ca; border-radius: 8px; padding: 6mm 7mm;
                   font-size: 12.5px; line-height: 1.6; color: #212529; position: relative;
                   display: flex; flex-direction: column; break-inside: avoid; }

        .cut { border-top: 1.5px dashed #adb5bd; margin: 6mm 0; position: relative; text-align: center; }
        .cut span { position: relative; top: -10px; background: #fff; padding: 0 8px; color: #6c757d; font-size: 11px; }

        .r-head { display: flex; justify-content: space-between; align-items: flex-start;
                  border-bottom: 2px solid #0a58ca; padding-bottom: 6px; margin-bottom: 8px; }
        .r-head .company { font-size: 17px; font-weight: 700; color: #0a58ca; }
        .r-head .title { font-size: 18px; font-weight: 700; text-align: center; }
        .muted { color: #6c757d; font-size: 11px; }
        .copy-tag { font-size: 10.5px; border: 1px solid #0a58ca; color: #0a58ca; border-radius: 10px;
                    padding: 0 8px; display: inline-block; }

        .amount { display: flex; align-items: center; gap: 10px; margin: 6px 0 8px; }
        .amount .num { border: 2px solid #212529; border-radius: 6px; padding: 4px 14px;
                       font-size: 20px; font-weight: 700; white-space: nowrap; }
        .amount .words { flex: 1; background: #f8f9fa; border-radius: 6px; padding: 6px 10px; font-weight: 600; }

        .line { display: grid; grid-template-columns: 24% 1fr; padding: 2px 0; border-bottom: 1px dotted #dee2e6; }
        .line .k { color: #6c757d; }
        .line .v { font-weight: 600; }

        .totals { display: grid; grid-template-columns: repeat(3, 1fr); text-align: center;
                  border: 1px solid #dee2e6; border-radius: 6px; margin-top: 8px; overflow: hidden; }
        .totals > div { padding: 4px; border-inline-start: 1px solid #dee2e6; }
        .totals > div:first-child { border-inline-start: 0; }
        .totals .k { color: #6c757d; font-size: 10.5px; }
        .totals .v { font-weight: 700; }
        .totals .due { background: #fff3cd; }

        .signs { display: grid; grid-template-columns: 1fr 1fr; gap: 30px; margin-top: auto; text-align: center; }
        .signs .sline { height: 30px; border-bottom: 1px solid #6c757d; margin: 2px 14px 2px; }

        @media print {
            body { background: #fff; }
            .no-print { display: none !important; }
            .page { width: auto; margin: 0; padding: 0; box-shadow: none; }
            .amount .words, .totals .due { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        }
    </style>
</head>
<body>

    <div class="no-print text-center my-3 d-flex justify-content-center gap-2">
        <button type="button" onclick="window.print()" class="btn btn-primary">
            <i class="bi bi-printer"></i> طباعة
        </button>
        <a href="{{ route('bookings.show', $booking) }}" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-right"></i> رجوع للحجز
        </a>
    </div>

    @php
        $currency = config('company.currency');
        $car = $booking->car;
        $copies = ['نسخة العميل', 'نسخة الشركة'];
    @endphp

    <div class="page">
        @foreach ($copies as $copy)
            <div class="receipt">
                {{-- الترويسة --}}
                <div class="r-head">
                    <div class="d-flex align-items-center gap-2">
                        @if (config('company.logo'))
                            <img src="{{ asset('storage/'.config('company.logo')) }}" alt=""
                                 style="height: 48px; max-width: 100px; object-fit: contain;">
                        @endif
                        <div>
                            <div class="company">{{ config('company.name') }}</div>
                            @if (config('company.phone'))
                                <div class="muted">هاتف: <span dir="ltr">{{ config('company.phone') }}</span></div>
                            @endif
                        </div>
                    </div>
                    <div class="title">
                        إيصال استلام مبلغ
                        <div><span class="copy-tag">{{ $copy }}</span></div>
                    </div>
                    <div class="text-start">
                        <div>رقم: <strong dir="ltr">{{ $number }}</strong></div>
                        <div>التاريخ: <strong dir="ltr">{{ $payment->paid_at->format('Y-m-d') }}</strong></div>
                    </div>
                </div>

                {{-- المبلغ رقمًا وكتابة --}}
                <div class="line"><div class="k">استلمنا من السيد/ة</div><div class="v">{{ $booking->customer->full_name }}</div></div>
                <div class="amount">
                    <div class="num">{{ number_format((float) $payment->amount, 2) }} {{ $currency }}</div>
                    <div class="words">{{ $amountWords }}</div>
                </div>

                <div class="line"><div class="k">طريقة الدفع</div><div class="v">{{ $payment->method->label() }}</div></div>
                <div class="line">
                    <div class="k">وذلك عن</div>
                    <div class="v">
                        إيجار سيارة {{ $car->brand }} {{ $car->model }}
                        (<span dir="ltr">{{ $car->plate_number }}</span>)
                        — حجز رقم #{{ $booking->id }}
                        من <span dir="ltr">{{ $booking->start_date->format('Y-m-d') }}</span>
                        إلى <span dir="ltr">{{ $booking->end_date->format('Y-m-d') }}</span>
                    </div>
                </div>
                @if ($payment->notes)
                    <div class="line"><div class="k">ملاحظات</div><div class="v">{{ $payment->notes }}</div></div>
                @endif

                {{-- وضع الحساب بعد هذي الدفعة --}}
                <div class="totals">
                    <div><div class="k">إجمالي الحجز</div><div class="v">{{ number_format((float) $booking->total_amount, 2) }} {{ $currency }}</div></div>
                    <div><div class="k">المدفوع حتى الآن</div><div class="v">{{ number_format($paidToDate, 2) }} {{ $currency }}</div></div>
                    <div class="due"><div class="k">المتبقي</div><div class="v">{{ number_format($remaining, 2) }} {{ $currency }}</div></div>
                </div>

                {{-- التوقيعات --}}
                <div class="signs">
                    <div>
                        <div>المستلم</div>
                        <div class="sline"></div>
                        <div class="muted">{{ $payment->user->name }}</div>
                    </div>
                    <div>
                        <div>الدافع</div>
                        <div class="sline"></div>
                        <div class="muted">{{ $booking->customer->full_name }}</div>
                    </div>
                </div>
            </div>

            @if ($loop->first)
                <div class="cut"><span>✂ قص هنا</span></div>
            @endif
        @endforeach
    </div>
</body>
</html>
