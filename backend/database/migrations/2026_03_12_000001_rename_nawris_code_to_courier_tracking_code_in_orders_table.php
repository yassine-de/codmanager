<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement('ALTER TABLE `orders` CHANGE `nawris_code` `courier_tracking_code` VARCHAR(255) NULL DEFAULT NULL');
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE `orders` CHANGE `courier_tracking_code` `nawris_code` VARCHAR(255) NULL DEFAULT NULL');
    }
};
