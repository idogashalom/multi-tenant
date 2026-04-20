@extends('layouts.app')

@section('content')
    <div class="card mx-auto" style="max-width: 700px;">
        <div class="card-body">
            <h1 class="h4 mb-3">Record a Sale</h1>
            <form method="POST" action="{{ route('sales.store') }}">
                @csrf
                <div class="mb-3">
                    <label class="form-label">Product</label>
                    <select name="product_id" class="form-select" required>
                        <option value="">Select a product</option>
                        @foreach ($products as $product)
                            <option value="{{ $product->id }}" {{ old('product_id') == $product->id ? 'selected' : '' }}>
                                {{ $product->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label">Amount</label>
                    <input type="number" step="0.01" name="amount" value="{{ old('amount') }}" class="form-control"
                        required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Date</label>
                    <input type="date" name="sold_at" value="{{ old('sold_at', now()->format('Y-m-d')) }}"
                        class="form-control" required>
                </div>
                <button type="submit" class="btn btn-primary">Save Sale</button>
            </form>
        </div>
    </div>
@endsection
