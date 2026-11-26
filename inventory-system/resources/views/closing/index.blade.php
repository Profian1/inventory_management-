@extends('layouts.app')

@section('title', 'Evening Closing — ' . config('app.name'))

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <h1 class="h4 mb-0">Evening Closing</h1>
    <a href="{{ route('closing.history') }}" class="btn btn-outline-secondary btn-sm">History</a>
</div>

{{-- Date selector --}}
<form method="GET" action="{{ route('closing.index') }}" class="card shadow-sm mb-3">
    <div class="card-body d-flex align-items-end gap-2">
        <div>
            <label class="form-label" for="date">Date</label>
            <input type="date" name="date" id="date" class="form-control" value="{{ $date }}">
        </div>
        <button class="btn btn-primary">Show</button>
        <a href="{{ route('closing.index') }}" class="btn btn-outline-secondary">Today</a>
    </div>
</form>

{{-- Summary metrics --}}
<div class="row g-3 mb-3">
    <div class="col-6 col-md-4 col-lg-3"><div class="card shadow-sm h-100"><div class="card-body"><div class="small text-muted">Total sales</div><div class="fs-5 fw-bold">{{ money($summary['total_sales']) }}</div></div></div></div>
    <div class="col-6 col-md-4 col-lg-3"><div class="card shadow-sm h-100"><div class="card-body"><div class="small text-muted">Cash sales</div><div class="fs-5 fw-bold">{{ money($summary['cash_sales']) }}</div></div></div></div>
    <div class="col-6 col-md-4 col-lg-3"><div class="card shadow-sm h-100"><div class="card-body"><div class="small text-muted">M-Pesa sales</div><div class="fs-5 fw-bold">{{ money($summary['mpesa_sales']) }}</div></div></div></div>
    <div class="col-6 col-md-4 col-lg-3"><div class="card shadow-sm h-100"><div class="card-body"><div class="small text-muted">Credit sales issued</div><div class="fs-5 fw-bold">{{ money($summary['credit_sales']) }}</div></div></div></div>
    <div class="col-6 col-md-4 col-lg-3"><div class="card shadow-sm h-100"><div class="card-body"><div class="small text-muted">Debt payments (cash)</div><div class="fs-5 fw-bold">{{ money($summary['debt_cash']) }}</div></div></div></div>
    <div class="col-6 col-md-4 col-lg-3"><div class="card shadow-sm h-100"><div class="card-body"><div class="small text-muted">Debt payments (M-Pesa)</div><div class="fs-5 fw-bold">{{ money($summary['debt_mpesa']) }}</div></div></div></div>
    <div class="col-6 col-md-4 col-lg-3"><div class="card shadow-sm h-100"><div class="card-body"><div class="small text-muted">Transactions</div><div class="fs-5 fw-bold">{{ $summary['transactions'] }}</div></div></div></div>
    <div class="col-6 col-md-4 col-lg-3"><div class="card shadow-sm h-100"><div class="card-body"><div class="small text-muted">Profit</div><div class="fs-5 fw-bold text-success">{{ money($summary['profit']) }}</div></div></div></div>
</div>

{{-- Expected cash --}}
<div class="card shadow-sm mb-3 text-bg-info">
    <div class="card-body d-flex justify-content-between align-items-center">
        <span>Expected cash in till</span>
        <span class="fs-4 fw-bold">{{ money($summary['expected_cash']) }}</span>
    </div>
</div>

