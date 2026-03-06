<?php

namespace App\Support;

use App\Models\AppSetting;
use Illuminate\Support\Facades\Cache;

class AppSettings
{
    private const REGISTRATION_ENABLED_KEY = 'registration_enabled';

    private const REGISTRATION_ENABLED_CACHE_KEY = 'app_settings.registration_enabled';

    public function registrationEnabled(): bool
    {
        return Cache::rememberForever(self::REGISTRATION_ENABLED_CACHE_KEY, function (): bool {
            $value = AppSetting::query()
                ->where('key', self::REGISTRATION_ENABLED_KEY)
                ->value('value');

            if ($value === null) {
                return true;
            }

            return in_array(strtolower((string) $value), ['1', 'true', 'yes', 'on'], true);
        });
    }

    public function setRegistrationEnabled(bool $enabled): void
    {
        AppSetting::query()->updateOrCreate(
            ['key' => self::REGISTRATION_ENABLED_KEY],
            ['value' => $enabled ? '1' : '0']
        );

        Cache::forget(self::REGISTRATION_ENABLED_CACHE_KEY);
    }
}
