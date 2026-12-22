<?php
namespace Tests\Unit;
use App\Models\{Offer,ProfileCriterion,ScoringProfile};
use App\Services\ScoringService;
use Tests\TestCase;

class StubOffer extends Offer { public function __construct(private array $values) {} public function __get($key){return $this->values[$key]??null;} }
class StubCriterion extends ProfileCriterion { public function __construct(private array $values) {} public function __get($key){return $this->values[$key]??null;} public function getAttribute($key){return $this->values[$key]??null;} }
class StubProfile extends ScoringProfile { public function __construct(private array $criteriaValues) {} public function __get($key){return $key==='criteria'?collect($this->criteriaValues):parent::__get($key);} }

class ScoringServiceTest extends TestCase
{
    public function test_baseline_fixture_matches_reference_scores(): void
    {
        $profile=new StubProfile([
            new StubCriterion(['code'=>'cost','weight'=>'40','lower_bound'=>'90000','upper_bound'=>'120000','direction'=>'cost']),
            new StubCriterion(['code'=>'quality','weight'=>'30','lower_bound'=>'1','upper_bound'=>'5','direction'=>'benefit']),
            new StubCriterion(['code'=>'lead_time','weight'=>'20','lower_bound'=>'2','upper_bound'=>'8','direction'=>'cost']),
            new StubCriterion(['code'=>'warranty','weight'=>'10','lower_bound'=>'0','upper_bound'=>'24','direction'=>'benefit']),
        ]);
        $service=new ScoringService();
        $a=$service->score(new StubOffer(['delivered_total'=>'90000','quality_level'=>3,'lead_time_days'=>8,'warranty_months'=>12]),$profile,'1');
        $b=$service->score(new StubOffer(['delivered_total'=>'102000','quality_level'=>5,'lead_time_days'=>4,'warranty_months'=>24]),$profile,'1');
        $c=$service->score(new StubOffer(['delivered_total'=>'96000','quality_level'=>4,'lead_time_days'=>5,'warranty_months'=>18]),$profile,'1');
        $this->assertSame('60.000000',$a['total_score']); $this->assertSame('77.333333',$b['total_score']); $this->assertSame('72.000000',$c['total_score']);
    }

    public function test_approved_sensitivity_weights_match_the_documented_scenario(): void
    {
        $profile = new StubProfile([
            new StubCriterion(['code' => 'cost', 'weight' => '55', 'lower_bound' => '90000', 'upper_bound' => '120000', 'direction' => 'cost']),
            new StubCriterion(['code' => 'quality', 'weight' => '15', 'lower_bound' => '1', 'upper_bound' => '5', 'direction' => 'benefit']),
            new StubCriterion(['code' => 'lead_time', 'weight' => '20', 'lower_bound' => '2', 'upper_bound' => '8', 'direction' => 'cost']),
            new StubCriterion(['code' => 'warranty', 'weight' => '10', 'lower_bound' => '0', 'upper_bound' => '24', 'direction' => 'benefit']),
        ]);

        $service = new ScoringService();
        $scores = [
            'Supplier A' => $service->score(new StubOffer(['delivered_total' => '90000', 'quality_level' => 3, 'lead_time_days' => 8, 'warranty_months' => 12]), $profile, '1')['total_score'],
            'Supplier B' => $service->score(new StubOffer(['delivered_total' => '102000', 'quality_level' => 5, 'lead_time_days' => 4, 'warranty_months' => 24]), $profile, '1')['total_score'],
            'Supplier C' => $service->score(new StubOffer(['delivered_total' => '96000', 'quality_level' => 4, 'lead_time_days' => 5, 'warranty_months' => 18]), $profile, '1')['total_score'],
        ];

        $this->assertSame([
            'Supplier A' => '67.500000',
            'Supplier B' => '71.333333',
            'Supplier C' => '72.750000',
        ], $scores);
    }

