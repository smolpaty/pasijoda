<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // The established route: ordered points p0..pn with cumulative
        // distance L (m), computed once with the haversine formula.
        Schema::create('route_points', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('seq')->unique();
            $table->decimal('lat', 10, 7);
            $table->decimal('lng', 10, 7);
            $table->decimal('cum_m', 10, 2)->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('route_points');
    }
};
