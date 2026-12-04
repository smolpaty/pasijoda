<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vehicles', function (Blueprint $table) {
            $table->id();
            $table->string('plate')->unique();
            $table->string('name')->nullable();
            $table->unsignedSmallInteger('capacity')->default(18);
            // Number of passengers on board, entered by the jeepney driver.
            $table->unsignedSmallInteger('on_board')->default(0);
            // Latest synchronized position.
            $table->decimal('lat', 10, 7)->nullable();
            $table->decimal('lng', 10, 7)->nullable();
            $table->float('accuracy_m')->nullable();
            $table->decimal('route_pos_m', 10, 2)->nullable();
            $table->timestamp('position_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vehicles');
    }
};
