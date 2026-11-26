@extends('layouts.app')

@section('title', 'Dashboard — ' . config('app.name'))

@section('content')
<h1 class="h4 mb-3">Dashboard</h1>

{{-- Quick actions --}}
<div class="d-flex flex-wrap gap-2 mb-3">
    <a href="{{ route('sales.create') }}" class="btn btn-primary"><i class="bi bi-cart-plus me-1"></i>Record Sale</a>
    @if (auth()->user()->isAdmin())
    <a href="{{ route('products.create') }}" class="btn btn-outline-primary"><i class="bi bi-box-seam me-1"></i>Add Product</a>
    @endif
    <a href="{{ route('debts.index') }}" class="btn btn-outline-success"><i class="bi bi-cash-coin me-1"></i>Record Debt Payment</a>
</div>

{{-- Cards --}}
<div class="row g-3 mb-3">
    <div class="col-6 col-lg">
        <div class="card shadow-sm text-bg-primary h-100">
            <div class="card-body">
                <div class="small opacity-75">Today's sales</div>
                <div class="fs-4 fw-bold">{{ money($data['today_sales']) }}</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-lg">
        <div class="card shadow-sm h-100">
            <div class="card-body">
                <div class="small text-muted">Transactions today</div>
                <div class="fs-4 fw-bold">{{ $data['today_transactions'] }}</div>
            </div>
        </div>
    </div>
    @if (auth()->user()->isAdmin())
    <div class="col-6 col-lg">
        <div class="card shadow-sm h-100">
            <div class="card-body">
                <div class="small text-muted">Profit today</div>
                <div class="fs-4 fw-bold text-success">{{ money($data['today_profit']) }}</div>
            </div>
        </div>
    </div>
    @endif
    <div class="col-6 col-lg">
        <div class="card shadow-sm h-100">
            <div class="card-body">
                <div class="small text-muted">Outstanding debts</div>
                <div class="fs-4 fw-bold text-danger">{{ money($data['outstanding_debts']) }}</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-lg">
        <div class="card shadow-sm h-100">
            <div class="card-body">
                <div class="small text-muted">Low-stock items</div>
                <div class="fs-4 fw-bold text-warning">{{ $data['low_stock_count'] }}</div>
            </div>
        </div>
    </div>
</div>

{{-- Low stock alert --}}
@if ($data['low_stock_products']->isNotEmpty())
<div class="card shadow-sm mb-3 border-warning">
    <div class="card-header bg-warning-subtle"><i class="bi bi-exclamation-triangle me-1"></i>Low stock alert</div>
    <ul class="list-group list-group-flush">
        @foreach ($data['low_stock_products'] as $product)
        <li class="list-group-item d-flex justify-content-between align-items-center">
            <div>
                <div class="fw-semibold">{{ $product->name }}</div>
                <div class="text-muted small">{{ $product->stock_qty }} left (reorder at {{ $product->reorder_level }})</div>
            </div>
            @if (auth()->user()->isAdmin())
            <a href="{{ route('products.restock', $product) }}" class="btn btn-sm btn-outline-success">Restock</a>
            @endif
        </li>
        @endforeach
    </ul>
</div>
@endif

<div class="row g-3">
    <div class="col-lg-8">
        <div class="card shadow-sm h-100">
            <div class="card-header">Sales — last 7 days</div>
            <div class="card-body">
                <canvas id="sales-chart" height="120"></canvas>
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card shadow-sm h-100">
            <div class="card-header">Top 5 products this week</div>
            <ul class="list-group list-group-flush">
                @forelse ($data['top_products'] as $item)
                <li class="list-group-item d-flex justify-content-between">
                    <span>{{ $item->product?->name ?? '—' }}</span>
                    <span class="badge text-bg-light">{{ $item->total_qty }} sold</span>
                </li>
                @empty
                <li class="list-group-item text-muted">No sales this week yet.</li>
                @endforelse
            </ul>
        </div>
    </div>
</div>

{{-- Recent sales --}}
<div class="card shadow-sm mt-3">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span>Recent sales</span>
        <a href="{{ route('sales.index') }}" class="small">View register</a>
    </div>
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>ID</th>
                    <th>Customer</th>
                    <th class="text-end">Total</th>
                    <th class="text-end">Paid</th>
                    <th>Type</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($data['recent_sales'] as $sale)
                <tr>
                    <td><a href="{{ route('sales.show', $sale) }}">#{{ $sale->id }}</a></td>
                    <td>{{ $sale->customer?->name ?? '—' }}</td>
                    <td class="text-end">{{ money($sale->total_amount) }}</td>
                    <td class="text-end">{{ money($sale->amount_paid) }}</td>
                    <td><span class="badge text-bg-secondary text-capitalize">{{ $sale->payment_type }}</span></td>
                </tr>
                @empty
                <tr><td colspan="5" class="text-center text-muted py-3">No sales yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection

@push('scripts')
<script>
    new Chart(document.getElementById('sales-chart'), {
        type: 'bar',
        data: {
            labels: @json($data['chart']['labels']),
            datasets: [{ label: 'Sales (KSh)', data: @json($data['chart']['values']), backgroundColor: '#0d6efd' }]
        },
        options: {
            plugins: { legend: { display: false } },
            scales: { y: { beginAtZero: true } }
        }
    });
</script>
@endpush
