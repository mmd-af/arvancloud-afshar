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
        Schema::create('customer_limits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained()->restrictOnDelete();
            $table->foreignId('resource_type_id')->constrained()->restrictOnDelete();
            $table->unsignedBigInteger('max_amount');
            $table->unsignedBigInteger('held')->default(0);
            $table->unsignedBigInteger('confirmed')->default(0);
            $table->timestamps();

            $table->unique(['customer_id', 'resource_type_id']);
        });

        DB::statement('ALTER TABLE customer_limits ADD CONSTRAINT customer_limits_non_negative_check CHECK (max_amount >= 0 AND held >= 0 AND confirmed >= 0)');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('customer_limits');
    }
};
