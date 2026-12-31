<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Bookings made in Google Calendar or Square Appointments, copied so their times stay blocked.
        Schema::create('outside_bookings', function (Blueprint $t) {
            $t->id();
            $t->string('source', 10);
            $t->string('external_id', 191);
            $t->text('title')->nullable();
            $t->dateTime('starts_at');
            $t->dateTime('ends_at')->index();
            $t->timestamps();
            $t->unique(['source', 'external_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('outside_bookings');
    }
};
