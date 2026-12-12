<?php

// database/migrations/2026_12_13_100000_add_kind_to_holidays_table.php
declare(strict_types=1);
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('holidays', function (Blueprint $table): void {
            // fixed = same date every year
            // moving = follows a calendar rule (Sham El Nessim)
            // lunar = Hijri estimate, confirmed by the official announcement
            $table->string('kind', 20)->default('fixed');
        });
    }

    public function down(): void
    {
        Schema::table('holidays', function (Blueprint $table): void {
            $table->dropColumn('kind');
        });
    }
};
