<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Driver approval: a self-registered driver stays unapproved until the admin approves the account and jeepney.
// Existing accounts default to approved, so nobody is locked out by this migration. Safe to run again.
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('users', 'approved')) {
            Schema::table('users', function (Blueprint $t) {
                $t->boolean('approved')->default(true)->after('vehicle_id');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('users', 'approved')) {
            Schema::table('users', fn (Blueprint $t) => $t->dropColumn('approved'));
        }
    }
};
