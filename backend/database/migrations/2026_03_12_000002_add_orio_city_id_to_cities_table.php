<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Add provider-specific city ID columns.
     * Each delivery company that requires a city ID lookup gets its own column.
     * Populate these via the admin or a seeder using the provider's cities API.
     */
    public function up(): void
    {
        Schema::table('cities', function (Blueprint $table) {
            $table->integer('orio_city_id')->nullable()->after('nawris_city_id');
        });
    }

    public function down(): void
    {
        Schema::table('cities', function (Blueprint $table) {
            $table->dropColumn('orio_city_id');
        });
    }
};
