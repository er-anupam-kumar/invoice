@extends('layouts.app')
@section('title','Businesses')
@section('content')
<div class="card mb-4"><div class="card-header bg-white fw-semibold">Create business</div><div class="card-body">
<form method="POST" action="{{ route('vendor.businesses.store') }}" class="row g-3">@csrf
<div class="col-md-4"><label class="form-label">Business name</label><input name="name" class="form-control" value="{{ old('name') }}" required></div>
<div class="col-md-4"><label class="form-label">Legal name</label><input name="legal_name" class="form-control" value="{{ old('legal_name') }}"></div>
<div class="col-md-4"><label class="form-label">GSTIN</label><input name="gstin" maxlength="15" class="form-control" value="{{ old('gstin') }}"></div>
<div class="col-md-3"><label class="form-label">PAN</label><input name="pan" maxlength="10" class="form-control" value="{{ old('pan') }}"></div>
<div class="col-md-3"><label class="form-label">State</label><input name="state" class="form-control" value="{{ old('state') }}"></div>
<div class="col-md-3"><label class="form-label">State code</label><input name="state_code" maxlength="2" class="form-control" value="{{ old('state_code') }}"></div>
<div class="col-md-3"><label class="form-label">PIN code</label><input name="pin_code" class="form-control" value="{{ old('pin_code') }}"></div>
<div class="col-md-4"><label class="form-label">Invoice prefix</label><input name="invoice_prefix" class="form-control" value="{{ old('invoice_prefix', 'INV') }}"></div>
<div class="col-md-4"><label class="form-label">Starting number</label><input type="number" name="invoice_start_number" class="form-control" value="{{ old('invoice_start_number', 1) }}" min="1" required></div>
<div class="col-md-4"><label class="form-label">Number digits</label><input type="number" name="invoice_number_digits" class="form-control" value="{{ old('invoice_number_digits', 6) }}" min="1" max="12" required></div>
<div class="col-12"><h6 class="mb-0 mt-2">Bank and payment details (optional)</h6></div>
<div class="col-md-4"><label class="form-label">Account name</label><input name="bank_account_name" class="form-control" value="{{ old('bank_account_name') }}"></div>
<div class="col-md-4"><label class="form-label">Account number</label><input name="bank_account_number" class="form-control" value="{{ old('bank_account_number') }}"></div>
<div class="col-md-4"><label class="form-label">IFSC code</label><input name="bank_ifsc_code" class="form-control" value="{{ old('bank_ifsc_code') }}"></div>
<div class="col-md-6"><label class="form-label">Bank name</label><input name="bank_name" class="form-control" value="{{ old('bank_name') }}"></div>
<div class="col-md-6"><label class="form-label">Branch name</label><input name="bank_branch_name" class="form-control" value="{{ old('bank_branch_name') }}"></div>
<div class="col-md-12"><label class="form-label">Address</label><textarea name="address" class="form-control" rows="2">{{ old('address') }}</textarea></div>
<div class="col-12"><button class="btn btn-primary">Create business</button></div>
</form>
@if($errors->any())<div class="alert alert-danger mt-3 mb-0">{{ $errors->first() }}</div>@endif
</div></div>
<div class="card"><div class="table-responsive"><table class="table align-middle mb-0"><thead><tr><th>Business</th><th>GSTIN</th><th>State</th><th>Status</th></tr></thead><tbody>@foreach($businesses as $business)<tr><td>{{ $business->name }}</td><td>{{ $business->gstin ?: '-' }}</td><td>{{ $business->state ?: '-' }}</td><td><span class="badge text-bg-success">Active</span></td></tr>@endforeach</tbody></table></div><div class="p-3">{{ $businesses->links() }}</div></div>
@endsection
