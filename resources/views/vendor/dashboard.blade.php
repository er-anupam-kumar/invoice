@extends('layouts.app')
@section('title','Vendor Dashboard')
@section('content')
@if(!$business)<div class="alert alert-info">Create a business to begin managing invoices and customers.</div>@endif
<div class="row g-3 mb-4">
@foreach([['Businesses',$totalBusinesses,'bi-shop'],['Staff',$totalStaff,'bi-people'],['Invoices',$totalInvoices,'bi-receipt'],['Pending payments',$pendingPayments,'bi-clock'],['Outstanding',$outstandingReceivable,'bi-currency-dollar']] as [$label,$value,$icon])
<div class="col-sm-6 col-xl"><div class="card metric p-3"><div class="text-secondary small">{{ $label }}</div><div class="d-flex justify-content-between"><h3>{{ $value }}</h3><i class="bi {{ $icon }} fs-4 text-primary"></i></div></div></div>
@endforeach
</div>
<div class="card"><div class="card-body"><h5 class="mb-3">Business switcher</h5>
@foreach($businesses as $item)<form method="POST" action="{{ route('vendor.businesses.switch',$item) }}" class="d-inline me-2">@csrf<button class="btn {{ $business?->id === $item->id ? 'btn-primary' : 'btn-outline-primary' }}">{{ $item->name }}</button></form>@endforeach
</div></div>
@endsection
