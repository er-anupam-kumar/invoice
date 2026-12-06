<?php

namespace App\Services\Billing;

use InvalidArgumentException;

class GstCalculator
{
    /**
     * @param array<int, array{quantity: string|float|int, rate: string|float|int, discount?: string|float|int, gst_rate: string|float|int, taxable_amount?: string|float|int}> $items
     * @return array{subtotal: string, discount: string, taxable: string, cgst: string, sgst: string, igst: string, grand_total: string}
     */
    public function calculate(array $items, ?string $businessStateCode, ?string $placeOfSupplyStateCode, bool $roundTotal = true): array
    {
        if ($businessStateCode === null || $placeOfSupplyStateCode === null) {
            throw new InvalidArgumentException('Business state code and place of supply are required.');
        }

        $subtotal = '0.00';
        $discountTotal = '0.00';
        $taxableTotal = '0.00';
        $cgstTotal = '0.00';
        $sgstTotal = '0.00';
        $igstTotal = '0.00';

        foreach ($items as $item) {
            $quantity = (float) $item['quantity'];
            $rate = (float) $item['rate'];
            $discount = (float) ($item['discount'] ?? 0);
            $gstRate = (float) $item['gst_rate'];

            $lineSubtotal = $quantity * $rate;
            $taxable = max(0, $lineSubtotal - $discount);
            $subtotal += $lineSubtotal;
            $discountTotal += $discount;
            $taxableTotal += $taxable;

            $tax = $taxable * ($gstRate / 100);
            if ($businessStateCode === $placeOfSupplyStateCode) {
                $cgst = $tax / 2;
                $sgst = $tax / 2;
                $cgstTotal += $cgst;
                $sgstTotal += $sgst;
            } else {
                $igstTotal += $tax;
            }
        }

        $grand = $taxableTotal + $cgstTotal + $sgstTotal + $igstTotal;
        $grand = round($grand, 2);

        return [
            'subtotal' => number_format($subtotal, 2, '.', ''),
            'discount' => number_format($discountTotal, 2, '.', ''),
            'taxable' => number_format($taxableTotal, 2, '.', ''),
            'cgst' => number_format($cgstTotal, 2, '.', ''),
            'sgst' => number_format($sgstTotal, 2, '.', ''),
            'igst' => number_format($igstTotal, 2, '.', ''),
            'grand_total' => number_format($grand, 2, '.', ''),
        ];
    }
}
