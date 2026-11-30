<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Coupon extends Model
{
    protected $fillable = [
        'code',
        'discount_type',
        'discount_value',
        'min_order_amount_minor',
        'expires_at',
        'is_active',
        'usage_limit',
        'used_count',
    ];

    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'is_active' => 'boolean',
            'discount_value' => 'integer',
            'min_order_amount_minor' => 'integer',
            'usage_limit' => 'integer',
            'used_count' => 'integer',
        ];
    }

    public function isValidForAmount(int $subtotalMinor): bool
    {
        if (!$this->is_active) {
            return false;
        }

        if ($this->expires_at && $this->expires_at->isPast()) {
            return false;
        }

        if ($this->usage_limit !== null && $this->used_count >= $this->usage_limit) {
            return false;
        }

        if ($subtotalMinor < $this->min_order_amount_minor) {
            return false;
        }

        return true;
    }

    public function calculateDiscount(int $subtotalMinor): int
    {
        if (!$this->isValidForAmount($subtotalMinor)) {
            return 0;
        }

        if ($this->discount_type === 'percentage') {
            // discount_value is e.g. 10 for 10%
            return (int) round(($subtotalMinor * $this->discount_value) / 100);
        }

        // fixed discount in minor units
        return min($subtotalMinor, $this->discount_value);
    }
}
