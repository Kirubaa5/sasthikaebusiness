<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ShippingZone extends Model
{
    protected $fillable = [
        'name',
        'states',
        'base_rate_minor',
        'free_shipping_threshold_minor',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'states' => 'array',
            'base_rate_minor' => 'integer',
            'free_shipping_threshold_minor' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public static function calculateRateFor(string $state, int $subtotalMinor): int
    {
        $zone = self::query()
            ->where('is_active', true)
            ->get()
            ->first(function ($z) use ($state) {
                $states = $z->states ?? [];
                if (in_array('*', $states, true)) {
                    return true;
                }
                foreach ($states as $s) {
                    if (strcasecmp(trim($s), trim($state)) === 0) {
                        return true;
                    }
                }
                return false;
            });

        if (!$zone) {
            // Default fallback shipping rate ₹50.00
            return 5000;
        }

        if ($zone->free_shipping_threshold_minor !== null && $subtotalMinor >= $zone->free_shipping_threshold_minor) {
            return 0;
        }

        return $zone->base_rate_minor;
    }
}
