<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('slides', function (Blueprint $table) {
            // full | main-side | side-main | half | three | main-two  (zone A = the welcome message)
            $table->string('layout', 12)->default('full')->after('animation');
            // extra zones B and C: [{type: media|web, url, fit, bg, seconds, sound, items: [{path, kind}]}]
            $table->json('zones')->nullable()->after('layout');
            // any | landscape | portrait — which screens may show this slide
            $table->string('orientation', 10)->default('any')->after('zones');
        });

        Schema::table('devices', function (Blueprint $table) {
            // null = use the default from screen settings; landscape | portrait | portrait-ccw
            $table->string('orientation', 14)->nullable()->after('screen');
        });
    }

    public function down(): void
    {
        Schema::table('slides', fn (Blueprint $t) => $t->dropColumn(['layout', 'zones', 'orientation']));
        Schema::table('devices', fn (Blueprint $t) => $t->dropColumn('orientation'));
    }
};
