<?php

namespace Tests\Unit;

use App\Services\DeliveredCostCalculator;
use PHPUnit\Framework\TestCase;

class DeliveredCostCalculatorTest extends TestCase
{
    public function test_confirmed_zero_costs_are_added_without_being_treated_as_unknown(): void
    {
        $total = (new DeliveredCostCalculator())->calculate([
            'unit_price' => '90000',
            'tax_amount' => '0',
            'tax_confirmed' => true,
            'freight_amount' => '0',
            'freight_confirmed' => true,
        ], '1');

        $this->assertSame('90000.000000', $total);
    }

    public function test_included_tax_basis_does_not_add_tax_a_second_time(): void
    {
        $total = (new DeliveredCostCalculator())->calculate([
            'unit_price' => '100',
            'tax_amount' => '15',
            'tax_confirmed' => true,
            'freight_amount' => '5',
            'freight_confirmed' => true,
        ], '2', 'included_in_unit_price');

        $this->assertSame('205.000000', $total);
    }
}
