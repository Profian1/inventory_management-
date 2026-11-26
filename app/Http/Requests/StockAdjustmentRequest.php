<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StockAdjustmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'direction' => ['required', 'in:add,remove'],
            'quantity' => ['required', 'integer', 'min:1'],
            'note' => ['required', 'string', 'max:255'],
        ];
    }

    /**
     * Extra rule: a downward adjustment can never push stock below zero.
     */
    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            $product = $this->route('product');
            $quantity = (int) $this->input('quantity');

            if ($product && $this->input('direction') === 'remove' && $quantity > $product->stock_qty) {
                $validator->errors()->add('quantity', 'Cannot reduce below zero. Current stock is ' . $product->stock_qty . '.');
            }
        });
    }
}
