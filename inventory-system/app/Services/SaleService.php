<?php

namespace App\Services;

use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleItem;
use Illuminate\Support\Facades\DB;

class SaleService
{
    public function __construct(
        private StockService $stockService,
        private DebtService $debtService,
    ) {
    }

    /**
     * Record a sale and all its side effects atomically.
     *
     * One transaction does all of the following:
     *   1. Lock the product rows (so two sales can't race on the same stock).
     *   2. Re-verify stock and build the sale item lines (copying unit_cost
     *      so historical profit stays correct).
     *   3. Create the sale and its sale_items.
     *   4. Reduce stock via StockService (movement type "sale").
     *   5. Create a debt when the payment is less than the total.
     *
     * @param  array  $data  validated payload (items, payment_type, customer_id, amount_paid)
     */
    public function record(array $data): Sale
    {
        return DB::transaction(function () use ($data) {
            // Lock the rows we are about to sell from, then re-check stock.
            $productIds = array_column($data['items'], 'product_id');
            $products = Product::whereIn('id', $productIds)
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $isAttendant = auth()->user()->isAttendant();

            $total = 0;
            $lines = [];

            // Build each line, verifying stock again (authoritative check).
            foreach ($data['items'] as $item) {
                $product = $products->get($item['product_id']);

                if (! $product || ! $product->is_active) {
                    throw new \RuntimeException('One of the products is unavailable.');
                }

                if ($item['quantity'] > $product->stock_qty) {
                    throw new \RuntimeException('Not enough stock for "' . $product->name . '". Only ' . $product->stock_qty . ' left.');
                }

                // Attendants must use the product's selling price; admins may override it.
                $unitPrice = $isAttendant ? (float) $product->selling_price : (float) $item['unit_price'];
                $subtotal = $item['quantity'] * $unitPrice;
                $total += $subtotal;

                $lines[] = [
                    'product_id' => $product->id,
                    'quantity' => $item['quantity'],
                    'unit_price' => $unitPrice,
                    'unit_cost' => $product->buying_price,
                    'subtotal' => $subtotal,
                ];
            }

            $amountPaid = min((float) $data['amount_paid'], $total);
            $balance = round($total - $amountPaid, 2);

            // A partial/credit sale must have a customer to carry the debt.
            if ($balance > 0 && empty($data['customer_id'])) {
                throw new \RuntimeException('A customer is required when the payment is less than the total.');
            }

            // 3. Create the sale.
            $sale = Sale::create([
                'user_id' => auth()->id(),
                'customer_id' => $data['customer_id'] ?? null,
                'payment_type' => $data['payment_type'],
                'total_amount' => $total,
                'amount_paid' => $amountPaid,
                'sale_date' => now()->toDateString(),
                'status' => 'completed',
            ]);

            // Create each sale item, copying unit_price and unit_cost.
            foreach ($lines as $line) {
                SaleItem::create($line + ['sale_id' => $sale->id]);
            }

            // 4. Reduce stock for each line.
            foreach ($lines as $line) {
                $this->stockService->adjust(
                    $products->get($line['product_id']),
                    -$line['quantity'],
                    'sale',
                    'Sale #' . $sale->id,
                    $sale->id
                );
            }

            // 5. Create the debt if there is an unpaid balance.
            if ($balance > 0) {
                $this->debtService->create($sale, (int) $data['customer_id'], $balance);
            }

            return $sale;
        });
    }

    /**
     * Void a sale: mark it voided, return its stock, and cancel its debt.
     *
     * A sale can only be voided if no payments were made against its debt.
     */
    public function void(Sale $sale): Sale
    {
        if ($sale->status === 'voided') {
            throw new \RuntimeException('This sale is already voided.');
        }

        $sale->loadMissing(['debt.payments', 'items.product']);

        if ($sale->debt && $sale->debt->payments->isNotEmpty()) {
            throw new \RuntimeException('Cannot void this sale because payments were already made against its debt.');
        }

        DB::transaction(function () use ($sale) {
            $sale->update(['status' => 'voided']);

            // Return stock to each product (movement type "void").
            foreach ($sale->items as $item) {
                $this->stockService->adjust(
                    $item->product,
                    $item->quantity,
                    'void',
                    'Void sale #' . $sale->id,
                    $sale->id
                );
            }

            // Cancel the debt (we already verified there are no payments).
            if ($sale->debt) {
                $sale->debt->delete();
            }
        });

        return $sale;
    }
}
