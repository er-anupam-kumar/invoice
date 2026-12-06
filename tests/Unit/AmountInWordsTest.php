<?php

namespace Tests\Unit;

use App\Services\Billing\AmountInWords;
use PHPUnit\Framework\TestCase;

class AmountInWordsTest extends TestCase
{
    public function test_it_formats_indian_rupees_and_paise_in_words(): void
    {
        $words = (new AmountInWords())->convert('19681.50');

        $this->assertSame(
            'NINETEEN THOUSAND SIX HUNDRED EIGHTY ONE RUPEES AND FIFTY PAISE ONLY',
            $words,
        );
    }

    public function test_it_formats_amounts_without_paise(): void
    {
        $words = (new AmountInWords())->convert('10000000');

        $this->assertSame('ONE CRORE RUPEES ONLY', $words);
    }
}
