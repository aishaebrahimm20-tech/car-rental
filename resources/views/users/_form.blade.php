{{-- حقول نموذج المستخدم: للإضافة والتعديل --}}
<div class="row g-3">

    {{-- الاسم --}}
    <div class="col-md-6">
        <label for="name" class="form-label">الاسم <span class="text-danger">*</span></label>
        <input type="text" id="name" name="name" value="{{ old('name', $user->name) }}"
               class="form-control @error('name') is-invalid @enderror">
        @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    {{-- البريد --}}
    <div class="col-md-6">
        <label for="email" class="form-label">البريد الإلكتروني <span class="text-danger">*</span></label>
        <input type="email" id="email" name="email" dir="ltr" value="{{ old('email', $user->email) }}"
               class="form-control @error('email') is-invalid @enderror">
        @error('email') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    {{-- الدور --}}
    <div class="col-md-6">
        <label for="role" class="form-label">الدور <span class="text-danger">*</span></label>
        <select id="role" name="role" class="form-select @error('role') is-invalid @enderror">
            @foreach ($roles as $role)
                <option value="{{ $role->value }}" @selected(old('role', $user->role?->value) === $role->value)>
                    {{ $role->label() }}
                </option>
            @endforeach
        </select>
        @error('role') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    {{-- الحالة (مفتاح تشغيل/إيقاف) --}}
    <div class="col-md-6 d-flex align-items-end">
        <div class="form-check form-switch mb-2">
            {{-- لو المفتاح مطفي، المتصفح ما يبعتش شيء، فنبعتوا 0 من الخانة المخفية هذي --}}
            <input type="hidden" name="is_active" value="0">
            <input type="checkbox" id="is_active" name="is_active" value="1" role="switch"
                   class="form-check-input" @checked(old('is_active', $user->is_active))>
            <label for="is_active" class="form-check-label">الحساب مفعّل</label>
        </div>
    </div>

    {{-- كلمة المرور --}}
    <div class="col-md-6">
        <label for="password" class="form-label">
            كلمة المرور
            @unless ($user->exists) <span class="text-danger">*</span> @endunless
        </label>
        <input type="password" id="password" name="password" dir="ltr" autocomplete="new-password"
               class="form-control @error('password') is-invalid @enderror">
        <div class="form-text">
            @if ($user->exists) اتركها فارغة إذا لا تريد تغييرها. @endif
            {{ \App\Support\PasswordPolicy::MESSAGE }}
            <br><i class="bi bi-info-circle"></i> كلمة المرور مؤقتة: المستخدم حيغيّرها بنفسه أول ما يدخل.
        </div>
        @error('password') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    {{-- تأكيد كلمة المرور --}}
    <div class="col-md-6">
        <label for="password_confirmation" class="form-label">تأكيد كلمة المرور</label>
        <input type="password" id="password_confirmation" name="password_confirmation" dir="ltr"
            autocomplete="new-password" class="form-control">
    </div>

</div>