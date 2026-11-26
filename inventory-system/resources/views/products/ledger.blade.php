@extends('layouts.app')

@section('title', 'Stock Ledger — ' . $product->name)

@section('content')
<div class="d-flex align-items-center mb-3">
    <a href="{{ route('products.index') }}" class="btn btn-outline-secondary btn-sm me-2"><i class="bi bi-arrow-left"></i></a>
    <div>
        <h1 class="h4 mb-0">Stock Ledger</h1>
        <div class="text-muted small">{{ $product->name }} — current stock: {{ $product->stock_qty }}</div>
    </div>
</div>

<div class="card shadow-sm">
    <div class="table-responsive">
        <table class="table table-striped align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Date</th>
                    <th>Type</th>
                    <th class="text-end">In</th>
                    <th class="text-end">Out</th>
                    <th class="text-end">Running balance</th>
                    <th>User</th>
                    <th>Note</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($movements as $movement)
                <tr>
                    <td class="text-nowrap">{{ $movement->created_at?->format('d M Y H:i') }}</td>
                    <td>
                        <span class="badge text-bg-{{ $movement->quantity >= 0 ? 'success' : 'danger' }} text-capitalize">{{ $movement->type }}</span>
                    </td>
                    <td class="text-end">{{ $movement->quantity > 0 ? $movement->quantity : '' }}</td>
                    <td class="text-end">{{ $movement->quantity < 0 ? abs($movement->quantity) : '' }}</td>
                    <td class="text-end fw-semibold">{{ $movement->running_balance }}</td>
                    <td>{{ $movement->user?->name ?? '—' }}</td>
                    <td>{{ $movement->note ?? '—' }}</td>
                </tr>
                @empty
                <tr>
                    <td colspan="7" class="text-center text-muted py-4">No stock movements yet.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($movements->hasPages())
    <div class="card-footer">
        {{ $movements->links() }}
    </div>
    @endif
</div>
@endsection
