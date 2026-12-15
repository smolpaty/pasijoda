<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Removes leftovers of the add_auto_stops migration that no code reads or writes:
 * stop_logs.type and stop_logs.nearest_m (replaced by stop_type and nearest_indication_m),
 * and the onboard_events table (replaced by on_board_events, model OnBoardEvent).
 */
return new class extends Migration
{
    public function up(): void
    {
        $drop = array_values(array_filter(['type', 'nearest_m'], fn ($c) => Schema::hasColumn('stop_logs', $c)));
        if ($drop) {
            Schema::table('stop_logs', fn (Blueprint $t) => $t->dropColumn($drop));
        }
        Schema::dropIfExists('onboard_events');
    }

    public function down(): void
    {
        Schema::table('stop_logs', function (Blueprint $t) {
            if (!Schema::hasColumn('stop_logs', 'type')) { $t->string('type', 8)->nullable(); }
            if (!Schema::hasColumn('stop_logs', 'nearest_m')) { $t->decimal('nearest_m', 8, 1)->nullable(); }
        });
        if (!Schema::hasTable('onboard_events')) {
            Schema::create('onboard_events', function (Blueprint $t) {
                $t->id();
                $t->foreignId('vehicle_id')->constrained()->cascadeOnDelete();
                $t->smallInteger('delta');
                $t->timestamp('created_at')->index();
            });
        }
    }
};
