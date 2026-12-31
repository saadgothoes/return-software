<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Every user now has their own products and scans. What exists already
     * goes to the first admin.
     */
    public function up(): void
    {
        foreach (['products', 'scans'] as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->foreignId('user_id')->nullable()->constrained()->restrictOnDelete();
            });
        }

        $owner = DB::table('users')->where('is_admin', true)->orderBy('id')->value('id');

        DB::table('products')->update(['user_id' => $owner]);
        DB::table('scans')->update(['user_id' => $owner]);

        Schema::table('products', function (Blueprint $table) {
            $table->dropUnique(['name']);
            $table->dropUnique(['sku']);
            $table->unique(['user_id', 'name']);
            $table->unique(['user_id', 'sku']);
        });

        Schema::table('scans', function (Blueprint $table) {
            $table->dropUnique(['qr_id', 'type']);
            $table->unique(['user_id', 'qr_id', 'type']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropUnique(['user_id', 'name']);
            $table->dropUnique(['user_id', 'sku']);
            $table->unique('name');
            $table->unique('sku');
            $table->dropConstrainedForeignId('user_id');
        });

        Schema::table('scans', function (Blueprint $table) {
            $table->dropUnique(['user_id', 'qr_id', 'type']);
            $table->unique(['qr_id', 'type']);
            $table->dropConstrainedForeignId('user_id');
        });
    }
};
