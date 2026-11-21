{{-- حقول نموذج السيارة: نستخدموها في صفحة الإضافة وصفحة التعديل --}}
<div class="row g-3">

    {{-- الماركة --}}
    <div class="col-md-6">
        <label for="brand" class="form-label">الماركة <span class="text-danger">*</span></label>
        <input type="text" id="brand" name="brand" value="{{ old('brand', $car->brand) }}"
               class="form-control @error('brand') is-invalid @enderror" placeholder="مثال: تويوتا">
        @error('brand') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    {{-- الموديل --}}
    <div class="col-md-6">
        <label for="model" class="form-label">الموديل <span class="text-danger">*</span></label>
        <input type="text" id="model" name="model" value="{{ old('model', $car->model) }}"
               class="form-control @error('model') is-invalid @enderror" placeholder="مثال: كورولا">
        @error('model') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    {{-- سنة الصنع --}}
    <div class="col-md-4">
        <label for="year" class="form-label">سنة الصنع <span class="text-danger">*</span></label>
        <input type="number" id="year" name="year" value="{{ old('year', $car->year) }}"
               class="form-control @error('year') is-invalid @enderror" placeholder="مثال: 2022">
        @error('year') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    {{-- رقم اللوحة --}}
    <div class="col-md-4">
        <label for="plate_number" class="form-label">رقم اللوحة <span class="text-danger">*</span></label>
        <input type="text" id="plate_number" name="plate_number" dir="ltr"
               value="{{ old('plate_number', $car->plate_number) }}"
               class="form-control @error('plate_number') is-invalid @enderror" placeholder="5-123456">
        @error('plate_number') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    {{-- اللون --}}
    <div class="col-md-4">
        <label for="color" class="form-label">اللون</label>
        <input type="text" id="color" name="color" value="{{ old('color', $car->color) }}"
               class="form-control @error('color') is-invalid @enderror" placeholder="مثال: أبيض">
        @error('color') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    {{-- السعر اليومي --}}
    <div class="col-md-4">
        <label for="daily_rate" class="form-label">السعر اليومي <span class="text-danger">*</span></label>
        <div class="input-group has-validation">
            <input type="number" step="0.01" id="daily_rate" name="daily_rate"
                   value="{{ old('daily_rate', $car->daily_rate) }}"
                   class="form-control @error('daily_rate') is-invalid @enderror">
            <span class="input-group-text">{{ config('company.currency') }}</span>
            @error('daily_rate') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>
    </div>

    {{-- عداد الكيلومترات --}}
    <div class="col-md-4">
        <label for="mileage" class="form-label">عداد الكيلومترات <span class="text-danger">*</span></label>
        <div class="input-group has-validation">
            <input type="number" id="mileage" name="mileage" value="{{ old('mileage', $car->mileage) }}"
                class="form-control @error('mileage') is-invalid @enderror">
            <span class="input-group-text">كم</span>
            @error('mileage') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>
    </div>
        {{-- الحالة --}}
    <div class="col-md-4">
        <label for="status" class="form-label">الحالة <span class="text-danger">*</span></label>
        @if ($car->status === \App\Enums\CarStatus::Rented)
            {{-- السيارة مع عميل: الحالة ما تتبدلش من هني --}}
            <input type="hidden" name="status" value="{{ \App\Enums\CarStatus::Rented->value }}">
            <input type="text" id="status" class="form-control" value="مؤجرة (تتغير عند استلام السيارة)" disabled>
        @else
            <select id="status" name="status" class="form-select @error('status') is-invalid @enderror">
                @foreach ($statuses as $status)
                    @continue($status === \App\Enums\CarStatus::Rented)
                    <option value="{{ $status->value }}" @selected(old('status', $car->status?->value) === $status->value)>
                        {{ $status->label() }}
                    </option>
                @endforeach
            </select>
        @endif
        @error('status') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
    </div>

    {{-- الملاحظات --}}
    <div class="col-12">
        <label for="notes" class="form-label">ملاحظات</label>
        <textarea id="notes" name="notes" rows="3"
                  class="form-control @error('notes') is-invalid @enderror">{{ old('notes', $car->notes) }}</textarea>
        @error('notes') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

</div>