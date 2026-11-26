@extends('layouts.app')

@section('title', 'Products — ' . config('app.name'))

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <h1 class="h4 mb-0">Products</h1>
    @if (auth()->user()->isAdmin())
    <a href="{{ route('products.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>Add Product</a>
    @endif
</div>

<div class="card shadow-sm mb-3">
    <div class="card-body">
        <form method="GET" action="{{ route('products.index') }}" class="row g-2 align-items-end">
            <div class="col-md-4">
                <label class="form-label" for="search">Search</label>
                <input type="text" name="search" id="search" class="form-control" placeholder="Name or SKU" value="{{ request('search') }}">
            </div>
            <div class="col-md-3">
                <label class="form-label" for="category">Category</label>
                <select name="category" id="category" class="form-select">
                    <option value="">All categories</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected(request('category') == $category->id)>{{ $category->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3 d-flex align-items-end">
                <div class="form-check pb-2">
                    <input class="form-check-input" type="checkbox" name="low_stock" id="low_stock" value="1" @checked(request('low_stock'))>
                    <label class="form-check-label" for="low_stock">Low stock only</label>
                </div>
            </div>
            <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-primary flex-fill">Filter</button>
                <a href="{{ route('products.index') }}" class="btn btn-outline-secondary">Reset</a>
            </div>
        </form>
    </div>
</div>

<div class="card shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Product</th>
                    <th>Category</th>
                    @if (auth()->user()->isAdmin())
                    <th class="text-end">Buying price</th>
                    @endif
                    <th class="text-end">Selling price</th>
                    @if (auth()->user()->isAdmin())
                    <th class="text-end">Margin</th>
                    @endif
                    <th class="text-center">In stock</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($products as $product)
                <tr class="{{ $product->is_active ? '' : 'opacity-50' }}">
                    <td>
                        <div class="fw-semibold">{{ $product->name }}</div>
                        <div class="text-muted small">{{ $product->sku ?? 'No SKU' }}</div>
                        @if (! $product->is_active)
                            <span class="badge text-bg-secondary">Inactive</span>
                        @endif
                    </td>
                    <td>{{ $product->category->name }}</td>

                    {{-- Buying price and margin are rendered ONLY for admins, so
                         attendants never receive them in the response. --}}
                    @if (auth()->user()->isAdmin())
                    <td class="text-end">{{ money($product->buying_price) }}</td>
                    @endif
                    <td class="text-end">{{ money($product->selling_price) }}</td>
                    @if (auth()->user()->isAdmin())
                    <td class="text-end">{{ money($product->margin) }}</td>
                    @endif

                    <td class="text-center">
                        {{ $product->stock_qty }}
                        @if ($product->isLowStock())
                            <span class="badge text-bg-danger ms-1">Low</span>
                        @endif
                    </td>
                    <td class="text-end text-nowrap">
                        @if (auth()->user()->isAdmin())
                        <a href="{{ route('products.restock', $product) }}" class="btn btn-sm btn-outline-success" title="Restock"><i class="bi bi-plus-square"></i></a>
                        <a href="{{ route('products.edit', $product) }}" class="btn btn-sm btn-outline-primary" title="Edit"><i class="bi bi-pencil"></i></a>
                        @endif
                        <a href="{{ route('products.ledger', $product) }}" class="btn btn-sm btn-outline-secondary" title="Ledger"><i class="bi bi-journal-text"></i></a>
                        <a href="{{ route('products.barcode', $product) }}" class="btn btn-sm btn-outline-secondary" title="Barcode"><i class="bi bi-upc-scan"></i></a>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="8" class="text-center text-muted py-4">No products found.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($products->hasPages())
    <div class="card-footer">
        {{ $products->links() }}
    </div>
    @endif
</div>
@endsection
