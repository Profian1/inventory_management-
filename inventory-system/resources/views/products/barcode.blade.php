@extends('layouts.app')

@section('title', 'Barcode — ' . $product->name)

@section('content')
<div class="row justify-content-center">
    <div class="col-md-6 col-lg-4">
        <div class="text-center mb-3">
            <a href="{{ route('products.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i>Back</a>
            <button type="button" class="btn btn-primary btn-sm" onclick="window.print()"><i class="bi bi-printer me-1"></i>Print label</button>
        </div>

        <div class="card shadow-sm text-center" id="label">
            <div class="card-body">
                <h1 class="h5 mb-1">{{ $product->name }}</h1>
                <div class="fs-4 fw-bold mb-3">{{ money($product->selling_price) }}</div>

                @if ($barcode)
                    <div>{!! $barcode !!}</div>
                    <div class="mt-1 text-muted small">{{ $product->sku }}</div>
                @else
                    <div class="alert alert-warning mb-0">This product has no SKU. Edit it to add one, then come back to print a barcode.</div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection

@push('styles')
<style>
    @media print {
        body * { visibility: hidden; }
        #label, #label * { visibility: visible; }
        #label { position: absolute; left: 0; top: 0; width: 100%; box-shadow: none !important; }
    }
</style>
@endpush
