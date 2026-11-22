@extends('layouts.app')

@section('title', 'الإعدادات')

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3 mb-0">إعدادات الشركة</h1>
    </div>

    <form method="POST" action="{{ route('settings.update') }}" enctype="multipart/form-data" novalidate>
        @csrf
        @method('PUT')

        <div class="row g-4">

            {{-- ===== بيانات الشركة ===== --}}
            <div class="col-lg-7">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-header bg-white fw-bold">
                        <i class="bi bi-building"></i> بيانات الشركة
                    </div>
                    <div class="card-body p-4">
                        <div class="row g-3">
                            <div class="col-12">
                                <label for="name" class="form-label">اسم الشركة <span class="text-danger">*</span></label>
                                <input type="text" id="name" name="name" value="{{ old('name', $company['name']) }}"
                                       class="form-control @error('name') is-invalid @enderror">
                                @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>

                            <div class="col-md-6">
                                <label for="phone" class="form-label">الهاتف</label>
                                <input type="text" id="phone" name="phone" dir="ltr" value="{{ old('phone', $company['phone']) }}"
                                       class="form-control @error('phone') is-invalid @enderror">
                                @error('phone') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>

                            <div class="col-md-6">
                                <label for="currency" class="form-label">العملة <span class="text-danger">*</span></label>
                                <input type="text" id="currency" name="currency" value="{{ old('currency', $company['currency']) }}"
                                       class="form-control @error('currency') is-invalid @enderror">
                                @error('currency') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>

                            <div class="col-12">
                                <label for="address" class="form-label">العنوان</label>
                                <input type="text" id="address" name="address" value="{{ old('address', $company['address']) }}"
                                       class="form-control @error('address') is-invalid @enderror">
                                @error('address') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- ===== الشعار ===== --}}
            <div class="col-lg-5">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-header bg-white fw-bold">
                        <i class="bi bi-image"></i> الشعار
                    </div>
                    <div class="card-body p-4">
                        <div class="text-center border rounded-3 bg-body-tertiary p-3 mb-3">
                            @if ($company['logo'])
                                <img src="{{ asset('storage/'.$company['logo']) }}" alt="شعار الشركة الحالي"
                                     style="max-height: 110px; max-width: 100%;">
                            @else
                                <i class="bi bi-image text-muted" style="font-size: 3rem;"></i>
                                <div class="small text-muted">لا يوجد شعار</div>
                            @endif
                        </div>

                        <label for="logo" class="form-label">رفع شعار جديد</label>
                        <input type="file" id="logo" name="logo" accept=".png,.jpg,.jpeg,.webp"
                               class="form-control @error('logo') is-invalid @enderror">
                        @error('logo') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        <div class="form-text">PNG أو JPG أو WEBP، أقل من 1 ميجابايت. يظهر في الشريط العلوي والعقد وصفحة الدخول.</div>

                        @if ($company['logo'])
                            <div class="form-check mt-3">
                                <input type="checkbox" id="remove_logo" name="remove_logo" value="1" class="form-check-input">
                                <label for="remove_logo" class="form-check-label text-danger">حذف الشعار الحالي</label>
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            {{-- ===== بنود العقد ===== --}}
            <div class="col-12">
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white fw-bold">
                        <i class="bi bi-file-earmark-text"></i> بنود العقد
                    </div>
                    <div class="card-body p-4">
                        <label for="contract_terms" class="form-label">اكتب كل بند في سطر منفصل</label>
                        <textarea id="contract_terms" name="contract_terms" rows="8"
                                  class="form-control @error('contract_terms') is-invalid @enderror">{{ old('contract_terms', implode("\n", $company['contract_terms'])) }}</textarea>
                        @error('contract_terms') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        <div class="form-text">لو تركت الخانة فارغة، تُستخدم البنود الافتراضية.</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="mt-4">
            <button type="submit" class="btn btn-primary">
                <i class="bi bi-check-lg"></i> حفظ الإعدادات
            </button>
        </div>
    </form>
@endsection
