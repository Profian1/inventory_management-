{{-- Shared product form fields. $product is a Product model (edit) or null (create). --}}
<div class="row g-3">
    <div class="col-md-6">
        <label for="name" class="form-label">Name <span class="text-danger">*</span></label>
        <input type="text" name="name" id="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name', $product?->name) }}" required>
        <div class="invalid-feedback">
            @error('name') {{ $message }} @else Please enter a product name. @enderror
        </div>
    </div>

    <div class="col-md-6">
        <label for="category_id" class="form-label">Category <span class="text-danger">*</span></label>
        <select name="category_id" id="category_id" class="form-select @error('category_id') is-invalid @enderror" required>
            <option value="">Choose a category…</option>
            @foreach ($categories as $category)
                <option value="{{ $category->id }}" @selected(old('category_id', $product?->category_id) == $category->id)>{{ $category->name }}</option>
            @endforeach
        </select>
        <div class="invalid-feedback">
            @error('category_id') {{ $message }} @else Please choose a category. @enderror
        </div>
    </div>

    <div class="col-md-6">
        <label for="sku" class="form-label">SKU / Barcode <span class="text-muted">(optional)</span></label>
        <div class="input-group">
            <input type="text" name="sku" id="sku" class="form-control @error('sku') is-invalid @enderror" value="{{ old('sku', $product?->sku) }}">
            <button type="button" class="btn btn-outline-secondary" id="generate-sku">Generate</button>
        </div>
        <div class="form-text">Leave blank if the product has no barcode.</div>
        @error('sku') <div class="text-danger small">{{ $message }}</div> @enderror
    </div>

    <div class="col-md-3">
        <label for="buying_price" class="form-label">Buying price (KSh) <span class="text-danger">*</span></label>
        <input type="number" step="0.01" min="0" name="buying_price" id="buying_price" class="form-control @error('buying_price') is-invalid @enderror" value="{{ old('buying_price', $product?->buying_price) }}" required>
        <div class="invalid-feedback">
            @error('buying_price') {{ $message }} @else Enter a valid buying price. @enderror
        </div>
    </div>

    <div class="col-md-3">
        <label for="selling_price" class="form-label">Selling price (KSh) <span class="text-danger">*</span></label>
        <input type="number" step="0.01" min="0" name="selling_price" id="selling_price" class="form-control @error('selling_price') is-invalid @enderror" value="{{ old('selling_price', $product?->selling_price) }}" required>
        <div class="invalid-feedback">
            @error('selling_price') {{ $message }} @else Enter a valid selling price. @enderror
        </div>
    </div>

    @if (! $product)
    <div class="col-md-3">
        <label for="stock_qty" class="form-label">Opening stock <span class="text-danger">*</span></label>
        <input type="number" min="0" name="stock_qty" id="stock_qty" class="form-control @error('stock_qty') is-invalid @enderror" value="{{ old('stock_qty', 0) }}" required>
        <div class="invalid-feedback">
            @error('stock_qty') {{ $message }} @else Enter the opening stock. @enderror
        </div>
    </div>
    @endif

    <div class="col-md-3">
        <label for="reorder_level" class="form-label">Reorder level <span class="text-danger">*</span></label>
        <input type="number" min="0" name="reorder_level" id="reorder_level" class="form-control @error('reorder_level') is-invalid @enderror" value="{{ old('reorder_level', $product?->reorder_level ?? 5) }}" required>
        <div class="invalid-feedback">
            @error('reorder_level') {{ $message }} @else Enter a reorder level. @enderror
        </div>
    </div>

    <div class="col-12">
        <input type="hidden" name="is_active" value="0">
        <div class="form-check form-switch">
            <input class="form-check-input" type="checkbox" name="is_active" id="is_active" value="1" @checked(old('is_active', $product?->is_active ?? true))>
            <label class="form-check-label" for="is_active">Active</label>
        </div>
    </div>
</div>

<div id="price-warning" class="alert alert-warning d-none mt-3 mb-0">
    <i class="bi bi-exclamation-triangle me-1"></i>Selling price is lower than the buying price — you may lose money.
</div>

@push('scripts')
<script>
    // Generate a random 8-digit SKU/barcode.
    document.getElementById('generate-sku').addEventListener('click', function () {
        document.getElementById('sku').value = Math.floor(10000000 + Math.random() * 90000000).toString();
    });

    // Warn (but do not block) when selling price < buying price.
    function checkPriceWarning() {
        var buying = parseFloat(document.getElementById('buying_price').value);
        var selling = parseFloat(document.getElementById('selling_price').value);
        var warning = document.getElementById('price-warning');
        if (!isNaN(buying) && !isNaN(selling) && selling < buying) {
            warning.classList.remove('d-none');
        } else {
            warning.classList.add('d-none');
        }
    }
    document.getElementById('buying_price').addEventListener('input', checkPriceWarning);
    document.getElementById('selling_price').addEventListener('input', checkPriceWarning);
    checkPriceWarning();

    // Client-side validation.
    document.getElementById('product-form').addEventListener('submit', function (e) {
        if (!this.checkValidity()) {
            e.preventDefault();
            e.stopPropagation();
        }
        this.classList.add('was-validated');
    });
</script>
@endpush
