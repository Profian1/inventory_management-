@extends('layouts.app')

@section('title', 'Sale #' . $sale->id)

@section('content')
<div class="d-flex align-items-center mb-3">
    <a href="{{ route('sales.index') }}" class="btn btn-outline-secondary btn-sm me-2"><i class="bi bi-arrow-left"></i></a>
    <h1 class="h4 mb-0">Sale #{{ $sale->id }}</h1>
</div>

<div class="card shadow-sm mb-3">
    <div class="card-body">
        <div class="row g-3">
            <div class="col-6 col-md-3">
                <div class="text-muted small">Date</div>
                <div>{{ $sale->sale_date?->format('d M Y') }}</div>
            </div>
            <div class="col-6 col-md-3">
                <div class="text-muted small">Time</div>
                <div>{{ $sale->created_at?->format('H:i') }}</div>
            </div>
            <div class="col-6 col-md-3">
                <div class="text-muted small">Attendant</div>
                <div>{{ $sale->user?->name ?? '—' }}</div>
            </div>
            <div class="col-6 col-md-3">
                <div class="text-muted small">Status</div>
                <span class="badge text-bg-{{ $sale->status === 'voided' ? 'danger' : 'success' }} text-capitalize">{{ $sale->status }}</span>
            </div>
            <div class="col-6 col-md-3">
                <div class="text-muted small">Payment</div>
                <span class="text-capitalize">{{ $sale->payment_type }}</span>
            </div>
            <div class="col-6 col-md-3">
                <div class="text-muted small">Customer</div>
                <div>{{ $sale->customer?->name ?? '—' }}</div>
            </div>
        </div>
    </div>
</div>

<div class="card shadow-sm mb-3">
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Product</th>
                    <th class="text-center">Qty</th>
                    <th class="text-end">Unit price</th>
                    <th class="text-end">Subtotal</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($sale->items as $item)
                <tr>
                    <td>{{ $item->product?->name ?? '—' }}</td>
                    <td class="text-center">{{ $item->quantity }}</td>
                    <td class="text-end">{{ money($item->unit_price) }}</td>
                    <td class="text-end">{{ money($item->subtotal) }}</td>
                </tr>
                @endforeach
            </tbody>
            <tfoot class="table-light fw-semibold">
                <tr><td colspan="3" class="text-end">Total</td><td class="text-end">{{ money($sale->total_amount) }}</td></tr>
                <tr><td colspan="3" class="text-end">Paid</td><td class="text-end">{{ money($sale->amount_paid) }}</td></tr>
                <tr><td colspan="3" class="text-end">Balance</td><td class="text-end">{{ money($sale->balance) }}</td></tr>
                @if (auth()->user()->isAdmin())
                <tr><td colspan="3" class="text-end">Profit</td><td class="text-end">{{ money($sale->profit) }}</td></tr>
                @endif
            </tfoot>
        </table>
    </div>
</div>

<div class="d-flex gap-2">
    <a href="{{ route('sales.receipt', $sale) }}" class="btn btn-primary"><i class="bi bi-receipt me-1"></i>Receipt</a>
    @if (auth()->user()->isAdmin() && $sale->status !== 'voided')
    <form method="POST" action="{{ route('sales.void', $sale) }}" onsubmit="return confirm('Void this sale? Stock will be returned.');">
        @csrf
        <button class="btn btn-outline-danger"><i class="bi bi-x-circle me-1"></i>Void Sale</button>
    </form>
    @endif
</div>
@endsection
