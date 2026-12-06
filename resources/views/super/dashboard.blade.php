@extends('layouts.app')
@section('title','Platform Dashboard')
@section('content')
<div class="row g-3 mb-4">
    @foreach([
        ['Vendors',$totalVendors,'bi-building'],
        ['Active vendors',$activeVendors,'bi-check-circle'],
        ['Suspended',$suspendedVendors,'bi-pause-circle'],
        ['Businesses',$totalBusinesses,'bi-shop'],
        ['Users',$totalUsers,'bi-people'],
        ['Invoices',$totalInvoices,'bi-receipt'],
    ] as [$label,$value,$icon])
    <div class="col-sm-6 col-xl-2"><div class="card metric p-3"><div class="text-secondary small">{{ $label }}</div><div class="d-flex justify-content-between align-items-end"><h3 class="mb-0">{{ $value }}</h3><i class="bi {{ $icon }} fs-4 text-primary"></i></div></div></div>
    @endforeach
</div>
<div class="card"><div class="card-header bg-white fw-semibold">Recent vendors</div>
<div class="table-responsive"><table class="table align-middle mb-0"><thead><tr><th>Vendor</th><th>Email</th><th>Status</th><th>Created</th></tr></thead><tbody>
@forelse($recentVendors as $vendor)<tr><td>{{ $vendor->name }}</td><td>{{ $vendor->email }}</td><td><span class="badge text-bg-{{ $vendor->status === 'active' ? 'success' : 'secondary' }}">{{ ucfirst($vendor->status) }}</span></td><td>{{ $vendor->created_at->format('d M Y') }}</td></tr>
@empty<tr><td colspan="4" class="text-center py-4 text-secondary">No vendors yet</td></tr>@endforelse
</tbody></table></div></div>
@endsection
