<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Other payment links and fees for a session, by weekday and client type.
        Schema::table('booking_services', fn (Blueprint $t) => $t->json('links')->nullable());
        Schema::table('appointments', function (Blueprint $t) {
            $t->unsignedBigInteger('booking_service_id')->nullable();
            $t->string('tier', 30)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('booking_services', fn (Blueprint $t) => $t->dropColumn('links'));
        Schema::table('appointments', fn (Blueprint $t) => $t->dropColumn(['booking_service_id', 'tier']));
    }
};
