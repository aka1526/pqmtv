<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Per-slide news ticker: use the screen-wide ticker (global), its own text/colours (own), or none (off). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('slides', function (Blueprint $table) {
            $table->string('ticker_mode', 8)->default('global');
            $table->text('ticker_text')->nullable();
            $table->string('ticker_color', 7)->default('#FFFFFF');
            $table->string('ticker_bg', 7)->default('#B91C1C');
            $table->string('ticker_speed', 8)->default('medium');
            $table->string('ticker_position', 8)->default('bottom');
        });
    }

    public function down(): void
    {
        Schema::table('slides', fn (Blueprint $t) => $t->dropColumn(['ticker_mode', 'ticker_text', 'ticker_color', 'ticker_bg', 'ticker_speed', 'ticker_position']));
    }
};
