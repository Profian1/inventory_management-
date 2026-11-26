@extends('layouts.app')

@section('title', 'Debts — ' . config('app.name'))

@section('content')
<h1 class="h4 mb-3">Debts</h1>

<div class="card shadow-sm mb-3 text-bg-primary">
    <div class="card-body d-flex justify-content-between align-items-center">
        <span>Total outstanding</span>
        <span class="fs-4 fw-bold">{{ money($grandTotal) }}</span>
    </div>
</div>

<div class="card shadow-sm mb-3">
    <div class="card-body">
        <form method="GET" action="{{ route('debts.index') }}" class="row g-2 align-items-end">
            <div class="col-md-8">
                <label class="form-label" for="search">Search customer</label>
                <input type="text" name="search" id="search" class="form-control" placeholder="Name or phone" value="{{ $search }}">
            </div>
            <div class="col-md-4 d-flex gap-2">
                <button type="submit" class="btn btn-primary flex-fill">Search</button>
                <a href="{{ route('debts.index') }}" class="btn btn-outline-secondary">Reset</a>
            </div>
        </form>
    </div>
</div>

<div class="card shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Customer</th>
                    <th class="text-end">Outstanding</th>
                    <th class="text-center">Open debts</th>
                    <th>Last payment</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($customers as $customer)
                <tr>
                    <td>
                        <div class="fw-semibold">{{ $customer->name }}</div>
                        <div class="text-muted small">{{ $customer->phone ?? '—' }}</div>
                    </td>
                    <td class="text-end fw-semibold">{{ money($customer->outstanding) }}</td>
                    <td class="text-center">{{ $customer->open_count }}</td>
                    <td>{{ $customer->last_payment?->format('d M Y') ?? '—' }}</td>
                    <td class="text-end text-nowrap">
                        @if ($customer->phone)
                        <a href="{{ whatsapp_link($customer->phone, 'Hello ' . $customer->name . ', this is a friendly reminder that your outstanding balance is ' . money($customer->outstanding) . '. Kindly make a payment at your earliest convenience. Thank you.') }}" target="_blank" class="btn btn-sm btn-success" title="WhatsApp reminder"><i class="bi bi-whatsapp"></i></a>
                        @endif
                        <a href="{{ route('customers.statement', $customer) }}" class="btn btn-sm btn-outline-primary" title="Statement"><i class="bi bi-eye"></i></a>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="5" class="text-center text-muted py-4">No customers with outstanding debts.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
