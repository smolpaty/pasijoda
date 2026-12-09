<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('waiting_indications', function (Blueprint $table) {
            $table->timestamp('closed_at')->nullable()->after('last_seen_at');
            $table->string('closed_reason', 16)->nullable()->after('closed_at');
        });
        // Rows closed before this migration: use their last update as the closing time.
        DB::table('waiting_indications')->where('status', '!=', 'active')
            ->update(['closed_at' => DB::raw('updated_at'), 'closed_reason' => DB::raw('status')]);
    }

    public function down(): void
    {
        Schema::table('waiting_indications', function (Blueprint $table) {
            $table->dropColumn(['closed_at', 'closed_reason']);
        });
    }
};
