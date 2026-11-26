@extends('layouts.app')

@section('title', 'New Sale — ' . config('app.name'))

@section('content')
<div class="d-flex align-items-center mb-3">
    <a href="{{ route('sales.index') }}" class="btn btn-outline-secondary btn-sm me-2"><i class="bi bi-arrow-left"></i></a>
    <h1 class="h4 mb-0">New Sale</h1>
</div>

<form method="POST" action="{{ route('sales.store') }}" id="sale-form" novalidate>
    @csrf

    <div id="sale-errors" class="alert alert-danger d-none"></div>

    {{-- Product search --}}
    <div class="card shadow-sm mb-3">
        <div class="card-body">
            <label for="product-search" class="form-label">Add product <span class="text-muted">(search by name or SKU, press Enter on an exact SKU to add)</span></label>
            <input type="text" id="product-search" class="form-control form-control-lg" placeholder="Type name or scan barcode…" autocomplete="off">
            <div id="search-results" class="list-group mt-2 d-none"></div>
        </div>
    </div>

    {{-- Item lines --}}
    <div class="card shadow-sm mb-3">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Product</th>
                        <th style="width:90px;">Qty</th>
                        <th style="width:130px;">Price</th>
                        <th class="text-end">Subtotal</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody id="items-body">
                    <tr id="empty-row"><td colspan="5" class="text-center text-muted py-4">No items yet — search above to add products.</td></tr>
                </tbody>
            </table>
        </div>
        <div class="card-footer d-flex justify-content-between align-items-center">
            <span class="text-muted">Grand total</span>
            <span id="grand-total" class="fs-4 fw-bold">KSh 0.00</span>
        </div>
    </div>

    {{-- Payment type --}}
    <div class="card shadow-sm mb-3">
        <div class="card-body">
            <label class="form-label d-block">Payment type</label>
            <div class="btn-group w-100" role="group">
                <input type="radio" class="btn-check" name="payment_type" id="type-cash" value="cash" checked>
                <label class="btn btn-outline-primary" for="type-cash">Cash</label>
                <input type="radio" class="btn-check" name="payment_type" id="type-mpesa" value="mpesa">
                <label class="btn btn-outline-primary" for="type-mpesa">M-Pesa</label>
                <input type="radio" class="btn-check" name="payment_type" id="type-credit" value="credit">
                <label class="btn btn-outline-primary" for="type-credit">Credit</label>
            </div>

            <div class="mt-3">
                <label for="amount_paid" class="form-label">Amount paid (KSh)</label>
                <input type="number" step="0.01" min="0" name="amount_paid" id="amount_paid" class="form-control @error('amount_paid') is-invalid @enderror" value="0">
                @error('amount_paid') <div class="text-danger small">{{ $message }}</div> @enderror
            </div>
        </div>
    </div>

    {{-- Customer (credit / partial) --}}
    <div class="card shadow-sm mb-3 d-none" id="customer-section">
        <div class="card-body">
            <label for="customer_search" class="form-label">Customer <span class="text-danger">*</span></label>
            <div class="input-group">
                <input type="text" id="customer_search" list="customer-list" class="form-control" placeholder="Search customer…" autocomplete="off">
                <button type="button" class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#newCustomerModal"><i class="bi bi-plus-lg"></i></button>
            </div>
            <input type="hidden" name="customer_id" id="customer_id" value="">
            <datalist id="customer-list">
                @foreach ($customers as $customer)
                <option value="{{ $customer->name }}" data-id="{{ $customer->id }}">{{ $customer->phone }}</option>
                @endforeach
            </datalist>
            <div id="customer-error" class="text-danger small d-none">A customer is required when the payment is less than the total.</div>
            @error('customer_id') <div class="text-danger small">{{ $message }}</div> @enderror
        </div>
    </div>

    <div class="d-grid">
        <button type="submit" class="btn btn-primary btn-lg">Complete Sale</button>
    </div>
</form>

