@extends('layouts.app')
@section('title','Vendor Management')
@section('content')
@if(session('temporary_password'))
<div class="alert alert-warning">Temporary login password: <strong>{{ session('temporary_password') }}</strong><br><small>Share it securely and require the owner to change it at first login.</small></div>
@endif
<div class="card mb-4"><div class="card-body">
<form method="POST" action="{{ route('super.vendors.store') }}" class="row g-3">
@csrf
<div class="col-md-3"><label class="form-label">Vendor name</label><input name="name" class="form-control" value="{{ old('name') }}" required></div>
<div class="col-md-3"><label class="form-label">Owner name</label><input name="owner_name" class="form-control" value="{{ old('owner_name') }}" required></div>
<div class="col-md-3"><label class="form-label">Email</label><input type="email" name="email" class="form-control" value="{{ old('email') }}" required></div>
<div class="col-md-2"><label class="form-label">Mobile</label><input name="mobile" class="form-control" value="{{ old('mobile') }}"></div>
<div class="col-md-1"><label class="form-label">Status</label><select name="status" class="form-select"><option value="active">Active</option><option value="suspended">Suspended</option></select></div>
<div class="col-md-12"><label class="form-label">Address</label><input name="address" class="form-control" value="{{ old('address') }}"></div>
<div class="col-12"><hr class="my-1"><h6 class="mb-0">Initial business</h6></div>
<div class="col-md-4"><label class="form-label">Business name</label><input name="business_name" class="form-control" value="{{ old('business_name') }}" placeholder="Defaults to vendor name if left blank"></div>
<div class="col-md-4"><label class="form-label">Business legal name</label><input name="business_legal_name" class="form-control" value="{{ old('business_legal_name') }}"></div>
<div class="col-md-4"><label class="form-label">Business GSTIN</label><input name="business_gstin" maxlength="15" class="form-control" value="{{ old('business_gstin') }}"></div>
<div class="col-md-4"><label class="form-label">Business state</label><input name="business_state" class="form-control" value="{{ old('business_state') }}"></div>
<div class="col-md-2"><label class="form-label">State code</label><input name="business_state_code" maxlength="2" class="form-control" value="{{ old('business_state_code') }}"></div>
<div class="col-md-6"><label class="form-label">Business address</label><input name="business_address" class="form-control" value="{{ old('business_address') }}" placeholder="Defaults to vendor address"></div>
<div class="col-12"><button class="btn btn-primary">Create vendor</button></div>
</form>
@if($errors->any())<div class="alert alert-danger mt-3 mb-0">{{ $errors->first() }}</div>@endif
</div></div>
<div class="card"><div class="card-header bg-white"><form class="row g-2"><div class="col-md-4"><input name="search" value="{{ request('search') }}" class="form-control" placeholder="Search vendors"></div><div class="col-md-3"><select name="status" class="form-select"><option value="">All statuses</option>@foreach(['active','suspended','inactive'] as $status)<option value="{{ $status }}" @selected(request('status') === $status)>{{ ucfirst($status) }}</option>@endforeach</select></div><div class="col-md-2"><button class="btn btn-outline-primary">Filter</button></div></form></div>
<div class="table-responsive"><table class="table align-middle mb-0"><thead><tr><th>Vendor</th><th>Owner</th><th>Email</th><th>Status</th><th>Action</th></tr></thead><tbody>
@foreach($vendors as $vendor)<tr><td>{{ $vendor->name }}</td><td>{{ $vendor->owner_name }}</td><td>{{ $vendor->email }}</td><td><span class="badge text-bg-{{ $vendor->status === 'active' ? 'success' : 'secondary' }}">{{ ucfirst($vendor->status) }}</span></td><td><form method="POST" action="{{ route('super.vendors.status',$vendor) }}">@csrf @method('PATCH')<select name="status" onchange="this.form.submit()" class="form-select form-select-sm"><option value="active" @selected($vendor->status === 'active')>Active</option><option value="suspended" @selected($vendor->status === 'suspended')>Suspended</option><option value="inactive" @selected($vendor->status === 'inactive')>Inactive</option></select></form></td></tr>@endforeach
</tbody></table></div><div class="p-3">{{ $vendors->links() }}</div></div>
@endsection
