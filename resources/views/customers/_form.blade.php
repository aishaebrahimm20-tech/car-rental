{{-- حقول نموذج العميل: للإضافة والتعديل --}}
<div class="row g-3">

    {{-- الاسم الكامل --}}
    <div class="col-md-6">
        <label for="full_name" class="form-label">الاسم الكامل <span class="text-danger">*</span></label>
        <input type="text" id="full_name" name="full_name" value="{{ old('full_name', $customer->full_name) }}"
               class="form-control @error('full_name') is-invalid @enderror">
        @error('full_name') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    {{-- الهاتف --}}
    <div class="col-md-3">
        <label for="phone" class="form-label">رقم الهاتف <span class="text-danger">*</span></label>
        <input type="text" id="phone" name="phone" dir="ltr" value="{{ old('phone', $customer->phone) }}"
               class="form-control @error('phone') is-invalid @enderror" placeholder="091xxxxxxx">
        @error('phone') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    {{-- البريد --}}
    <div class="col-md-3">
        <label for="email" class="form-label">البريد الإلكتروني</label>
        <input type="email" id="email" name="email" dir="ltr" value="{{ old('email', $customer->email) }}"
               class="form-control @error('email') is-invalid @enderror">
        @error('email') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    {{-- الرقم الوطني --}}
    <div class="col-md-6">
        <label for="national_id" class="form-label">الرقم الوطني</label>
        <input type="text" id="national_id" name="national_id" dir="ltr"
               value="{{ old('national_id', $customer->national_id) }}"
               class="form-control @error('national_id') is-invalid @enderror" placeholder="12 رقمًا">
        <div class="form-text">للعملاء الليبيين.</div>
        @error('national_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    {{-- رقم الجواز --}}
    <div class="col-md-6">
        <label for="passport_number" class="form-label">رقم جواز السفر</label>
        <input type="text" id="passport_number" name="passport_number" dir="ltr"
               value="{{ old('passport_number', $customer->passport_number) }}"
               class="form-control @error('passport_number') is-invalid @enderror">
        <div class="form-text">للعملاء الأجانب.</div>
        @error('passport_number') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    {{-- رقم الرخصة --}}
    <div class="col-md-4">
        <label for="driving_license_number" class="form-label">رقم رخصة القيادة <span class="text-danger">*</span></label>
        <input type="text" id="driving_license_number" name="driving_license_number" dir="ltr"
               value="{{ old('driving_license_number', $customer->driving_license_number) }}"
               class="form-control @error('driving_license_number') is-invalid @enderror">
        @error('driving_license_number') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    {{-- انتهاء الرخصة --}}
    <div class="col-md-4">
        <label for="driving_license_expiry" class="form-label">تاريخ انتهاء الرخصة <span class="text-danger">*</span></label>
        <input type="date" id="driving_license_expiry" name="driving_license_expiry"
               value="{{ old('driving_license_expiry', $customer->driving_license_expiry?->format('Y-m-d')) }}"
               class="form-control @error('driving_license_expiry') is-invalid @enderror">
        @error('driving_license_expiry') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    {{-- تاريخ الميلاد --}}
    <div class="col-md-4">
        <label for="date_of_birth" class="form-label">تاريخ الميلاد</label>
        <input type="date" id="date_of_birth" name="date_of_birth"
               value="{{ old('date_of_birth', $customer->date_of_birth?->format('Y-m-d')) }}"
               class="form-control @error('date_of_birth') is-invalid @enderror">
        @error('date_of_birth') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    {{-- العنوان --}}
    <div class="col-12">
        <label for="address" class="form-label">العنوان</label>
        <input type="text" id="address" name="address" value="{{ old('address', $customer->address) }}"
               class="form-control @error('address') is-invalid @enderror">
        @error('address') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    {{-- الملاحظات --}}
    <div class="col-12">
        <label for="notes" class="form-label">ملاحظات</label>
        <textarea id="notes" name="notes" rows="3"
        class="form-control @error('notes') is-invalid @enderror">{{ old('notes', $customer->notes) }}</textarea>
        @error('notes') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

</div>