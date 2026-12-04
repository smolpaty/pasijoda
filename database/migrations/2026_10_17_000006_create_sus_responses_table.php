<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sus_responses', function (Blueprint $table) {
            $table->id();
            $table->string('respondent_type', 16)->index(); // passenger | driver
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->json('answers');                        // ten ratings, 1-5
            $table->decimal('score', 5, 2);                 // equation 9
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sus_responses');
    }
};
