<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Vehicle extends Model
{
    protected $fillable = [
        'plate', 'name', 'capacity', 'on_board',
        'lat', 'lng', 'accuracy_m', 'route_pos_m', 'line', 'on_route', 'position_at',
    ];

    protected $casts = [
        'lat' => 'float', 'lng' => 'float', 'accuracy_m' => 'float',
        'route_pos_m' => 'float', 'position_at' => 'datetime',
        'capacity' => 'integer', 'on_board' => 'integer', 'line' => 'integer', 'on_route' => 'boolean',
    ];

    //12102026 start pat Plate Assign
    public static function plateKey(string $plate): string
    {
        return strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $plate));
    }

    /** Find the jeepney with this plate (ignoring case, spaces and dashes) or create it with the default capacity. */
    public static function findOrCreateByPlate(string $plate): self
    {
        $display = strtoupper(trim(preg_replace('/\s+/', ' ', $plate)));
        $key = self::plateKey($display);
        foreach (static::all(['id', 'plate']) as $v) {
            if (self::plateKey($v->plate) === $key) {
                return static::findOrFail($v->id);
            }
        }
        return static::create(['plate' => $display])->fresh();
    }
    //12102026 end pat

    /** Remaining capacity c_rem = capacity - passengers on board. */
    public function remaining(): int
    {
        return max(0, $this->capacity - $this->on_board);
    }
}
