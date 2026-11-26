<?php

namespace App\Services;

use App\Models\Product;
use App\Models\StockMovement;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class StockService
{
    /**
     * Change a product's stock and record the movement atomically.
     *
     * A positive $quantity means stock in (restock/opening); a negative
     * $quantity means stock out (sale/void/adjustment down). Both the product's
     * stock_qty and the new stock_movements row are written inside one database
     * transaction so they can never drift apart.
     */
    public function adjust(Product $product, int $quantity, string $type, ?string $note = null, ?int $referenceId = null): StockMovement
    {
        return DB::transaction(function () use ($product, $quantity, $type, $note, $referenceId) {
            $newStock = $product->stock_qty + $quantity;

            // Stock must never drop below zero (e.g. a sale or a downward adjustment).
            if ($newStock < 0) {
                throw new \RuntimeException('Insufficient stock. Current stock is ' . $product->stock_qty . '.');
            }

            $product->increment('stock_qty', $quantity);

            return StockMovement::create([
                'product_id' => $product->id,
                'user_id' => auth()->id(),
                'type' => $type,
                'quantity' => $quantity,
                'reference_id' => $referenceId,
                'note' => $note,
            ]);
        });
    }

    /**
     * Shortcut to add stock (restock).
     */
    public function restock(Product $product, int $quantity, ?string $note = null): StockMovement
    {
        return $this->adjust($product, $quantity, 'restock', $note);
    }

    /**
     * Build a newest-first ledger of a product's stock movements, each entry
     * carrying a running balance. The balance is cumulative from the very first
     * movement, so it stays correct no matter which page is shown.
     */
    public function ledger(Product $product, int $perPage = 15): LengthAwarePaginator
    {
        $running = 0;

        // Walk oldest-first to build the running total, then reverse for display.
        $entries = $product->stockMovements()
            ->with('user')
            ->oldest('id')
            ->get()
            ->map(function (StockMovement $movement) use (&$running) {
                $running += $movement->quantity;
                $movement->running_balance = $running;

                return $movement;
            })
            ->reverse()
            ->values();

        $page = LengthAwarePaginator::resolveCurrentPage();
        $items = $entries->forPage($page, $perPage);

        return new LengthAwarePaginator($items, $entries->count(), $perPage, $page, [
            'path' => LengthAwarePaginator::resolveCurrentPath(),
        ]);
    }
}
