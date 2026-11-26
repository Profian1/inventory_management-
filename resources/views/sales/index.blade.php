@extends('layouts.app')

@section('title', 'Sales Register — ' . config('app.name'))

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <h1 class="h4 mb-0">Sales Register</h1>
    <a href="{{ route('sales.create') }}" class="btn btn-primary"><i class="bi bi-cart-plus me-1"></i>New Sale</a>
</div>

<div class="card shadow-sm mb-3">
    <div class="card-body">
        <form method="GET" action="{{ route('sales.index') }}" class="row g-2 align-items-end">
            <div class="col-md-3">
                <label class="form-label" for="date">Date</label>
                <input type="date" name="date" id="date" class="form-control" value="{{ $date }}">
            </div>
            <div class="col-md-3">
                <label class="form-label" for="payment_type">Payment type</label>
                <select name="payment_type" id="payment_type" class="form-select">
                    <option value="">All</option>
                    <option value="cash" @selected(request('payment_type') === 'cash')>Cash</option>
                    <option value="mpesa" @selected(request('payment_type') === 'mpesa')>M-Pesa</option>
                    <option value="credit" @selected(request('payment_type') === 'credit')>Credit</option>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label" for="search">Customer</label>
                <input type="text" name="search" id="search" class="form-control" placeholder="Search by name" value="{{ request('search') }}">
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-primary flex-fill">Filter</button>
                <a href="{{ route('sales.index') }}" class="btn btn-outline-secondary">Reset</a>
            </div>
        </form>
    </div>
</div>

<div class="card shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>ID</th>
                    <th>Time</th>
                    <th>Customer</th>
                    <th class="text-center">Items</th>
                    <th class="text-end">Total</th>
                    <th class="text-end">Paid</th>
                    <th class="text-end">Balance</th>
                    <th>Type</th>
                    <th>Attendant</th>
                    <th>Status</th>
                    @if (auth()->user()->isAdmin())
                    <th class="text-end">Profit</th>
                    @endif
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($sales as $sale)
                <tr>
                    <td>#{{ $sale->id }}</td>
                    <td>{{ $sale->created_at?->format('H:i') }}</td>
                    <td>{{ $sale->customer?->name ?? '—' }}</td>
                    <td class="text-center">{{ $sale->items_count }}</td>
                    <td class="text-end">{{ money($sale->total_amount) }}</td>
                    <td class="text-end">{{ money($sale->amount_paid) }}</td>
                    <td class="text-end">{{ money($sale->balance) }}</td>
                    <td><span class="badge text-bg-secondary text-capitalize">{{ $sale->payment_type }}</span></td>
                    <td>{{ $sale->user?->name ?? '—' }}</td>
                    <td><span class="badge text-bg-success text-capitalize">{{ $sale->status }}</span></td>
                    @if (auth()->user()->isAdmin())
                    <td class="text-end">{{ money($sale->profit) }}</td>
                    @endif
                    <td class="text-end text-nowrap">
                        <a href="{{ route('sales.show', $sale) }}" class="btn btn-sm btn-outline-secondary" title="View"><i class="bi bi-eye"></i></a>
                        @if (auth()->user()->isAdmin())
                        <form method="POST" action="{{ route('sales.void', $sale) }}" class="d-inline" onsubmit="return confirm('Void sale #{{ $sale->id }}? This returns the stock.');">
                            @csrf
                            <button class="btn btn-sm btn-outline-danger" title="Void"><i class="bi bi-x-circle"></i></button>
                        </form>
                        @endif
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="12" class="text-center text-muted py-4">No sales for this filter.</td>
                </tr>
                @endforelse
            </tbody>
            @if ($sales->isNotEmpty())
            <tfoot class="table-light fw-semibold">
                <tr>
                    <td colspan="4">Totals</td>
                    <td class="text-end">{{ money($totals->total) }}</td>
                    <td class="text-end">{{ money($totals->paid) }}</td>
                    <td class="text-end">{{ money($totals->balance) }}</td>
                    <td colspan="3"></td>
                    @if (auth()->user()->isAdmin())
                    <td class="text-end">{{ money($totals->profit) }}</td>
                    @endif
                    <td></td>
                </tr>
            </tfoot>
            @endif
        </table>
    </div>
    @if ($sales->hasPages())
    <div class="card-footer">
        {{ $sales->links() }}
    </div>
    @endif
</div>
@endsection
