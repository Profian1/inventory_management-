@extends('layouts.app')

@section('title', 'Restock — ' . $product->name)

@section('content')
<div class="d-flex align-items-center mb-3">
    <a href="{{ route('products.index') }}" class="btn btn-outline-secondary btn-sm me-2"><i class="bi bi-arrow-left"></i></a>
    <h1 class="h4 mb-0">Restock</h1>
</div>

<div class="card shadow-sm">
    <div class="card-body">
        <p class="text-muted">
            <strong>{{ $product->name }}</strong> — current stock: <strong>{{ $product->stock_qty }}</strong>
        </p>

        <form method="POST" action="{{ route('products.restock.store', $product) }}" id="restock-form" novalidate>
            @csrf

            <div class="mb-3">
                <label for="quantity" class="form-label">Quantity <span class="text-danger">*</span></label>
                <input type="number" min="1" name="quantity" id="quantity" class="form-control @error('quantity') is-invalid @enderror" value="{{ old('quantity') }}" required>
                <div class="invalid-feedback">
                    @error('quantity') {{ $message }} @else Enter a quantity of at least 1. @enderror
                </div>
            </div>

            <div class="mb-3">
                <label for="note" class="form-label">Note <span class="text-muted">(optional)</span></label>
                <input type="text" name="note" id="note" class="form-control @error('note') is-invalid @enderror" value="{{ old('note') }}" placeholder="e.g. New delivery from supplier">
                @error('note') <div class="text-danger small">{{ $message }}</div> @enderror
            </div>

            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-primary">Add Stock</button>
                <a href="{{ route('products.index') }}" class="btn btn-outline-secondary">Cancel</a>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.getElementById('restock-form').addEventListener('submit', function (e) {
        if (!this.checkValidity()) {
            e.preventDefault();
            e.stopPropagation();
        }
        this.classList.add('was-validated');
    });
</script>
@endpush
