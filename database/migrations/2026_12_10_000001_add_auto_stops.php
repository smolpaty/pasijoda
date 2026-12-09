<?php

//12102026 start pat (auto stops)
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('onboard_events', function (Blueprint $t) {
            $t->id();
            $t->foreignId('vehicle_id')->constrained()->cascadeOnDelete();
            $t->smallInteger('delta');
            $t->timestamp('created_at')->index();
        });
        Schema::table('stop_logs', function (Blueprint $t) {
            $t->unsignedTinyInteger('line')->nullable();
            $t->string('type', 8)->nullable(); // pickup, dropoff, none; null = old manual stop
            $t->boolean('in_terminal')->default(false);
            $t->decimal('nearest_m', 8, 1)->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('onboard_events');
        Schema::table('stop_logs', fn (Blueprint $t) => $t->dropColumn(['line', 'type', 'in_terminal', 'nearest_m']));
    }
};
//12102026 end pat
