@extends('layouts.app')

@section('content')
    <div class="row">
        <div class="col-md-4 mb-3">
            <div class="card shadow-sm">
                <div class="card-body">
                    <h5>Total Products</h5>
                    <p class="display-6">{{ $totalProducts }}</p>
                </div>
            </div>
        </div>
        <div class="col-md-4 mb-3">
            <div class="card shadow-sm">
                <div class="card-body">
                    <h5>Total Sales</h5>
                    <p class="display-6">{{ $totalSales }}</p>
                </div>
            </div>
        </div>
        <div class="col-md-4 mb-3">
            <div class="card shadow-sm">
                <div class="card-body">
                    <h5>Revenue</h5>
                    <p class="display-6">${{ number_format($revenue, 2) }}</p>
                </div>
            </div>
        </div>
    </div>
@endsection
