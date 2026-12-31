<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('booking_services', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->unsignedSmallInteger('minutes');
            $table->unsignedInteger('price_cents')->nullable();
            $table->string('payment_link', 500)->nullable();
            $table->boolean('is_active')->default(true);
            $table->integer('order')->default(0);
            $table->timestamps();
        });

        Schema::create('availability_hours', function (Blueprint $table) {
            $table->id();
            $table->unsignedTinyInteger('weekday'); // 0 = Sunday
            $table->string('opens', 5);
            $table->string('closes', 5);
        });

        Schema::create('blocked_periods', function (Blueprint $table) {
            $table->id();
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
            $table->string('note')->nullable();
        });

        // Deliberately minimal: who and when, and whether it is paid. Never a reason for the visit.
        Schema::create('appointments', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 12)->unique();
            $table->string('token', 40);
            $table->string('service_name');
            $table->unsignedSmallInteger('minutes');
            $table->unsignedInteger('price_cents')->nullable();
            $table->string('payment_link', 500)->nullable();
            $table->text('name');
            $table->text('email')->nullable();
            $table->text('phone')->nullable();
            $table->dateTime('starts_at')->index();
            $table->dateTime('ends_at');
            $table->string('status', 12)->default('booked');
            $table->string('payment_status', 12)->default('unpaid');
            $table->string('payment_method', 12)->nullable();
            $table->unsignedInteger('paid_cents')->nullable();
            $table->dateTime('paid_at')->nullable();
            $table->string('receipt_url', 500)->nullable();
            $table->string('square_order_id')->nullable()->index();
            $table->string('square_payment_id')->nullable()->index();
            $table->string('google_event_id')->nullable();
            $table->dateTime('reminded_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['appointments', 'blocked_periods', 'availability_hours', 'booking_services'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
