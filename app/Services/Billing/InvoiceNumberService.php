<?php

namespace App\Services\Billing;

use App\Models\Business;
use App\Models\Invoice;
use App\Models\InvoiceSequence;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

class InvoiceNumberService
{
    public function next(Business $business, CarbonImmutable $date): string
    {
        return DB::transaction(function () use ($business, $date) {
            $business->refresh();
            $business = Business::query()->whereKey($business->id)->lockForUpdate()->firstOrFail();
            $financialYear = $this->financialYear($business, $date);

            $sequence = InvoiceSequence::query()
                ->where('business_id', $business->id)
                ->where('financial_year', $financialYear)
                ->lockForUpdate()
                ->first();

            if (! $sequence) {
                $sequence = InvoiceSequence::create([
                    'business_id' => $business->id,
                    'financial_year' => $financialYear,
                    'last_number' => 0,
                ]);
            }

            $next = max((int) $business->invoice_start_number, $sequence->last_number + 1);
            $sequence->update(['last_number' => $next]);

            $prefix = trim((string) $business->invoice_prefix);
            $digits = max(1, (int) $business->invoice_number_digits);
            $number = str_pad((string) $next, $digits, '0', STR_PAD_LEFT);

            $issued = $prefix ? $prefix.'-'.$financialYear.'-'.$number : $financialYear.'-'.$number;

            if (Invoice::withTrashed()->where('business_id', $business->id)->where('number', $issued)->exists()) {
                throw new \RuntimeException('Generated invoice number already exists.');
            }

            return $issued;
        });
    }

    private function financialYear(Business $business, CarbonImmutable $date): string
    {
        $yearStartMonth = 4;
        $year = $date->month >= $yearStartMonth ? $date->year : $date->year - 1;
        $format = $business->financial_year_format ?: 'Y-Y';

        return match ($format) {
            'YY-YY' => substr((string) $year, -2).'-'.substr((string) ($year + 1), -2),
            'YYYY' => (string) $year,
            default => $year.'-'.($year + 1),
        };
    }
}
