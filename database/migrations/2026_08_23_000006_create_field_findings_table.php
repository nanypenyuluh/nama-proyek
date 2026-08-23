<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('field_findings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('species_id')->constrained('species');
            $table->foreignId('collector_id')->constrained('users');
            $table->foreignId('verifier_id')->nullable()->constrained('users');
            $table->foreignId('zone_block_id')->nullable()->constrained('zone_blocks');
            $table->decimal('latitude', 10, 7);
            $table->decimal('longitude', 10, 7);
            $table->boolean('within_boundary')->default(true);
            $table->timestampTz('observed_at');
            $table->string('condition')->default('single');
            $table->unsignedInteger('individual_count')->nullable();
            $table->text('observation_notes')->nullable();
            $table->string('status')->default('draft');
            $table->text('verification_notes')->nullable();
            $table->timestampTz('verified_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index('status');
            $table->index('observed_at');
            $table->index(['collector_id', 'status']);
        });

        // Uncomment for PostgreSQL specific partial index
        // DB::statement("CREATE INDEX field_findings_pending_verification_idx
        //     ON field_findings (created_at DESC)
        //     WHERE status = 'pending_verification'");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('field_findings');
    }
};
