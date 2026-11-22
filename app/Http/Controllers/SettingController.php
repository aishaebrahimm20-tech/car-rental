<?php

namespace App\Http\Controllers;

use App\Http\Requests\SettingRequest;
use App\Models\Setting;
use Illuminate\Support\Facades\Storage;

// صفحة إعدادات الشركة: الاسم، الهاتف، العنوان، العملة، الشعار، بنود العقد
class SettingController extends Controller
{
    public function edit()
    {
        return view('settings.edit', ['company' => config('company')]);
    }

    public function update(SettingRequest $request)
    {
        $data = $request->validated();

        $values = [
            'name' => $data['name'],
            'phone' => $data['phone'] ?? '',
            'address' => $data['address'] ?? '',
            'currency' => $data['currency'],
            // لو فاضية، المنظومة ترجع للبنود الافتراضية
            'contract_terms' => trim($data['contract_terms'] ?? ''),
        ];

        $oldLogo = config('company.logo');

        // حذف الشعار الحالي
        if ($request->boolean('remove_logo') && $oldLogo) {
            Storage::disk('public')->delete($oldLogo);
            $values['logo'] = null;
        }

        // رفع شعار جديد (يحل محل القديم)
        if ($request->hasFile('logo')) {
            if ($oldLogo) {
                Storage::disk('public')->delete($oldLogo);
            }
            $values['logo'] = $request->file('logo')->store('logos', 'public');
        }

        Setting::put($values);

        return redirect()->route('settings.edit')->with('success', 'تم حفظ الإعدادات بنجاح.');
    }
}
