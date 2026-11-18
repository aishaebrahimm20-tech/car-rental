<?php

// إعدادات الشركة: القيم الحقيقية لكل زبون تنكتب في ملف .env متاعه
return [
    'name'     => env('COMPANY_NAME', 'شركة تأجير السيارات'),
    'phone'    => env('COMPANY_PHONE', ''),
    'address'  => env('COMPANY_ADDRESS', ''),
    'currency' => env('COMPANY_CURRENCY', 'د.ل'),
];
