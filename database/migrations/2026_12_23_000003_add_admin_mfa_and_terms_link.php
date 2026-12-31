<?php

use App\Models\MenuItem;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->text('two_factor_secret')->nullable();
            $table->text('two_factor_recovery')->nullable();
            $table->timestamp('two_factor_confirmed_at')->nullable();
            $table->unsignedBigInteger('two_factor_step')->default(0);
        });

        $terms = MenuItem::where('location', 'footer')->where('label', 'like', 'Terms%')->first()
            ?? new MenuItem(['location' => 'footer', 'order' => 7]);

        if (in_array($terms->url, [null, '#'], true)) {
            $terms->fill(['label' => 'Terms of Use', 'url' => '/terms', 'is_active' => true])->save();
        }
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['two_factor_secret', 'two_factor_recovery', 'two_factor_confirmed_at', 'two_factor_step']);
        });
    }
};
