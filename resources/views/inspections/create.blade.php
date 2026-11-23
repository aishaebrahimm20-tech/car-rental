@extends('layouts.app')

@section('title', $type->label() . ' - الحجز #' . $booking->id)

@section('content')
    @php($car = $booking->car)
    @php($hasOld = session()->hasOldInput())

    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
        <div>
            <h1 class="h3 mb-1"><i class="bi bi-camera"></i> {{ $type->label() }} — الحجز #{{ $booking->id }}</h1>
            <div class="text-muted">
                {{ $car->brand }} {{ $car->model }}
                <span class="badge text-bg-light border" dir="ltr">{{ $car->plate_number }}</span>
                · {{ $booking->customer->full_name }}
            </div>
        </div>
        <a href="{{ route('bookings.show', $booking) }}" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-right"></i> رجوع للحجز
        </a>
    </div>

    @if ($errors->any())
        <div class="alert alert-danger">
            <i class="bi bi-exclamation-triangle-fill"></i>
            <strong>راجع البيانات:</strong> {{ $errors->first() }}
            <div class="small mt-1">ملاحظة: لازم تختار الصور مرة ثانية بعد أي خطأ (المتصفح ما يحفظهاش).</div>
        </div>
    @endif

    {{-- في فحص الإرجاع: حالة السيارة وقت التسليم للمقارنة --}}
    @if ($previous)
        <div class="card border-0 shadow-sm mb-4 border-start border-4 border-info">
            <div class="card-body">
                <div class="fw-bold mb-2"><i class="bi bi-clock-history"></i> حالة السيارة عند التسليم (للمقارنة)</div>
                <div class="small mb-2">
                    الوقود: <strong>{{ $previous->fuelLabel() }}</strong>
                    · العداد: <strong>{{ number_format((int) $booking->pickup_mileage) }} كم</strong>
                    @if (count($previous->problems()) > 0)
                        · <span class="text-danger">مشاكل مسجّلة: {{ implode('، ', $previous->problems()) }}</span>
                    @endif
                </div>
                @if ($previous->notes)
                    <div class="small mb-2">ملاحظات: {{ $previous->notes }}</div>
                @endif
                <div class="d-flex flex-wrap gap-2">
                    @foreach ($previous->photos as $photo)
                        <a href="{{ $photo->url() }}" target="_blank" title="{{ $photo->label() }}">
                            <img src="{{ $photo->url() }}" alt="{{ $photo->label() }}" loading="lazy"
                                 class="thumb-88 rounded border">
                        </a>
                    @endforeach
                </div>
            </div>
        </div>
    @endif

    <form method="POST" action="{{ route('inspections.store', [$booking, $type]) }}"
          enctype="multipart/form-data" id="inspection-form">
        @csrf

        {{-- ===== الصور ===== --}}
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white fw-bold">
                <i class="bi bi-images"></i> صور السيارة
                <span class="small text-muted fw-normal">— الصور المعلّمة بـ <span class="text-danger">*</span> إجبارية</span>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    @foreach (\App\Models\InspectionPhoto::POSITIONS as $position => $label)
                        @php($required = in_array($position, \App\Models\InspectionPhoto::REQUIRED, true))
                        <div class="col-6 col-md-4 col-xl-2">
                            <label class="photo-slot @error('photos.'.$position) is-invalid @enderror" for="photo_{{ $position }}">
                                <img alt="" class="photo-preview d-none" data-preview="photo_{{ $position }}">
                                <span class="photo-empty">
                                    <i class="bi bi-camera fs-3"></i>
                                    <span class="d-block small mt-1">اضغط للتصوير</span>
                                </span>
                                <span class="photo-title">
                                    {{ $label }} @if ($required)<span class="text-danger">*</span>@endif
                                </span>
                            </label>
                            <input type="file" id="photo_{{ $position }}" name="photos[{{ $position }}]"
                                   accept="image/*" class="visually-hidden" data-photo @required($required)>
                            @error('photos.'.$position) <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                        </div>
                    @endforeach
                </div>

                <hr>

                <label for="extras" class="form-label fw-semibold">
                    صور إضافية للأضرار والتفاصيل
                    <span class="small text-muted fw-normal">(اختياري، حتى {{ \App\Models\InspectionPhoto::MAX_EXTRAS }} صور: خدش قريب، صدمة، إطار...)</span>
                </label>
                <input type="file" id="extras" name="extras[]" accept="image/*" multiple data-photo
                       data-max="{{ \App\Models\InspectionPhoto::MAX_EXTRAS }}"
                       class="form-control @error('extras') is-invalid @enderror @error('extras.*') is-invalid @enderror">
                @error('extras') <div class="invalid-feedback">{{ $message }}</div> @enderror
                @error('extras.*') <div class="invalid-feedback">{{ $message }}</div> @enderror
                <div class="d-flex flex-wrap gap-2 mt-2" data-preview-list="extras"></div>
            </div>
        </div>

        <div class="row g-4">
            {{-- ===== الوقود والبنود ===== --}}
            <div class="col-lg-6">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-header bg-white fw-bold"><i class="bi bi-fuel-pump"></i> مستوى الوقود <span class="text-danger">*</span></div>
                    <div class="card-body">
                        <div class="btn-group w-100 flex-wrap" role="group" aria-label="مستوى الوقود">
                            @foreach (\App\Models\Inspection::FUEL_LEVELS as $level => $label)
                                <input type="radio" class="btn-check" name="fuel_level" id="fuel_{{ $level }}"
                                       value="{{ $level }}" autocomplete="off" required
                                       @checked((string) old('fuel_level') === (string) $level)>
                                <label class="btn btn-outline-primary" for="fuel_{{ $level }}">{{ $label }}</label>
                            @endforeach
                        </div>
                        @error('fuel_level') <div class="text-danger small mt-1">{{ $message }}</div> @enderror

                        <div class="fw-bold mt-4 mb-2"><i class="bi bi-list-check"></i> بنود الفحص</div>
                        <div class="small text-muted mb-2">كل البنود معلّمة "سليم". شيل العلامة على أي بند فيه مشكلة.</div>
                        @foreach (\App\Models\Inspection::CHECKLIST as $key => $label)
                            <div class="form-check form-switch mb-1">
                                <input class="form-check-input" type="checkbox" role="switch" name="checklist[]"
                                       value="{{ $key }}" id="check_{{ $key }}"
                                       @checked($hasOld ? in_array($key, (array) old('checklist', []), true) : true)>
                                <label class="form-check-label" for="check_{{ $key }}">{{ $label }}</label>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>

            {{-- ===== الملاحظات ===== --}}
            <div class="col-lg-6">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-header bg-white fw-bold"><i class="bi bi-pencil-square"></i> الأضرار والملاحظات</div>
                    <div class="card-body">
                        <textarea name="notes" id="notes" rows="7" maxlength="1000"
                                  aria-label="الأضرار والملاحظات"
                                  placeholder="مثال: خدش 5 سم في الباب الخلفي الأيمن، شرخ صغير في الزجاج الأمامي..."
                                  class="form-control @error('notes') is-invalid @enderror">{{ old('notes') }}</textarea>
                        @error('notes') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        <div class="form-text">
                            اكتب كل ضرر موجود ووين بالضبط. الفحص بعد الحفظ ما يتعدّلش (إثبات)، والمدير بس يقدر يحذفه.
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="d-flex justify-content-end gap-2 mt-4">
            <a href="{{ route('bookings.show', $booking) }}" class="btn btn-outline-secondary">إلغاء</a>
            <button type="submit" class="btn btn-primary px-4" id="inspection-submit">
                <span class="spinner-border spinner-border-sm d-none" aria-hidden="true"></span>
                <i class="bi bi-check2-circle"></i> حفظ {{ $type->label() }}
            </button>
        </div>
    </form>
