@extends('layouts.app')

@section('title', 'Receipt #' . $sale->id)

@section('content')
<div class="text-center mb-3 no-print">
    <button class="btn btn-primary btn-sm" onclick="window.print()"><i class="bi bi-printer me-1"></i>Print</button>
    <a href="{{ route('sales.index') }}" class="btn btn-outline-secondary btn-sm">Back</a>
</div>

<div class="receipt mx-auto" id="receipt">
    <div class="text-center mb-3">
        <h1 class="h5 mb-0">{{ config('app.name') }}</h1>
        <div class="small">Receipt #{{ $sale->id }}</div>
    </div>

    <div class="small mb-2">
        <div>Date: {{ $sale->sale_date?->format('d M Y') }} {{ $sale->created_at?->format('H:i') }}</div>
        <div>Attendant: {{ $sale->user?->name ?? '—' }}</div>
        @if ($sale->customer)
        <div>Customer: {{ $sale->customer->name }}</div>
        @endif
        <div>Payment: {{ ucfirst($sale->payment_type) }}</div>
    </div>

    <table class="table table-sm mb-2">
        <thead>
            <tr><th>Item</th><th class="text-center">Qty</th><th class="text-end">Price</th><th class="text-end">Total</th></tr>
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
    </table>

    <div class="border-top pt-2 small">
        <div class="d-flex justify-content-between"><span>Total</span><span>{{ money($sale->total_amount) }}</span></div>
        <div class="d-flex justify-content-between"><span>Paid</span><span>{{ money($sale->amount_paid) }}</span></div>
        <div class="d-flex justify-content-between fw-bold"><span>Balance</span><span>{{ money($sale->balance) }}</span></div>
    </div>

    <div class="text-center text-muted small mt-3">Thank you for your business!</div>
</div>
@endsection

@push('styles')
<style>
    .receipt { max-width: 80mm; font-family: 'Courier New', monospace; }
    .receipt table { font-size: 0.85rem; }
    @media print {
        body * { visibility: hidden; }
        #receipt, #receipt * { visibility: visible; }
        #receipt { position: absolute; left: 0; top: 0; width: 58mm; margin: 0; }
    }
</style>
@endpush
