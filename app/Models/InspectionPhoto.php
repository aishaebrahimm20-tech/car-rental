<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InspectionPhoto extends Model
{
    // جهات التصوير الثابتة
    public const POSITIONS = [
        'front' => 'الأمام',
        'back' => 'الخلف',
        'right' => 'الجانب الأيمن',
        'left' => 'الجانب الأيسر',
        'interior' => 'الداخل (المقاعد)',
        'dashboard' => 'العداد والوقود',
    ];

    // الصور الإجبارية (الجهات الأربع من برا)
    public const REQUIRED = ['front', 'back', 'right', 'left'];

    // أقصى عدد للصور الإضافية (أضرار، خدوش قريبة...)
    public const MAX_EXTRAS = 8;

    protected $fillable = [
        'inspection_id',
        'position',
        'path',
    ];

    /** @return BelongsTo<Inspection, $this> */
    public function inspection(): BelongsTo
    {
        return $this->belongsTo(Inspection::class);
    }

    public function label(): string
    {
        return self::POSITIONS[$this->position] ?? 'صورة إضافية';
    }

    // رابط الصورة (يمر على المنظومة ويحتاج تسجيل دخول)
    public function url(): string
    {
        return route('inspections.photo', $this);
    }
}
