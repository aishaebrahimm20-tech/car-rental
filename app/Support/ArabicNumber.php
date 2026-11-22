<?php

namespace App\Support;

// تحويل الأرقام لكلمات عربية (للإيصالات): 350 ← ثلاثمائة وخمسون
class ArabicNumber
{
    private const ONES = [
        '', 'واحد', 'اثنان', 'ثلاثة', 'أربعة', 'خمسة', 'ستة', 'سبعة', 'ثمانية', 'تسعة',
        'عشرة', 'أحد عشر', 'اثنا عشر', 'ثلاثة عشر', 'أربعة عشر', 'خمسة عشر',
        'ستة عشر', 'سبعة عشر', 'ثمانية عشر', 'تسعة عشر',
    ];

    private const TENS = ['', '', 'عشرون', 'ثلاثون', 'أربعون', 'خمسون', 'ستون', 'سبعون', 'ثمانون', 'تسعون'];

    private const HUNDREDS = [
        '', 'مائة', 'مائتان', 'ثلاثمائة', 'أربعمائة', 'خمسمائة',
        'ستمائة', 'سبعمائة', 'ثمانمائة', 'تسعمائة',
    ];

    // [مفرد، مثنى، جمع (3-10)]
    private const SCALES = [
        1_000_000_000 => ['مليار', 'ملياران', 'مليارات'],
        1_000_000 => ['مليون', 'مليونان', 'ملايين'],
        1_000 => ['ألف', 'ألفان', 'آلاف'],
    ];

    public static function words(int $number): string
    {
        if ($number === 0) {
            return 'صفر';
        }

        $parts = [];
        foreach (self::SCALES as $scale => [$one, $two, $plural]) {
            $count = intdiv($number, $scale);
            $number %= $scale;

            if ($count === 0) {
                continue;
            }

            $parts[] = match (true) {
                $count === 1 => $one,
                $count === 2 => $two,
                $count <= 10 => self::belowThousand($count).' '.$plural,
                default => self::belowThousand($count).' '.$one,
            };
        }

        if ($number > 0) {
            $parts[] = self::belowThousand($number);
        }

        return implode(' و', $parts);
    }

    // المبلغ كتابة: "فقط ثلاثمائة وخمسون دينار ليبي لا غير"
    public static function money(float $amount, string $currency = 'د.ل'): string
    {
        $isDinar = in_array(trim($currency), ['د.ل', 'دينار', 'LYD'], true);
        $whole = (int) floor(round($amount, 3));
        // الدينار الليبي = 1000 درهم
        $fraction = (int) round((round($amount, 3) - $whole) * ($isDinar ? 1000 : 100));

        $text = 'فقط '.self::words($whole).' '.($isDinar ? 'دينار ليبي' : $currency);
        if ($fraction > 0) {
            $text .= ' و'.self::words($fraction).' '.($isDinar ? 'درهم' : 'من مائة');
        }

        return $text.' لا غير';
    }

    private static function belowThousand(int $number): string
    {
        $parts = [];

        if ($number >= 100) {
            $parts[] = self::HUNDREDS[intdiv($number, 100)];
            $number %= 100;
        }

        if ($number > 0) {
            if ($number < 20) {
                $parts[] = self::ONES[$number];
            } else {
                $unit = $number % 10;
                $tens = self::TENS[intdiv($number, 10)];
                $parts[] = $unit > 0 ? self::ONES[$unit].' و'.$tens : $tens;
            }
        }

        return implode(' و', $parts);
    }
}
