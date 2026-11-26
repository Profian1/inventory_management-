@extends('layouts.app')

@section('title', 'Add Product — ' . config('app.name'))

@section('content')
<div class="d-flex align-items-center mb-3">
    <a href="{{ route('products.index') }}" class="btn btn-outline-secondary btn-sm me-2"><i class="bi bi-arrow-left"></i></a>
    <h1 class="h4 mb-0">Add Product</h1>
</div>

<div class="card shadow-sm">
    <div class="card-body">
        <form method="POST" action="{{ route('products.store') }}" id="product-form" novalidate>
            @csrf
            @include('products._form', ['product' => null])

            <div class="mt-4 d-flex gap-2">
                <button type="submit" class="btn btn-primary">Save Product</button>
                <a href="{{ route('products.index') }}" class="btn btn-outline-secondary">Cancel</a>
            </div>
        </form>
    </div>
</div>
@endsection
