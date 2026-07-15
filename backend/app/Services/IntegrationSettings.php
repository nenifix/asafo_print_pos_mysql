<?php

namespace App\Services;

use App\Models\AppSetting;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Str;
use Throwable;

class IntegrationSettings
{
    public function all(): array
    {
        return AppSetting::first()?->provider_configs ?? [];
    }

    public function enabled(string $provider, bool $default = false): bool
    {
        return (bool) data_get($this->all(), "$provider.enabled", $default);
    }

    public function value(string $path, mixed $default = null): mixed
    {
        return data_get($this->all(), $path, $default);
    }

    public function secret(string $path, ?string $fallback = null): ?string
    {
        $value = data_get($this->all(), $path);
        if (! is_string($value) || $value === '') {
            return $fallback;
        }

        if (! Str::startsWith($value, 'encrypted:v1:')) {
            return $value;
        }

        try {
            return Crypt::decryptString(Str::after($value, 'encrypted:v1:'));
        } catch (Throwable) {
            return $fallback;
        }
    }

    public function encrypted(?string $value): ?string
    {
        return filled($value) ? 'encrypted:v1:'.Crypt::encryptString($value) : null;
    }
}
