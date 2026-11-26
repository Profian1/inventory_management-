<?php

namespace App\Http\Requests;

use App\Models\Debt;
use Illuminate\Foundation\Http\FormRequest;

class StoreDebtPaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'amount' => ['required', 'numeric', 'min:0.01'],
            'payment_method' => ['required', 'in:cash,mpesa'],
            'paid_on' => ['required', 'date'],
            'allocate' => ['sometimes', 'boolean'],
            'debt_id' => ['nullable', 'integer', 'exists:debts,id', 'required_if:allocate,0'],
        ];
    }

    /**
     * Preliminary checks: the payment can never exceed the available balance.
     */
    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            $amount = (float) $this->input('amount', 0);
            $customer = $this->route('customer');

            if ($this->boolean('allocate')) {
                $total = (float) $customer->debts()->where('status', 'open')->sum('balance');
                if ($amount > $total) {
                    $validator->errors()->add('amount', 'Payment exceeds the total outstanding balance of ' . $total . '.');
                }
            } else {
                $debt = Debt::find($this->input('debt_id'));
                if ($debt && $amount > (float) $debt->balance) {
                    $validator->errors()->add('amount', 'Payment exceeds the outstanding balance of ' . $debt->balance . '.');
                }
            }
        });
    }
}
