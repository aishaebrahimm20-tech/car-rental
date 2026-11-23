@extends('layouts.app')

@section('title', 'الحجز #' . $booking->id)

@section('content')
    @php($pickupCheck = $booking->inspection(\App\Enums\InspectionType::Pickup))
    @php($returnCheck = $booking->inspection(\App\Enums\InspectionType::Return))
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3 mb-0">
            الحجز #{{ $booking->id }}
            <span class="badge text-bg-{{ $booking->status->color() }} fs-6 align-middle">{{ $booking->status->label() }}</span>
        </h1>
                <div class="d-flex gap-2">
            @unless ($booking->isCancelled())
                <a href="{{ route('bookings.contract', $booking) }}" target="_blank" class="btn btn-outline-primary">
                    <i class="bi bi-printer"></i> طباعة العقد
                </a>
            @endunless
            <a href="{{ route('bookings.index') }}" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-right"></i> رجوع للقائمة
            </a>
        </div>
    </div>

    <div class="row g-4">

        {{-- ===== التفاصيل ===== --}}
        <div class="col-lg-7">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white fw-bold">تفاصيل الحجز</div>
                <div class="card-body">
                    <dl class="row mb-0">
                        <dt class="col-sm-4 text-muted fw-normal">العميل</dt>
                        <dd class="col-sm-8 fw-bold">
                            {{ $booking->customer->full_name }}
                            <span class="text-muted fw-normal small" dir="ltr">({{ $booking->customer->phone }})</span>
                        </dd>

                        <dt class="col-sm-4 text-muted fw-normal">السيارة</dt>
                        <dd class="col-sm-8">
                            {{ $booking->car->brand }} {{ $booking->car->model }}
                            <span class="badge text-bg-light border" dir="ltr">{{ $booking->car->plate_number }}</span>
                        </dd>

                        <dt class="col-sm-4 text-muted fw-normal">الفترة</dt>
                        <dd class="col-sm-8">
                            من <span dir="ltr">{{ $booking->start_date->format('Y-m-d') }}</span>
                            إلى <span dir="ltr">{{ $booking->end_date->format('Y-m-d') }}</span>
                            ({{ $booking->days }} يوم)
                        </dd>

                        <dt class="col-sm-4 text-muted fw-normal">سعر اليوم</dt>
                        <dd class="col-sm-8">{{ number_format($booking->daily_rate, 2) }} {{ config('company.currency') }}</dd>

                        <dt class="col-sm-4 text-muted fw-normal">المبلغ الإجمالي</dt>
                        <dd class="col-sm-8 fs-5 fw-bold text-primary">{{ number_format($booking->total_amount, 2) }} {{ config('company.currency') }}</dd>

                        @if ($booking->picked_up_at)
                            <dt class="col-sm-4 text-muted fw-normal">التسليم</dt>
                            <dd class="col-sm-8">
                                <span dir="ltr">{{ $booking->picked_up_at->format('Y-m-d H:i') }}</span>
                                — العداد: {{ number_format($booking->pickup_mileage) }} كم
                            </dd>
                        @endif

                        @if ($booking->returned_at)
                            <dt class="col-sm-4 text-muted fw-normal">الاستلام</dt>
                            <dd class="col-sm-8">
                                <span dir="ltr">{{ $booking->returned_at->format('Y-m-d H:i') }}</span>
                                — العداد: {{ number_format($booking->return_mileage) }} كم
                                ({{ number_format($booking->return_mileage - $booking->pickup_mileage) }} كم مقطوعة)
                            </dd>
                        @endif

                        @if ($booking->cancelled_at)
                            <dt class="col-sm-4 text-muted fw-normal">تاريخ الإلغاء</dt>
                            <dd class="col-sm-8" dir="ltr" style="text-align: right;">{{ $booking->cancelled_at->format('Y-m-d H:i') }}</dd>
                        @endif

                        <dt class="col-sm-4 text-muted fw-normal">سُجّل بواسطة</dt>
                        <dd class="col-sm-8">{{ $booking->user->name }}</dd>

                        @if ($booking->notes)
                            <dt class="col-sm-4 text-muted fw-normal">ملاحظات</dt>
                            <dd class="col-sm-8">{{ $booking->notes }}</dd>
                        @endif
                    </dl>
                </div>
            </div>
        </div>

        {{-- ===== الإجراءات ===== --}}
        <div class="col-lg-5">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white fw-bold">الإجراءات</div>
                <div class="card-body">

                    {{-- مؤكد: تسليم أو إلغاء --}}
                    @if ($booking->isConfirmed())
                        @if ($booking->canBePickedUp())
                            @unless ($pickupCheck)
                                <div class="alert alert-warning small py-2">
                                    <i class="bi bi-camera"></i>
                                    سجّل <a href="{{ route('inspections.create', [$booking, 'pickup']) }}" class="alert-link">فحص التسليم بالصور</a>
                                    قبل تسليم السيارة، يحميك من أي خلاف على الأضرار.
                                </div>
                            @endunless
                            <form method="POST" action="{{ route('bookings.pickup', $booking) }}" novalidate>
                                @csrf
                                <label for="pickup_mileage" class="form-label">قراءة العداد عند التسليم (كم)</label>
                                <input type="number" id="pickup_mileage" name="pickup_mileage"
                                       value="{{ old('pickup_mileage', $booking->car->mileage) }}"
                                       class="form-control mb-2 @error('pickup_mileage') is-invalid @enderror">
                                @error('pickup_mileage') <div class="invalid-feedback mb-2">{{ $message }}</div> @enderror
                                <button type="submit" class="btn btn-warning w-100">
                                    <i class="bi bi-key"></i> تسليم السيارة للعميل
                                </button>
                            </form>
                        @else
                            <div class="alert alert-info mb-0">
                                يمكن تسليم السيارة ابتداءً من
                                <strong dir="ltr">{{ $booking->start_date->format('Y-m-d') }}</strong>.
                            </div>
                        @endif

                        <hr>
                        @if ($booking->paidAmount() > 0)
                            <div class="alert alert-warning small mb-0">
                                <i class="bi bi-info-circle"></i>
                                لا يمكن إلغاء الحجز لوجود دفعات مسجّلة. لإلغائه، يجب على المدير حذف الدفعات (إرجاع المبلغ للعميل) أولًا.
                            </div>
                        @else
                            <form method="POST" action="{{ route('bookings.cancel', $booking) }}"
                                onsubmit="return confirm('هل أنت متأكد من إلغاء هذا الحجز؟');">
                                @csrf
                                <button type="submit" class="btn btn-outline-danger w-100">
                                    <i class="bi bi-x-circle"></i> إلغاء الحجز
                                </button>
                            </form>
                        @endif
                    {{-- جارٍ: استلام السيارة --}}
                    @elseif ($booking->isActive())
                        @if ($booking->lateDays() > 0)
                            <div class="alert alert-danger">
                                <i class="bi bi-exclamation-triangle-fill"></i>
                                متأخر <strong>{{ $booking->lateDays() }}</strong> يوم. ستُضاف تلقائيًا على المبلغ.
                            </div>
                        @endif

                        @unless ($returnCheck)
                            <div class="alert alert-warning small py-2">
                                <i class="bi bi-camera"></i>
                                سجّل <a href="{{ route('inspections.create', [$booking, 'return']) }}" class="alert-link">فحص الإرجاع بالصور</a>
                                وقارنه بفحص التسليم قبل إنهاء الحجز.
                            </div>
                        @endunless
                        <form method="POST" action="{{ route('bookings.return', $booking) }}" novalidate>
                            @csrf
                            <label for="return_mileage" class="form-label">قراءة العداد عند الاستلام (كم)</label>
                            <input type="number" id="return_mileage" name="return_mileage"
                                   value="{{ old('return_mileage', $booking->pickup_mileage) }}"
                                   class="form-control mb-2 @error('return_mileage') is-invalid @enderror">
                            @error('return_mileage') <div class="invalid-feedback mb-2">{{ $message }}</div> @enderror
                            <button type="submit" class="btn btn-success w-100">
                                <i class="bi bi-box-arrow-in-down"></i> استلام السيارة وإنهاء الحجز
                            </button>
                        </form>

                    {{-- مكتمل أو ملغي --}}
                    @else
                        <p class="text-muted mb-0">
                            <i class="bi bi-info-circle"></i> هذا الحجز {{ $booking->status->label() }}، ولا توجد إجراءات متاحة.
                        </p>
                    @endif

                </div>
            </div>

            {{-- ===== فحص السيارة بالصور ===== --}}
            @if (! $booking->isCancelled() || $booking->inspections->isNotEmpty())
                <div class="card border-0 shadow-sm mt-4">
                    <div class="card-header bg-white fw-bold d-flex justify-content-between align-items-center">
                        <span><i class="bi bi-camera"></i> فحص السيارة</span>
                        @if ($booking->inspections->isNotEmpty())
                            <a href="{{ route('inspections.index', $booking) }}" target="_blank" class="btn btn-sm btn-outline-primary">
                                <i class="bi bi-images"></i> التقرير والمقارنة
                            </a>
                        @endif
                    </div>
                    <ul class="list-group list-group-flush">
                        @foreach (\App\Enums\InspectionType::cases() as $type)
                            @php($check = $booking->inspection($type))
                            <li class="list-group-item py-3">
                                <div class="d-flex justify-content-between align-items-center gap-2">
                                    <div>
                                        <div class="fw-semibold">{{ $type->label() }}</div>
                                        @if ($check)
                                            <div class="small text-muted">
                                                <span dir="ltr">{{ $check->created_at->format('Y-m-d H:i') }}</span>
                                                · {{ $check->user->name }} · {{ $check->photos_count }} صور
                                            </div>
                                            <div class="small">
                                                الوقود: <strong>{{ $check->fuelLabel() }}</strong>
                                                @if (count($check->problems()) > 0)
                                                    · <span class="text-danger">{{ count($check->problems()) }} ملاحظات</span>
                                                @endif
                                            </div>
                                        @else
                                            <div class="small text-muted">{{ $type->hint() }}</div>
                                        @endif
                                    </div>

                                    @if ($check)
                                        <div class="d-flex align-items-center gap-1">
                                            <span class="badge text-bg-success"><i class="bi bi-check2"></i> تم</span>
                                            @can('admin')
                                                <form method="POST" action="{{ route('inspections.destroy', [$booking, $check]) }}"
                                                      onsubmit="return confirm('حذف {{ $type->label() }} وكل صوره نهائيًا؟');">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn btn-sm btn-link text-danger p-0 ms-1" aria-label="حذف {{ $type->label() }}">
                                                        <i class="bi bi-trash"></i>
                                                    </button>
                                                </form>
                                            @endcan
                                        </div>
                                    @elseif ($booking->canInspect($type))
                                        <a href="{{ route('inspections.create', [$booking, $type]) }}" class="btn btn-sm btn-primary text-nowrap">
                                            <i class="bi bi-camera"></i> تسجيل الفحص
                                        </a>
                                    @else
                                        <span class="badge text-bg-light text-muted border">
                                            {{ in_array($booking->status, [\App\Enums\BookingStatus::Completed, \App\Enums\BookingStatus::Cancelled], true) ? 'لم يُسجّل' : 'غير متاح بعد' }}
                                        </span>
                                    @endif
                                </div>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif

            {{-- ===== التأمين ===== --}}
            @if ($booking->hasDeposit() && ! $booking->isCancelled())
                @php($currency = config('company.currency'))
                <div class="card border-0 shadow-sm mt-4">
                    <div class="card-header bg-white fw-bold d-flex justify-content-between align-items-center">
                        <span><i class="bi bi-shield-lock"></i> التأمين</span>
                        @if ($booking->isConfirmed())
                            <span class="badge text-bg-secondary">يُدفع عند الاستلام</span>
                        @elseif ($booking->canSettleDeposit())
                            <span class="badge text-bg-danger">بانتظار التسوية</span>
                        @elseif ($booking->depositIsHeld())
                            <span class="badge text-bg-warning">محتجز</span>
                        @else
                            <span class="badge text-bg-success">تمت التسوية</span>
                        @endif
                    </div>
                    <div class="card-body">
                        <dl class="row mb-0">
                            <dt class="col-6 text-muted fw-normal">مبلغ التأمين</dt>
                            <dd class="col-6 fw-bold">{{ number_format((float) $booking->deposit_amount, 2) }} {{ $currency }}</dd>

                            @if (! $booking->depositIsHeld())
                                <dt class="col-6 text-muted fw-normal">المخصوم</dt>
                                <dd class="col-6 text-danger">{{ number_format((float) $booking->deposit_deducted, 2) }} {{ $currency }}</dd>
                                <dt class="col-6 text-muted fw-normal">أُرجع للعميل</dt>
                                <dd class="col-6 text-success fw-bold">{{ number_format($booking->depositRefund(), 2) }} {{ $currency }}</dd>
                                @if ($booking->deposit_notes)
                                    <dt class="col-6 text-muted fw-normal">سبب الخصم</dt>
                                    <dd class="col-6">{{ $booking->deposit_notes }}</dd>
                                @endif
                                <dt class="col-6 text-muted fw-normal">تاريخ التسوية</dt>
                                <dd class="col-6 mb-0" dir="ltr" style="text-align: right;">{{ $booking->deposit_settled_at->format('Y-m-d H:i') }}</dd>
                            @endif
                        </dl>

                        @if ($booking->canSettleDeposit())
                            <hr>
                            <form method="POST" action="{{ route('bookings.deposit', $booking) }}" novalidate>
                                @csrf
                                <label for="deposit_deducted" class="form-label">المبلغ المخصوم (0 = يرجع كامل)</label>
                                <input type="number" id="deposit_deducted" name="deposit_deducted" min="0" step="0.01"
                                       max="{{ $booking->deposit_amount }}" value="{{ old('deposit_deducted', 0) }}"
                                       class="form-control mb-2 @error('deposit_deducted') is-invalid @enderror">
                                @error('deposit_deducted') <div class="invalid-feedback mb-2">{{ $message }}</div> @enderror

                                <label for="deposit_notes" class="form-label">سبب الخصم</label>
                                <input type="text" id="deposit_notes" name="deposit_notes" value="{{ old('deposit_notes') }}"
                                       placeholder="مثلًا: خدش في الباب الخلفي"
                                       class="form-control mb-2 @error('deposit_notes') is-invalid @enderror">
                                @error('deposit_notes') <div class="invalid-feedback mb-2">{{ $message }}</div> @enderror

                                <button type="submit" class="btn btn-outline-success w-100"
                                        onclick="return confirm('تأكيد تسوية التأمين؟ لا يمكن التراجع عنها.');">
                                    <i class="bi bi-check2-circle"></i> تسوية التأمين وإرجاعه للعميل
                                </button>
                            </form>
                        @elseif ($booking->depositIsHeld())
                            <div class="small text-muted mt-2">
                                <i class="bi bi-info-circle"></i> يُسوّى التأمين بعد استلام السيارة من العميل.
                            </div>
                        @endif
                    </div>
                </div>
            @endif
        </div>

    </div>
    
    {{-- ===== المدفوعات ===== --}}
    @if (session('receipt') && ($newPayment = $booking->payments->firstWhere('id', session('receipt'))))
        <div class="alert alert-success d-flex justify-content-between align-items-center mt-4 mb-0">
            <span><i class="bi bi-receipt"></i> تم تسجيل دفعة بمبلغ <strong>{{ number_format((float) $newPayment->amount, 2) }} {{ config('company.currency') }}</strong>.</span>
            <a href="{{ route('bookings.payments.receipt', [$booking, $newPayment]) }}" target="_blank" class="btn btn-success btn-sm">
                <i class="bi bi-printer"></i> طباعة الإيصال
            </a>
        </div>
    @endif
    <div class="card border-0 shadow-sm mt-4">
        <div class="card-header bg-white fw-bold">
            <i class="bi bi-cash-coin"></i> المدفوعات
        </div>
        <div class="card-body">

            {{-- الملخص --}}
            <div class="row g-3 mb-4 text-center">
                <div class="col-md-4">
                    <div class="p-3 rounded-3 bg-light">
                        <div class="text-muted small">الإجمالي</div>
                        <div class="fs-5 fw-bold">{{ number_format($booking->total_amount, 2) }} {{ config('company.currency') }}</div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="p-3 rounded-3 bg-success-subtle">
                        <div class="text-muted small">المدفوع</div>
                        <div class="fs-5 fw-bold text-success">{{ number_format($booking->paidAmount(), 2) }} {{ config('company.currency') }}</div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="p-3 rounded-3 {{ $booking->remainingAmount() > 0 ? 'bg-danger-subtle' : 'bg-light' }}">
                        <div class="text-muted small">المتبقي</div>
                        <div class="fs-5 fw-bold {{ $booking->remainingAmount() > 0 ? 'text-danger' : '' }}">
                            {{ number_format($booking->remainingAmount(), 2) }} {{ config('company.currency') }}
                        </div>
                    </div>
                </div>
            </div>

            {{-- سجل الدفعات --}}
            @if ($booking->payments->isNotEmpty())
                <div class="table-responsive mb-4">
                    <table class="table table-sm align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>التاريخ</th>
                                <th>المبلغ</th>
                                <th>الطريقة</th>
                                <th>استلمها</th>
                                <th>ملاحظات</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($booking->payments as $payment)
                                <tr>
                                    <td dir="ltr" style="text-align: right;">{{ $payment->paid_at->format('Y-m-d') }}</td>
                                    <td class="fw-bold">{{ number_format($payment->amount, 2) }} {{ config('company.currency') }}</td>
                                    <td>{{ $payment->method->label() }}</td>
                                    <td class="small text-muted">{{ $payment->user->name }}</td>
                                    <td class="small">{{ $payment->notes ?? '—' }}</td>
                                    <td class="text-end text-nowrap">
                                        <a href="{{ route('bookings.payments.receipt', [$booking, $payment]) }}" target="_blank"
                                           class="btn btn-sm btn-outline-primary" title="طباعة الإيصال" aria-label="طباعة إيصال الدفعة">
                                            <i class="bi bi-receipt"></i>
                                        </a>
                                        @can('admin')
                                            <form method="POST" action="{{ route('bookings.payments.destroy', [$booking, $payment]) }}"
                                                  class="d-inline" onsubmit="return confirm('هل أنت متأكد من حذف هذه الدفعة؟');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-outline-danger" title="حذف" aria-label="حذف الدفعة">
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            </form>
                                        @endcan
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif

            {{-- تسجيل دفعة جديدة --}}
            @if (! $booking->isCancelled() && $booking->remainingAmount() > 0)
                <form method="POST" action="{{ route('bookings.payments.store', $booking) }}" class="row g-2 align-items-end" novalidate>
                    @csrf
                    <div class="col-md-3">
                        <label for="amount" class="form-label">المبلغ</label>
                        <input type="number" step="0.01" id="amount" name="amount"
                               value="{{ old('amount', $booking->remainingAmount()) }}"
                               class="form-control @error('amount') is-invalid @enderror">
                        @error('amount') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-md-3">
                        <label for="method" class="form-label">طريقة الدفع</label>
                        <select id="method" name="method" class="form-select @error('method') is-invalid @enderror">
                            @foreach (\App\Enums\PaymentMethod::cases() as $method)
                                <option value="{{ $method->value }}" @selected(old('method') === $method->value)>{{ $method->label() }}</option>
                            @endforeach
                        </select>
                        @error('method') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-md-2">
                        <label for="paid_at" class="form-label">التاريخ</label>
                        <input type="date" id="paid_at" name="paid_at" max="{{ today()->format('Y-m-d') }}"
                               value="{{ old('paid_at', today()->format('Y-m-d')) }}"
                               class="form-control @error('paid_at') is-invalid @enderror">
                        @error('paid_at') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-md-2">
                        <label for="notes" class="form-label">ملاحظات</label>
                        <input type="text" id="notes" name="notes" value="{{ old('notes') }}"
                               class="form-control @error('notes') is-invalid @enderror" placeholder="رقم الصك...">
                        @error('notes') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-md-2">
                        <button type="submit" class="btn btn-success w-100">
                            <i class="bi bi-plus-lg"></i> تسجيل
                        </button>
                    </div>
                </form>
            @elseif ($booking->remainingAmount() <= 0 && ! $booking->isCancelled())
                <div class="alert alert-success mb-0">
                    <i class="bi bi-check-circle-fill"></i> الحجز مدفوع بالكامل.
                </div>
            @endif

        </div>
    </div>

    {{-- ===== سجل الحجز: كل اللي صار فيه بالترتيب ===== --}}
    @if ($booking->activities->isNotEmpty())
        <div class="card border-0 shadow-sm mt-4">
            <div class="card-header bg-white fw-bold">
                <i class="bi bi-clock-history"></i> سجل الحجز
            </div>
            <ul class="list-group list-group-flush">
                @foreach ($booking->activities as $log)
                    <li class="list-group-item d-flex gap-3">
                        <span class="badge text-bg-{{ $log->eventColor() }} align-self-start mt-1" style="min-width: 90px;">{{ $log->eventLabel() }}</span>
                        <div class="flex-grow-1">
                            <div>{{ $log->description }}</div>
                            @include('activity._changes', ['log' => $log])
                        </div>
                        <div class="small text-muted text-nowrap text-start">
                            <div dir="ltr">{{ $log->created_at->format('Y-m-d H:i') }}</div>
                            <div>{{ $log->user?->name ?? '—' }}</div>
                        </div>
                    </li>
                @endforeach
            </ul>
        </div>
    @endif
@endsection