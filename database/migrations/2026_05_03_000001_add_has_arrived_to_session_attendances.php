<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('session_attendances', function (Blueprint $table) {
            // true = player has physically arrived at the venue
            // false = registered for the session but not yet arrived
            $table->boolean('has_arrived')->default(false)->after('checked_in_at');
        });
    }

    public function down(): void
    {
        Schema::table('session_attendances', function (Blueprint $table) {
            $table->dropColumn('has_arrived');
        });
    }
};
