<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * One additive migration for the thesis alignment plan (docs/PLAN.md section 8.4):
 * two route lines, indication closing data, history tables, run/scenario tables and
 * the new stop log fields. Old migrations are untouched.
 */
return new class extends Migration
{
    public function up(): void
    {
        // ---- two route lines: points get a line identifier (seq stays unique across lines) ----
        Schema::table('route_points', function (Blueprint $t) {
            if (!Schema::hasColumn('route_points', 'line')) { $t->unsignedTinyInteger('line')->default(1); }
            if (!Schema::hasColumn('route_points', 'line')) { $t->index(['line', 'seq']); }
        });

        Schema::table('vehicles', function (Blueprint $t) {
            if (!Schema::hasColumn('vehicles', 'line')) { $t->unsignedTinyInteger('line')->nullable(); }  // current route line (direction), from GPS movement
            if (!Schema::hasColumn('vehicles', 'on_route')) { $t->boolean('on_route')->default(false); }
        });

        // ---- waiting indications: line, closing data, one active per owner (DB level) ----
        Schema::table('waiting_indications', function (Blueprint $t) {
            if (!Schema::hasColumn('waiting_indications', 'line')) { $t->unsignedTinyInteger('line')->default(1); }
            if (!Schema::hasColumn('waiting_indications', 'closed_at')) { $t->dateTime('closed_at')->nullable(); }
            if (!Schema::hasColumn('waiting_indications', 'closed_reason')) { $t->string('closed_reason', 16)->nullable(); }  // boarded | left | cancelled | expired | replaced
            if (!Schema::hasColumn('waiting_indications', 'closed_confidence')) { $t->string('closed_confidence', 12)->nullable(); }  // confirmed | probable
            if (!Schema::hasColumn('waiting_indications', 'closed_signals')) { $t->string('closed_signals', 100)->nullable(); }
            if (!Schema::hasColumn('waiting_indications', 'prompted_at')) { $t->dateTime('prompted_at')->nullable(); }  // last "Did you board?" prompt answered/dismissed
            if (!Schema::hasColumn('waiting_indications', 'active_owner')) { $t->string('active_owner', 80)->nullable()->unique(); }  // set only while active: stops duplicate indications
            if (!Schema::hasColumn('waiting_indications', 'closed_at')) { $t->index(['status', 'line']); }
        });

        // Backfill existing rows.
        $seen = [];
        foreach (DB::table('waiting_indications')->orderBy('id')->get() as $r) {
            if ($r->status === 'active') {
                $owner = $r->user_id ? 'u:' . $r->user_id : 'g:' . $r->guest_token;
                if (isset($seen[$owner])) {
                    DB::table('waiting_indications')->where('id', $r->id)->update([
                        'status' => 'cancelled', 'closed_at' => $r->updated_at, 'closed_reason' => 'cancelled',
                    ]);
                } else {
                    $seen[$owner] = true;
                    DB::table('waiting_indications')->where('id', $r->id)->update(['active_owner' => $owner]);
                }
            } else {
                $reason = ['cancelled' => 'cancelled', 'expired' => 'expired', 'picked_up' => 'boarded'][$r->status] ?? 'left';
                DB::table('waiting_indications')->where('id', $r->id)->update(['closed_at' => $r->updated_at, 'closed_reason' => $reason]);
            }
        }

        // ---- history tables ----
        Schema::hasTable('vehicle_positions') || Schema::create('vehicle_positions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('vehicle_id')->constrained()->cascadeOnDelete();
            $t->decimal('lat', 10, 7);
            $t->decimal('lng', 10, 7);
            $t->float('accuracy_m')->nullable();
            $t->float('speed_ms')->nullable();
            $t->unsignedTinyInteger('line')->nullable();
            $t->decimal('route_pos_m', 10, 2)->nullable();
            $t->unsignedBigInteger('run_id')->nullable()->index();
            $t->dateTime('recorded_at', 3);
            $t->index(['vehicle_id', 'recorded_at']);
        });

        Schema::hasTable('on_board_events') || Schema::create('on_board_events', function (Blueprint $t) {
            $t->id();
            $t->foreignId('vehicle_id')->constrained()->cascadeOnDelete();
            $t->smallInteger('delta');
            $t->string('source', 8);                            // auto | manual | undo
            $t->unsignedBigInteger('indication_id')->nullable();
            $t->string('client_uid', 64)->nullable()->unique();
            $t->unsignedBigInteger('run_id')->nullable()->index();
            $t->dateTime('recorded_at', 3);
            $t->dateTime('undone_at')->nullable();
            $t->timestamps();
            $t->index(['vehicle_id', 'recorded_at']);
        });

        Schema::hasTable('passenger_tracks') || Schema::create('passenger_tracks', function (Blueprint $t) {
            $t->id();
            $t->foreignId('indication_id')->constrained('waiting_indications')->cascadeOnDelete();
            $t->decimal('lat', 10, 7);
            $t->decimal('lng', 10, 7);
            $t->float('accuracy_m')->nullable();
            $t->decimal('route_pos_m', 10, 2)->nullable();
            $t->dateTime('recorded_at', 3);
            $t->index(['indication_id', 'recorded_at']);
        });

        // ---- runs, scenario marks, observer notes ----
        Schema::hasTable('runs') || Schema::create('runs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('vehicle_id')->constrained()->cascadeOnDelete();
            $t->string('mode', 8)->default('advice');           // advice | record
            $t->unsignedInteger('trip_no')->default(1);
            $t->string('notes', 255)->nullable();
            $t->dateTime('started_at');
            $t->dateTime('ended_at')->nullable();
            $t->timestamps();
        });

        Schema::hasTable('scenario_marks') || Schema::create('scenario_marks', function (Blueprint $t) {
            $t->id();
            $t->foreignId('run_id')->constrained()->cascadeOnDelete();
            $t->string('code', 4);                              // S1..S5
            $t->dateTime('started_at');
            $t->dateTime('ended_at')->nullable();
            $t->timestamps();
        });

        Schema::hasTable('observer_notes') || Schema::create('observer_notes', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('run_id')->nullable()->index();
            $t->unsignedBigInteger('vehicle_id')->nullable()->index();
            $t->dateTime('noted_at');
            $t->string('note', 255)->nullable();
            $t->timestamps();
        });

        // ---- stop logs: the fields the paper's test sheet needs ----
        Schema::table('stop_logs', function (Blueprint $t) {
            if (!Schema::hasColumn('stop_logs', 'accuracy_m')) { $t->float('accuracy_m')->nullable(); }
            if (!Schema::hasColumn('stop_logs', 'line')) { $t->unsignedTinyInteger('line')->nullable(); }
            if (!Schema::hasColumn('stop_logs', 'in_terminal')) { $t->boolean('in_terminal')->default(false); }
            if (!Schema::hasColumn('stop_logs', 'stop_type')) { $t->string('stop_type', 10)->default('pending'); }  // pending | pickup | dropoff | none
            if (!Schema::hasColumn('stop_logs', 'boarded_count')) { $t->unsignedInteger('boarded_count')->default(0); }
            if (!Schema::hasColumn('stop_logs', 'alighted_count')) { $t->unsignedInteger('alighted_count')->default(0); }
            if (!Schema::hasColumn('stop_logs', 'nearest_indication_m')) { $t->decimal('nearest_indication_m', 8, 2)->nullable(); }
            if (!Schema::hasColumn('stop_logs', 'recommendation_at_start')) { $t->string('recommendation_at_start', 12)->nullable(); }
            if (!Schema::hasColumn('stop_logs', 'run_id')) { $t->unsignedBigInteger('run_id')->nullable()->index(); }
            if (!Schema::hasColumn('stop_logs', 'scenario_code')) { $t->string('scenario_code', 4)->nullable(); }
            if (!Schema::hasColumn('stop_logs', 'needs_review')) { $t->boolean('needs_review')->default(false); }
            if (!Schema::hasColumn('stop_logs', 'source')) { $t->string('source', 8)->default('manual'); }  // auto | manual
            if (!Schema::hasColumn('stop_logs', 'client_uid')) { $t->string('client_uid', 64)->nullable()->unique(); }
        });

        // Old stops were logged by driver taps: treat them as pickup stops so they still count.
        DB::table('stop_logs')->whereNotNull('ended_at')->update(['stop_type' => 'pickup']);

        // MySQL/MariaDB: the first NOT NULL timestamp column was created with ON UPDATE CURRENT_TIMESTAMP,
        // which silently rewrote started_at every time a stop was updated. Remove that behaviour.
        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement('ALTER TABLE stop_logs MODIFY started_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('observer_notes');
        Schema::dropIfExists('scenario_marks');
        Schema::dropIfExists('runs');
        Schema::dropIfExists('passenger_tracks');
        Schema::dropIfExists('on_board_events');
        Schema::dropIfExists('vehicle_positions');
        // Added columns are left in place on purpose (additive migration).
    }
};
