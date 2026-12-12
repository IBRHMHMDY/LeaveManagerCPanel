<?php

// database/migrations/2026_12_13_100100_add_targeting_to_app_notifications_table.php
declare(strict_types=1);
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('app_notifications', function (Blueprint $table): void {
            // both null or empty = send to the all_devices topic, as before
            $table->string('target_os', 20)->nullable();
            $table->string('target_app_version', 20)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('app_notifications', function (Blueprint $table): void {
            $table->dropColumn(['target_os', 'target_app_version']);
        });
    }
};
