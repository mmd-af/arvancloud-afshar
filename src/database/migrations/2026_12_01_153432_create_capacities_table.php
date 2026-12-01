<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('capacities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('region_id')->constrained()->restrictOnDelete();
            $table->foreignId('resource_type_id')->constrained()->restrictOnDelete();
            $table->unsignedBigInteger('total');
            $table->unsignedBigInteger('held')->default(0);
            $table->unsignedBigInteger('confirmed')->default(0);
            $table->unsignedBigInteger('safety_buffer')->default(0);
            $table->unsignedBigInteger('max_per_request')->nullable();
            $table->timestamps();

            $table->unique(['region_id', 'resource_type_id']);
        });

        DB::statement('ALTER TABLE capacities ADD CONSTRAINT capacities_held_confirmed_total_check CHECK (held + confirmed <= total)');
        DB::statement('ALTER TABLE capacities ADD CONSTRAINT capacities_non_negative_check CHECK (total >= 0 AND held >= 0 AND confirmed >= 0 AND safety_buffer >= 0 AND (max_per_request IS NULL OR max_per_request >= 0))');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('capacities');
    }
};
