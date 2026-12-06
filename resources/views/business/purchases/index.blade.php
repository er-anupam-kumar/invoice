@extends('layouts.app')
@section('title', 'Purchases')
@section('content')
<div class="d-flex justify-content-end mb-3">
    <a href="{{ route('business.purchases.create') }}" class="btn btn-primary">Record purchase</a>
</div>
<div class="card">
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead><tr><th>Purchase no.</th><th>Date</th><th>Supplier</th><th>Status</th><th>Total</th></tr></thead>
            <tbody>
                @forelse($purchases as $purchase)
                    <tr>
                        <td>
                            <div class="fw-semibold">{{ $purchase->number }}</div>
                            @if($purchase->reference)
                                <small class="text-secondary">Supplier ref: {{ $purchase->reference }}</small>
                            @endif
                        </td>
                        <td>{{ $purchase->purchase_date->format('d M Y') }}</td>
                        <td>{{ $purchase->supplier->name }}</td>
                        <td><span class="badge text-bg-success">{{ ucfirst($purchase->status) }}</span></td>
                        <td>₹ {{ number_format((float) $purchase->grand_total, 2) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center py-5 text-secondary">No purchases recorded yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="p-3">{{ $purchases->links() }}</div>
</div>
@endsection
