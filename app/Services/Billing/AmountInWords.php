<?php

namespace App\Services\Billing;

use InvalidArgumentException;

class AmountInWords
{
    private const ONES = [
        'Zero', 'One', 'Two', 'Three', 'Four', 'Five', 'Six', 'Seven', 'Eight', 'Nine',
        'Ten', 'Eleven', 'Twelve', 'Thirteen', 'Fourteen', 'Fifteen', 'Sixteen',
        'Seventeen', 'Eighteen', 'Nineteen',
    ];

    private const TENS = [
        2 => 'Twenty', 3 => 'Thirty', 4 => 'Forty', 5 => 'Fifty',
        6 => 'Sixty', 7 => 'Seventy', 8 => 'Eighty', 9 => 'Ninety',
    ];

    private const GROUPS = ['', 'Thousand', 'Lakh', 'Crore', 'Arab', 'Kharab', 'Neel', 'Padma', 'Shankh'];

    public function convert(string|int|float $amount): string
    {
        $paiseTotal = (int) round((float) $amount * 100);
        $rupees = intdiv($paiseTotal, 100);
        $paise = $paiseTotal % 100;
        $words = $this->indianNumberToWords($rupees).' Rupees';

        if ($paise > 0) {
            $words .= ' and '.$this->underThousand($paise).' Paise';
        }

        return strtoupper($words.' Only');
    }

    private function indianNumberToWords(int $number): string
    {
        if ($number === 0) {
            return self::ONES[0];
        }

        $parts = [];
        $groupIndex = 0;

        while ($number > 0) {
            if (! array_key_exists($groupIndex, self::GROUPS)) {
                throw new InvalidArgumentException('Amount is too large to convert to words.');
            }

            $divisor = $groupIndex === 0 ? 1000 : 100;
            $groupValue = $number % $divisor;
            $number = intdiv($number, $divisor);

            if ($groupValue > 0) {
                $part = $this->underThousand($groupValue);
                $groupName = self::GROUPS[$groupIndex];
                $parts[] = trim($part.' '.$groupName);
            }

            $groupIndex++;
        }

        return implode(' ', array_reverse($parts));
    }

    private function underThousand(int $number): string
    {
        $words = [];

        if ($number >= 100) {
            $words[] = self::ONES[intdiv($number, 100)].' Hundred';
            $number %= 100;
        }

        if ($number >= 20) {
            $words[] = self::TENS[intdiv($number, 10)];
            $number %= 10;
        }

        if ($number > 0) {
            $words[] = self::ONES[$number];
        }

        return implode(' ', $words);
    }
}
