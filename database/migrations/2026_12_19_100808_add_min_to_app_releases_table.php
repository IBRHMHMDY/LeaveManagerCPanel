<?php

// add min_required_version to app_releases
declare(strict_types=1);
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('app_releases', function (Blueprint $t): void {
            $t->string('min_required_version', 20)
                ->nullable()
                ->after('version');
        });
    }

    public function down(): void
    {
        Schema::table('app_releases', function (Blueprint $t): void {
            $t->dropColumn('min_required_version');
        });
    }
};
