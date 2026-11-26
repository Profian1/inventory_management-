<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\Debt;
use App\Models\DebtPayment;
use App\Models\Sale;
use Illuminate\Support\Facades\DB;

class DebtService
{
    /**
     * Create an open debt for the unpaid portion of a sale.
     */
    public function create(Sale $sale, int $customerId, float $amount): Debt
    {
        return Debt::create([
            'customer_id' => $customerId,
            'sale_id' => $sale->id,
            'amount' => $amount,
            'balance' => $amount,
            'status' => 'open',
        ]);
    }

    /**
     * Record a payment against a single debt, updating its balance and
     * clearing it when the balance reaches zero.
     */
    public function recordPayment(Debt $debt, float $amount, string $method, ?string $paidOn = null): DebtPayment
    {
        return DB::transaction(function () use ($debt, $amount, $method, $paidOn) {
            $balance = (float) $debt->balance;

            if ($amount <= 0) {
                throw new \RuntimeException('Payment amount must be greater than zero.');
            }

            if ($amount > $balance) {
                throw new \RuntimeException('Payment of ' . $amount . ' exceeds the outstanding balance of ' . $balance . '.');
            }

            $newBalance = round($balance - $amount, 2);
            $debt->balance = $newBalance;
            $debt->status = $newBalance <= 0 ? 'cleared' : 'open';
            $debt->save();

            return DebtPayment::create([
                'debt_id' => $debt->id,
                'user_id' => auth()->id(),
                'amount' => $amount,
                'payment_method' => $method,
                'paid_on' => $paidOn ?? now()->toDateString(),
            ]);
        });
    }

    /**
     * Spread a payment across a customer's open debts, paying the oldest
     * debts first. All updates happen inside one transaction.
     */
    public function allocatePayment(Customer $customer, float $amount, string $method, ?string $paidOn = null): void
    {
        DB::transaction(function () use ($customer, $amount, $method, $paidOn) {
            // Open debts ordered oldest first.
            $openDebts = $customer->debts()
                ->where('status', 'open')
                ->orderBy('created_at')
                ->orderBy('id')
                ->get();

            $totalOpen = (float) $openDebts->sum('balance');

            if ($amount > $totalOpen) {
                throw new \RuntimeException('Payment of ' . $amount . ' exceeds the total outstanding balance of ' . $totalOpen . '.');
            }

            $remaining = round($amount, 2);

            foreach ($openDebts as $debt) {
                if ($remaining <= 0) {
                    break;
                }

                // Pay as much as possible of this debt, then move on to the next.
                $pay = min($remaining, (float) $debt->balance);
                $this->recordPayment($debt, round($pay, 2), $method, $paidOn);

                $remaining = round($remaining - $pay, 2);
            }
        });
    }
}
