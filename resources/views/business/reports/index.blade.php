@extends('layouts.app')
@section('title', 'Business reports')
@section('content')
<div class="card mb-4">
    <div class="card-body">
        <form method="GET" action="{{ route('business.reports.index') }}" class="row g-3 align-items-end">
            <div class="col-md-3">
                <label class="form-label">From</label>
                <input type="date" name="from" class="form-control" value="{{ request('from', $startDate->toDateString()) }}" required>
            </div>
            <div class="col-md-3">
                <label class="form-label">To</label>
                <input type="date" name="to" class="form-control" value="{{ request('to', $endDate->toDateString()) }}" required>
            </div>
            <div class="col-auto"><button class="btn btn-primary">Apply dates</button></div>
            @if(auth()->user()->hasRole('Vendor Owner') || auth()->user()->can('Export reports'))
                <div class="col-auto">
                    <a href="{{ route('business.reports.export', ['from' => $startDate->toDateString(), 'to' => $endDate->toDateString()]) }}" class="btn btn-outline-secondary">Export CSV</a>
                </div>
            @endif
        </form>
    </div>
</div>
@if($errors->any())
    <div class="alert alert-danger">{{ $errors->first() }}</div>
@endif
<div class="row g-3 mb-4">
    @foreach([
        'Sales total' => 'Sales',
        'Payments received' => 'Receipts',
        'Outstanding invoices' => 'Outstanding',
        'Purchase total' => 'Purchases',
        'Expenses' => 'Expenses',
    ] as $key => $label)
        <div class="col-md-4 col-xl">
            <div class="card metric h-100">
                <div class="card-body">
                    <div class="text-secondary">{{ $label }}</div>
                    <div class="fs-4 fw-bold">₹ {{ number_format((float) $metrics[$key], 2) }}</div>
                </div>
            </div>
        </div>
    @endforeach
</div>
<div class="row g-4">
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header bg-white fw-semibold">Sales and GST summary</div>
            <div class="table-responsive">
                <table class="table mb-0">
                    <tbody>
                        <tr><th>Invoices issued</th><td class="text-end">{{ number_format($metrics['Invoices issued']) }}</td></tr>
                        <tr><th>Sales subtotal</th><td class="text-end">₹ {{ number_format($metrics['Sales subtotal'], 2) }}</td></tr>
                        <tr><th>Discounts</th><td class="text-end">₹ {{ number_format($metrics['Sales discounts'], 2) }}</td></tr>
                        <tr><th>Taxable sales</th><td class="text-end">₹ {{ number_format($metrics['Taxable sales'], 2) }}</td></tr>
                        <tr><th>CGST collected</th><td class="text-end">₹ {{ number_format($metrics['CGST collected'], 2) }}</td></tr>
                        <tr><th>SGST collected</th><td class="text-end">₹ {{ number_format($metrics['SGST collected'], 2) }}</td></tr>
                        <tr><th>IGST collected</th><td class="text-end">₹ {{ number_format($metrics['IGST collected'], 2) }}</td></tr>
                        <tr class="table-light"><th>Total sales</th><td class="text-end fw-bold">₹ {{ number_format($metrics['Sales total'], 2) }}</td></tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header bg-white fw-semibold">Purchases and cash flow</div>
            <div class="table-responsive">
                <table class="table mb-0">
                    <tbody>
                        <tr><th>Purchases recorded</th><td class="text-end">{{ number_format($metrics['Purchases recorded']) }}</td></tr>
                        <tr><th>Purchase subtotal</th><td class="text-end">₹ {{ number_format($metrics['Purchase subtotal'], 2) }}</td></tr>
                        <tr><th>Purchase tax</th><td class="text-end">₹ {{ number_format($metrics['Purchase tax'], 2) }}</td></tr>
                        <tr><th>Total purchases</th><td class="text-end">₹ {{ number_format($metrics['Purchase total'], 2) }}</td></tr>
                        <tr><th>Receipts in period</th><td class="text-end">₹ {{ number_format($metrics['Payments received'], 2) }}</td></tr>
                        <tr><th>Outstanding invoices</th><td class="text-end">₹ {{ number_format($metrics['Outstanding invoices'], 2) }}</td></tr>
                        <tr class="table-light"><th>Expenses in period</th><td class="text-end fw-bold">₹ {{ number_format($metrics['Expenses'], 2) }}</td></tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<div class="small text-secondary mt-3">
    Sales and purchase figures cover the selected date range. Outstanding invoices show the current unpaid balance across all dates.
</div>
@endsection
