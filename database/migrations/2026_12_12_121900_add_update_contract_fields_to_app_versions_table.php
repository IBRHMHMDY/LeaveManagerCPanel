<?php

// database/migrations/2026_12_07_101500_add_update_contract_fields_to_app_versions_table.php
declare(strict_types=1);
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('app_versions', function (Blueprint $table): void {
            $table->text('maintenance_message')->nullable()->after('maintenance_mode');
            $table->string('store_url', 255)->nullable()->after('release_notes');
        });
    }

    public function down(): void
    {
        Schema::table('app_versions', function (Blueprint $table): void {
            $table->dropColumn(['maintenance_message', 'store_url']);
        });
    }
};
