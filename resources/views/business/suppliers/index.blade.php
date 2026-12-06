@extends('layouts.app')
@section('title', 'Suppliers')
@section('content')
<div class="card mb-4">
    <div class="card-header bg-white fw-semibold">Add supplier</div>
    <div class="card-body">
        <form method="POST" action="{{ route('business.suppliers.store') }}" class="row g-3">
            @csrf
            <div class="col-md-3"><label class="form-label">Supplier name</label><input name="name" class="form-control" value="{{ old('name') }}" required></div>
            <div class="col-md-3"><label class="form-label">GSTIN</label><input name="gstin" maxlength="15" class="form-control text-uppercase" value="{{ old('gstin') }}"></div>
            <div class="col-md-3"><label class="form-label">Email</label><input type="email" name="email" class="form-control" value="{{ old('email') }}"></div>
            <div class="col-md-3"><label class="form-label">Phone</label><input name="phone" class="form-control" value="{{ old('phone') }}"></div>
            <div class="col-md-6"><label class="form-label">Address</label><textarea name="address" rows="2" class="form-control">{{ old('address') }}</textarea></div>
            <div class="col-md-3"><label class="form-label">Opening balance</label><input type="number" step="0.01" name="opening_balance" class="form-control" value="{{ old('opening_balance', 0) }}"></div>
            @if($errors->any())
                <div class="col-12"><div class="alert alert-danger mb-0">{{ $errors->first() }}</div></div>
            @endif
            <div class="col-12"><button class="btn btn-primary">Add supplier</button></div>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-header bg-white d-flex justify-content-between align-items-center">
        <form class="row g-2">
            <div class="col-auto"><input name="search" class="form-control" value="{{ request('search') }}" placeholder="Search supplier details"></div>
            <div class="col-auto"><button class="btn btn-outline-primary">Search</button></div>
        </form>
        @if(auth()->user()->hasRole('Vendor Owner') || auth()->user()->can('Manage purchases'))
            <a href="{{ route('business.purchases.create') }}" class="btn btn-primary">Record purchase</a>
        @endif
    </div>
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead><tr><th>Supplier</th><th>GSTIN</th><th>Contact</th><th>Opening balance</th><th>Status</th><th></th></tr></thead>
            <tbody>
                @forelse($suppliers as $supplier)
                    <tr>
                        <td><div class="fw-semibold">{{ $supplier->name }}</div><small class="text-secondary">{{ $supplier->address ?: '' }}</small></td>
                        <td>{{ $supplier->gstin ?: '-' }}</td>
                        <td><div>{{ $supplier->phone ?: '-' }}</div><small class="text-secondary">{{ $supplier->email ?: '' }}</small></td>
                        <td>₹ {{ number_format((float) $supplier->opening_balance, 2) }}</td>
                        <td><span class="badge text-bg-{{ $supplier->is_active ? 'success' : 'secondary' }}">{{ $supplier->is_active ? 'Active' : 'Inactive' }}</span></td>
                        <td>
                            <form method="POST" action="{{ route('business.suppliers.status', $supplier) }}">
                                @csrf
                                @method('PATCH')
                                <button class="btn btn-sm btn-outline-{{ $supplier->is_active ? 'danger' : 'success' }}">{{ $supplier->is_active ? 'Deactivate' : 'Activate' }}</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center py-5 text-secondary">No suppliers found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="p-3">{{ $suppliers->links() }}</div>
</div>
@endsection
