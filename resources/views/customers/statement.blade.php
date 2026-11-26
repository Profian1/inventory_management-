@extends('layouts.app')

@section('title', 'Statement — ' . $customer->name)

@section('content')
<div class="d-flex align-items-center mb-3">
    <a href="{{ route('debts.index') }}" class="btn btn-outline-secondary btn-sm me-2"><i class="bi bi-arrow-left"></i></a>
    <h1 class="h4 mb-0">Customer Statement</h1>
</div>

<div class="card shadow-sm mb-3">
    <div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
            <div class="fw-semibold fs-5">{{ $customer->name }}</div>
            <div class="text-muted">{{ $customer->phone ?? 'No phone' }}</div>
        </div>
        <div class="text-end">
            <div class="text-muted small">Outstanding</div>
            <div class="fs-4 fw-bold">{{ money($outstanding) }}</div>
        </div>
        @if ($customer->phone)
        <a href="{{ whatsapp_link($customer->phone, 'Hello ' . $customer->name . ', your current outstanding balance is ' . money($outstanding) . '. Kindly make a payment at your earliest convenience. Thank you.') }}" target="_blank" class="btn btn-sm btn-success"><i class="bi bi-whatsapp me-1"></i>Remind</a>
        @endif
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-7">
        <div class="card shadow-sm mb-3">
            <div class="card-header">Debts</div>
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Sale</th>
                            <th>Date</th>
                            <th class="text-end">Amount</th>
                            <th class="text-end">Balance</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($debts as $debt)
                        <tr>
                            <td>#{{ $debt->sale_id }}</td>
                            <td>{{ $debt->created_at?->format('d M Y') }}</td>
                            <td class="text-end">{{ money($debt->amount) }}</td>
                            <td class="text-end">{{ money($debt->balance) }}</td>
                            <td><span class="badge text-bg-{{ $debt->status === 'cleared' ? 'success' : 'warning' }} text-capitalize">{{ $debt->status }}</span></td>
                        </tr>
                        @empty
                        <tr><td colspan="5" class="text-center text-muted py-3">No debts.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card shadow-sm">
            <div class="card-header">Payments</div>
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Date</th>
                            <th>Amount</th>
                            <th>Method</th>
                            <th>Sale</th>
                            <th class="text-end">Receipt</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($payments as $payment)
                        <tr>
                            <td>{{ $payment->paid_on?->format('d M Y') }}</td>
                            <td>{{ money($payment->amount) }}</td>
                            <td><span class="text-capitalize">{{ $payment->payment_method }}</span></td>
                            <td>#{{ $payment->debt->sale_id }}</td>
                            <td class="text-end"><a href="{{ route('payments.receipt', $payment) }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-receipt"></i></a></td>
                        </tr>
                        @empty
                        <tr><td colspan="5" class="text-center text-muted py-3">No payments yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card shadow-sm">
            <div class="card-header">Record Payment</div>
            <div class="card-body">
                <form method="POST" action="{{ route('customers.payments.store', $customer) }}" id="payment-form" novalidate>
                    @csrf

                    <div class="form-check mb-3">
                        <input type="hidden" name="allocate" value="0">
                        <input class="form-check-input" type="checkbox" name="allocate" id="allocate" value="1" @checked(old('allocate'))>
                        <label class="form-check-label" for="allocate">Pay oldest debts first</label>
                    </div>

                    <div class="mb-3" id="debt-group">
                        <label for="debt_id" class="form-label">Debt</label>
                        <select name="debt_id" id="debt_id" class="form-select @error('debt_id') is-invalid @enderror">
                            @foreach ($debts->where('status', 'open') as $debt)
                            <option value="{{ $debt->id }}" @selected(old('debt_id') == $debt->id)>Sale #{{ $debt->sale_id }} — {{ money($debt->balance) }}</option>
                            @endforeach
                        </select>
                        @error('debt_id') <div class="text-danger small">{{ $message }}</div> @enderror
                    </div>

                    <div class="mb-3">
                        <label for="amount" class="form-label">Amount</label>
                        <input type="number" step="0.01" min="0.01" name="amount" id="amount" class="form-control @error('amount') is-invalid @enderror" value="{{ old('amount') }}" required>
                        <div class="invalid-feedback">Enter a valid amount.</div>
                        @error('amount') <div class="text-danger small">{{ $message }}</div> @enderror
                    </div>

                    <div class="mb-3">
                        <label for="payment_method" class="form-label">Method</label>
                        <select name="payment_method" id="payment_method" class="form-select">
                            <option value="cash" @selected(old('payment_method') === 'cash')>Cash</option>
                            <option value="mpesa" @selected(old('payment_method') === 'mpesa')>M-Pesa</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label for="paid_on" class="form-label">Date</label>
                        <input type="date" name="paid_on" id="paid_on" class="form-control @error('paid_on') is-invalid @enderror" value="{{ old('paid_on', now()->toDateString()) }}" required>
                        @error('paid_on') <div class="text-danger small">{{ $message }}</div> @enderror
                    </div>

                    <button type="submit" class="btn btn-primary w-100">Record Payment</button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    // Hide the debt selector when "pay oldest debts first" is checked.
    const allocate = document.getElementById('allocate');
    const debtGroup = document.getElementById('debt-group');
    function syncDebtGroup() { debtGroup.classList.toggle('d-none', allocate.checked); }
    allocate.addEventListener('change', syncDebtGroup);
    syncDebtGroup();

    document.getElementById('payment-form').addEventListener('submit', function (e) {
        if (!this.checkValidity()) { e.preventDefault(); e.stopPropagation(); }
        this.classList.add('was-validated');
    });
</script>
@endpush
