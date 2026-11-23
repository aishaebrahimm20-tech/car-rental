<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Http\Requests\UserRequest;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class UserController extends Controller
{
    // قائمة المستخدمين
    public function index()
    {
        return view('users.index', [
            'users' => User::orderBy('name')->paginate(15),
        ]);
    }

    // نموذج إضافة مستخدم
    public function create()
    {
        return view('users.create', [
            'user' => new User(['role' => UserRole::Employee, 'is_active' => true]),
            'roles' => UserRole::cases(),
        ]);
    }

    // حفظ المستخدم الجديد (كلمة المرور تتشفّر تلقائيًا من الموديل)
    public function store(UserRequest $request)
    {
        // كلمة المرور اللي حطها المدير مؤقتة: الموظف يغيّرها أول ما يدخل (المدير ما يعرفهاش بعدها)
        User::create($request->validated())
            ->forceFill(['must_change_password' => true])
            ->save();

        return redirect()
            ->route('users.index')
            ->with('success', 'تمت إضافة المستخدم بنجاح.');
    }

    // نموذج تعديل مستخدم
    public function edit(User $user)
    {
        return view('users.edit', [
            'user' => $user,
            'roles' => UserRole::cases(),
        ]);
    }

    // حفظ التعديلات
    public function update(UserRequest $request, User $user)
    {
        $data = $request->validated();

        // لو خانة كلمة المرور فاضية، ما نبدلوهاش
        if (blank($data['password'] ?? null)) {
            unset($data['password']);
        }

        // حماية: المدير ما يقدرش يوقف حسابه أو ينزّل دوره بنفسه
        $isSelf = $user->is($request->user());
        if ($isSelf && (! $data['is_active'] || $data['role'] !== UserRole::Admin->value)) {
            return back()
                ->withInput()
                ->with('error', 'لا يمكنك إيقاف حسابك أو تغيير دورك بنفسك.');
        }

        $passwordReset = isset($data['password']);
        $user->update($data);

        if (! $isSelf && $passwordReset) {
            // المدير عيّن كلمة مرور جديدة لموظف ← مؤقتة، يغيّرها أول دخول
            $user->forceFill(['must_change_password' => true])->save();
        }

        // لو الحساب توقف أو تغيّرت كلمة مروره ← نطلعوه من كل الأجهزة
        if (! $isSelf && ($passwordReset || ! $user->is_active)) {
            DB::table('sessions')->where('user_id', $user->id)->delete();
        }

        return redirect()
            ->route('users.index')
            ->with('success', 'تم تحديث بيانات المستخدم بنجاح.');
    }
}
