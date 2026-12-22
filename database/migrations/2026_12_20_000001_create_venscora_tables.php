<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('suppliers', function (Blueprint $table) {
            $table->id();
            $table->string('supplier_code', 40)->unique();
            $table->string('name');
            $table->string('contact_name')->nullable();
            $table->string('contact_email')->nullable();
            $table->string('contact_phone')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('quotation_rounds', function (Blueprint $table) {
            $table->id();
            $table->string('round_code', 40)->unique();
            $table->string('item_specification');
            $table->decimal('quantity', 16, 4);
            $table->string('unit', 30);
            $table->string('currency', 3)->default('LKR');
            $table->string('tax_basis')->default('separate_confirmed_total_tax');
            $table->decimal('minimum_warranty_months', 10, 2)->default(0);
            $table->string('required_specification_evidence')->nullable();
            $table->string('status')->default('draft');
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('locked_at')->nullable();
            $table->timestamps();
            $table->index(['status', 'created_by']);
        });

        Schema::create('scoring_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('quotation_round_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('version');
            $table->string('status')->default('draft');
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();
            $table->unique(['quotation_round_id', 'version']);
        });

        Schema::create('profile_criteria', function (Blueprint $table) {
            $table->id();
            $table->foreignId('scoring_profile_id')->constrained()->restrictOnDelete();
            $table->string('code', 30);
            $table->string('label');
            $table->string('direction', 10);
            $table->decimal('weight', 10, 4);
            $table->decimal('lower_bound', 20, 6);
            $table->decimal('upper_bound', 20, 6);
            $table->timestamps();
            $table->unique(['scoring_profile_id', 'code']);
        });

        Schema::create('quality_levels', function (Blueprint $table) {
            $table->id();
            $table->foreignId('scoring_profile_id')->constrained()->restrictOnDelete();
            $table->unsignedSmallInteger('level');
            $table->text('evidence_anchor');
            $table->timestamps();
            $table->unique(['scoring_profile_id', 'level']);
        });

        Schema::create('offers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('quotation_round_id')->constrained()->restrictOnDelete();
            $table->foreignId('supplier_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('revision');
            $table->string('quotation_reference')->nullable();
            $table->decimal('unit_price', 20, 6);
            $table->decimal('tax_amount', 20, 6)->nullable();
            $table->boolean('tax_confirmed')->default(false);
            $table->decimal('freight_amount', 20, 6)->nullable();
            $table->boolean('freight_confirmed')->default(false);
            $table->decimal('delivered_total', 20, 6)->nullable();
            $table->unsignedInteger('lead_time_days')->nullable();
            $table->decimal('warranty_months', 10, 2)->nullable();
            $table->unsignedSmallInteger('quality_level')->nullable();
            $table->string('specification_status')->default('unknown');
            $table->string('commercial_terms_status')->default('unknown');
            $table->boolean('quantity_confirmed')->default(false);
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->unique(['quotation_round_id', 'supplier_id', 'revision']);
            $table->index(['quotation_round_id', 'supplier_id']);
        });

        Schema::create('evidence_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('offer_id')->constrained()->restrictOnDelete();
            $table->string('original_name');
            $table->string('storage_disk')->default('local_private');
            $table->string('storage_path');
            $table->string('mime_type', 120);
            $table->unsignedBigInteger('size_bytes');
            $table->foreignId('uploaded_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
        });

        Schema::create('evaluation_runs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('quotation_round_id')->constrained()->restrictOnDelete();
            $table->foreignId('scoring_profile_id')->constrained()->restrictOnDelete();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->string('request_key', 120);
            $table->string('calculation_version')->default('venscora-1.0');
            $table->json('snapshot');
            $table->timestamps();
            $table->unique(['quotation_round_id', 'request_key']);
        });

        Schema::create('evaluation_scores', function (Blueprint $table) {
            $table->id();
            $table->foreignId('evaluation_run_id')->constrained()->restrictOnDelete();
            $table->foreignId('offer_id')->constrained()->restrictOnDelete();
            $table->foreignId('supplier_id')->constrained()->restrictOnDelete();
            $table->string('supplier_label');
            $table->string('eligibility');
            $table->text('eligibility_reason')->nullable();
            $table->decimal('total_score', 20, 6)->nullable();
            $table->unsignedInteger('rank')->nullable();
            $table->json('raw_values')->nullable();
            $table->json('normalised_values')->nullable();
            $table->json('contributions')->nullable();
            $table->timestamps();
            $table->unique(['evaluation_run_id', 'offer_id']);
        });

        Schema::create('decisions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('evaluation_run_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('revision');
            $table->string('action');
            $table->foreignId('selected_offer_id')->nullable()->constrained('offers')->restrictOnDelete();
            $table->foreignId('reviewer_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('supersedes_id')->nullable()->constrained('decisions')->restrictOnDelete();
            $table->text('reason');
            $table->timestamps();
            $table->unique(['evaluation_run_id', 'revision']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('decisions');
        Schema::dropIfExists('evaluation_scores');
        Schema::dropIfExists('evaluation_runs');
        Schema::dropIfExists('evidence_documents');
        Schema::dropIfExists('offers');
        Schema::dropIfExists('quality_levels');
        Schema::dropIfExists('profile_criteria');
        Schema::dropIfExists('scoring_profiles');
        Schema::dropIfExists('quotation_rounds');
        Schema::dropIfExists('suppliers');
    }
};
