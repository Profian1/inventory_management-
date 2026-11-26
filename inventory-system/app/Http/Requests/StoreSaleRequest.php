<?php

namespace App\Http\Requests;

use App\Models\Product;
use Illuminate\Foundation\Http\FormRequest;

class StoreSaleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer', 'exists:products,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
            'items.*.unit_price' => ['required', 'numeric', 'min:0'],
            'payment_type' => ['required', 'in:cash,mpesa,credit'],
            'customer_id' => ['nullable', 'integer', 'exists:customers,id'],
            'amount_paid' => ['required', 'numeric', 'min:0'],
        ];
    }

    /**
     * Cross-field rules: stock availability, amount paid vs total, and the
     * requirement that any unpaid balance has a customer.
     */
    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            $items = $this->input('items', []);
            $total = 0;

            // Preliminary stock check and running total.
            foreach ($items as $index => $item) {
                $product = Product::find($item['product_id'] ?? null);
                $quantity = (int) ($item['quantity'] ?? 0);
                $unitPrice = (float) ($item['unit_price'] ?? 0);

                if ($product && $quantity > $product->stock_qty) {
                    $validator->errors()->add("items.{$index}.quantity", 'Only ' . $product->stock_qty . ' in stock for ' . $product->name . '.');
                }

                $total += $quantity * $unitPrice;
            }

            $amountPaid = (float) $this->input('amount_paid', 0);

            if ($amountPaid > $total) {
                $validator->errors()->add('amount_paid', 'Amount paid cannot exceed the total.');
            }

            if ($amountPaid < $total && ! $this->input('customer_id')) {
                $validator->errors()->add('customer_id', 'A customer is required when the payment is less than the total.');
            }

            if ($this->input('payment_type') === 'credit' && ! $this->input('customer_id')) {
                $validator->errors()->add('customer_id', 'A customer is required for credit sales.');
            }
        });
    }
}
