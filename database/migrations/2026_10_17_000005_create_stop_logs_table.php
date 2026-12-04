<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // One row = one pickup stop, used to count zero demand stops (Z)
        // and to compute stop time (equation 8).
        Schema::create('stop_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vehicle_id')->constrained()->cascadeOnDelete();
            $table->foreignId('driver_id')->nullable()->constrained('users')->nullOnDelete();
            $table->decimal('lat', 10, 7);
            $table->decimal('lng', 10, 7);
            $table->decimal('route_pos_m', 10, 2);
            // Active indications at the stop when it started.
            $table->unsignedInteger('active_at_start')->default(0);
            $table->boolean('is_zero_demand')->default(false)->index();
            $table->timestamp('started_at');
            $table->timestamp('ended_at')->nullable();
            $table->unsignedInteger('duration_s')->nullable();
            $table->unsignedInteger('picked_up_count')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stop_logs');
    }
};
