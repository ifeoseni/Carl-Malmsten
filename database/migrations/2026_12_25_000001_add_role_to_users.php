<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // The default is the narrowest useful level, so an account made carelessly cannot do everything.
        Schema::table('users', fn (Blueprint $t) => $t->string('role', 12)->default('bookings'));

        // Everyone who could sign in before this had full access.
        DB::table('users')->update(['role' => 'owner']);
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn('role'));
    }
};
