<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>تقرير فحص السيارة - الحجز #{{ $booking->id }} | {{ config('company.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        @page { size: A4 portrait; margin: 10mm; }
        body { background: #e9ecef; }

        .sheet {
            width: 210mm; min-height: 297mm; margin: 16px auto; padding: 10mm;
            background: #fff; box-shadow: 0 2px 12px rgba(0, 0, 0, .12);
            font-size: 12px; line-height: 1.55; color: #212529;
        }

        .doc-head { display: flex; justify-content: space-between; align-items: flex-start;
                    border-bottom: 3px solid #0a58ca; padding-bottom: 8px; margin-bottom: 10px; }
        .doc-head .company { font-size: 19px; font-weight: 700; color: #0a58ca; }
        .doc-head .title { font-size: 17px; font-weight: 700; text-align: left; }
        .muted { color: #6c757d; font-size: 11px; }

        .sec-title { font-size: 12.5px; font-weight: 700; color: #0a58ca;
                     border-bottom: 1px solid #dee2e6; padding-bottom: 2px; margin: 12px 0 6px; }

        .two-col { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; }
        .box { border: 1px solid #dee2e6; border-radius: 6px; padding: 6px 8px; }
        .kv { display: grid; grid-template-columns: 34% 1fr; row-gap: 1px; }
        .kv .k { color: #6c757d; }
        .kv .v { font-weight: 600; }

        /* جدول المقارنة */
        .cmp { width: 100%; border-collapse: collapse; }
        .cmp th, .cmp td { border: 1px solid #dee2e6; padding: 4px 6px; vertical-align: top; }
        .cmp th { background: #f8f9fa; font-weight: 600; text-align: center; }
        .cmp td:first-child { width: 26%; color: #495057; }
        .cmp td:not(:first-child) { width: 37%; }
        .ok { color: #198754; font-weight: 600; }
        .bad { color: #dc3545; font-weight: 700; }
        .cmp tr.diff td { background: #fff3cd; }

        /* مقياس الوقود */
        .fuel { display: inline-flex; gap: 2px; vertical-align: middle; margin-inline-start: 6px; }
        .fuel span { width: 14px; height: 8px; border: 1px solid #0a58ca; border-radius: 2px; }
        .fuel span.on { background: #0a58ca; }

        /* الصور جنب بعض */
        .photo-row { display: grid; grid-template-columns: 18% 1fr 1fr; gap: 6px; align-items: start;
                     margin-bottom: 6px; break-inside: avoid; }
        .photo-row .lbl { font-weight: 600; padding-top: 4px; }
        .photo-box { border: 1px solid #dee2e6; border-radius: 6px; height: 52mm; display: flex;
                     align-items: center; justify-content: center; overflow: hidden; background: #f8f9fa; }
        .photo-box img { width: 100%; height: 100%; object-fit: cover; }
        .photo-head { display: grid; grid-template-columns: 18% 1fr 1fr; gap: 6px; text-align: center;
                      font-weight: 700; margin-bottom: 4px; }
        .extras { display: grid; grid-template-columns: repeat(4, 1fr); gap: 6px; }
        .extras .photo-box { height: 34mm; }
        .extras-block { break-inside: avoid; margin-bottom: 8px; }

        .signs { display: grid; grid-template-columns: 1fr 1fr; gap: 24px; margin-top: 14px; break-inside: avoid; }
        .signs .line { height: 34px; border-bottom: 1px solid #6c757d; margin: 4px 10px 3px; }
        .signs .center { text-align: center; }

        .doc-foot { margin-top: 10px; border-top: 1px solid #dee2e6; padding-top: 5px;
                    display: flex; justify-content: space-between; color: #6c757d; font-size: 10px; }

        @media print {
            body { background: #fff; }
            .no-print { display: none !important; }
            .sheet { width: auto; min-height: 0; margin: 0; padding: 0; box-shadow: none; }
            .cmp th, .cmp tr.diff td, .fuel span.on, .photo-box { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
            a { color: inherit; text-decoration: none; }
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
        $car = $booking->car;
        $customer = $booking->customer;
        $checks = ['pickup' => $pickup, 'return' => $return];

        // مقياس الوقود الصغير
        $gauge = function ($inspection) {
            if (! $inspection) {
                return '<span class="muted">—</span>';
            }
            $bars = '';
            for ($i = 1; $i <= 4; $i++) {
                $bars .= '<span class="'.($i <= $inspection->fuel_level ? 'on' : '').'"></span>';
            }

            return e($inspection->fuelLabel()).' <span class="fuel">'.$bars.'</span>';
        };
    @endphp

    <div class="sheet">

        {{-- ===== الترويسة ===== --}}
        <div class="doc-head">
            <div class="d-flex align-items-center gap-3">
                @if (config('company.logo'))
                    <img src="{{ asset('storage/'.config('company.logo')) }}" alt=""
                         style="height: 56px; max-width: 120px; object-fit: contain;">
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
            <div class="text-start">
                <div class="title">تقرير فحص السيارة</div>
                <div class="muted">الحجز رقم <strong>#{{ $booking->id }}</strong></div>
                <div class="muted">تاريخ الطباعة: <span dir="ltr">{{ now()->format('Y-m-d H:i') }}</span></div>
            </div>
        </div>

        {{-- ===== السيارة والعميل ===== --}}
        <div class="two-col">
            <div class="box">
                <div class="sec-title" style="margin-top: 0;">السيارة</div>
                <div class="kv">
                    <div class="k">السيارة</div><div class="v">{{ $car->brand }} {{ $car->model }} ({{ $car->year }})</div>
                    <div class="k">رقم اللوحة</div><div class="v" dir="ltr" style="text-align: right;">{{ $car->plate_number }}</div>
                    <div class="k">اللون</div><div class="v">{{ $car->color ?: '—' }}</div>
                </div>
            </div>
            <div class="box">
                <div class="sec-title" style="margin-top: 0;">العميل والفترة</div>
                <div class="kv">
                    <div class="k">العميل</div><div class="v">{{ $customer->full_name }}</div>
                    <div class="k">الهاتف</div><div class="v" dir="ltr" style="text-align: right;">{{ $customer->phone }}</div>
                    <div class="k">الفترة</div>
                    <div class="v"><span dir="ltr">{{ $booking->start_date->format('Y-m-d') }}</span> ← <span dir="ltr">{{ $booking->end_date->format('Y-m-d') }}</span></div>
                </div>
            </div>
        </div>

        {{-- ===== جدول المقارنة ===== --}}
        <div class="sec-title">المقارنة</div>
        <table class="cmp">
            <tr><th>البند</th><th>عند التسليم</th><th>عند الإرجاع</th></tr>
            <tr>
                <td>وقت الفحص</td>
                @foreach ($checks as $check)
                    <td dir="ltr" style="text-align: right;">{{ $check?->created_at->format('Y-m-d H:i') ?? '—' }}</td>
                @endforeach
            </tr>
            <tr>
                <td>الموظف</td>
                @foreach ($checks as $check)
                    <td>{{ $check?->user->name ?? '—' }}</td>
                @endforeach
            </tr>
            <tr>
                <td>قراءة العداد</td>
                <td>{{ $booking->pickup_mileage !== null ? number_format($booking->pickup_mileage).' كم' : '—' }}</td>
                <td>
                    @if ($booking->return_mileage !== null)
                        {{ number_format($booking->return_mileage) }} كم
                        <span class="muted">(قطعت {{ number_format($booking->return_mileage - $booking->pickup_mileage) }} كم)</span>
                    @else
                        —
                    @endif
                </td>
            </tr>
            <tr class="{{ $pickup && $return && $return->fuel_level < $pickup->fuel_level ? 'diff' : '' }}">
                <td>مستوى الوقود</td>
                <td>{!! $gauge($pickup) !!}</td>
                <td>{!! $gauge($return) !!}</td>
            </tr>
            @foreach (\App\Models\Inspection::CHECKLIST as $key => $label)
                {{-- السطر يتلوّن أصفر لو البند كان سليم عند التسليم وولّى فيه مشكلة عند الإرجاع --}}
                <tr class="{{ $pickup && $return && $pickup->isOk($key) && ! $return->isOk($key) ? 'diff' : '' }}">
                    <td>{{ $label }}</td>
                    @foreach ($checks as $check)
                        <td>
                            @if (! $check)
                                <span class="muted">—</span>
                            @elseif ($check->isOk($key))
                                <span class="ok">✔ سليم</span>
                            @else
                                <span class="bad">✘ فيه مشكلة</span>
                            @endif
                        </td>
                    @endforeach
                </tr>
            @endforeach
            <tr>
                <td>الأضرار والملاحظات</td>
                @foreach ($checks as $check)
                    <td>{{ $check ? ($check->notes ?: 'لا توجد') : '—' }}</td>
                @endforeach
            </tr>
        </table>
        @if ($pickup && $return)
            <div class="muted mt-1">السطور الصفراء: تغيّرت حالتها بين التسليم والإرجاع.</div>
        @endif

        {{-- ===== الصور جنب بعض ===== --}}
        <div class="sec-title">الصور</div>
        <div class="photo-head"><div></div><div>عند التسليم</div><div>عند الإرجاع</div></div>
        @foreach (\App\Models\InspectionPhoto::POSITIONS as $position => $label)
            @php($pair = [$pickup?->photoAt($position), $return?->photoAt($position)])
            @continue(! $pair[0] && ! $pair[1])
            <div class="photo-row">
                <div class="lbl">{{ $label }}</div>
                @foreach ($pair as $photo)
                    <div class="photo-box">
                        @if ($photo)
                            <a href="{{ $photo->url() }}" target="_blank" class="w-100 h-100">
                                <img src="{{ $photo->url() }}" alt="{{ $label }}">
                            </a>
                        @else
                            <span class="muted">لا توجد صورة</span>
                        @endif
                    </div>
                @endforeach
            </div>
        @endforeach

        {{-- الصور الإضافية --}}
        @foreach ($checks as $key => $check)
            @if ($check && $check->extraPhotos()->isNotEmpty())
                <div class="extras-block">
                    <div class="fw-bold my-1">صور إضافية — {{ $key === 'pickup' ? 'عند التسليم' : 'عند الإرجاع' }}</div>
                    <div class="extras">
                        @foreach ($check->extraPhotos() as $photo)
                            <div class="photo-box">
                                <a href="{{ $photo->url() }}" target="_blank" class="w-100 h-100">
                                    <img src="{{ $photo->url() }}" alt="صورة إضافية">
                                </a>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        @endforeach

        {{-- ===== التوقيعات ===== --}}
        <div class="signs">
            <div class="center">
                <div>توقيع المستأجر</div>
                <div class="line"></div>
                <div class="muted">{{ $customer->full_name }}</div>
            </div>
            <div class="center">
                <div>توقيع الموظف</div>
                <div class="line"></div>
                <div class="muted">{{ config('company.name') }}</div>
            </div>
        </div>

        <div class="doc-foot">
            <span>أقرّ المستأجر بأن حالة السيارة الموضّحة أعلاه صحيحة.</span>
            <span>الحجز #{{ $booking->id }}</span>
        </div>
    </div>
</body>
</html>
