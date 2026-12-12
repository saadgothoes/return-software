<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * One row per scan event. The unique (qr_id, type) index is what guarantees
     * that a QR can be dispatched once and returned once, even under a race.
     */
    public function up(): void
    {
        Schema::create('scans', function (Blueprint $table) {
            $table->id();
            $table->string('qr_id');
            $table->string('type', 20);
            $table->string('return_condition', 20)->nullable();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->string('platform', 20);
            $table->string('note', 500)->nullable();
            $table->timestamp('scanned_at');

            $table->unique(['qr_id', 'type']);
            $table->index('scanned_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('scans');
    }
};
