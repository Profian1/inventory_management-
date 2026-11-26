@extends('layouts.app')

@section('title', 'Closing Summary — ' . $closing->closing_date->format('d M Y'))

@section('content')
<div class="text-center mb-3 no-print">
    <button class="btn btn-primary btn-sm" onclick="window.print()"><i class="bi bi-printer me-1"></i>Print</button>
    <a href="{{ route('closing.history') }}" class="btn btn-outline-secondary btn-sm">Back</a>
</div>

<div class="receipt mx-auto" id="receipt">
    <div class="text-center mb-3">
        <h1 class="h5 mb-0">{{ config('app.name') }}</h1>
        <div class="small">Evening Closing Summary</div>
        <div class="small">{{ $closing->closing_date->format('d M Y') }}</div>
    </div>

    <table class="table table-sm mb-2">
        <tbody>
            <tr><td>Total sales</td><td class="text-end">{{ money($summary['total_sales']) }}</td></tr>
            <tr><td>Cash sales</td><td class="text-end">{{ money($summary['cash_sales']) }}</td></tr>
            <tr><td>M-Pesa sales</td><td class="text-end">{{ money($summary['mpesa_sales']) }}</td></tr>
            <tr><td>Credit sales</td><td class="text-end">{{ money($summary['credit_sales']) }}</td></tr>
            <tr><td>Debt payments (cash)</td><td class="text-end">{{ money($summary['debt_cash']) }}</td></tr>
            <tr><td>Debt payments (M-Pesa)</td><td class="text-end">{{ money($summary['debt_mpesa']) }}</td></tr>
        </tbody>
    </table>

    <div class="border-top pt-2 small">
        <div class="d-flex justify-content-between"><span>Expected cash</span><span>{{ money($closing->expected_cash) }}</span></div>
        <div class="d-flex justify-content-between"><span>Counted cash</span><span>{{ money($closing->counted_cash) }}</span></div>
        <div class="d-flex justify-content-between fw-bold"><span>Variance</span><span>{{ money($closing->variance) }}</span></div>
    </div>

    @if ($closing->notes)
    <div class="small mt-2"><strong>Notes:</strong> {{ $closing->notes }}</div>
    @endif

    <div class="text-center text-muted small mt-3">Closed by {{ $closing->user?->name ?? '—' }}</div>
</div>
@endsection

@push('styles')
<style>
    .receipt { max-width: 80mm; font-family: 'Courier New', monospace; }
    @media print {
        body * { visibility: hidden; }
        #receipt, #receipt * { visibility: visible; }
        #receipt { position: absolute; left: 0; top: 0; width: 80mm; margin: 0; }
    }
</style>
@endpush
