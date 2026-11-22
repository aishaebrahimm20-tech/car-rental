<?php

namespace App\Http\Controllers;

use App\Enums\InspectionType;
use App\Http\Requests\InspectionRequest;
use App\Models\Booking;
use App\Models\Inspection;
use App\Models\InspectionPhoto;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

class InspectionController extends Controller
{
    // تقرير الفحص: مقارنة التسليم والإرجاع جنب بعض (قابل للطباعة)
    public function index(Booking $booking)
    {
        $booking->load(['customer', 'car', 'inspections.photos', 'inspections.user']);

        if ($booking->inspections->isEmpty()) {
            return redirect()
                ->route('bookings.show', $booking)
                ->with('error', 'لا يوجد فحص مسجّل لهذا الحجز بعد.');
        }

        return view('inspections.index', [
            'booking' => $booking,
            'pickup' => $booking->inspection(InspectionType::Pickup),
            'return' => $booking->inspection(InspectionType::Return),
        ]);
    }

    // نموذج الفحص
    public function create(Booking $booking, InspectionType $type)
    {
        $booking->load(['customer', 'car', 'inspections.photos']);

        if (! $booking->canInspect($type)) {
            return redirect()
                ->route('bookings.show', $booking)
                ->with('error', 'لا يمكن تسجيل '.$type->label().' لهذا الحجز الآن.');
        }

        return view('inspections.create', [
            'booking' => $booking,
            'type' => $type,
            // في فحص الإرجاع نوريو حالة السيارة وقت التسليم للمقارنة
            'previous' => $type === InspectionType::Return ? $booking->inspection(InspectionType::Pickup) : null,
        ]);
    }

    // حفظ الفحص وصوره
    public function store(InspectionRequest $request, Booking $booking, InspectionType $type)
    {
        $booking->load('inspections');

        if (! $booking->canInspect($type)) {
            return redirect()
                ->route('bookings.show', $booking)
                ->with('error', 'لا يمكن تسجيل '.$type->label().' لهذا الحجز الآن.');
        }

        $checked = (array) $request->input('checklist', []);
        $stored = [];   // الصور اللي انحفظت (نمسحوها لو صار خطأ)

        try {
            $inspection = DB::transaction(function () use ($request, $booking, $type, $checked, &$stored) {
                $inspection = $booking->inspections()->create([
                    'type' => $type,
                    'user_id' => $request->user()->id,
                    'fuel_level' => $request->integer('fuel_level'),
                    'checklist' => collect(Inspection::CHECKLIST)
                        ->mapWithKeys(fn ($label, $key) => [$key => in_array($key, $checked, true)])
                        ->all(),
                    'notes' => $request->input('notes'),
                ]);

                // الصور الثابتة (أمام، خلف، ...)
                foreach (array_keys(InspectionPhoto::POSITIONS) as $position) {
                    if ($request->hasFile("photos.$position")) {
                        $stored[] = $path = $request->file("photos.$position")->store($inspection->folder(), 'local');
                        $inspection->photos()->create(['position' => $position, 'path' => $path]);
                    }
                }

                // الصور الإضافية (أضرار وتفاصيل)
                foreach ($request->file('extras', []) as $file) {
                    $stored[] = $path = $file->store($inspection->folder(), 'local');
                    $inspection->photos()->create(['position' => 'extra', 'path' => $path]);
                }

                return $inspection;
            });
        } catch (UniqueConstraintViolationException) {
            // الفحص انحفظ قبل (مثلًا ضغطة مزدوجة على الزر)
            Storage::disk('local')->delete($stored);

            return redirect()
                ->route('bookings.show', $booking)
                ->with('error', $type->label().' مسجّل مسبقًا لهذا الحجز.');
        } catch (Throwable $e) {
            Storage::disk('local')->delete($stored);
            throw $e;
        }

        $count = $inspection->photos()->count();

        return redirect()
            ->route('bookings.show', $booking)
            ->with('success', 'تم حفظ '.$type->label()." مع {$count} صور.");
    }

    // حذف فحص (للمدير بس، لو انسجّل بالغلط)
    public function destroy(Booking $booking, Inspection $inspection)
    {
        $label = $inspection->type->label();
        $inspection->delete();   // الصور تنمسح تلقائيًا (Inspection::booted)

        return redirect()
            ->route('bookings.show', $booking)
            ->with('success', "تم حذف {$label} وصوره. يمكنك تسجيله من جديد.");
    }

    // عرض صورة: الصور في مجلد خاص، وما تنفتحش إلا لموظف مسجّل دخول
    public function photo(InspectionPhoto $photo)
    {
        $disk = Storage::disk('local');
        abort_unless($disk->exists($photo->path), 404);

        return $disk->response($photo->path, null, [
            'Cache-Control' => 'private, max-age=86400',
        ]);
    }
}
