<?php

declare(strict_types=1);

/*
 * Safe local verification harness.
 *
 * Mutating checks run inside an explicit transaction and are rolled back.
 * The evidence fixture is also removed from the private disk after the
 * transaction. This script must not be used against a production database.
 */

require dirname(__DIR__).'/vendor/autoload.php';

$app = require dirname(__DIR__).'/bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Http\Controllers\WorkspaceController;
use App\Http\Middleware\EnsureActiveUser;
use App\Models\EvaluationRun;
use App\Models\EvidenceDocument;
use App\Models\Offer;
use App\Models\QuotationRound;
use App\Models\ScoringProfile;
use App\Models\Supplier;
use App\Models\User;
use App\Services\EvaluationService;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\HttpException;

$passed = 0;
$failed = 0;

$check = function (string $name, bool $condition, string $detail = '') use (&$passed, &$failed): void {
    if ($condition) {
        $passed++;
        echo "PASS  {$name}".($detail !== '' ? " — {$detail}" : '').PHP_EOL;
        return;
    }

    $failed++;
    echo "FAIL  {$name}".($detail !== '' ? " — {$detail}" : '').PHP_EOL;
};

$round = QuotationRound::where('round_code', 'QR-DEMO-001')->firstOrFail();
$profile = ScoringProfile::where('quotation_round_id', $round->id)->where('status', 'approved')->latest('version')->firstOrFail();
$buyer = User::where('email', 'buyer@venscora.test')->firstOrFail();
$reviewer = User::where('email', 'reviewer@venscora.test')->firstOrFail();
$run = EvaluationRun::where('quotation_round_id', $round->id)->where('request_key', 'demo-baseline-v1')->firstOrFail();

$check(
    'schema scoring bound names',
    \Schema::hasColumns('profile_criteria', ['lower_bound', 'upper_bound'])
        && !\Schema::hasColumn('profile_criteria', 'lower')
        && !\Schema::hasColumn('profile_criteria', 'upper')
);

$check('seeded baseline remains present', User::count() === 3 && Supplier::count() === 5 && EvaluationRun::count() === 1);

$existing = app(EvaluationService::class)->evaluate($round, $profile, $buyer->id, 'demo-baseline-v1');
$check('evaluation idempotency reuses the saved run', $existing->id === $run->id && EvaluationRun::whereKey($run->id)->count() === 1);

