<?php

namespace Database\Seeders;

use App\Models\Decision;
use App\Models\EvaluationRun;
use App\Models\Offer;
use App\Models\QuotationRound;
use App\Models\ScoringProfile;
use App\Models\Supplier;
use App\Models\User;
use App\Services\EvaluationService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
            $this->demoUser('Demo Admin', 'admin@venscora.test', 'admin');
            $buyer = $this->demoUser('Demo Buyer', 'buyer@venscora.test', 'buyer');
            $reviewer = $this->demoUser('Demo Reviewer', 'reviewer@venscora.test', 'reviewer');

            $suppliers = [];
            foreach ([
                ['SUP-A', 'Supplier A'], ['SUP-B', 'Supplier B'], ['SUP-C', 'Supplier C'],
                ['SUP-D', 'Supplier D'], ['SUP-E', 'Supplier E'],
            ] as [$code, $name]) {
                $suppliers[$code] = Supplier::updateOrCreate(
                    ['supplier_code' => $code],
                    [
                        'name' => $name,
                        'contact_name' => 'Commercial desk',
                        'contact_email' => strtolower($code).'@example.test',
                        'is_active' => true,
                    ],
                );
            }

            $round = QuotationRound::updateOrCreate(
                ['round_code' => 'QR-DEMO-001'],
                [
                    'item_specification' => 'Illustrative specified computing equipment with mandatory specification evidence',
                    'quantity' => 1,
                    'unit' => 'unit',
                    'currency' => 'LKR',
                    'tax_basis' => 'separate_confirmed_total_tax',
                    'minimum_warranty_months' => 0,
                    'required_specification_evidence' => 'Authorised document reference',
                    'status' => 'open',
                    'created_by' => $buyer->id,
                    'locked_at' => now(),
                ],
            );

            $profile = ScoringProfile::updateOrCreate(
                ['quotation_round_id' => $round->id, 'version' => 1],
                [
                    'status' => 'approved',
                    'created_by' => $buyer->id,
                    'approved_by' => $reviewer->id,
                    'approved_at' => now(),
                ],
            );

            foreach ([
                ['cost', 'Delivered cost', 'cost', 40, 90000, 120000],
                ['quality', 'Quality', 'benefit', 30, 1, 5],
                ['lead_time', 'Promised lead time', 'cost', 20, 2, 8],
                ['warranty', 'Warranty', 'benefit', 10, 0, 24],
            ] as [$code, $label, $direction, $weight, $lowerBound, $upperBound]) {
                $profile->criteria()->updateOrCreate(
                    ['code' => $code],
                    [
                        'label' => $label,
                        'direction' => $direction,
                        'weight' => $weight,
                        'lower_bound' => $lowerBound,
                        'upper_bound' => $upperBound,
                    ],
                );
            }

            foreach ([
                1 => 'Basic acceptable', 2 => 'Some desirable features',
                3 => 'Agreed intermediate set', 4 => 'Most desirable features',
                5 => 'All agreed desirable features',
            ] as $level => $anchor) {
                $profile->qualityLevels()->updateOrCreate(
                    ['level' => $level],
                    ['evidence_anchor' => $anchor],
                );
            }

            foreach ([
                ['SUP-A', 90000, 3, 8, 12, 'pass', 'pass'],
                ['SUP-B', 102000, 5, 4, 24, 'pass', 'pass'],
                ['SUP-C', 96000, 4, 5, 18, 'pass', 'pass'],
                ['SUP-D', 110000, 4, 6, null, 'unknown', 'unknown'],
                ['SUP-E', 95000, 4, 5, 18, 'fail', 'pass'],
            ] as [$code, $price, $quality, $lead, $warranty, $specificationStatus, $commercialStatus]) {
                Offer::updateOrCreate(
                    [
                        'quotation_round_id' => $round->id,
                        'supplier_id' => $suppliers[$code]->id,
                        'revision' => 1,
                    ],
                    [
                        'quotation_reference' => 'DEMO-'.$code,
                        'unit_price' => $price,
                        'tax_amount' => 0,
                        'tax_confirmed' => true,
                        'freight_amount' => 0,
                        'freight_confirmed' => true,
                        'lead_time_days' => $lead,
                        'warranty_months' => $warranty,
                        'quality_level' => $quality,
                        'specification_status' => $specificationStatus,
                        'commercial_terms_status' => $commercialStatus,
                        'quantity_confirmed' => true,
                        'created_by' => $buyer->id,
                    ],
                );
            }

            $run = EvaluationRun::where('quotation_round_id', $round->id)
                ->where('request_key', 'demo-baseline-v1')
                ->first();

            if (!$run) {
                $run = app(EvaluationService::class)->evaluate($round, $profile, $buyer->id, 'demo-baseline-v1');
            }

            $run->load('scores');
            $selectedOfferId = $run->scores
                ->firstWhere('supplier_id', $suppliers['SUP-B']->id)
                ?->offer_id;

            Decision::updateOrCreate(
                ['evaluation_run_id' => $run->id, 'revision' => 1],
                [
                    'action' => 'select',
                    'selected_offer_id' => $selectedOfferId,
                    'reviewer_id' => $reviewer->id,
                    'reason' => 'Demonstration selection saved from the highest-ranked eligible offer.',
                ],
            );

            $this->command?->info('Venscora demo accounts and sample round seeded for admin@venscora.test, buyer@venscora.test, reviewer@venscora.test.');
        });
    }

    private function demoUser(string $name, string $email, string $role): User
    {
        $envKey = 'DEMO_'.strtoupper($role).'_PASSWORD';
        $password = config("demo.passwords.{$role}");

        if (!is_string($password) || trim($password) === '') {
            throw new RuntimeException(
                "Missing required environment variable {$envKey} for demo account provisioning ({$email}). "
                .'Set DEMO_ADMIN_PASSWORD, DEMO_BUYER_PASSWORD, and DEMO_REVIEWER_PASSWORD before running DatabaseSeeder.'
            );
        }

        $user = User::firstOrCreate(
            ['email' => $email],
            ['name' => $name, 'password' => Hash::make($password)],
        );

        $attributes = ['name' => $name, 'role' => $role, 'is_active' => true];
        if (config('demo.reset_passwords', false)) {
            $attributes['password'] = Hash::make($password);
        }

        $user->forceFill($attributes)->save();

        return $user;
    }
}
