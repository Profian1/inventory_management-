@extends('layouts.app')

@section('title', 'Payment Receipt')

@section('content')
<div class="text-center mb-3 no-print">
    <button class="btn btn-primary btn-sm" onclick="window.print()"><i class="bi bi-printer me-1"></i>Print</button>
    <a href="{{ route('customers.statement', $payment->debt->customer) }}" class="btn btn-outline-secondary btn-sm">Back</a>
</div>

<div class="receipt mx-auto" id="receipt">
    <div class="text-center mb-3">
        <h1 class="h5 mb-0">{{ config('app.name') }}</h1>
        <div class="small">Payment Receipt</div>
    </div>

    <div class="small mb-2">
        <div>Date: {{ $payment->paid_on?->format('d M Y') }}</div>
        <div>Customer: {{ $payment->debt->customer?->name ?? '—' }}</div>
        <div>Sale: #{{ $payment->debt->sale_id }}</div>
        <div>Method: {{ ucfirst($payment->payment_method) }}</div>
        <div>Received by: {{ $payment->user?->name ?? '—' }}</div>
    </div>

    <div class="border-top pt-2 small">
        <div class="d-flex justify-content-between fw-bold">
            <span>Amount Paid</span>
            <span>{{ money($payment->amount) }}</span>
        </div>
        <div class="d-flex justify-content-between">
            <span>Remaining Balance</span>
            <span>{{ money($payment->debt->balance) }}</span>
        </div>
    </div>

    <div class="text-center text-muted small mt-3">Thank you!</div>
</div>
@endsection

@push('styles')
<style>
    .receipt { max-width: 80mm; font-family: 'Courier New', monospace; }
    @media print {
        body * { visibility: hidden; }
        #receipt, #receipt * { visibility: visible; }
        #receipt { position: absolute; left: 0; top: 0; width: 58mm; margin: 0; }
    }
</style>
@endpush
