<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Dispatches are now logged as a quantity without a QR id. The unique
     * (qr_id, type) index still allows many rows with a null QR id.
     */
    public function up(): void
    {
        Schema::table('scans', function (Blueprint $table) {
            $table->string('qr_id')->nullable()->change();
            $table->unsignedInteger('quantity')->default(1);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('scans', function (Blueprint $table) {
            $table->dropColumn('quantity');
        });
    }
};
