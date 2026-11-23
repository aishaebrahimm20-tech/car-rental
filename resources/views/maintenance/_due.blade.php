{{-- تنبيه الصيانات اللي موعدها قرّب أو فات --}}
@if ($due->isNotEmpty())
    <div class="alert alert-warning mb-0">
        <div class="fw-bold mb-2"><i class="bi bi-alarm"></i> صيانات موعدها قرّب أو فات ({{ $due->count() }})</div>
        <ul class="mb-0 ps-3">
            @foreach ($due as $item)
                <li>
                    <a href="{{ route('cars.maintenance', $item->car_id) }}" class="alert-link">
                        {{ $item->car->brand }} {{ $item->car->model }} (<span dir="ltr">{{ $item->car->plate_number }}</span>)
                    </a>
                    — {{ $item->type->label() }}:
                    الموعد <strong>{{ $item->nextDueLabel() }}</strong>
                    · العداد الحالي {{ number_format($item->car->mileage) }} كم
                    @if ($item->isOverdue())
                        <span class="badge text-bg-danger">فات الموعد</span>
                    @endif
                </li>
            @endforeach
        </ul>
    </div>
@endif
