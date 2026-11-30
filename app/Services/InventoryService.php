<?php

namespace App\Services;

use App\Models\Inventory;
use App\Models\InventoryTransaction;
use App\Models\Order;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class InventoryService
{
    /**
     * Deduct stock for order items with row-level locking (lockForUpdate) to prevent overselling.
     */
    public function deductStockForOrder(Order $order): void
    {
        DB::transaction(function () use ($order) {
            foreach ($order->items as $item) {
                if (!$item->product_variant_id) {
                    continue;
                }

                $inventory = Inventory::query()
                    ->where('product_variant_id', $item->product_variant_id)
                    ->lockForUpdate()
                    ->first();

                if (!$inventory) {
                    // Create inventory record with 0 if missing
                    $inventory = Inventory::query()->create([
                        'product_variant_id' => $item->product_variant_id,
                        'quantity' => 0,
                    ]);
                }

                $previousQuantity = $inventory->quantity;

                if ($previousQuantity < $item->quantity) {
                    throw new InvalidArgumentException("Insufficient stock for SKU {$item->sku}. Requested: {$item->quantity}, Available: {$previousQuantity}");
                }

                $newQuantity = $previousQuantity - $item->quantity;
                $inventory->update(['quantity' => $newQuantity]);

                InventoryTransaction::query()->create([
                    'product_variant_id' => $item->product_variant_id,
                    'order_id' => $order->id,
                    'type' => 'sale',
                    'quantity_delta' => -$item->quantity,
                    'previous_quantity' => $previousQuantity,
                    'new_quantity' => $newQuantity,
                ]);
            }
        });
    }

    /**
     * Restore stock when an order is cancelled or refunded (if eligible).
     */
    public function restoreStockForOrder(Order $order, string $reason = 'order_cancelled'): void
    {
        DB::transaction(function () use ($order, $reason) {
            foreach ($order->items as $item) {
                if (!$item->product_variant_id) {
                    continue;
                }

                $inventory = Inventory::query()
                    ->where('product_variant_id', $item->product_variant_id)
                    ->lockForUpdate()
                    ->first();

                if (!$inventory) {
                    $inventory = Inventory::query()->create([
                        'product_variant_id' => $item->product_variant_id,
                        'quantity' => 0,
                    ]);
                }

                $previousQuantity = $inventory->quantity;
                $newQuantity = $previousQuantity + $item->quantity;
                $inventory->update(['quantity' => $newQuantity]);

                InventoryTransaction::query()->create([
                    'product_variant_id' => $item->product_variant_id,
                    'order_id' => $order->id,
                    'type' => 'restock',
                    'quantity_delta' => $item->quantity,
                    'previous_quantity' => $previousQuantity,
                    'new_quantity' => $newQuantity,
                ]);
            }
        });
    }

    /**
     * Manual admin inventory adjustment.
     */
    public function adjustStock(int $variantId, int $delta, string $type = 'adjustment', ?int $orderId = null): Inventory
    {
        return DB::transaction(function () use ($variantId, $delta, $type, $orderId) {
            $inventory = Inventory::query()
                ->where('product_variant_id', $variantId)
                ->lockForUpdate()
                ->first();

            if (!$inventory) {
                $inventory = Inventory::query()->create([
                    'product_variant_id' => $variantId,
                    'quantity' => 0,
                ]);
            }

            $previousQuantity = $inventory->quantity;
            $newQuantity = max(0, $previousQuantity + $delta);
            $actualDelta = $newQuantity - $previousQuantity;

            $inventory->update(['quantity' => $newQuantity]);

            InventoryTransaction::query()->create([
                'product_variant_id' => $variantId,
                'order_id' => $orderId,
                'type' => $type,
                'quantity_delta' => $actualDelta,
                'previous_quantity' => $previousQuantity,
                'new_quantity' => $newQuantity,
            ]);

            return $inventory;
        });
    }
}
