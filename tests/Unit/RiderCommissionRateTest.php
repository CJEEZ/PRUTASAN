<?php

namespace Tests\Unit;

use App\Services\RiderCommissionRate;
use Tests\TestCase;

class RiderCommissionRateTest extends TestCase
{
    public function test_it_calculates_commission_from_merchandise_subtotal_at_the_saved_percentage(): void
    {
        $service = new RiderCommissionRate();

        $this->assertSame('6.00', $service->commissionAmount(60, 10));
        $this->assertSame('12.00', $service->commissionAmount(120, 10));
    }

    public function test_it_rounds_percentage_commission_to_cents(): void
    {
        $this->assertSame('1.01', (new RiderCommissionRate())->commissionAmount(10.05, 10));
    }
}
