<?php
namespace App\Services;
use App\Models\Offer;
use App\Models\ScoringProfile;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;

class ScoringService
{
    public function validateProfile(array $criteria, array $anchors): array
    {
        $errors = [];
        $requiredCodes = ['cost', 'quality', 'lead_time', 'warranty'];
        $codes = array_values(array_filter(array_map(fn ($criterion) => $criterion['code'] ?? null, $criteria)));

        if (count($criteria) !== 4) $errors[] = 'Exactly four criteria are required.';
        if (count($codes) !== 4 || array_diff($requiredCodes, $codes) || array_diff($codes, $requiredCodes)) {
            $errors[] = 'The profile must contain cost, quality, lead time and warranty criteria.';
        }

        $sum = BigDecimal::zero();
        foreach ($criteria as $criterion) {
            $weight = (string)($criterion['weight'] ?? '');
            if (!is_numeric($weight) || BigDecimal::of($weight)->isNegative()) $errors[] = 'Weights must be non-negative numbers.';
            else $sum = $sum->plus($weight);
            if (!is_numeric($criterion['lower_bound'] ?? null) || !is_numeric($criterion['upper_bound'] ?? null) || BigDecimal::of($criterion['lower_bound'])->isGreaterThanOrEqualTo($criterion['upper_bound'])) $errors[] = 'Each lower bound must be less than its upper bound.';
            if (!in_array($criterion['direction'] ?? null, ['cost', 'benefit'], true)) $errors[] = 'Each criterion must define a valid cost or benefit direction.';
        }
        if (!$sum->isEqualTo('100')) $errors[] = 'Weights must total exactly 100.';
        if (count($anchors) !== 5 || count(array_filter($anchors, fn($a) => trim((string)$a) !== '')) !== 5) $errors[] = 'Five complete item-specific quality anchors are required.';
        return $errors;
    }

    public function score(Offer $offer, ScoringProfile $profile, string $quantity): array
    {
        $criteria = $profile->criteria->keyBy('code');
        if ($criteria->count() !== 4 || $criteria->keys()->diff(['cost', 'quality', 'lead_time', 'warranty'])->isNotEmpty()) {
            throw new \InvalidArgumentException('The approved scoring profile is incomplete.');
        }
        $values = [
            'cost' => (string)$offer->delivered_total,
            'quality' => (string)$offer->quality_level,
            'lead_time' => (string)$offer->lead_time_days,
            'warranty' => (string)$offer->warranty_months,
        ];
        $normalised = []; $contributions = []; $total = BigDecimal::zero();
        foreach ($criteria as $code => $criterion) {
            $raw = BigDecimal::of($values[$code]);
            $lower = BigDecimal::of((string)$criterion->lower_bound);
            $upper = BigDecimal::of((string)$criterion->upper_bound);
            $ratio = $raw->minus($lower)->dividedBy($upper->minus($lower), 12, RoundingMode::HalfUp);
            if ($criterion->direction === 'cost') $ratio = BigDecimal::one()->minus($ratio);
            if ($ratio->isNegative()) $ratio = BigDecimal::zero();
            if ($ratio->isGreaterThan('1')) $ratio = BigDecimal::one();
            $contribution = $ratio->multipliedBy((string)$criterion->weight);
            $normalised[$code] = $ratio->toScale(6, RoundingMode::HalfUp)->__toString();
            $contributions[$code] = $contribution->toScale(6, RoundingMode::HalfUp)->__toString();
            $total = $total->plus($contribution);
        }
        return ['raw_values'=>$values, 'normalised_values'=>$normalised, 'contributions'=>$contributions, 'total_score'=>$total->toScale(6, RoundingMode::HalfUp)->__toString()];
    }
}
