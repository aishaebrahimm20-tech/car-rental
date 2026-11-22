<?php

// إعدادات النسخ الاحتياطي لقاعدة البيانات
// كل قيمة تتبدّل من ملف .env عند كل زبون
return [

    // مكان برنامج mysqldump (يجي مع XAMPP)
    'mysqldump_path' => env('BACKUP_MYSQLDUMP_PATH', 'C:\xampp\mysql\bin\mysqldump.exe'),

    // المجلد اللي تنحفظ فيه النسخ داخل المشروع
    'path' => storage_path('app/backups'),

    // كم يوم نخلّوا النسخ القديمة قبل ما تنمسح
    'keep_days' => (int) env('BACKUP_KEEP_DAYS', 30),

    // مكان ثاني (فلاشة أو مجلد Google Drive) ننسخوا فيه كل نسخة احتياطًا
    // مثال: BACKUP_COPY_PATH="E:\CarRentalBackups"
    'copy_path' => env('BACKUP_COPY_PATH'),
];
