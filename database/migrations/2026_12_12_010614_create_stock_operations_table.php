<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('stock_operations', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('type',20);
            $table->foreignId('seller_id')->nullable()->constrained('sellers')->restrictOnDelete();
            $table->string('reason')->nullable();
            
            $table->timestamp('created_at')->useCurrent();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('stock_operations');
    }
};
