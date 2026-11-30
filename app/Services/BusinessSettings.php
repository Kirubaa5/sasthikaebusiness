<?php

namespace App\Services;

use App\Models\BusinessSetting;
use InvalidArgumentException;

class BusinessSettings
{
    public const PUBLIC_KEYS = ['name', 'phone', 'email', 'address', 'announcement', 'about', 'shipping_returns', 'privacy', 'terms', 'facebook_url', 'instagram_url'];

    public function all(): array
    {
        $defaults = ['name' => config('storefront.name'), 'phone' => config('storefront.phone')];
        if (config('storefront.catalog_source') === 'preview' || !\Illuminate\Support\Facades\Schema::hasTable('business_settings')) {
            return $defaults;
        }
        if (config('storefront.catalog_source') !== 'database') {
            throw new InvalidArgumentException('CATALOG_SOURCE must be preview or database.');
        }
        $values = BusinessSetting::query()->whereIn('key', self::PUBLIC_KEYS)->pluck('value', 'key')->all();
        foreach ($values as $key => $value) {
            if (in_array($key, BusinessSetting::RICH_KEYS, true)) {
                $values[$key] = app(RichTextSanitizer::class)->sanitize($value);
            } elseif (str_ends_with($key, '_url') && !app(RichTextSanitizer::class)->safeUrl($value)) {
                unset($values[$key]);
            }
        }
        return array_replace($defaults, $values);
    }

    public function get(string $key, mixed $default = null): mixed
    {
        if (!in_array($key, self::PUBLIC_KEYS, true)) {
            return $default;
        }
        return $this->all()[$key] ?? $default;
    }
}
