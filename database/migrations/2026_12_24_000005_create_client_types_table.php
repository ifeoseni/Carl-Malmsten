<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Regular, VIP and any others the owner adds. The first by order is what new clients get.
        Schema::create('client_types', function (Blueprint $t) {
            $t->id();
            $t->string('name', 30)->unique();
            $t->unsignedInteger('price_cents')->nullable();
            $t->string('payment_link', 500)->nullable();
            $t->string('note', 200)->nullable();
            $t->integer('order')->default(0);
            $t->timestamps();
        });

        foreach (['Regular', 'VIP'] as $order => $name) {
            DB::table('client_types')->insert(['name' => $name, 'order' => $order, 'created_at' => now(), 'updated_at' => now()]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('client_types');
    }
};
