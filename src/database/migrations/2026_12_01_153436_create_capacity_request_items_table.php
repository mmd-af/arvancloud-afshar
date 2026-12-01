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
        Schema::create('capacity_request_items', function (Blueprint $table) {
            $table->id();
            $table->foreignUuid('capacity_request_id')->constrained()->restrictOnDelete();
            $table->foreignId('resource_type_id')->constrained()->restrictOnDelete();
            $table->unsignedBigInteger('quantity');
            $table->timestamps();

            $table->unique(['capacity_request_id', 'resource_type_id']);
        });

        DB::statement('ALTER TABLE capacity_request_items ADD CONSTRAINT capacity_request_items_quantity_check CHECK (quantity > 0)');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('capacity_request_items');
    }
};
