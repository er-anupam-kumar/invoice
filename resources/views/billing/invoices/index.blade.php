@extends('layouts.app')
@section('title','Invoices')
@section('content')
<div class="d-flex justify-content-between align-items-center mb-3"><h4 class="mb-0">Invoices</h4><a class="btn btn-primary" href="{{ route('business.invoices.create') }}"><i class="bi bi-plus-lg me-1"></i>New invoice</a></div>
<div class="card"><div class="table-responsive"><table class="table align-middle mb-0"><thead><tr><th>Number</th><th>Type</th><th>Date</th><th>Status</th><th class="text-end">Grand total</th><th></th></tr></thead><tbody>
@forelse($invoices as $invoice)<tr><td class="fw-semibold">{{ $invoice->number }}</td><td>{{ str_replace('_',' ',ucfirst($invoice->type)) }}</td><td>{{ $invoice->invoice_date->format('d M Y') }}</td><td><span class="badge text-bg-{{ $invoice->status === 'issued' ? 'success' : ($invoice->status === 'cancelled' ? 'danger' : 'secondary') }}">{{ ucfirst($invoice->status) }}</span></td><td class="text-end">{{ number_format((float) $invoice->grand_total,2) }}</td><td class="text-end text-nowrap">
    @if($invoice->status === 'issued' && (float) $invoice->amount_received === 0.0)
        <a class="btn btn-sm btn-outline-secondary" href="{{ route('business.invoices.edit', $invoice) }}">Edit</a>
    @endif
    @if($invoice->status !== 'cancelled')
        <form method="POST" action="{{ route('business.invoices.cancel', $invoice) }}" class="d-inline" onsubmit="return confirm('Cancel this invoice?')">@csrf @method('PATCH')<button class="btn btn-sm btn-outline-danger">Cancel</button></form>
    @endif
    <a class="btn btn-sm btn-outline-primary" href="{{ route('business.invoices.pdf',$invoice) }}"><i class="bi bi-download me-1"></i>PDF</a>
</td></tr>@empty<tr><td colspan="6" class="text-center py-5 text-secondary">No invoices created yet</td></tr>@endforelse
</tbody></table></div><div class="p-3">{{ $invoices->links() }}</div></div>
@endsection
