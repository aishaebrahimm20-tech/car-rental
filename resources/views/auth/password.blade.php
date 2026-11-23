@extends('layouts.app')

@section('title', 'تغيير كلمة المرور')

@section('content')
    <div class="row justify-content-center">
        <div class="col-md-7 col-lg-5">
            <h1 class="h3 mb-4"><i class="bi bi-shield-lock"></i> تغيير كلمة المرور</h1>

            @if (session('warning'))
                <div class="alert alert-warning"><i class="bi bi-exclamation-triangle"></i> {{ session('warning') }}</div>
            @endif

            <div class="card border-0 shadow-sm">
                <div class="card-body p-4">
                    <form method="POST" action="{{ route('password.update') }}" novalidate>
                        @csrf
                        @method('PUT')

                        <div class="mb-3">
                            <label for="current_password" class="form-label">كلمة المرور الحالية</label>
                            <input type="password" id="current_password" name="current_password" dir="ltr"
                                   autocomplete="current-password" required
                                   class="form-control @error('current_password') is-invalid @enderror">
                            @error('current_password') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        <div class="mb-3">
                            <label for="password" class="form-label">كلمة المرور الجديدة</label>
                            <input type="password" id="password" name="password" dir="ltr"
                                   autocomplete="new-password" required minlength="{{ \App\Support\PasswordPolicy::MIN }}"
                                   class="form-control @error('password') is-invalid @enderror">
                            @error('password') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            <div class="form-text">{{ \App\Support\PasswordPolicy::MESSAGE }}</div>
                        </div>

                        <div class="mb-4">
                            <label for="password_confirmation" class="form-label">تأكيد كلمة المرور الجديدة</label>
                            <input type="password" id="password_confirmation" name="password_confirmation" dir="ltr"
                                   autocomplete="new-password" required class="form-control">
                        </div>

                        <button type="submit" class="btn btn-primary w-100">
                            <i class="bi bi-check2-circle"></i> حفظ كلمة المرور
                        </button>
                    </form>
                </div>
            </div>

            <div class="small text-muted mt-3">
                <i class="bi bi-info-circle"></i> بعد التغيير، أي جهاز ثاني داخل بحسابك يطلع تلقائيًا.
            </div>
        </div>
    </div>
@endsection
