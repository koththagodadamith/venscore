<?php

namespace Tests\Unit;

use App\Support\DisplayFormat;
use PHPUnit\Framework\TestCase;

class DisplayFormatTest extends TestCase
{
    public function test_trailing_decimal_zeros_are_removed_while_preserving_meaningful_decimals(): void
    {
        $this->assertSame('40', DisplayFormat::number('40.0000'));
        $this->assertSame('90,000', DisplayFormat::number('90000.000000'));
        $this->assertSame('12.5', DisplayFormat::number('12.5000'));
        $this->assertSame('33.3333', DisplayFormat::number('33.333300'));
        $this->assertSame('0', DisplayFormat::number('0.00'));
        $this->assertSame('—', DisplayFormat::number(null));
    }

    public function test_weights_and_monetary_values_are_formatted_for_reviewers(): void
    {
        $this->assertSame('40%', DisplayFormat::percent('40.0000'));
        $this->assertSame('33.5%', DisplayFormat::percent('33.5000'));
        $this->assertSame('LKR 90,000', DisplayFormat::currency('90000.000000', 'LKR'));
        $this->assertSame('LKR 90,000.50', DisplayFormat::currency('90000.5', 'LKR'));
        $this->assertSame('LKR 90,000.125', DisplayFormat::currency('90000.125000', 'LKR'));
    }

    public function test_criterion_bounds_units_and_directions_are_human_readable(): void
    {
        $this->assertSame('LKR 90,000', DisplayFormat::criterionBound('90000.000000', 'cost', 'LKR'));
        $this->assertSame('Level 1', DisplayFormat::criterionBound('1.000000', 'quality', 'LKR'));
        $this->assertSame('Level 5', DisplayFormat::criterionBound('5.000000', 'quality', 'LKR'));
        $this->assertSame('1 day', DisplayFormat::criterionBound('1.000000', 'lead_time', 'LKR'));
        $this->assertSame('8 days', DisplayFormat::criterionBound('8.000000', 'lead_time', 'LKR'));
        $this->assertSame('0 months', DisplayFormat::criterionBound('0.000000', 'warranty', 'LKR'));
        $this->assertSame('24 months', DisplayFormat::criterionBound('24.000000', 'warranty', 'LKR'));

        $this->assertSame('Lower is better', DisplayFormat::directionLabel('cost'));
        $this->assertSame('Higher is better', DisplayFormat::directionLabel('benefit'));
    }
}

