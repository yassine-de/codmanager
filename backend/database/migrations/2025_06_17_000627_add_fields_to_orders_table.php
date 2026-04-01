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
        Schema::table('orders', function (Blueprint $table) {
            $table->timestamp('dropped_at')->nullable()->default(null);
            $table->timestamp('confirmed_at')->nullable()->default(null);
            $table->timestamp('return_reason_read_at')->nullable()->default(null);
            $table->boolean('has_penalty')->default(false);
            $table->boolean('is_delivered_after_reconfirmed')->default(false);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn('dropped_at');
            $table->dropColumn('confirmed_at');
            $table->dropColumn('return_reason_read_at');
            $table->dropColumn('has_penalty');
            $table->dropColumn('is_delivered_after_reconfirmed');
        });
    }
};
