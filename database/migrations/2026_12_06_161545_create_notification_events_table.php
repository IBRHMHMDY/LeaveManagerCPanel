<?php

declare(strict_types=1);
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notification_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('notification_id')
                ->constrained('app_notifications')
                ->cascadeOnDelete();
            $table->string('device_id');
            $table->string('event', 20);
            $table->timestamp('created_at')->nullable();
            $table->unique(['notification_id', 'device_id', 'event']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notification_events');
    }
};
