<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

// إعدادات الشركة اللي يبدّلها المدير من صفحة "الإعدادات"
class Setting extends Model
{
    protected $fillable = ['key', 'value'];

    // نحفظوا الإعدادات في الكاش باش ما نقروهاش من قاعدة البيانات مع كل صفحة
    public const CACHE_KEY = 'company_settings';

    /** كل الإعدادات كمصفوفة: ['name' => '...', 'phone' => '...'] */
    public static function allCached(): array
    {
        return Cache::rememberForever(self::CACHE_KEY, fn () => static::pluck('value', 'key')->all());
    }

    /** حفظ مجموعة إعدادات مرة وحدة، ومسح الكاش باش تبان القيم الجديدة فورًا */
    public static function put(array $values): void
    {
        foreach ($values as $key => $value) {
            static::updateOrCreate(['key' => $key], ['value' => $value]);
        }

        Cache::forget(self::CACHE_KEY);
    }

    /**
     * يقسم نص بنود العقد لبنود: كل سطر بند، ويتجاهل الأسطر الفاضية.
     * مهم: العلامة u ضرورية مع العربي، من غيرها \R يقسم الكلمة عند حرف "م"
     * (لأن البايت الثاني من "م" هو 0x85 واللي يعتبره PCRE نهاية سطر).
     */
    public static function splitTerms(string $text): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/\R/u', $text) ?: [])));
    }
}
