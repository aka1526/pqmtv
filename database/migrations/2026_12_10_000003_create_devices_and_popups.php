<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // TV boxes / browsers that open /display. They register themselves on the first poll.
        Schema::create('devices', function (Blueprint $table) {
            $table->id();
            $table->string('uid', 64)->unique();          // ANDROID_ID from the TV app, or a browser-generated id
            $table->string('name', 100)->nullable();      // nickname set by the admin
            $table->string('ip', 45)->nullable();
            $table->string('model', 150)->nullable();
            $table->string('screen', 30)->nullable();     // e.g. 1920x1080
            $table->unsignedBigInteger('current_slide_id')->nullable();
            $table->string('command', 20)->nullable();    // reload | identify (delivered once on next poll)
            $table->timestamp('last_seen_at')->nullable();
            $table->timestamps();
        });

        // null = show on every device; otherwise JSON array of device ids
        Schema::table('slides', function (Blueprint $table) {
            $table->json('device_ids')->nullable()->after('sort_order');
        });

        // Urgent / instant messages pushed over the playlist
        Schema::create('popups', function (Blueprint $table) {
            $table->id();
            $table->string('style', 12)->default('center');            // fullscreen | center | banner
            $table->text('message')->nullable();
            $table->string('text_color', 9)->default('#FFFFFF');
            $table->string('bg_color', 9)->default('#B91C1C');
            $table->unsignedSmallInteger('font_size')->default(90);    // px on the 1920x1080 stage
            $table->string('image')->nullable();
            $table->boolean('chime')->default(true);                   // short sound when it appears
            $table->dateTime('starts_at');
            $table->dateTime('ends_at')->nullable();                   // null = until stopped
            $table->json('device_ids')->nullable();                    // null = all devices
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('popups');
        Schema::table('slides', fn (Blueprint $t) => $t->dropColumn('device_ids'));
        Schema::dropIfExists('devices');
    }
};
