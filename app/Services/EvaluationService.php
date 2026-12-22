<?php

namespace App\Services;

use App\Models\EvaluationRun;
use App\Models\EvaluationScore;
use App\Models\Offer;
use App\Models\QuotationRound;
use App\Models\ScoringProfile;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class EvaluationService
{
    public function __construct(private ScoringService $scoring, private DeliveredCostCalculator $costs) {}

    public function evaluate(QuotationRound $round, ScoringProfile $profile, int $actorId, string $requestKey): EvaluationRun
    {
        return DB::transaction(function () use ($round, $profile, $actorId, $requestKey) {
            $round = QuotationRound::whereKey($round->id)->lockForUpdate()->firstOrFail();

            // Re-check after taking the round lock so concurrent retries cannot both
            // pass the initial lookup and race into the unique request-key constraint.
            $existing = EvaluationRun::where('quotation_round_id', $round->id)
                ->where('request_key', $requestKey)
                ->with('scores')
                ->first();

            if ($existing) {
                return $existing;
            }

            if (!$profile->isApproved() || $profile->quotation_round_id !== $round->id) {
                throw new RuntimeException('An approved profile for this round is required.');
            }

            $profile->load(['criteria', 'qualityLevels']);
            $offers = Offer::with(['supplier', 'evidence'])
                ->where('quotation_round_id', $round->id)
                ->orderBy('supplier_id')
                ->orderByDesc('revision')
                ->get()
                ->unique('supplier_id')
                ->values();

            $snap = [
                'round' => [
                    'code' => $round->round_code,
                    'item' => $round->item_specification,
                    'quantity' => (string) $round->quantity,
                    'unit' => $round->unit,
                    'currency' => $round->currency,
                    'tax_basis' => $round->tax_basis,
                    'minimum_warranty' => (string) $round->minimum_warranty_months,
                ],
                'profile' => [
                    'id' => $profile->id,
                    'version' => $profile->version,
                    'criteria' => $profile->criteria->map(fn ($criterion) => $criterion->only([
                        'code', 'label', 'direction', 'weight', 'lower_bound', 'upper_bound',
                    ]))->values(),
                    'quality_anchors' => $profile->qualityLevels->pluck('evidence_anchor', 'level'),
                ],
                'offers' => [],
                'calculation_version' => 'venscora-1.0',
            ];

            $results = [];
            foreach ($offers as $offer) {
                $label = $offer->supplier->name;
                $base = [
                    'offer_id' => $offer->id,
                    'supplier_id' => $offer->supplier_id,
                    'supplier_label' => $label,
                    'raw_values' => null,
                    'normalised_values' => null,
                    'contributions' => null,
                    'total_score' => null,
                    'rank' => null,
                    'eligibility_reason' => null,
                ];

                if (
                    !$offer->quantity_confirmed
                    || $offer->lead_time_days === null
                    || $offer->quality_level === null
                    || $offer->warranty_months === null
                    || $offer->specification_status === 'unknown'
                    || $offer->commercial_terms_status === 'unknown'
                    || ($offer->tax_amount === null && !$offer->tax_confirmed)
                    || ($offer->freight_amount === null && !$offer->freight_confirmed)
                ) {
                    $base['eligibility'] = 'pending';
                    $base['eligibility_reason'] = 'Required comparison data or evidence is missing or unconfirmed.';
                } elseif ($offer->specification_status === 'fail') {
                    $base['eligibility'] = 'excluded';
                    $base['eligibility_reason'] = 'Mandatory specification requirement failed.';
                } elseif ((float) $offer->warranty_months < (float) $round->minimum_warranty_months) {
                    $base['eligibility'] = 'excluded';
                    $base['eligibility_reason'] = 'Confirmed warranty is below the round minimum.';
                } else {
                    $offer->delivered_total = $this->costs->calculate($offer->toArray(), (string) $round->quantity, $round->tax_basis);
                    $offer->save();
                    $scored = $this->scoring->score($offer, $profile, (string) $round->quantity);
                    $base = array_merge($base, $scored, ['eligibility' => 'eligible']);
                }

                $results[] = $base;
                $snap['offers'][] = array_merge([
                    'revision' => $offer->revision,
                    'quotation_reference' => $offer->quotation_reference,
                    'unit_price' => (string) $offer->unit_price,
                    'tax_amount' => (string) $offer->tax_amount,
                    'freight_amount' => (string) $offer->freight_amount,
                    'lead_time_days' => $offer->lead_time_days,
                    'warranty_months' => (string) $offer->warranty_months,
                    'quality_level' => $offer->quality_level,
                    'specification_status' => $offer->specification_status,
                    'commercial_terms_status' => $offer->commercial_terms_status,
                    'evidence_ids' => $offer->evidence->pluck('id')->all(),
                ], $base);
            }

            $results = $this->rankEligibleResults($results);

            foreach ($results as $index => $row) {
                $snap['offers'][$index] = array_merge($snap['offers'][$index], [
                    'rank' => $row['rank'],
                    'total_score' => $row['total_score'],
                    'eligibility' => $row['eligibility'],
                    'eligibility_reason' => $row['eligibility_reason'] ?? null,
                ]);
            }

            $run = EvaluationRun::create([
                'quotation_round_id' => $round->id,
                'scoring_profile_id' => $profile->id,
                'created_by' => $actorId,
                'request_key' => $requestKey,
                'snapshot' => $snap,
            ]);

            foreach ($results as $row) {
                $row['evaluation_run_id'] = $run->id;
                EvaluationScore::create($row);
            }

            return $run->load(['scores.offer.supplier', 'profile.criteria', 'round', 'latestDecision']);
        });
    }

    /**
     * Assign competition ranks only when there are at least two eligible offers.
     *
     * The original result indexes are retained instead of locating rows by
     * array equality. That keeps ranking correct even when two offers happen
     * to have identical calculated values.
     */
    public function rankEligibleResults(array $results): array
    {
        $eligible = collect($results)
            ->map(fn (array $row, int $index) => ['index' => $index, 'row' => $row])
            ->filter(fn (array $entry) => ($entry['row']['eligibility'] ?? null) === 'eligible')
            ->sortByDesc(fn (array $entry) => (string) ($entry['row']['total_score'] ?? '0'))
            ->values();

        if ($eligible->count() < 2) {
            return $results;
        }

        $lastScore = null;
        $rank = 0;

        foreach ($eligible as $position => $entry) {
            $score = (string) ($entry['row']['total_score'] ?? '0');

            if ($lastScore === null || $score !== $lastScore) {
                $rank = $position + 1;
            }

            $results[$entry['index']]['rank'] = $rank;
            $lastScore = $score;
        }

        return $results;
    }
}
