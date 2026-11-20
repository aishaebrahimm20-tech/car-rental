@extends('layouts.app')

@section('title', 'الحجز #' . $booking->id)

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3 mb-0">
            الحجز #{{ $booking->id }}
            <span class="badge text-bg-{{ $booking->status->color() }} fs-6 align-middle">{{ $booking->status->label() }}</span>
        </h1>
        <a href="{{ route('bookings.index') }}" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-right"></i> رجوع للقائمة
        </a>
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

                        <form method="POST" action="{{ route('bookings.cancel', $booking) }}"
                              onsubmit="return confirm('هل أنت متأكد من إلغاء هذا الحجز؟');">
                            @csrf
                            <button type="submit" class="btn btn-outline-danger w-100">
                                <i class="bi bi-x-circle"></i> إلغاء الحجز
                            </button>
                        </form>

                    {{-- جارٍ: استلام السيارة --}}
                    @elseif ($booking->isActive())
                        @if ($booking->lateDays() > 0)
                            <div class="alert alert-danger">
                                <i class="bi bi-exclamation-triangle-fill"></i>
                                متأخر <strong>{{ $booking->lateDays() }}</strong> يوم. ستُضاف تلقائيًا على المبلغ.
                            </div>
                        @endif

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
        </div>

    </div>
@endsection