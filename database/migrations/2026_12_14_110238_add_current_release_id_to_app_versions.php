<?php

// database/migrations/xxxx_xx_xx_xxxxxx_add_current_release_id_to_app_versions.php
declare(strict_types=1);
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('app_versions', function (Blueprint $table): void {
            $table->foreignId('current_release_id')
                ->nullable()
                ->after('platform')
                ->constrained('app_releases')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('app_versions', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('current_release_id');
        });
    }
};
