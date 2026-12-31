<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('appointment_payments', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('appointment_id')->index();
            $t->string('method', 12);
            // Square's payment number. Unique, so one payment can never be counted twice.
            $t->string('external_id')->nullable()->unique();
            $t->unsignedInteger('amount_cents');
            $t->unsignedInteger('refunded_cents')->default(0);
            $t->string('receipt_url', 500)->nullable();
            $t->dateTime('paid_at');
            $t->dateTime('voided_at')->nullable();
            $t->timestamps();
        });

        // Payments already noted on appointments become the first lines of the record.
        foreach (DB::table('appointments')->whereIn('payment_status', ['paid', 'refunded'])->get() as $a) {
            $amount = (int) ($a->paid_cents ?? $a->price_cents ?? 0);
            DB::table('appointment_payments')->insert([
                'appointment_id' => $a->id, 'method' => $a->payment_method ?? 'cash', 'external_id' => $a->square_payment_id,
                'amount_cents' => $amount, 'refunded_cents' => $a->payment_status === 'refunded' ? $amount : 0,
                'receipt_url' => $a->receipt_url, 'paid_at' => $a->paid_at ?? $a->updated_at, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('appointment_payments');
    }
};
