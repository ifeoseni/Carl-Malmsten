<?php

use App\Models\Appointment;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Emails are stored encrypted, so finding a client used to mean decrypting every appointment.
        Schema::table('appointments', fn (Blueprint $t) => $t->string('email_hash', 64)->nullable()->index());

        foreach (Appointment::whereNotNull('email')->lazyById(200) as $a) {
            DB::table('appointments')->where('id', $a->id)->update(['email_hash' => Appointment::emailHash($a->email)]);
        }
    }

    public function down(): void
    {
        Schema::table('appointments', function (Blueprint $t) {
            $t->dropIndex(['email_hash']);
            $t->dropColumn('email_hash');
        });
    }
};
