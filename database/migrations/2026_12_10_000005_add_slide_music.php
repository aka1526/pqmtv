<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('slides', function (Blueprint $table) {
            // global = the screen-wide background music | own = this slide's MP3 | off = silence
            $table->string('music_mode', 8)->default('global')->after('wait_video');
            $table->string('music')->nullable()->after('music_mode');
            $table->string('music_name')->nullable()->after('music');
            $table->unsignedTinyInteger('music_volume')->default(80)->after('music_name');
            $table->boolean('wait_music')->default(false)->after('music_volume');
        });
    }

    public function down(): void
    {
        Schema::table('slides', fn (Blueprint $t) => $t->dropColumn(['music_mode', 'music', 'music_name', 'music_volume', 'wait_music']));
    }
};