$temporaryEvidencePath = null;
DB::beginTransaction();
try {
    $inactive = User::create([
        'name' => 'Verification Inactive User',
        'email' => 'verification-inactive-'.Str::uuid().'@example.test',
        'password' => 'password',
    ]);
    $inactive->forceFill(['role' => 'buyer', 'is_active' => false])->save();
    $inactiveRequest = Request::create('/verification', 'GET');
    $inactiveRequest->setUserResolver(fn () => $inactive);
    $inactiveResponse = (new EnsureActiveUser())->handle($inactiveRequest, fn () => response('unexpected'));
    $check('inactive account is denied by active-user middleware', $inactiveResponse->getStatusCode() === 302);

    $supplierCode = 'VERIFY-'.Str::upper(Str::random(12));
    $supplierRequest = Request::create('/suppliers', 'POST', [
        'supplier_code' => $supplierCode,
        'name' => 'Verification Supplier',
        'contact_email' => 'verification@example.test',
    ]);
    $supplierRequest->setUserResolver(fn () => $buyer);
    (new WorkspaceController())->supplierStore($supplierRequest);
    $verificationSupplier = Supplier::where('supplier_code', $supplierCode)->firstOrFail();
    $supplierUpdateRequest = Request::create('/suppliers/'.$verificationSupplier->id, 'PUT', [
        'supplier_code' => $supplierCode,
        'name' => 'Verification Supplier Updated',
        'contact_email' => 'verification-updated@example.test',
        'is_active' => '1',
    ]);
    $supplierUpdateRequest->setUserResolver(fn () => $buyer);
    (new WorkspaceController())->supplierUpdate($supplierUpdateRequest, $verificationSupplier);
    $check('supplier creation and update persist through controllers', Supplier::whereKey($verificationSupplier->id)->value('name') === 'Verification Supplier Updated');

    $duplicateRejected = false;
    try {
        Supplier::create(['supplier_code' => $supplierCode, 'name' => 'Duplicate Verification Supplier', 'is_active' => true]);
    } catch (\Illuminate\Database\QueryException) {
        $duplicateRejected = true;
    }
    $check('supplier codes are database-unique', $duplicateRejected);

    $verificationRound = QuotationRound::create([
        'round_code' => 'VERIFY-'.Str::upper(Str::random(12)),
        'item_specification' => 'Verification item',
        'quantity' => 1,
        'unit' => 'unit',
        'currency' => 'LKR',
        'tax_basis' => 'separate_confirmed_total_tax',
        'minimum_warranty_months' => 0,
        'status' => 'open',
        'created_by' => $buyer->id,
    ]);
    $offerRequest = Request::create('/rounds/'.$verificationRound->id.'/offers', 'POST', [
        'supplier_id' => $verificationSupplier->id,
        'quotation_reference' => 'VERIFY-OFFER',
        'unit_price' => '100',
        'tax_amount' => '0',
        'tax_confirmed' => '1',
        'freight_amount' => '0',
        'freight_confirmed' => '1',
        'lead_time_days' => '5',
        'warranty_months' => '12',
        'quality_level' => '4',
        'specification_status' => 'pass',
        'commercial_terms_status' => 'pass',
        'quantity_confirmed' => '1',
    ], [], [
        'evidence' => UploadedFile::fake()->create('verification.pdf', 1, 'application/pdf'),
    ]);
    $offerRequest->setUserResolver(fn () => $buyer);
    (new WorkspaceController())->offerStore($offerRequest, $verificationRound);
    $verificationOffer = Offer::where('quotation_round_id', $verificationRound->id)->firstOrFail();
    $evidence = $verificationOffer->evidence()->firstOrFail();
    $temporaryEvidencePath = $evidence->storage_path;
    $check('multipart evidence upload is stored privately', $evidence->storage_disk === 'local_private' && Storage::disk('local_private')->exists($temporaryEvidencePath));
    $evidenceRequest = Request::create('/evidence/'.$evidence->id, 'GET');
    $evidenceRequest->setUserResolver(fn () => $reviewer);
    $download = (new WorkspaceController())->evidence($evidenceRequest, $evidence);
    $check('private evidence can be downloaded through the protected route', $download->getStatusCode() === 200);

    $rollbackKey = 'verification-rollback-'.Str::uuid();
    DB::beginTransaction();
    $rollbackRun = app(EvaluationService::class)->evaluate($round, $profile, $buyer->id, $rollbackKey);
    $createdInsideTransaction = EvaluationRun::whereKey($rollbackRun->id)->exists();
    DB::rollBack();
    $check('evaluation transaction creates its run before commit', $createdInsideTransaction);
    $check('evaluation rollback removes the uncommitted run', !EvaluationRun::where('request_key', $rollbackKey)->exists());

    $excludedOfferId = $run->scores()->where('eligibility', 'excluded')->value('offer_id');
    $decisionRequest = Request::create('/evaluations/'.$run->id.'/decision', 'POST', [
        'action' => 'select',
        'selected_offer_id' => $excludedOfferId,
        'reason' => 'Invalid selection verification',
    ]);
    $decisionRequest->setUserResolver(fn () => $reviewer);
    $invalidSelectionRejected = false;
    try {
        (new WorkspaceController())->decision($decisionRequest, $run);
    } catch (HttpException $exception) {
        $invalidSelectionRejected = $exception->getStatusCode() === 422;
    }
    $check('reviewer cannot select an excluded score', $invalidSelectionRejected);

    // The whole verification fixture transaction is intentionally discarded.
    DB::rollBack();
} catch (\Throwable $exception) {
    while (DB::transactionLevel() > 0) {
        DB::rollBack();
    }
    echo 'Verification transaction exception: '.$exception->getMessage().PHP_EOL;
    $failed++;
} finally {
    if ($temporaryEvidencePath !== null) {
        Storage::disk('local_private')->delete($temporaryEvidencePath);
    }
}

$benchmarkSuppliers = [];
$benchmarkKey = 'verification-performance-'.Str::uuid();
$started = hrtime(true);
DB::beginTransaction();
try {
    for ($index = 1; $index <= 30; $index++) {
        $supplier = Supplier::create([
            'supplier_code' => 'PERF-'.Str::upper(Str::random(12)),
            'name' => 'Performance Supplier '.$index,
            'is_active' => true,
        ]);
        $benchmarkSuppliers[] = $supplier;
        Offer::create([
            'quotation_round_id' => $round->id,
            'supplier_id' => $supplier->id,
            'revision' => 1,
            'quotation_reference' => 'PERF-'.$index,
            'unit_price' => 90000 + $index,
            'tax_amount' => 0,
            'tax_confirmed' => true,
            'freight_amount' => 0,
            'freight_confirmed' => true,
            'lead_time_days' => 5,
            'warranty_months' => 18,
            'quality_level' => 4,
            'specification_status' => 'pass',
            'commercial_terms_status' => 'pass',
            'quantity_confirmed' => true,
            'created_by' => $buyer->id,
        ]);
    }

    $benchmarkRun = app(EvaluationService::class)->evaluate($round, $profile, $buyer->id, $benchmarkKey);
    $elapsed = (hrtime(true) - $started) / 1_000_000_000;
    $check('30 complete offers evaluate in under two seconds', $benchmarkRun->scores()->count() === 35 && $elapsed < 2, number_format($elapsed, 4).' seconds');
    DB::rollBack();
} catch (\Throwable $exception) {
    DB::rollBack();
    $failed++;
    echo 'Performance verification exception: '.$exception->getMessage().PHP_EOL;
}

echo "SUMMARY  {$passed} passed, {$failed} failed".PHP_EOL;
exit($failed === 0 ? 0 : 1);
