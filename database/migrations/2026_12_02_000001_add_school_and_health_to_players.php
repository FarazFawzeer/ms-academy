<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Client (2 Dec 2026): the student sheet has School and Health info (asthma, wheezing...).
 * Live without a terminal: the same columns are added by database/sql/2026_12_fresh_start.sql.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('players', function (Blueprint $t) {
            if (!Schema::hasColumn('players', 'school')) {
                $t->string('school', 120)->nullable()->after('guardian_phone');
            }
            if (!Schema::hasColumn('players', 'health_notes')) {
                $t->string('health_notes', 500)->nullable()->after('school');
            }
        });
    }

    public function down(): void
    {
        Schema::table('players', function (Blueprint $t) {
            $t->dropColumn(['school', 'health_notes']);
        });
    }
};