@endsection

@push('scripts')
    <style nonce="{{ Vite::cspNonce() }}">
        .photo-slot {
            position: relative; display: flex; flex-direction: column; align-items: center; justify-content: center;
            aspect-ratio: 4 / 3; width: 100%; border: 2px dashed #adb5bd; border-radius: .5rem;
            background: #f8f9fa; color: #6c757d; cursor: pointer; overflow: hidden; text-align: center;
            transition: border-color .15s, background .15s;
        }
        .photo-slot:hover { border-color: #0a58ca; background: #eef4ff; }
        .photo-slot.has-photo { border-style: solid; border-color: #198754; }
        .photo-slot.is-invalid { border-color: #dc3545; }
        .photo-slot .photo-preview { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; }
        .photo-slot .photo-title {
            position: absolute; bottom: 0; inset-inline: 0; padding: 2px 4px; font-size: .8rem; font-weight: 600;
            background: rgba(255, 255, 255, .88); color: #212529;
        }
        .photo-slot.has-photo .photo-empty { visibility: hidden; }
        div:has(> input[data-photo]:focus-visible) > .photo-slot { outline: 3px solid #0a58ca; outline-offset: 2px; }
    </style>
    <script nonce="{{ Vite::cspNonce() }}">
        // تصغير الصور في المتصفح قبل الرفع: صورة الموبايل (4-8 ميغا) تولّي تقريبًا 300 كيلو
        // يسرّع الرفع على النت الضعيف، ويوفّر مساحة الجهاز، وما يتعداش حدود PHP
        (() => {
            const MAX_SIDE = 1600;
            const QUALITY = 0.8;
            const form = document.getElementById('inspection-form');
            const submit = document.getElementById('inspection-submit');
            let busy = 0;

            async function shrink(file) {
                if (!file.type.startsWith('image/') || !window.createImageBitmap) return file;
                try {
                    const bitmap = await createImageBitmap(file, { imageOrientation: 'from-image' });
                    const scale = Math.min(1, MAX_SIDE / Math.max(bitmap.width, bitmap.height));
                    if (scale === 1 && file.size < 500 * 1024) return file;

                    const canvas = document.createElement('canvas');
                    canvas.width = Math.round(bitmap.width * scale);
                    canvas.height = Math.round(bitmap.height * scale);
                    canvas.getContext('2d').drawImage(bitmap, 0, 0, canvas.width, canvas.height);
                    bitmap.close?.();

                    const blob = await new Promise((resolve) => canvas.toBlob(resolve, 'image/jpeg', QUALITY));
                    if (!blob || blob.size >= file.size) return file;

                    const name = file.name.replace(/\.[^.]+$/, '') + '.jpg';
                    return new File([blob], name, { type: 'image/jpeg', lastModified: Date.now() });
                } catch {
                    return file; // لو المتصفح ما قدرش، نرفعوا الأصلية
                }
            }

            function thumb(file) {
                const img = document.createElement('img');
                img.src = URL.createObjectURL(file);
                img.alt = '';
                img.className = 'rounded border';
                img.style.cssText = 'width:96px;height:72px;object-fit:cover';
                return img;
            }

            document.querySelectorAll('input[data-photo]').forEach((input) => {
                input.addEventListener('change', async () => {
                    let files = [...input.files];
                    const max = Number(input.dataset.max || 0);
                    if (max && files.length > max) {
                        alert(`أقصى عدد ${max} صور. تم أخذ أول ${max} بس.`);
                        files = files.slice(0, max);
                    }

                    busy++;
                    submit.disabled = true;
                    try {
                        const ready = await Promise.all(files.map(shrink));
                        try {
                            const transfer = new DataTransfer();
                            ready.forEach((file) => transfer.items.add(file));
                            input.files = transfer.files;
                        } catch { /* متصفح قديم: نخلّوا الملفات الأصلية */ }

                        // المعاينة
                        const slot = document.querySelector(`label[for="${input.id}"]`);
                        const preview = document.querySelector(`[data-preview="${input.id}"]`);
                        if (preview && input.files[0]) {
                            preview.src = URL.createObjectURL(input.files[0]);
                            preview.classList.remove('d-none');
                            slot.classList.add('has-photo');
                            slot.classList.remove('is-invalid');
                        }
                        const list = document.querySelector(`[data-preview-list="${input.id}"]`);
                        if (list) {
                            list.replaceChildren(...[...input.files].map(thumb));
                        }
                    } finally {
                        busy--;
                        submit.disabled = busy > 0;
                    }
                });
            });

            // ما نبعتوش النموذج إلا لما الصور تجهز، ونمنعوا الضغط المزدوج
            form.addEventListener('submit', (event) => {
                if (busy > 0) {
                    event.preventDefault();
                    alert('استنى شوية، الصور قاعدة تتجهز...');
                    return;
                }
                submit.disabled = true;
                submit.querySelector('.spinner-border').classList.remove('d-none');
            });

            // الإدخال المخفي الإجباري: نخلّوا المتصفح يوري رسالة واضحة
            form.addEventListener('invalid', (event) => {
                const input = event.target;
                if (input.matches('input[type=file]')) {
                    document.querySelector(`label[for="${input.id}"]`)?.classList.add('is-invalid');
                    input.setCustomValidity('التقط هذه الصورة');
                    input.addEventListener('change', () => input.setCustomValidity(''), { once: true });
                }
            }, true);
        })();
    </script>
@endpush
