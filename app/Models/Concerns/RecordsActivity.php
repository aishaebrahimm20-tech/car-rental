<?php

namespace App\Models\Concerns;

use App\Models\ActivityLog;
use Illuminate\Database\Eloquent\Model;

/**
 * أي موديل فيه هذا الـ trait، الإضافة والتعديل والحذف فيه تتسجّل تلقائيًا في سجل العمليات.
 * الموديل لازم يعرّف:
 *  - activityLabel(): اسم العنصر بالعربي (مثلًا: السيارة كيا سيراتو)
 *  - activityFields(): الأعمدة اللي نتابعوا تعديلاتها وأسماءها بالعربي
 */
trait RecordsActivity
{
    protected static function bootRecordsActivity(): void
    {
        foreach (['created', 'updated', 'deleted'] as $event) {
            static::registerModelEvent($event, function (Model $model) use ($event) {
                /** @var Model&self $model */
                $model->logActivity($event);
            });
        }
    }

    // اسم العنصر بالعربي في السجل
    abstract public function activityLabel(): string;

    // الأحداث اللي نسجلوها (الموديل يقدر يغيّرها)
    /** @return list<string> */
    public function activityEvents(): array
    {
        return ['created', 'updated', 'deleted'];
    }

    /** @return array<string, string> */
    public function activityFields(): array
    {
        return [];
    }

    public function logActivity(string $event): void
    {
        if (! ActivityLog::enabled() || ! in_array($event, $this->activityEvents(), true)) {
            return;
        }

        $changes = [];
        if ($event === 'updated') {
            $changes = $this->activityChanges();
            if ($changes === []) {
                return;   // تغيّر شي مش مهم (مثلًا وقت آخر تحديث)
            }
        }

        ActivityLog::record($event, ActivityLog::EVENTS[$event][0].' '.$this->activityLabel(), $this, $changes);
    }

    // القيمة القديمة والجديدة لكل حقل تغيّر
    /** @return array<string, array{old: ?string, new: ?string}> */
    protected function activityChanges(): array
    {
        $fields = $this->activityFields();
        $changes = [];

        foreach (array_keys($this->getChanges()) as $key) {
            if (! isset($fields[$key])) {
                continue;
            }

            // كلمة المرور ما نسجلوهاش أبدًا، بس نقولوا إنها تغيّرت
            if ($key === 'password') {
                $changes[$fields[$key]] = ['old' => null, 'new' => '(تم تغييرها)'];

                continue;
            }

            $old = ActivityLog::format($this->getOriginal($key));
            $new = ActivityLog::format($this->getAttribute($key));
            if ($old !== $new) {
                $changes[$fields[$key]] = ['old' => $old, 'new' => $new];
            }
        }

        return $changes;
    }
}
