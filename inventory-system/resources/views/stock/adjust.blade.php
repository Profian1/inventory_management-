@extends('layouts.app')

@section('title', 'Stock Adjustment — ' . $product->name)

@section('content')
<div class="d-flex align-items-center mb-3">
    <a href="{{ route('products.index') }}" class="btn btn-outline-secondary btn-sm me-2"><i class="bi bi-arrow-left"></i></a>
    <h1 class="h4 mb-0">Stock Adjustment</h1>
</div>

<div class="card shadow-sm">
    <div class="card-body">
        <p class="text-muted">
            <strong>{{ $product->name }}</strong> — current stock: <strong>{{ $product->stock_qty }}</strong>
        </p>

        <form method="POST" action="{{ route('products.adjust.store', $product) }}" id="adjust-form" novalidate>
            @csrf

            <div class="mb-3">
                <label class="form-label d-block">Adjustment type <span class="text-danger">*</span></label>
                <div class="form-check form-check-inline">
                    <input class="form-check-input" type="radio" name="direction" id="direction-add" value="add" @checked(old('direction', 'add') === 'add') required>
                    <label class="form-check-label" for="direction-add">Add stock</label>
                </div>
                <div class="form-check form-check-inline">
                    <input class="form-check-input" type="radio" name="direction" id="direction-remove" value="remove" @checked(old('direction') === 'remove')>
                    <label class="form-check-label" for="direction-remove">Remove stock</label>
                </div>
                @error('direction') <div class="text-danger small">{{ $message }}</div> @enderror
            </div>

            <div class="mb-3">
                <label for="quantity" class="form-label">Quantity <span class="text-danger">*</span></label>
                <input type="number" min="1" name="quantity" id="quantity" class="form-control @error('quantity') is-invalid @enderror" value="{{ old('quantity') }}" required>
                <div class="invalid-feedback">
                    @error('quantity') {{ $message }} @else Enter a quantity of at least 1. @enderror
                </div>
            </div>

            <div class="mb-3">
                <label for="note" class="form-label">Reason / note <span class="text-danger">*</span></label>
                <input type="text" name="note" id="note" class="form-control @error('note') is-invalid @enderror" value="{{ old('note') }}" placeholder="e.g. Damaged goods" required>
                <div class="invalid-feedback">
                    @error('note') {{ $message }} @else A reason is required for an adjustment. @enderror
                </div>
            </div>

            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-primary">Apply Adjustment</button>
                <a href="{{ route('products.index') }}" class="btn btn-outline-secondary">Cancel</a>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.getElementById('adjust-form').addEventListener('submit', function (e) {
        if (!this.checkValidity()) {
            e.preventDefault();
            e.stopPropagation();
        }
        this.classList.add('was-validated');
    });
</script>
@endpush
