<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <style>
        @page { margin: 22px 28px; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 8px; color: #111; }
        table { width: 100%; border-collapse: collapse; }
        td, th { border: 1px solid #444; padding: 3px 4px; vertical-align: middle; }
        .plain td, .plain th { border: 0; }
        .seller-header, .details, .summary, .totals { table-layout: fixed; }
        .center { text-align: center; }
        .right { text-align: right; }
        .bold { font-weight: bold; }
        .muted { color: #444; }
        .seller-name { font-size: 14px; font-weight: bold; margin-bottom: 2px; }
        .section { background: #b7cde4; font-weight: bold; text-align: center; }
        .field { font-weight: bold; white-space: nowrap; }
        .items { table-layout: fixed; font-size: 7px; }
        .items th { background: #c4d5e7; font-weight: bold; text-align: center; padding: 3px 2px; }
        .items td { padding: 3px 2px; }
        .summary { width: 100%; margin-top: 5px; }
        .summary td, .summary th { padding: 3px 5px; }
        .summary-footer td { vertical-align: bottom; }
        .signature-space { height: 28px; }
        .bank { margin-top: 7px; }
        .sign { text-align: right; padding-top: 24px; }
        .nowrap { white-space: nowrap; }
        .amount-words { text-transform: uppercase; }
    </style>
</head>
<body>
    <table class="plain seller-header">
        <colgroup><col style="width:82%"><col style="width:18%"></colgroup>
        <tr>
            <td class="center">
                @if($business->logo && file_exists(public_path('storage/'.$business->logo)))
                    <div><img src="{{ public_path('storage/'.$business->logo) }}" style="max-width:70px;max-height:42px"></div>
                @endif
                <div class="seller-name">{{ $business->legal_name ?: $business->name }}</div>
                <div>{{ $business->address }}</div>
                <div>
                    GSTIN : {{ $business->gstin ?: 'NA' }}
                    @if($business->pan) &nbsp; PAN : {{ $business->pan }} @endif
                </div>
            </td>
            <td class="right nowrap" style="width: 18%">
                State Code : {{ $business->state_code ?: '-' }}
            </td>
        </tr>
    </table>

    <table class="details">
        <colgroup>
            <col style="width:22%">
            <col style="width:30%">
            <col style="width:22%">
            <col style="width:26%">
        </colgroup>
        <tr><td class="section" colspan="4">TAX INVOICE</td></tr>
        <tr>
            <td class="field">Invoice Number</td><td>{{ $invoice->number }}</td>
            <td class="field">Date of Supply</td><td>{{ $invoice->date_of_supply?->format('d-m-Y') ?: $invoice->invoice_date?->format('d-m-Y') }}</td>
        </tr>
        <tr>
            <td class="field">Invoice Date</td><td>{{ $invoice->invoice_date?->format('d-m-Y') }}</td>
            <td class="field">PO Date</td><td>{{ $invoice->purchase_order_date?->format('d-m-Y') ?: '-' }}</td>
        </tr>
        <tr>
            <td class="field">State</td><td>{{ $business->state ?: '-' }}</td>
            <td class="field">PO Number</td><td>{{ $invoice->reference_number ?: '-' }}</td>
        </tr>
        <tr>
            <td class="section" colspan="4">Dispatch From (Consignor)</td>
        </tr>
        <tr><td colspan="4" class="center">{{ $invoice->dispatch_from ?: $business->address }}</td></tr>
        <tr><td class="section" colspan="4">Details of Receiver / Billed to</td></tr>
        <tr>
            <td class="field">Name</td><td>{{ $invoice->customer?->business_name ?: $invoice->customer?->name ?: '-' }}</td>
            <td class="field">Place of Supply</td><td>{{ $invoice->customer?->state ?: '-' }} ({{ $invoice->customer?->state_code ?: $invoice->place_of_supply ?: '-' }})</td>
        </tr>
        <tr>
            <td class="field">GSTIN</td><td>{{ $invoice->customer?->gstin ?: 'NA' }}</td>
            <td class="field">Address</td><td>{{ $invoice->customer?->billing_address ?: '-' }}</td>
        </tr>
    </table>

    @php
        $isInterState = $invoice->igst_total > 0
            || ($invoice->place_of_supply && $business->state_code && $invoice->place_of_supply !== $business->state_code);
    @endphp
    <table class="items" style="margin-top:5px">
        <thead>
            <tr>
                <th rowspan="2" style="width:4%">Sl.</th>
                <th rowspan="2" style="width:17%">Name of Product</th>
                <th rowspan="2" style="width:7%">HSN/SAC</th>
                <th rowspan="2" style="width:4%">QTY</th>
                <th rowspan="2" style="width:4%">Unit</th>
                <th rowspan="2" style="width:7%">Rate</th>
                <th rowspan="2" style="width:9%">Taxable Value</th>
                @if($isInterState)
                    <th colspan="2" style="width:13%">IGST</th>
                    <th colspan="2" style="width:13%">CGST</th>
                    <th colspan="2" style="width:13%">SGST</th>
                @else
                    <th colspan="2" style="width:13%">CGST</th>
                    <th colspan="2" style="width:13%">SGST</th>
                    <th colspan="2" style="width:13%">IGST</th>
                @endif
                <th rowspan="2" style="width:9%">Total</th>
            </tr>
            <tr>
                @for($taxColumn = 0; $taxColumn < 3; $taxColumn++)
                    <th style="width:5%">Rate</th><th style="width:8%">Amount</th>
                @endfor
            </tr>
        </thead>
        <tbody>
            @foreach($invoice->items as $item)
                @php
                    $halfRate = ((float) $item->gst_rate) / 2;
                    $taxFields = $isInterState
                        ? [
                            ['rate' => (float) $item->gst_rate, 'amount' => (float) $item->igst],
                            ['rate' => 0, 'amount' => (float) $item->cgst],
                            ['rate' => 0, 'amount' => (float) $item->sgst],
                        ]
                        : [
                            ['rate' => $halfRate, 'amount' => (float) $item->cgst],
                            ['rate' => $halfRate, 'amount' => (float) $item->sgst],
                            ['rate' => 0, 'amount' => (float) $item->igst],
                        ];
                @endphp
                <tr>
                    <td class="center">{{ $loop->iteration }}</td>
                    <td>{{ $item->description }}</td>
                    <td class="center">{{ $item->hsn_sac ?: '-' }}</td>
                    <td class="right">{{ rtrim(rtrim(number_format((float) $item->quantity, 3, '.', ''), '0'), '.') }}</td>
                    <td class="center">{{ $item->unit }}</td>
                    <td class="right">{{ number_format((float) $item->rate, 2) }}</td>
                    <td class="right">{{ number_format((float) $item->taxable_amount, 2) }}</td>
                    @foreach($taxFields as $taxField)
                        <td class="right">{{ number_format($taxField['rate'], 2) }}%</td>
                        <td class="right">{{ number_format($taxField['amount'], 2) }}</td>
                    @endforeach
                    <td class="right">₹ {{ number_format((float) $item->line_total, 2) }}</td>
                </tr>
            @endforeach
            <tr class="bold">
                <td colspan="6" class="right">Total</td>
                <td class="right">₹ {{ number_format((float) $invoice->taxable_value, 2) }}</td>
                @if($isInterState)
                    <td></td><td class="right">₹ {{ number_format((float) $invoice->igst_total, 2) }}</td>
                    <td></td><td class="right">₹ {{ number_format((float) $invoice->cgst_total, 2) }}</td>
                    <td></td><td class="right">₹ {{ number_format((float) $invoice->sgst_total, 2) }}</td>
                @else
                    <td></td><td class="right">₹ {{ number_format((float) $invoice->cgst_total, 2) }}</td>
                    <td></td><td class="right">₹ {{ number_format((float) $invoice->sgst_total, 2) }}</td>
                    <td></td><td class="right">₹ {{ number_format((float) $invoice->igst_total, 2) }}</td>
                @endif
                <td class="right">₹ {{ number_format((float) $invoice->grand_total, 2) }}</td>
            </tr>
        </tbody>
    </table>

    <table class="plain summary">
        <colgroup><col style="width:58%"><col style="width:42%"></colgroup>
        <tr>
            <td class="plain" style="vertical-align:top">
                <div class="center bold">Total Invoice Amount in words</div>
                <div class="amount-words">{{ $amountInWords }}</div>
                <div class="right" style="margin-top:12px">
                    <span class="bold">Taxable Value</span>
                    &nbsp;&nbsp; ₹ {{ number_format((float) $invoice->taxable_value, 2) }}
                </div>
                <div class="bank">
                    <div class="center bold">Bank and Payment Details</div>
                    @if($bankAccount = $business->bankAccounts->first())
                        <table>
                            <tr><td class="field">Account Name</td><td>{{ $bankAccount->account_name }}</td></tr>
                            <tr><td class="field">Account No.</td><td>{{ $bankAccount->account_number }}</td></tr>
                            <tr><td class="field">IFSC Code</td><td>{{ $bankAccount->ifsc_code ?: '-' }}</td></tr>
                            <tr><td class="field">Bank Name</td><td>{{ $bankAccount->bank_name }}</td></tr>
                            <tr><td class="field">Branch Name</td><td>{{ $bankAccount->branch_name ?: '-' }}</td></tr>
                        </table>
                    @else
                        <div class="center muted">Bank details not configured</div>
                    @endif
                </div>
            </td>
            <td class="plain" style="vertical-align:top">
                <table class="totals">
                    <colgroup><col style="width:68%"><col style="width:32%"></colgroup>
                    <tr><td class="field">Subtotal</td><td class="right">₹ {{ number_format((float) $invoice->subtotal, 2) }}</td></tr>
                    @if((float) $invoice->discount_total > 0)
                        <tr><td class="field">Discount</td><td class="right">- ₹ {{ number_format((float) $invoice->discount_total, 2) }}</td></tr>
                    @endif
                    <tr><td class="field">Total Amount Before Tax</td><td class="right">₹ {{ number_format((float) $invoice->taxable_value, 2) }}</td></tr>
                    @if($isInterState)
                        <tr><td class="field">Add : IGST</td><td class="right">₹ {{ number_format((float) $invoice->igst_total, 2) }}</td></tr>
                    @else
                        <tr><td class="field">Add : CGST</td><td class="right">₹ {{ number_format((float) $invoice->cgst_total, 2) }}</td></tr>
                        <tr><td class="field">Add : SGST</td><td class="right">₹ {{ number_format((float) $invoice->sgst_total, 2) }}</td></tr>
                    @endif
                    <tr><td class="field">Total Tax Amount</td><td class="right">₹ {{ number_format((float) $invoice->cgst_total + (float) $invoice->sgst_total + (float) $invoice->igst_total, 2) }}</td></tr>
                    <tr><td class="field">Round Off Value</td><td class="right">₹ {{ number_format((float) $invoice->round_off, 2) }}</td></tr>
                    <tr><td class="field bold">TOTAL</td><td class="right bold">₹ {{ number_format((float) $invoice->grand_total, 2) }}</td></tr>
                    <tr><td class="field">Balance Due</td><td class="right">₹ {{ number_format((float) $invoice->balance_due, 2) }}</td></tr>
                </table>
            </td>
        </tr>
        <tr class="summary-footer">
            <td class="plain muted">Due Date: {{ $invoice->due_date?->format('d-m-Y') ?: '-' }}</td>
            <td class="plain sign">For, {{ $business->name }}<div class="signature-space"></div>Authorised Signatory</td>
        </tr>
    </table>
</body>
</html>