@if ($closing)
    {{-- Existing closing (read-only + admin edit) --}}
    <div class="card shadow-sm mb-3">
        <div class="card-header">Saved closing</div>
        <div class="card-body">
            <div class="row g-3">
                <div class="col-6 col-md-3"><div class="small text-muted">Counted cash</div><div class="fs-5">{{ money($closing->counted_cash) }}</div></div>
                <div class="col-6 col-md-3"><div class="small text-muted">Variance</div><div class="fs-5 {{ $closing->variance < 0 ? 'text-danger' : 'text-success' }}">{{ money($closing->variance) }}</div></div>
                <div class="col-12"><div class="small text-muted">Notes</div><div>{{ $closing->notes ?? '—' }}</div></div>
            </div>
            <div class="mt-3">
                <a href="{{ route('closing.print', $closing) }}" class="btn btn-outline-primary btn-sm"><i class="bi bi-printer me-1"></i>Print</a>
            </div>

            <hr>
            <form method="POST" action="{{ route('closing.update', $closing) }}" id="edit-closing-form" novalidate>
                @csrf
                @method('PUT')
                <h2 class="h6">Edit closing</h2>
                <div class="row g-2 align-items-end">
                    <div class="col-md-4">
                        <label class="form-label" for="counted_cash">Counted cash</label>
                        <input type="number" step="0.01" min="0" name="counted_cash" id="counted_cash" class="form-control @error('counted_cash') is-invalid @enderror" value="{{ old('counted_cash', $closing->counted_cash) }}" required>
                        @error('counted_cash') <div class="text-danger small">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="notes">Notes</label>
                        <input type="text" name="notes" id="notes" class="form-control" value="{{ old('notes', $closing->notes) }}">
                    </div>
                    <div class="col-md-4">
                        <button class="btn btn-primary w-100">Update</button>
                    </div>
                </div>
            </form>
        </div>
    </div>
@else
    {{-- Create form --}}
    <div class="card shadow-sm">
        <div class="card-header">Record closing</div>
        <div class="card-body">
            <form method="POST" action="{{ route('closing.store') }}" id="closing-form" novalidate>
                @csrf
                <input type="hidden" name="date" value="{{ $date }}">

                <div class="mb-3">
                    <label class="form-label">Expected cash</label>
                    <div class="fs-4 fw-bold">{{ money($summary['expected_cash']) }}</div>
                </div>

                <div class="mb-3">
                    <label for="counted_cash" class="form-label">Counted cash</label>
                    <input type="number" step="0.01" min="0" name="counted_cash" id="counted_cash" class="form-control @error('counted_cash') is-invalid @enderror" value="{{ old('counted_cash') }}" required>
                    <div class="invalid-feedback">Enter the counted cash.</div>
                    @error('counted_cash') <div class="text-danger small">{{ $message }}</div> @enderror
                </div>

                <div class="mb-3">
                    <label class="form-label">Variance</label>
                    <div id="variance-display" class="fs-4 fw-bold">KSh 0.00</div>
                </div>

                <div class="mb-3">
                    <label for="notes" class="form-label">Notes</label>
                    <textarea name="notes" id="notes" class="form-control" rows="2">{{ old('notes') }}</textarea>
                </div>

                <button type="submit" class="btn btn-primary w-100">Save Closing</button>
            </form>
        </div>
    </div>
@endif
@endsection

@push('scripts')
<script>
    const expectedCash = {{ $summary['expected_cash'] }};
    const countedInput = document.getElementById('counted_cash');
    const varianceDisplay = document.getElementById('variance-display');

    function fmt(n) {
        return 'KSh ' + Number(n).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    function updateVariance() {
        const counted = parseFloat(countedInput.value) || 0;
        const variance = counted - expectedCash;
        varianceDisplay.textContent = fmt(variance);
        varianceDisplay.classList.toggle('text-danger', variance < 0);
        varianceDisplay.classList.toggle('text-success', variance >= 0);
    }

    if (countedInput && varianceDisplay) {
        countedInput.addEventListener('input', updateVariance);
        updateVariance();
    }

    function attachValidation(formId) {
        const form = document.getElementById(formId);
        if (form) {
            form.addEventListener('submit', function (e) {
                if (!this.checkValidity()) { e.preventDefault(); e.stopPropagation(); }
                this.classList.add('was-validated');
            });
        }
    }
    attachValidation('closing-form');
    attachValidation('edit-closing-form');
</script>
@endpush
