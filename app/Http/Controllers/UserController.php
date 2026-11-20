<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Http\Requests\UserRequest;
use App\Models\User;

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
            'user'  => new User(['role' => UserRole::Employee, 'is_active' => true]),
            'roles' => UserRole::cases(),
        ]);
    }

    // حفظ المستخدم الجديد (كلمة المرور تتشفّر تلقائيًا من الموديل)
    public function store(UserRequest $request)
    {
        User::create($request->validated());

        return redirect()
            ->route('users.index')
            ->with('success', 'تمت إضافة المستخدم بنجاح.');
    }

    // نموذج تعديل مستخدم
    public function edit(User $user)
    {
        return view('users.edit', [
            'user'  => $user,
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

        $user->update($data);

        return redirect()
            ->route('users.index')
            ->with('success', 'تم تحديث بيانات المستخدم بنجاح.');
    }
}
