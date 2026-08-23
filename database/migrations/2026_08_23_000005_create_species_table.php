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
        Schema::create('species', function (Blueprint $table) {
            $table->id();
            $table->string('local_name');
            $table->string('scientific_name')->unique();
            $table->string('kingdom');
            $table->string('family')->nullable();
            $table->jsonb('taxonomy')->nullable();
            $table->jsonb('morphological_traits')->nullable();

            $table->string('protection_status_p106')->nullable();
            $table->string('iucn_status')->nullable();
            $table->string('cites_appendix')->nullable();

            $table->text('habitat_description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->index('kingdom');
            $table->index('protection_status_p106');
            $table->index('iucn_status');
            $table->index('cites_appendix');
            $table->index('is_active');
        });

        // Uncomment for PostgreSQL specific tsvector search
        // DB::statement("ALTER TABLE species ADD COLUMN searchable tsvector
        //     GENERATED ALWAYS AS (
        //         to_tsvector('indonesian',
        //             coalesce(local_name, '') || ' ' ||
        //             coalesce(scientific_name, '') || ' ' ||
        //             coalesce(family, ''))
        //     ) STORED");
        // DB::statement("CREATE INDEX species_searchable_idx ON species USING GIN(searchable)");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('species');
    }
};
