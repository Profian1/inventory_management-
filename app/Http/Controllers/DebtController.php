<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreDebtPaymentRequest;
use App\Models\Customer;
use App\Models\Debt;
use App\Models\DebtPayment;
use App\Services\DebtService;
use Illuminate\Http\Request;

class DebtController extends Controller
{
    public function __construct(private DebtService $debtService)
    {
    }

    public function index(Request $request)
    {
        $search = $request->query('search');

        $query = Customer::query()
            ->whereHas('debts', fn ($q) => $q->where('status', 'open'));

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        // Load open debts (with payments) and compute per-customer figures in PHP.
        $customers = $query
            ->with(['debts' => fn ($q) => $q->where('status', 'open')->with('payments')])
            ->get()
            ->map(function ($customer) {
                $customer->outstanding = (float) $customer->debts->sum('balance');
                $customer->open_count = $customer->debts->count();
                $customer->last_payment = $customer->debts
                    ->flatMap(fn ($debt) => $debt->payments)
                    ->sortByDesc('paid_on')
                    ->first()?->paid_on;

                return $customer;
            })
            ->sortByDesc('outstanding')
            ->values();

        $grandTotal = (float) $customers->sum('outstanding');

        return view('debts.index', compact('customers', 'grandTotal', 'search'));
    }

    public function statement(Customer $customer)
    {
        $debts = $customer->debts()->with('sale')->orderByDesc('created_at')->get();
        $payments = DebtPayment::whereHas('debt', fn ($q) => $q->where('customer_id', $customer->id))
            ->with(['debt.sale', 'user'])
            ->orderByDesc('id')
            ->get();
        $outstanding = (float) $debts->where('status', 'open')->sum('balance');

        return view('customers.statement', compact('customer', 'debts', 'payments', 'outstanding'));
    }

    public function storePayment(Customer $customer, StoreDebtPaymentRequest $request)
    {
        $data = $request->validated();
        $amount = (float) $data['amount'];
        $method = $data['payment_method'];
        $paidOn = $data['paid_on'];

        try {
            if ($request->boolean('allocate')) {
                $this->debtService->allocatePayment($customer, $amount, $method, $paidOn);

                return redirect()->route('customers.statement', $customer)
                    ->with('success', 'Payment of ' . money($amount) . ' allocated to the oldest debts first.');
            }

            $debt = Debt::findOrFail($data['debt_id']);
            $payment = $this->debtService->recordPayment($debt, $amount, $method, $paidOn);

            return redirect()->route('payments.receipt', $payment)
                ->with('success', 'Payment recorded.');
        } catch (\RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }
    }

    public function paymentReceipt(DebtPayment $payment)
    {
        $payment->load(['debt.customer', 'debt.sale', 'user']);

        return view('payments.receipt', compact('payment'));
    }
}
