<?php

namespace Tests\Unit;

use App\Services\SalesTax;
use PHPUnit\Framework\TestCase;

class SalesTaxTest extends TestCase
{
    public function test_inclusive_tax_is_extracted_from_gross_amount_in_cents(): void
    {
        $salesTax = new SalesTax();

        $this->assertSame(196, $salesTax->includedTaxInCents(100, 2));
        $this->assertSame(98, $salesTax->includedTaxInCents(50, 2));
        $this->assertSame(0, $salesTax->includedTaxInCents(100, 0));
    }
}