    public function test_five_quality_anchors_are_required_exactly(): void
    {
        $criteria = [
            ['code' => 'cost', 'weight' => '40', 'lower_bound' => '1', 'upper_bound' => '2', 'direction' => 'cost'],
            ['code' => 'quality', 'weight' => '30', 'lower_bound' => '1', 'upper_bound' => '5', 'direction' => 'benefit'],
            ['code' => 'lead_time', 'weight' => '20', 'lower_bound' => '1', 'upper_bound' => '2', 'direction' => 'cost'],
            ['code' => 'warranty', 'weight' => '10', 'lower_bound' => '1', 'upper_bound' => '2', 'direction' => 'benefit'],
        ];

        $service = new ScoringService();

        $this->assertSame([], $service->validateProfile($criteria, ['a', 'b', 'c', 'd', 'e']));
        $this->assertContains(
            'Five complete item-specific quality anchors are required.',
            $service->validateProfile($criteria, ['a', 'b', 'c', 'd', ''])
        );
        $this->assertContains(
            'Five complete item-specific quality anchors are required.',
            $service->validateProfile($criteria, ['a', 'b', 'c', 'd', 'e', 'f'])
        );
    }
    public function test_profile_validation_rejects_bad_weights_and_incomplete_anchors(): void
    {
        $criteria=array_map(fn($code)=>['code'=>$code,'weight'=>'25','lower_bound'=>'1','upper_bound'=>'1'],['cost','quality','lead_time','warranty']);
        $errors=(new ScoringService())->validateProfile($criteria,['one']);
        $this->assertNotEmpty($errors); $this->assertContains('Each lower bound must be less than its upper bound.',$errors);
    }

    public function test_profile_validation_requires_the_documented_criteria_and_directions(): void
    {
        $criteria = [
            ['code' => 'cost', 'weight' => '40', 'lower_bound' => '1', 'upper_bound' => '2', 'direction' => 'cost'],
            ['code' => 'quality', 'weight' => '30', 'lower_bound' => '1', 'upper_bound' => '5', 'direction' => 'benefit'],
            ['code' => 'lead_time', 'weight' => '20', 'lower_bound' => '1', 'upper_bound' => '2', 'direction' => 'cost'],
            ['code' => 'other', 'weight' => '10', 'lower_bound' => '1', 'upper_bound' => '2', 'direction' => 'benefit'],
        ];

        $errors = (new ScoringService())->validateProfile($criteria, array_fill(1, 5, 'anchor'));

        $this->assertContains('The profile must contain cost, quality, lead time and warranty criteria.', $errors);
    }

    public function test_normalisation_is_clamped_at_the_documented_boundaries(): void
    {
        $profile = new StubProfile([
            new StubCriterion(['code' => 'cost', 'weight' => '40', 'lower_bound' => '100', 'upper_bound' => '200', 'direction' => 'cost']),
            new StubCriterion(['code' => 'quality', 'weight' => '30', 'lower_bound' => '1', 'upper_bound' => '5', 'direction' => 'benefit']),
            new StubCriterion(['code' => 'lead_time', 'weight' => '20', 'lower_bound' => '2', 'upper_bound' => '8', 'direction' => 'cost']),
            new StubCriterion(['code' => 'warranty', 'weight' => '10', 'lower_bound' => '0', 'upper_bound' => '24', 'direction' => 'benefit']),
        ]);

        $result = (new ScoringService())->score(new StubOffer([
            'delivered_total' => '50',
            'quality_level' => 8,
            'lead_time_days' => 20,
            'warranty_months' => 30,
        ]), $profile, '1');

        $this->assertSame('1.000000', $result['normalised_values']['cost']);
        $this->assertSame('1.000000', $result['normalised_values']['quality']);
        $this->assertSame('0.000000', $result['normalised_values']['lead_time']);
        $this->assertSame('1.000000', $result['normalised_values']['warranty']);
        $this->assertSame('80.000000', $result['total_score']);
    }
}
