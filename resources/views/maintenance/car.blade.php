@extends('layouts.app')

@section('title', 'صيانة ' . $car->brand . ' ' . $car->model)

@section('content')
    @php($currency = config('company.currency'))

    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
        <div>
            <h1 class="h3 mb-1"><i class="bi bi-wrench-adjustable"></i> صيانة {{ $car->brand }} {{ $car->model }} ({{ $car->year }})</h1>
            <div class="text-muted">
                <span class="badge text-bg-light border" dir="ltr">{{ $car->plate_number }}</span>
                · العداد: <strong>{{ number_format($car->mileage) }} كم</strong>
                · <span class="badge text-bg-{{ $car->status->color() }}">{{ $car->status->label() }}</span>
            </div>
        </div>
        <div class="d-flex gap-2 no-print">
            @if ($car->status === \App\Enums\CarStatus::Maintenance)
                <form method="POST" action="{{ route('cars.release', $car) }}"
                      onsubmit="return confirm('السيارة رجعت من الورشة وجاهزة للحجز؟');">
                    @csrf
                    <button type="submit" class="btn btn-success"><i class="bi bi-check2-circle"></i> رجعت من الصيانة</button>
                </form>
            @endif
            <button type="button" onclick="window.print()" class="btn btn-outline-secondary">
                <i class="bi bi-printer"></i> طباعة
            </button>
            <a href="{{ route('maintenance.index') }}" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-right"></i> كل الصيانات
            </a>
        </div>
    </div>

    @if ($due->isNotEmpty())
        <div class="mb-4">@include('maintenance._due', ['due' => $due])</div>
    @endif

    <div class="row g-4">
        {{-- ===== نموذج الإضافة ===== --}}
        <div class="col-lg-5 no-print">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white fw-bold"><i class="bi bi-plus-circle"></i> تسجيل صيانة</div>
                <div class="card-body">
                    <form method="POST" action="{{ route('cars.maintenance.store', $car) }}" novalidate>
                        @csrf
                        <div class="row g-3">
                            <div class="col-12">
                                <label for="type" class="form-label">النوع <span class="text-danger">*</span></label>
                                <select id="type" name="type" class="form-select @error('type') is-invalid @enderror">
                                    <option value="">اختر...</option>
                                    @foreach ($types as $type)
                                        @php([$km, $months] = $type->suggestedInterval())
                                        <option value="{{ $type->value }}" data-km="{{ $km }}" data-months="{{ $months }}"
                                                @selected(old('type') === $type->value)>{{ $type->label() }}</option>
                                    @endforeach
                                </select>
                                @error('type') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-12">
                                <label for="description" class="form-label">شن تدار <span class="text-danger">*</span></label>
                                <input type="text" id="description" name="description" value="{{ old('description') }}" maxlength="255"
                                       placeholder="مثال: زيت 5W-30 + فلتر زيت + فلتر هواء"
                                       class="form-control @error('description') is-invalid @enderror">
                                @error('description') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-6">
                                <label for="cost" class="form-label">التكلفة ({{ $currency }}) <span class="text-danger">*</span></label>
                                <input type="number" id="cost" name="cost" min="0" step="0.01" value="{{ old('cost') }}"
                                       class="form-control @error('cost') is-invalid @enderror">
                                @error('cost') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-6">
                                <label for="performed_at" class="form-label">التاريخ <span class="text-danger">*</span></label>
                                <input type="date" id="performed_at" name="performed_at" max="{{ today()->format('Y-m-d') }}"
                                       value="{{ old('performed_at', today()->format('Y-m-d')) }}"
                                       class="form-control @error('performed_at') is-invalid @enderror">
                                @error('performed_at') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-6">
                                <label for="mileage" class="form-label">العداد (كم)</label>
                                <input type="number" id="mileage" name="mileage" min="0" value="{{ old('mileage', $car->mileage) }}"
                                       class="form-control @error('mileage') is-invalid @enderror">
                                @error('mileage') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-6">
                                <label for="garage" class="form-label">الورشة</label>
                                <input type="text" id="garage" name="garage" value="{{ old('garage') }}" maxlength="100"
                                       class="form-control @error('garage') is-invalid @enderror">
                                @error('garage') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>

                            <div class="col-12"><hr class="my-1"><div class="fw-semibold small">الموعد الجاي (للتنبيه)</div></div>
                            <div class="col-6">
                                <label for="next_due_mileage" class="form-label small">عند العداد</label>
                                <input type="number" id="next_due_mileage" name="next_due_mileage" min="0" value="{{ old('next_due_mileage') }}"
                                       class="form-control @error('next_due_mileage') is-invalid @enderror">
                                @error('next_due_mileage') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-6">
                                <label for="next_due_date" class="form-label small">أو بتاريخ</label>
                                <input type="date" id="next_due_date" name="next_due_date" value="{{ old('next_due_date') }}"
                                       class="form-control @error('next_due_date') is-invalid @enderror">
                                @error('next_due_date') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-12 form-text mt-0" id="interval-hint"></div>

                            <div class="col-12">
                                <label for="notes" class="form-label">ملاحظات</label>
                                <textarea id="notes" name="notes" rows="2" maxlength="1000"
                                          class="form-control @error('notes') is-invalid @enderror">{{ old('notes') }}</textarea>
                                @error('notes') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>

                            @if ($car->status === \App\Enums\CarStatus::Available)
                                <div class="col-12">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="in_workshop" value="1" id="in_workshop" @checked(old('in_workshop'))>
                                        <label class="form-check-label" for="in_workshop">
                                            السيارة في الورشة الآن <span class="text-muted small">(توقف حجزها لين ترجع)</span>
                                        </label>
                                    </div>
                                </div>
                            @endif

                            <div class="col-12">
                                <button type="submit" class="btn btn-primary w-100"><i class="bi bi-check2-circle"></i> حفظ الصيانة</button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        {{-- ===== السجل ===== --}}
        <div class="col-lg-7">
            <div class="row g-3 mb-3">
                <div class="col-6">
                    <div class="card border-0 shadow-sm"><div class="card-body">
                        <div class="text-muted small">تكاليف هذا العام</div>
                        <div class="fs-4 fw-bold text-danger">{{ number_format($yearCost, 2) }} {{ $currency }}</div>
                    </div></div>
                </div>
                <div class="col-6">
                    <div class="card border-0 shadow-sm"><div class="card-body">
                        <div class="text-muted small">كل التكاليف ({{ $records->count() }} صيانة)</div>
                        <div class="fs-4 fw-bold">{{ number_format($totalCost, 2) }} {{ $currency }}</div>
                    </div></div>
                </div>
            </div>

            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white fw-bold"><i class="bi bi-clock-history"></i> سجل الصيانة</div>
                <ul class="list-group list-group-flush">
                    @forelse ($records as $record)
                        <li class="list-group-item">
                            <div class="d-flex justify-content-between gap-2">
                                <div>
                                    <div class="fw-semibold">
                                        <i class="bi {{ $record->type->icon() }}"></i> {{ $record->type->label() }}
                                        <span class="text-muted small fw-normal" dir="ltr">{{ $record->performed_at->format('Y-m-d') }}</span>
                                    </div>
                                    <div>{{ $record->description }}</div>
                                    <div class="small text-muted">
                                        @if ($record->mileage) العداد {{ number_format($record->mileage) }} كم · @endif
                                        @if ($record->garage) {{ $record->garage }} · @endif
                                        سجّلها {{ $record->user->name }}
                                    </div>
                                    @if ($record->nextDueLabel())
                                        <div class="small"><i class="bi bi-alarm"></i> الموعد الجاي: {{ $record->nextDueLabel() }}</div>
                                    @endif
                                    @if ($record->notes)
                                        <div class="small fst-italic">{{ $record->notes }}</div>
                                    @endif
                                </div>
                                <div class="text-start text-nowrap">
                                    <div class="fw-bold">{{ number_format((float) $record->cost, 2) }} {{ $currency }}</div>
                                    @can('admin')
                                        <form method="POST" action="{{ route('maintenance.destroy', $record) }}" class="no-print"
                                              onsubmit="return confirm('حذف سجل الصيانة هذا؟');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-link text-danger p-0" aria-label="حذف سجل الصيانة">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </form>
                                    @endcan
                                </div>
                            </div>
                        </li>
                    @empty
                        <li class="list-group-item text-center text-muted py-5">
                            <i class="bi bi-wrench-adjustable fs-1 d-block mb-2"></i>
                            لا توجد صيانات مسجّلة لهذه السيارة
                        </li>
                    @endforelse
                </ul>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        // لما تختار النوع، نقترحوا الموعد الجاي (زيت: +5000 كم أو 6 شهور...) لو الخانات فاضية
        (() => {
            const type = document.getElementById('type');
            const mileage = document.getElementById('mileage');
            const date = document.getElementById('performed_at');
            const nextKm = document.getElementById('next_due_mileage');
            const nextDate = document.getElementById('next_due_date');
            const hint = document.getElementById('interval-hint');

            type.addEventListener('change', () => {
                const option = type.selectedOptions[0];
                const km = Number(option?.dataset.km || 0);
                const months = Number(option?.dataset.months || 0);
                const parts = [];

                if (km && mileage.value && !nextKm.value) {
                    nextKm.value = Number(mileage.value) + km;
                }
                if (months && date.value && !nextDate.value) {
                    const d = new Date(date.value);
                    d.setMonth(d.getMonth() + months);
                    nextDate.value = d.toISOString().slice(0, 10);
                }
                if (km) parts.push(`كل ${km.toLocaleString('en')} كم`);
                if (months) parts.push(`كل ${months} شهور`);
                hint.textContent = parts.length ? `المعتاد: ${parts.join(' أو ')} (تقدر تعدّله).` : '';
            });
        })();
    </script>
@endpush
