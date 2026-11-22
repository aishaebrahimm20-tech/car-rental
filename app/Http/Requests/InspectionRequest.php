<?php

namespace App\Http\Requests;

use App\Models\Inspection;
use App\Models\InspectionPhoto;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class InspectionRequest extends FormRequest
{
    // أي موظف مسجّل يقدر يدير فحص
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        // صورة: jpg/png/webp، وأقصى حجم 6 ميغا (المتصفح يصغّرها قبل الرفع أصلًا)
        $image = ['image', 'mimes:jpg,jpeg,png,webp', 'max:6144'];

        $rules = [
            'fuel_level' => ['required', 'integer', Rule::in(array_keys(Inspection::FUEL_LEVELS))],
            'checklist' => ['nullable', 'array'],
            'checklist.*' => ['string', Rule::in(array_keys(Inspection::CHECKLIST))],
            'notes' => ['nullable', 'string', 'max:1000'],
            'photos' => ['nullable', 'array'],
            'extras' => ['nullable', 'array', 'max:'.InspectionPhoto::MAX_EXTRAS],
            'extras.*' => $image,
        ];

        foreach (array_keys(InspectionPhoto::POSITIONS) as $position) {
            $required = in_array($position, InspectionPhoto::REQUIRED, true) ? 'required' : 'nullable';
            $rules["photos.$position"] = [$required, ...$image];
        }

        return $rules;
    }

    public function messages(): array
    {
        return [
            'fuel_level.required' => 'اختر مستوى الوقود.',
            'fuel_level.in' => 'مستوى الوقود غير صحيح.',
            'photos.*.required' => 'صورة :attribute مطلوبة.',
            'photos.*.image' => 'ملف :attribute لازم يكون صورة.',
            'photos.*.mimes' => 'صورة :attribute لازم تكون JPG أو PNG أو WEBP.',
            'photos.*.max' => 'صورة :attribute كبيرة جدًا (الحد 6 ميغا).',
            'extras.max' => 'أقصى عدد للصور الإضافية :max صور.',
            'extras.*.image' => 'كل الصور الإضافية لازم تكون صور.',
            'extras.*.mimes' => 'الصور الإضافية لازم تكون JPG أو PNG أو WEBP.',
            'extras.*.max' => 'صورة إضافية كبيرة جدًا (الحد 6 ميغا).',
            'notes.max' => 'الملاحظات طويلة جدًا (الحد 1000 حرف).',
        ];
    }

    public function attributes(): array
    {
        $attributes = [];
        foreach (InspectionPhoto::POSITIONS as $position => $label) {
            $attributes["photos.$position"] = $label;
        }

        return $attributes;
    }
}
