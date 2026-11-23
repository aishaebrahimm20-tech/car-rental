<?php

namespace App\Providers;

use App\Models\Setting;
use App\Models\User;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Paginator::useBootstrapFive();
        // صلاحية "admin": المدير بس
        Gate::define('admin', fn (User $user) => $user->isAdmin());

        $this->applyCompanySettings();

        // لو المنظومة منشورة على HTTPS، كل الروابط تطلع https
        if (str_starts_with((string) config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }
    }

    /**
     * نطبّقوا إعدادات الشركة (من صفحة "الإعدادات") فوق القيم الافتراضية في config/company.php
     * باش كل المنظومة (الشريط العلوي، العقد، المبالغ...) تستعمل القيم اللي حطّها المدير.
     */
    private function applyCompanySettings(): void
    {
        try {
            $settings = Setting::allCached();
        } catch (\Throwable) {
            // قاعدة البيانات مش جاهزة لحد الآن (أول تركيب أو أثناء الاختبارات): نخلّوا القيم الافتراضية
            return;
        }

        foreach (['name', 'phone', 'address', 'currency', 'logo'] as $key) {
            if (array_key_exists($key, $settings)) {
                config(["company.{$key}" => $settings[$key]]);
            }
        }

        // بنود العقد: كل سطر بند. لو فاضية نخلّوا البنود الافتراضية
        if (filled($settings['contract_terms'] ?? null)) {
            $terms = array_values(array_filter(array_map('trim', preg_split('/\R/', $settings['contract_terms']))));
            config(['company.contract_terms' => $terms]);
        }
    }
}
