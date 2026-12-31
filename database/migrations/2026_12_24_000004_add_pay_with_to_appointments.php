<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // How the client said they would pay; payment_method records how they did.
        Schema::table('appointments', fn (Blueprint $t) => $t->string('pay_with', 10)->nullable());
    }

    public function down(): void
    {
        Schema::table('appointments', fn (Blueprint $t) => $t->dropColumn('pay_with'));
    }
};
