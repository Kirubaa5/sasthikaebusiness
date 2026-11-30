<?php

namespace App\Models;

use App\Services\RichTextSanitizer;
use Illuminate\Database\Eloquent\Model;

class BusinessSetting extends Model
{
    public const RICH_KEYS = ['about', 'shipping_returns', 'privacy', 'terms'];
    protected $fillable = ['key', 'value'];

    protected static function booted(): void
    {
        static::saving(function (self $setting): void {
            if (in_array($setting->key, self::RICH_KEYS, true)) {
                $setting->value = app(RichTextSanitizer::class)->sanitize($setting->value);
            }
        });
    }
}
