<?php

// release_events: every publish, rollback and unlock
declare(strict_types=1);
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('release_events', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('app_release_id')
                ->nullable()
                ->constrained('app_releases')
                ->nullOnDelete();
            $t->string('platform', 20)->index();
            $t->string('action', 20)->index();
            $t->string('version', 20);
            $t->string('previous_version', 20)->nullable();
            $t->string('min_required_version', 20)->nullable();
            $t->string('store_url', 255)->nullable();
            $t->boolean('maintenance_mode')->default(false);
            $t->text('note')->nullable();
            $t->timestamps();
            $t->index(['platform', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('release_events');

    }
};
