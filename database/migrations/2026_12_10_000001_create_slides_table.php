<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('slides', function (Blueprint $table) {
            $table->id();
            $table->string('name')->nullable();            // internal label shown in the admin list

            // Text
            $table->text('title');                          // main welcome message
            $table->text('subtitle')->nullable();
            $table->string('title_color', 9)->default('#FFFFFF');
            $table->string('subtitle_color', 9)->default('#FDE68A');
            $table->unsignedSmallInteger('title_size')->default(120);    // px on a 1920x1080 stage
            $table->unsignedSmallInteger('subtitle_size')->default(56);
            $table->string('font', 30)->default('Kanit');
            $table->string('text_align', 10)->default('center');         // left|center|right
            $table->string('v_align', 10)->default('center');            // top|center|bottom
            $table->boolean('text_shadow')->default(true);
            $table->string('animation', 20)->default('fade-up');         // none|fade-up|zoom|slide

            // Background
            $table->string('bg_color', 9)->default('#1E3A8A');
            $table->string('bg_color2', 9)->nullable();                  // gradient end colour
            $table->string('bg_image')->nullable();
            $table->string('bg_fit', 10)->default('cover');              // cover|contain
            $table->unsignedTinyInteger('bg_overlay')->default(30);      // 0-90 % darkening
            $table->string('bg_video')->nullable();                      // mp4/webm, drawn over bg_image
            $table->boolean('video_sound')->default(false);              // play the video's own audio
            $table->boolean('wait_video')->default(true);                // stay until the video ends

            // Foreground picture (logo, photo of the guest, ...)
            $table->string('image')->nullable();
            $table->string('image_position', 10)->default('top');        // top|bottom|left|right
            $table->unsignedSmallInteger('image_size')->default(320);    // px on a 1920x1080 stage

            // Schedule (all optional: empty = always)
            $table->dateTime('start_at')->nullable();
            $table->dateTime('end_at')->nullable();
            $table->string('days', 20)->nullable();                     // ISO weekdays "1,2,3" (1=Mon); null = every day
            $table->time('time_from')->nullable();                       // daily window, may cross midnight
            $table->time('time_to')->nullable();

            // Playlist
            $table->unsignedSmallInteger('duration')->default(10);       // seconds
            $table->boolean('is_active')->default(true);
            $table->integer('sort_order')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('slides');
    }
};
