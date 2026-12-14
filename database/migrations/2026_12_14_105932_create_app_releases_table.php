<?php

// database/migrations/2026_12_14_105932_create_app_releases_table.php
declare(strict_types=1);
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('app_releases', function (Blueprint $table): void {
            $table->id();
            $table->string('platform', 20)->index();
            $table->string('version', 20);
            $table->unsignedInteger('build_number')->nullable();
            $table->string('store_url', 255)->nullable();
            $table->text('release_notes')->nullable();
            $table->string('update_policy', 10)->default('optional');
            $table->string('status', 20)->default('draft')->index();
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
            $table->unique(['platform', 'version']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('app_releases');
    }
};
