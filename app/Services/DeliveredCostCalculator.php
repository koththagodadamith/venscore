<?php
namespace App\Services;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;

class DeliveredCostCalculator
{
    public function calculate(array $data, string $quantity, string $taxBasis = 'separate_confirmed_total_tax'): string
    {
        $total = BigDecimal::of((string)$data['unit_price'])->multipliedBy((string)$quantity);
        if ($taxBasis !== 'included_in_unit_price' && !empty($data['tax_confirmed']) && $data['tax_amount'] !== null) $total = $total->plus((string)$data['tax_amount']);
        if (!empty($data['freight_confirmed']) && $data['freight_amount'] !== null) $total = $total->plus((string)$data['freight_amount']);
        return $total->toScale(6, RoundingMode::HalfUp)->__toString();
    }
}
