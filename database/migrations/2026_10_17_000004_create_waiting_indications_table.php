<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // One row = one waiting passenger at the passenger's own pickup location.
        Schema::create('waiting_indications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('guest_token', 64)->nullable()->index();
            $table->decimal('lat', 10, 7);
            $table->decimal('lng', 10, 7);
            $table->float('accuracy_m')->nullable();
            $table->decimal('route_pos_m', 10, 2);   // s(w), equation 3
            $table->decimal('off_route_m', 8, 2);    // distance from the route
            // active | cancelled | picked_up | expired
            $table->string('status', 16)->default('active')->index();
            $table->unsignedBigInteger('vehicle_id')->nullable();
            $table->timestamp('client_time')->nullable();
            $table->timestamp('last_seen_at')->nullable()->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('waiting_indications');
    }
};
