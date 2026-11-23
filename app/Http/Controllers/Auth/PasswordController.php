<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Support\PasswordPolicy;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

// تغيير كلمة المرور للمستخدم نفسه
class PasswordController extends Controller
{
    public function edit()
    {
        return view('auth.password');
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', 'different:current_password', ...PasswordPolicy::rules()],
        ], [
            'current_password.required' => 'اكتب كلمة المرور الحالية.',
            'current_password.current_password' => 'كلمة المرور الحالية غير صحيحة.',
            'password.required' => 'اكتب كلمة المرور الجديدة.',
            'password.different' => 'كلمة المرور الجديدة لازم تكون مختلفة عن الحالية.',
            ...PasswordPolicy::messages(),
        ]);

        $user = $request->user();
        $user->forceFill([
            'password' => $data['password'],
            'must_change_password' => false,
        ])->save();

        // نطلعوا الحساب من أي جهاز ثاني (لو حد كان عارف كلمة المرور القديمة)
        DB::table('sessions')
            ->where('user_id', $user->id)
            ->where('id', '!=', $request->session()->getId())
            ->delete();

        $request->session()->regenerate();

        return redirect()->route('dashboard')->with('success', 'تم تغيير كلمة المرور بنجاح.');
    }
}
