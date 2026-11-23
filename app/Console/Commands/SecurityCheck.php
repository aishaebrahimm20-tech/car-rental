<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Support\PasswordPolicy;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;

// فحص أمان المنظومة قبل التسليم للزبون (وبعد أي تحديث)
// الاستعمال: php artisan app:security-check
class SecurityCheck extends Command
{
    protected $signature = 'app:security-check';

    protected $description = 'فحص إعدادات الأمان قبل تسليم المنظومة للزبون';

    private int $failures = 0;

    private int $warnings = 0;

    public function handle(): int
    {
        $this->newLine();
        $this->line('<options=bold>🔒 فحص أمان المنظومة</>');
        $this->newLine();

        // ===== الإعدادات =====
        $this->check(app()->isProduction(), 'وضع التشغيل production', 'APP_ENV لازم يكون production عند الزبون');
        $this->check(! config('app.debug'), 'وضع التصحيح مقفول', 'APP_DEBUG=true يكشف الكود وكلمات السر لو صار خطأ! خليه false');
        $this->check(filled(config('app.key')), 'مفتاح التشفير موجود', 'شغّل: php artisan key:generate');
        $this->check(config('session.encrypt') === true, 'الجلسات مشفّرة', 'حط SESSION_ENCRYPT=true في .env', warnOnly: true);
        $this->check((int) config('session.lifetime') <= 240, 'الخروج التلقائي بعد عدم الاستعمال ('.config('session.lifetime').' دقيقة)', 'SESSION_LIFETIME طويل، الأفضل 120 أو أقل', warnOnly: true);

        // ===== HTTPS =====
        $https = str_starts_with((string) config('app.url'), 'https://');
        $this->check($https, 'الاتصال مشفّر HTTPS', 'APP_URL مش https (عادي لو المنظومة على الشبكة الداخلية بس، ضروري لو على الإنترنت)', warnOnly: true);
        if ($https) {
            $this->check((bool) config('session.secure'), 'الكوكيز تنبعث على HTTPS بس', 'حط SESSION_SECURE_COOKIE=true في .env');
        }

        // ===== الحسابات =====
        $weak = User::where('is_active', true)->get()->filter(function (User $user) {
            foreach (PasswordPolicy::defaults() as $password) {
                if (Hash::check($password, $user->password)) {
                    return true;
                }
            }

            return false;
        });
        $this->check($weak->isEmpty(), 'ما فيش حسابات بكلمات سر تجريبية',
            'حسابات بكلمة سر معروفة: '.$weak->pluck('email')->implode('، ').' ← غيّرها أو وقّف الحساب');

        $demo = User::where('is_active', true)->whereIn('email', ['admin@carrental.ly', 'employee@carrental.ly', 'sara@carrental.ly'])->pluck('email');
        $this->check($demo->isEmpty(), 'ما فيش حسابات تجريبية مفعّلة', 'حسابات تجريبية: '.$demo->implode('، ').' ← وقّفها من صفحة المستخدمين', warnOnly: true);

        $this->check(User::where('role', \App\Enums\UserRole::Admin)->where('is_active', true)->exists(), 'فيه حساب مدير مفعّل', 'شغّل: php artisan app:create-admin');

        // ===== الملفات =====
        $this->check(is_writable(storage_path()) && is_writable(base_path('bootstrap/cache')), 'مجلدات التخزين قابلة للكتابة', 'storage و bootstrap/cache لازم تكون قابلة للكتابة');
        $this->check(File::exists(public_path('storage')), 'رابط الملفات العامة (الشعار) موجود', 'شغّل: php artisan storage:link', warnOnly: true);
        $this->check(! File::exists(public_path('hot')), 'المنظومة مش في وضع npm run dev', 'احذف الملف public/hot وشغّل npm run build');
        $this->check(File::exists(public_path('build/manifest.json')), 'ملفات التصميم مبنية (npm run build)', 'شغّل: npm run build');
        $this->check(! File::exists(public_path('.env')) && ! File::exists(public_path('phpinfo.php')), 'ما فيش ملفات حساسة داخل public', 'احذف أي .env أو phpinfo.php من مجلد public');

        // ===== النسخ الاحتياطي =====
        $backups = collect(File::glob(config('backup.path').DIRECTORY_SEPARATOR.'*.sql'));
        $latest = $backups->map(fn ($f) => filemtime($f))->max();
        $this->check($latest && $latest > now()->subDays(2)->timestamp,
            'آخر نسخة احتياطية: '.($latest ? date('Y-m-d H:i', $latest) : 'ما فيش'),
            'ما فيش نسخة احتياطية في آخر يومين ← شغّل install-backup.bat');
        $copy = config('backup.copy_path');
        $this->check(filled($copy) && File::isDirectory($copy), 'النسخة الثانية (فلاشة/Drive) مضبوطة', 'BACKUP_COPY_PATH فاضي أو المجلد مش موجود', warnOnly: true);

        // ===== PHP =====
        $this->check(class_exists(\ZipArchive::class), 'إضافة zip شغالة (تصدير Excel)', 'فعّل extension=zip في php.ini (بدونها التصدير يطلع CSV)', warnOnly: true);
        $this->check(app()->configurationIsCached(), 'الإعدادات محفوظة (أسرع)', 'شغّل: php artisan optimize', warnOnly: true);

        $this->newLine();
        if ($this->failures === 0 && $this->warnings === 0) {
            $this->info('✔ ممتاز! المنظومة جاهزة للتسليم.');
        } elseif ($this->failures === 0) {
            $this->warn("⚠ ما فيش مشاكل خطيرة، لكن فيه {$this->warnings} ملاحظة تستاهل تراجعها.");
        } else {
            $this->error("✘ فيه {$this->failures} مشكلة لازم تتصلح قبل التسليم (و{$this->warnings} ملاحظة).");
        }

        return $this->failures === 0 ? self::SUCCESS : self::FAILURE;
    }

    private function check(bool $ok, string $label, string $fix, bool $warnOnly = false): void
    {
        if ($ok) {
            $this->line("  <fg=green>✔</> {$label}");

            return;
        }

        if ($warnOnly) {
            $this->warnings++;
            $this->line("  <fg=yellow>⚠</> {$fix}");
        } else {
            $this->failures++;
            $this->line("  <fg=red>✘</> {$fix}");
        }
    }
}
