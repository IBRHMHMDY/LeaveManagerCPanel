<?php

// add release targeting to app_notifications
declare(strict_types=1);
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('app_notifications', function (Blueprint $t): void {
            // which release this notification was sent from
            $t->unsignedBigInteger('release_id')
                ->nullable()
                ->index()
                ->after('id');
            // send to devices whose version is lower than this one
            $t->string('target_version_below', 20)
                ->nullable()
                ->after('target_app_version');
            // the audience size that was resolved when the send ran
            $t->unsignedInteger('targeted_devices')
                ->nullable()
                ->after('target_version_below');
        });
    }

    public function down(): void
    {
        Schema::table('app_notifications', function (Blueprint $t): void {
            $t->dropColumn([
                'release_id',
                'target_version_below',
                'targeted_devices',
            ]);
        });
    }
};
