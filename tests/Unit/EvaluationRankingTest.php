<?php

namespace Tests\Unit;

use App\Services\DeliveredCostCalculator;
use App\Services\EvaluationService;
use App\Services\ScoringService;
use PHPUnit\Framework\TestCase;

class EvaluationRankingTest extends TestCase
{
    private function service(): EvaluationService
    {
        return new EvaluationService(new ScoringService(), new DeliveredCostCalculator());
    }

    public function test_zero_or_one_eligible_offer_is_not_ranked(): void
    {
        $service = $this->service();

        $zero = $service->rankEligibleResults([
            ['eligibility' => 'pending', 'total_score' => null, 'rank' => null],
        ]);
        $one = $service->rankEligibleResults([
            ['eligibility' => 'eligible', 'total_score' => '72.500000', 'rank' => null],
        ]);

        $this->assertNull($zero[0]['rank']);
        $this->assertNull($one[0]['rank']);
    }

    public function test_equal_scores_share_a_competition_rank_and_later_scores_skip_rank(): void
    {
        $results = $this->service()->rankEligibleResults([
            ['eligibility' => 'eligible', 'total_score' => '80.000000', 'rank' => null],
            ['eligibility' => 'eligible', 'total_score' => '80.000000', 'rank' => null],
            ['eligibility' => 'eligible', 'total_score' => '75.000000', 'rank' => null],
            ['eligibility' => 'excluded', 'total_score' => null, 'rank' => null],
        ]);

        $this->assertSame(1, $results[0]['rank']);
        $this->assertSame(1, $results[1]['rank']);
        $this->assertSame(3, $results[2]['rank']);
        $this->assertNull($results[3]['rank']);
    }
}
