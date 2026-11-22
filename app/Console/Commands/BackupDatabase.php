<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Process;

// أمر النسخ الاحتياطي: php artisan backup:run
// ياخذ نسخة كاملة من قاعدة البيانات، ويمسح النسخ القديمة، وينسخها لمكان ثاني لو موجود
class BackupDatabase extends Command
{
    protected $signature = 'backup:run';

    protected $description = 'نسخة احتياطية كاملة من قاعدة البيانات';

    public function handle(): int
    {
        $db = config('database.connections.'.config('database.default'));

        if (($db['driver'] ?? null) !== 'mysql' && ($db['driver'] ?? null) !== 'mariadb') {
            $this->error('النسخ الاحتياطي يدعم MySQL/MariaDB فقط.');

            return self::FAILURE;
        }

        $mysqldump = config('backup.mysqldump_path');
        if (! File::exists($mysqldump)) {
            return $this->failWith("لم يتم العثور على mysqldump في: {$mysqldump}");
        }

        // 1) نجهّزوا المجلد واسم الملف (فيه التاريخ والوقت)
        $folder = config('backup.path');
        File::ensureDirectoryExists($folder);
        $file = $folder.DIRECTORY_SEPARATOR.'backup-'.now()->format('Y-m-d_His').'.sql';

        // 2) نشغّلوا mysqldump
        // كلمة السر نمرّروها كمتغير بيئة (MYSQL_PWD) مش في الأمر، باش ما تبانش لحد
        $result = Process::timeout(300)
            ->env(['MYSQL_PWD' => (string) ($db['password'] ?? '')])
            ->run([
                $mysqldump,
                '--host='.$db['host'],
                '--port='.$db['port'],
                '--user='.$db['username'],
                '--single-transaction',   // نسخة متماسكة من غير ما نوقّفوا المنظومة
                '--routines',
                '--default-character-set=utf8mb4',
                '--result-file='.$file,
                $db['database'],
            ]);

        // 3) نتأكدوا إن النسخة سليمة وكاملة
        if ($result->failed() || ! $this->isComplete($file)) {
            File::delete($file);

            return $this->failWith('فشل النسخ الاحتياطي: '.trim($result->errorOutput()));
        }

        $sizeKb = round(File::size($file) / 1024, 1);
        $this->info("✔ تم حفظ النسخة: {$file} ({$sizeKb} KB)");

        // 4) نسخة ثانية في مكان آخر (فلاشة / Google Drive) لو متضبطة
        $copyPath = config('backup.copy_path');
        if ($copyPath) {
            if (File::isDirectory($copyPath)) {
                File::copy($file, $copyPath.DIRECTORY_SEPARATOR.basename($file));
                $this->info("✔ ونسخة ثانية في: {$copyPath}");

                // الصور (فحص السيارات والشعار) ما تكونش في قاعدة البيانات، ننسخوها جنبها
                $copied = $this->mirrorFiles($copyPath.DIRECTORY_SEPARATOR.'files');
                $this->info("✔ الصور: تم نسخ {$copied} ملف جديد.");
            } else {
                $this->warn("⚠ المكان الثاني غير موجود (الفلاشة مش مركّبة؟): {$copyPath}");
                Log::warning("Backup copy path not found: {$copyPath}");
            }
        }

        // 5) نمسحوا النسخ الأقدم من المدة المحددة
        $deleted = $this->deleteOldBackups($folder);
        if ($deleted > 0) {
            $this->info("✔ تم مسح {$deleted} نسخة قديمة.");
        }

        Log::info("Backup completed: {$file} ({$sizeKb} KB)");

        return self::SUCCESS;
    }

    // ننسخوا ملفات الصور الجديدة بس (اللي مش موجودة في النسخة أو تغيّر حجمها)
    private function mirrorFiles(string $target): int
    {
        $sources = [
            'inspections' => storage_path('app/private/inspections'),
            'logos' => storage_path('app/public/logos'),
        ];

        $copied = 0;
        foreach ($sources as $name => $source) {
            if (! File::isDirectory($source)) {
                continue;
            }

            foreach (File::allFiles($source) as $item) {
                $destination = $target.DIRECTORY_SEPARATOR.$name.DIRECTORY_SEPARATOR.$item->getRelativePathname();
                if (File::exists($destination) && File::size($destination) === $item->getSize()) {
                    continue;
                }

                File::ensureDirectoryExists(dirname($destination));
                File::copy($item->getPathname(), $destination);
                $copied++;
            }
        }

        return $copied;
    }

    private function deleteOldBackups(string $folder): int
    {
        $limit = now()->subDays(config('backup.keep_days'))->getTimestamp();
        $deleted = 0;

        foreach (File::glob($folder.DIRECTORY_SEPARATOR.'backup-*.sql') as $old) {
            if (File::lastModified($old) < $limit) {
                File::delete($old);
                $deleted++;
            }
        }

        return $deleted;
    }

    // mysqldump يكتب "Dump completed" في آخر الملف لما يكمل بنجاح
    // نقروا آخر جزء من الملف بس (مش الملف كامل) باش ما نستهلكوش ذاكرة
    private function isComplete(string $file): bool
    {
        if (! File::exists($file) || File::size($file) === 0) {
            return false;
        }

        $handle = fopen($file, 'r');
        fseek($handle, max(0, File::size($file) - 512));
        $tail = fread($handle, 512);
        fclose($handle);

        return str_contains($tail, 'Dump completed');
    }

    // نكتبوا الخطأ في الشاشة وفي ملف السجل، ونرجعوا "فشل"
    private function failWith(string $message): int
    {
        $this->error($message);
        Log::error($message);

        return self::FAILURE;
    }
}
