<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('appointments', fn (Blueprint $t) => $t->dateTime('calendar_starts_at')->nullable());
        // Entries made before this column existed were written at the appointment's own time.
        DB::table('appointments')->whereNotNull('google_event_id')->update(['calendar_starts_at' => DB::raw('starts_at')]);
    }

    public function down(): void
    {
        Schema::table('appointments', fn (Blueprint $t) => $t->dropColumn('calendar_starts_at'));
    }
};
