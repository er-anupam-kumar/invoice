@extends('layouts.app')
@section('title', isset($customer) ? 'Edit customer' : 'Customers')
@section('content')
<div class="card mb-4">
    <div class="card-header bg-white fw-semibold">{{ isset($customer) ? 'Edit customer' : 'Add customer' }}</div>
    <div class="card-body">
        <form method="POST" action="{{ isset($customer) ? route('business.customers.update', $customer) : route('business.customers.store') }}" class="row g-3">
            @csrf
            @if(isset($customer))
                @method('PATCH')
            @endif
            <div class="col-md-4">
                <label class="form-label">Customer name</label>
                <input name="name" class="form-control" value="{{ old('name', $customer->name ?? '') }}" required>
            </div>
            <div class="col-md-4">
                <label class="form-label">Business name</label>
                <input name="business_name" class="form-control" value="{{ old('business_name', $customer->business_name ?? '') }}">
            </div>
            <div class="col-md-4">
                <label class="form-label">GSTIN</label>
                <input name="gstin" maxlength="15" class="form-control text-uppercase" value="{{ old('gstin', $customer->gstin ?? '') }}">
            </div>
            <div class="col-md-4">
                <label class="form-label">Email</label>
                <input type="email" name="email" class="form-control" value="{{ old('email', $customer->email ?? '') }}">
            </div>
            <div class="col-md-4">
                <label class="form-label">Phone</label>
                <input name="phone" class="form-control" value="{{ old('phone', $customer->phone ?? '') }}">
            </div>
            <div class="col-md-2">
                <label class="form-label">State</label>
                <input name="state" class="form-control" value="{{ old('state', $customer->state ?? '') }}">
            </div>
            <div class="col-md-2">
                <label class="form-label">State code</label>
                <input name="state_code" maxlength="2" class="form-control" value="{{ old('state_code', $customer->state_code ?? '') }}">
            </div>
            <div class="col-md-6">
                <label class="form-label">Billing address</label>
                <textarea name="billing_address" rows="2" class="form-control">{{ old('billing_address', $customer->billing_address ?? '') }}</textarea>
            </div>
            <div class="col-md-6">
                <label class="form-label">Shipping address</label>
                <textarea name="shipping_address" rows="2" class="form-control">{{ old('shipping_address', $customer->shipping_address ?? '') }}</textarea>
            </div>
            <div class="col-md-3">
                <label class="form-label">Opening balance</label>
                <input type="number" step="0.01" name="opening_balance" class="form-control" value="{{ old('opening_balance', $customer->opening_balance ?? 0) }}">
            </div>
            @if($errors->any())
                <div class="col-12"><div class="alert alert-danger mb-0">{{ $errors->first() }}</div></div>
            @endif
            <div class="col-12 d-flex gap-2">
                <button class="btn btn-primary">{{ isset($customer) ? 'Save changes' : 'Add customer' }}</button>
                @if(isset($customer))
                    <a href="{{ route('business.customers.index') }}" class="btn btn-outline-secondary">Cancel</a>
                @endif
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-header bg-white">
        <form class="row g-2">
            <div class="col-md-5">
                <input name="search" class="form-control" value="{{ request('search') }}" placeholder="Search name, mobile no., GSTIN or email">
            </div>
            <div class="col-auto"><button class="btn btn-outline-primary">Search</button></div>
        </form>
    </div>
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead><tr><th>Customer</th><th>GSTIN</th><th>Contact</th><th>State</th><th>Opening balance</th><th>Status</th><th></th></tr></thead>
            <tbody>
                @forelse($customers as $listedCustomer)
                    <tr>
                        <td>
                            <div class="fw-semibold">{{ $listedCustomer->name }}</div>
                            @if($listedCustomer->business_name)
                                <small class="text-secondary">{{ $listedCustomer->business_name }}</small>
                            @endif
                        </td>
                        <td>{{ $listedCustomer->gstin ?: '-' }}</td>
                        <td>
                            <div>{{ $listedCustomer->phone ?: '-' }}</div>
                            @if($listedCustomer->email)
                                <small class="text-secondary">{{ $listedCustomer->email }}</small>
                            @endif
                        </td>
                        <td>{{ $listedCustomer->state ?: '-' }}</td>
                        <td>₹ {{ number_format((float) $listedCustomer->opening_balance, 2) }}</td>
                        <td><span class="badge text-bg-{{ $listedCustomer->is_active ? 'success' : 'secondary' }}">{{ $listedCustomer->is_active ? 'Active' : 'Inactive' }}</span></td>
                        <td class="text-nowrap">
                            <a href="{{ route('business.customers.edit', $listedCustomer) }}" class="btn btn-sm btn-outline-primary">Edit</a>
                            <form method="POST" action="{{ route('business.customers.status', $listedCustomer) }}" class="d-inline">
                                @csrf
                                @method('PATCH')
                                <button class="btn btn-sm btn-outline-{{ $listedCustomer->is_active ? 'danger' : 'success' }}">{{ $listedCustomer->is_active ? 'Deactivate' : 'Activate' }}</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center py-5 text-secondary">No customers found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="p-3">{{ $customers->links() }}</div>
</div>
@endsection