{{-- New customer modal --}}
<div class="modal fade" id="newCustomerModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">New Customer</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label" for="new-customer-name">Name</label>
                    <input type="text" id="new-customer-name" class="form-control">
                </div>
                <div class="mb-3">
                    <label class="form-label" for="new-customer-phone">Phone</label>
                    <input type="text" id="new-customer-phone" class="form-control">
                </div>
                <div id="new-customer-error" class="text-danger small d-none"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" id="save-customer">Save Customer</button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    const isAttendant = {{ auth()->user()->isAttendant() ? 'true' : 'false' }};
    const csrfToken = '{{ csrf_token() }}';
    const searchUrl = '{{ route('sales.search-products') }}';
    const quickCustomerUrl = '{{ route('customers.quick-store') }}';

    function fmt(n) {
        return 'KSh ' + Number(n).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    // ---- Product search ----
    const searchInput = document.getElementById('product-search');
    const resultsBox = document.getElementById('search-results');
    let debounceTimer = null;

    searchInput.addEventListener('input', function () {
        clearTimeout(debounceTimer);
        const q = this.value.trim();
        if (q.length < 2) { hideResults(); return; }
        debounceTimer = setTimeout(() => searchProducts(q), 300);
    });

    // A barcode scanner types the SKU and presses Enter -> add the exact match.
    searchInput.addEventListener('keydown', async function (e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            const q = this.value.trim();
            if (!q) return;
            const products = await fetchProducts(q);
            const exact = products.find(p => (p.sku || '').toLowerCase() === q.toLowerCase());
            if (exact) {
                addItem(exact);
                this.value = '';
                hideResults();
            }
        }
    });

    async function fetchProducts(q) {
        const res = await fetch(searchUrl + '?q=' + encodeURIComponent(q), { headers: { 'Accept': 'application/json' } });
        return res.json();
    }

    async function searchProducts(q) {
        const products = await fetchProducts(q);
        renderResults(products);
    }

    function renderResults(products) {
        if (!products.length) { hideResults(); return; }
        resultsBox.innerHTML = products.map(p => `
            <button type="button" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center" data-id="${p.id}" data-name="${escapeHtml(p.name)}" data-sku="${escapeHtml(p.sku || '')}" data-price="${p.selling_price}" data-stock="${p.stock_qty}">
                <span><strong>${escapeHtml(p.name)}</strong> <small class="text-muted">${escapeHtml(p.sku || '')}</small></span>
                <span class="badge text-bg-light">${fmt(p.selling_price)}</span>
            </button>`).join('');
        resultsBox.classList.remove('d-none');

        resultsBox.querySelectorAll('button').forEach(btn => {
            btn.addEventListener('click', () => {
                addItem({
                    id: btn.dataset.id,
                    name: btn.dataset.name,
                    sku: btn.dataset.sku,
                    selling_price: btn.dataset.price,
                    stock_qty: btn.dataset.stock,
                });
                hideResults();
                searchInput.value = '';
            });
        });
    }

    function hideResults() {
        resultsBox.innerHTML = '';
        resultsBox.classList.add('d-none');
    }

    // ---- Item rows ----
    const itemsBody = document.getElementById('items-body');

    function addItem(product) {
        document.getElementById('empty-row')?.remove();

        // If the product is already in the cart, just bump its quantity.
        const existing = itemsBody.querySelector(`tr[data-product-id="${product.id}"]`);
        if (existing) {
            const qtyInput = existing.querySelector('.item-qty');
            if ((parseInt(qtyInput.value) || 0) < product.stock_qty) {
                qtyInput.value = (parseInt(qtyInput.value) || 0) + 1;
            }
            updateTotals();
            return;
        }

        const row = document.createElement('tr');
        row.setAttribute('data-product-id', product.id);
        row.innerHTML = `
            <td>
                <div class="fw-semibold">${escapeHtml(product.name)}</div>
                <div class="text-muted small">${escapeHtml(product.sku || '')}</div>
                <input type="hidden" name="items[][product_id]" value="${product.id}">
            </td>
            <td>
                <input type="number" name="items[][quantity]" class="form-control form-control-sm item-qty" value="1" min="1" max="${product.stock_qty}" data-stock="${product.stock_qty}">
            </td>
            <td>
                <input type="number" name="items[][unit_price]" class="form-control form-control-sm item-price" value="${product.selling_price}" step="0.01" min="0" ${isAttendant ? 'readonly' : ''}>
            </td>
            <td class="text-end row-subtotal">${fmt(product.selling_price)}</td>
            <td>
                <button type="button" class="btn btn-sm btn-outline-danger remove-item"><i class="bi bi-x"></i></button>
            </td>`;
        itemsBody.appendChild(row);

        row.querySelector('.remove-item').addEventListener('click', () => {
            row.remove();
            if (!itemsBody.querySelector('tr[data-product-id]')) {
                itemsBody.innerHTML = '<tr id="empty-row"><td colspan="5" class="text-center text-muted py-4">No items yet — search above to add products.</td></tr>';
            }
            updateTotals();
        });

        ['input', 'change'].forEach(evt => row.addEventListener(evt, updateTotals));
        updateTotals();
    }

    // ---- Totals, payment sync, customer visibility ----
    function currentTotal() {
        let total = 0;
        itemsBody.querySelectorAll('tr[data-product-id]').forEach(row => {
            const qty = parseInt(row.querySelector('.item-qty').value) || 0;
            const price = parseFloat(row.querySelector('.item-price').value) || 0;
            total += qty * price;
        });
        return total;
    }

    function updateTotals() {
        let total = 0;
        itemsBody.querySelectorAll('tr[data-product-id]').forEach(row => {
            const qty = parseInt(row.querySelector('.item-qty').value) || 0;
            const price = parseFloat(row.querySelector('.item-price').value) || 0;
            row.querySelector('.row-subtotal').textContent = fmt(qty * price);
            total += qty * price;
        });
        document.getElementById('grand-total').textContent = fmt(total);

        const type = document.querySelector('input[name="payment_type"]:checked').value;
        if (type === 'cash' || type === 'mpesa') {
            document.getElementById('amount_paid').value = total.toFixed(2);
        }
        toggleCustomerSection();
    }

    function toggleCustomerSection() {
        const type = document.querySelector('input[name="payment_type"]:checked').value;
        const total = currentTotal();
        const paid = parseFloat(document.getElementById('amount_paid').value) || 0;
        const needsCustomer = type === 'credit' || paid < total;
        document.getElementById('customer-section').classList.toggle('d-none', !needsCustomer);
    }

    document.querySelectorAll('input[name="payment_type"]').forEach(radio => {
        radio.addEventListener('change', () => {
            const type = radio.value;
            if (type === 'cash' || type === 'mpesa') {
                document.getElementById('amount_paid').value = currentTotal().toFixed(2);
            } else if (type === 'credit') {
                document.getElementById('amount_paid').value = '0';
            }
            toggleCustomerSection();
        });
    });

    document.getElementById('amount_paid').addEventListener('input', toggleCustomerSection);

    // Map a typed/selected customer name to its id.
    document.getElementById('customer_search').addEventListener('input', function () {
        const name = this.value.trim();
        const option = [...document.querySelectorAll('#customer-list option')].find(o => o.value === name);
        document.getElementById('customer_id').value = option ? option.dataset.id : '';
    });

    // ---- New customer (AJAX) ----
    document.getElementById('save-customer').addEventListener('click', async function () {
        const name = document.getElementById('new-customer-name').value.trim();
        const phone = document.getElementById('new-customer-phone').value.trim();
        const errorBox = document.getElementById('new-customer-error');

        errorBox.classList.add('d-none');
        if (!name) {
            errorBox.textContent = 'Name is required.';
            errorBox.classList.remove('d-none');
            return;
        }

        const res = await fetch(quickCustomerUrl, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken },
            body: JSON.stringify({ name, phone })
        });

        if (!res.ok) {
            const data = await res.json().catch(() => ({}));
            errorBox.textContent = data.message || 'Could not save customer.';
            errorBox.classList.remove('d-none');
            return;
        }

        const customer = await res.json();
        document.getElementById('customer-list').insertAdjacentHTML('beforeend', `<option value="${escapeHtml(customer.name)}" data-id="${customer.id}">${escapeHtml(customer.phone || '')}</option>`);
        document.getElementById('customer_search').value = customer.name;
        document.getElementById('customer_id').value = customer.id;

        document.getElementById('new-customer-name').value = '';
        document.getElementById('new-customer-phone').value = '';
        bootstrap.Modal.getInstance(document.getElementById('newCustomerModal')).hide();
    });

    // ---- Client-side validation on submit ----
    document.getElementById('sale-form').addEventListener('submit', function (e) {
        const errorBox = document.getElementById('sale-errors');
        errorBox.classList.add('d-none');
        errorBox.innerHTML = '';

        const errors = [];
        const rows = itemsBody.querySelectorAll('tr[data-product-id]');

        if (!rows.length) {
            errors.push('Add at least one product before completing the sale.');
        }

        rows.forEach(row => {
            const qty = parseInt(row.querySelector('.item-qty').value) || 0;
            const stock = parseInt(row.querySelector('.item-qty').dataset.stock) || 0;
            const name = row.querySelector('.fw-semibold')?.textContent || 'Product';
            if (qty < 1) {
                errors.push(`Quantity for "${name}" must be at least 1.`);
            } else if (qty > stock) {
                errors.push(`Only ${stock} of "${name}" is available in stock.`);
            }
        });

        const type = document.querySelector('input[name="payment_type"]:checked').value;
        const total = currentTotal();
        const paid = parseFloat(document.getElementById('amount_paid').value) || 0;
        const customerId = document.getElementById('customer_id').value;

        if (paid > total) {
            errors.push('Amount paid cannot exceed the total.');
        }
        if ((type === 'credit' || paid < total) && !customerId) {
            errors.push('A customer is required when the payment is less than the total.');
            document.getElementById('customer-error').classList.remove('d-none');
        }

        if (errors.length) {
            e.preventDefault();
            errorBox.innerHTML = errors.map(err => `<div><i class="bi bi-exclamation-circle me-1"></i>${err}</div>`).join('');
            errorBox.classList.remove('d-none');
            window.scrollTo({ top: 0, behavior: 'smooth' });
        }
    });

    function escapeHtml(str) {
        const div = document.createElement('div');
        div.textContent = str == null ? '' : String(str);
        return div.innerHTML;
    }
</script>
@endpush
