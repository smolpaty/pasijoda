<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** One SUS response per browser (device_token) and a way for the admin to leave a response out of the means (excluded). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sus_responses', function (Blueprint $t) {
            $t->string('device_token', 64)->nullable()->index();
            $t->boolean('excluded')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('sus_responses', function (Blueprint $t) {
            $t->dropIndex(['device_token']);
            $t->dropColumn(['device_token', 'excluded']);
        });
    }
};
