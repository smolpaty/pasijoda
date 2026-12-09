<?php

//12102026 start pat (route lines)
use App\Services\GeoService;
use App\Services\RouteService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Each step is skipped if already done, so a half-applied database can be re-run.
        $this->add('route_points', 'line', fn (Blueprint $t) => $t->unsignedTinyInteger('line')->default(1)->after('id'));
        foreach ([fn (Blueprint $t) => $t->dropUnique(['seq']), fn (Blueprint $t) => $t->unique(['line', 'seq'])] as $change) {
            try {
                Schema::table('route_points', $change);
            } catch (\Illuminate\Database\QueryException $e) {
                if (!in_array($e->errorInfo[1] ?? null, [1091, 1061], true)) { // index already gone / already there
                    throw $e;
                }
            }
        }
        $this->add('waiting_indications', 'line', fn (Blueprint $t) => $t->unsignedTinyInteger('line')->nullable()->after('route_pos_m'));
        $this->add('vehicles', 'line', fn (Blueprint $t) => $t->unsignedTinyInteger('line')->nullable()->after('route_pos_m'));
        $this->add('vehicles', 'anchor_lat', fn (Blueprint $t) => $t->decimal('anchor_lat', 10, 7)->nullable());
        $this->add('vehicles', 'anchor_lng', fn (Blueprint $t) => $t->decimal('anchor_lng', 10, 7)->nullable());
        $this->splitLoop();
    }

    private function add(string $table, string $column, \Closure $definition): void
    {
        if (!Schema::hasColumn($table, $column)) {
            Schema::table($table, $definition);
        }
    }

    /** Cut a closed loop at the point farthest from its start: line 1 out, line 2 back. */
    private function splitLoop(): void
    {
        $rows = DB::table('route_points')->orderBy('seq')->get()->all();
        if (count($rows) < 3 || DB::table('route_points')->where('line', '!=', 1)->exists()) {
            return;
        }
        $dist = fn ($a, $b) => GeoService::haversine((float) $a->lat, (float) $a->lng, (float) $b->lat, (float) $b->lng);
        $first = $rows[0];
        $k = 0;
        $far = 0.0;
        foreach ($rows as $i => $p) {
            if (($d = $dist($first, $p)) > $far) {
                [$far, $k] = [$d, $i];
            }
        }
        // Not a loop (ends far apart) = already a single one-way line.
        if ($dist($first, end($rows)) > $far / 4 || $k < 1 || $k > count($rows) - 2) {
            return;
        }
        $back = array_slice($rows, $k);
        $cum = (new RouteService(array_map(fn ($p) => ['lat' => $p->lat, 'lng' => $p->lng], $back)))->cumulative();

        DB::transaction(function () use ($rows, $back, $cum, $k) {
            DB::table('route_points')->whereIn('id', array_map(fn ($p) => $p->id, array_slice($rows, $k + 1)))->delete();
            foreach ($back as $i => $p) {
                DB::table('route_points')->insert(['line' => 2, 'seq' => $i, 'lat' => $p->lat, 'lng' => $p->lng,
                    'cum_m' => round($cum[$i], 2), 'created_at' => now(), 'updated_at' => now()]);
            }
            // Old matches refer to the old route.
            DB::table('waiting_indications')->where('status', 'active')
                ->update(['status' => 'cancelled', 'closed_at' => now(), 'closed_reason' => 'route_changed']);
            DB::table('vehicles')->update(['route_pos_m' => null]);
        });
        echo "  Route cut at point {$k}: {$rows[$k]->lat}, {$rows[$k]->lng}\n";
    }

    public function down(): void
    {
        // Re-import the route after rolling back.
        DB::table('route_points')->where('line', '!=', 1)->delete();
        Schema::table('route_points', function (Blueprint $table) {
            $table->dropUnique(['line', 'seq']);
            $table->dropColumn('line');
            $table->unique('seq');
        });
        Schema::table('waiting_indications', fn (Blueprint $table) => $table->dropColumn('line'));
        Schema::table('vehicles', fn (Blueprint $table) => $table->dropColumn(['line', 'anchor_lat', 'anchor_lng']));
    }
};
//12102026 end pat
