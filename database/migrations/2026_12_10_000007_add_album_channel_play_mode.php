<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('slides', function (Blueprint $table) {
            $table->string('kind', 10)->default('welcome');              // welcome | album (pictures / videos in zone A)
            $table->unsignedTinyInteger('channel')->nullable();          // remote number key 1-9
        });
        Schema::table('devices', function (Blueprint $table) {
            $table->string('play_mode', 10)->default('loop');            // loop | shuffle | fixed
            $table->unsignedTinyInteger('play_channel')->nullable();     // channel shown when play_mode = fixed
            $table->unsignedBigInteger('storage_free')->nullable();      // bytes, reported by the TV app
            $table->unsignedBigInteger('storage_total')->nullable();
            $table->unsignedBigInteger('cache_bytes')->nullable();       // pictures / videos / songs kept on the box
        });
    }

    public function down(): void
    {
        Schema::table('slides', fn (Blueprint $table) => $table->dropColumn(['kind', 'channel']));
        Schema::table('devices', fn (Blueprint $table) => $table->dropColumn(['play_mode', 'play_channel', 'storage_free', 'storage_total', 'cache_bytes']));
    }
};
