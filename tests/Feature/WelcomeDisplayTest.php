<?php

namespace Tests\Feature;

use App\Models\Device;
use App\Models\Popup;
use App\Models\Setting;
use App\Models\Slide;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class WelcomeDisplayTest extends TestCase
{
    use RefreshDatabase;

    private array $created = [];

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.admin_password' => 'secret']);
    }

    protected function tearDown(): void
    {
        foreach ($this->created as $path) {
            @unlink(public_path($path));
        }
        parent::tearDown();
    }

    private function admin(): static
    {
        return $this->withSession(['admin_ok' => true]);
    }

    private function validPayload(array $overrides = []): array
    {
        return array_merge([
            'title' => "ยินดีต้อนรับ\nคุณสมชาย",
            'subtitle' => 'Welcome',
            'title_color' => '#FFFFFF', 'subtitle_color' => '#FDE68A',
            'title_size' => 120, 'subtitle_size' => 56, 'font' => 'Kanit',
            'text_align' => 'center', 'v_align' => 'center', 'text_shadow' => 1, 'animation' => 'fade-up',
            'bg_color' => '#1E3A8A', 'use_gradient' => 1, 'bg_color2' => '#7C3AED', 'bg_fit' => 'cover', 'bg_overlay' => 30,
            'image_position' => 'top', 'image_size' => 320,
            'duration' => 10, 'sort_order' => 1, 'is_active' => 1, 'wait_video' => 1,
            'layout' => 'full', 'orientation' => 'any',
        ], $overrides);
    }

    public function test_admin_pages_require_login(): void
    {
        $this->get('/admin')->assertRedirect('/login');
        $slide = Slide::create(array_merge($this->validPayload(), ['bg_color2' => null]));
        $this->post("/admin/slides/{$slide->id}/orientation", ['orientation' => 'portrait'])->assertRedirect('/login');
        $this->assertNotSame('portrait', $slide->fresh()->orientation);
        $this->post('/login', ['password' => 'wrong'])->assertSessionHasErrors('password');
        $this->post('/login', ['password' => 'secret'])->assertRedirect('/admin');
        $this->get('/admin')->assertOk();
    }

    public function test_display_page_is_public(): void
    {
        $this->get('/display')->assertOk()->assertSee('welcome-render.js', false);
        $this->getJson('/api/display')->assertOk()->assertJsonStructure(['version', 'slides', 'music', 'screen']);
    }

    public function test_create_slide_with_images_and_video_shows_on_display(): void
    {
        $this->admin()->post('/admin/slides', $this->validPayload([
            'bg_image_file' => UploadedFile::fake()->image('bg.jpg', 4000, 2250),
            'image_file' => UploadedFile::fake()->image('logo.png', 400, 400),
            'bg_video_file' => UploadedFile::fake()->create('clip.mp4', 500, 'video/mp4'),
            'video_sound' => 1,
        ]))->assertRedirectContains('/admin/slides/')->assertSessionHasNoErrors();

        $slide = Slide::firstOrFail();
        $this->created = [$slide->bg_image, $slide->image, $slide->bg_video];
        $this->assertFileExists(public_path($slide->bg_image));
        $this->assertFileExists(public_path($slide->bg_video));
        // 4000px wide background is shrunk to the 3840px limit
        $this->assertSame(3840, getimagesize(public_path($slide->bg_image))[0]);

        $json = $this->getJson('/api/display')->assertOk()->json();
        $this->assertCount(1, $json['slides']);
        $s = $json['slides'][0];
        $this->assertSame("ยินดีต้อนรับ\nคุณสมชาย", $s['title']);
        $this->assertSame('#7C3AED', $s['bg_color2']);
        $this->assertStringStartsWith('/uploads/slides/', $s['bg_image']);
        $this->assertStringStartsWith('/uploads/slides/', $s['bg_video']);
        $this->assertTrue($s['video_sound']);

        // admin list + edit render
        $this->admin()->get('/admin')->assertOk()->assertSee('กำลังแสดง');
        $this->admin()->get("/admin/slides/{$slide->id}/edit")->assertOk();

        // delete removes files
        $this->admin()->delete("/admin/slides/{$slide->id}")->assertRedirect('/admin');
        $this->assertFileDoesNotExist(public_path($this->created[0]));
    }

    public function test_validation_rejects_bad_input(): void
    {
        $this->admin()->post('/admin/slides', $this->validPayload([
            'title' => str_repeat('x', 501), 'title_color' => 'red', 'bg_video_file' => UploadedFile::fake()->create('x.exe', 10),
        ]))->assertSessionHasErrors(['title', 'title_color', 'bg_video_file']);
        $this->assertSame(0, Slide::count());
    }

    public function test_welcome_title_is_optional(): void
    {
        $this->admin()->post('/admin/slides', $this->validPayload(['title' => '', 'subtitle' => 'คุณสมชาย']))
            ->assertSessionHasNoErrors();
        $slide = Slide::sole();
        $this->assertSame('', $slide->title);
        $this->assertSame('คุณสมชาย', $slide->label());
        $this->assertSame('', $this->getJson('/api/display')->json('slides.0.title'));
    }

    public function test_hidden_and_out_of_schedule_slides_are_not_displayed(): void
    {
        Carbon::setTestNow('2026-12-10 10:00:00'); // Thursday (ISO 4)
        $base = $this->validPayload();
        $make = fn (array $o) => Slide::create(array_merge($base, ['bg_color2' => null], $o));

        $make(['title' => 'always']);
        $make(['title' => 'hidden', 'is_active' => false]);
        $make(['title' => 'ended', 'end_at' => '2026-12-09 23:00:00']);
        $make(['title' => 'future', 'start_at' => '2026-12-11 08:00:00']);
        $make(['title' => 'weekend', 'days' => '6,7']);
        $make(['title' => 'thursday', 'days' => '4']);
        $make(['title' => 'morning', 'time_from' => '08:00:00', 'time_to' => '11:00:59']);
        $make(['title' => 'evening', 'time_from' => '18:00:00', 'time_to' => '22:00:59']);
        $make(['title' => 'overnight', 'time_from' => '22:00:00', 'time_to' => '02:00:59']);

        $titles = collect($this->getJson('/api/display')->json('slides'))->pluck('title')->all();
        $this->assertSame(['always', 'thursday', 'morning'], $titles);

        Carbon::setTestNow('2026-12-10 23:30:00');
        $titles = collect($this->getJson('/api/display')->json('slides'))->pluck('title')->all();
        $this->assertSame(['always', 'thursday', 'overnight'], $titles);
        Carbon::setTestNow();
    }

    public function test_schedule_form_fields_are_saved(): void
    {
        $this->admin()->post('/admin/slides', $this->validPayload([
            'start_at' => '2026-12-12T09:00', 'end_at' => '2026-12-12T17:00',
            'days' => [1, 5], 'time_from' => '09:00', 'time_to' => '17:00',
        ]))->assertSessionHasNoErrors();

        $slide = Slide::firstOrFail();
        $this->assertSame('1,5', $slide->days);
        $this->assertSame('17:00:59', $slide->time_to);
        $this->assertSame('2026-12-12 09:00', $slide->start_at->format('Y-m-d H:i'));

        $this->admin()->post('/admin/slides', $this->validPayload([
            'start_at' => '2026-12-12T09:00', 'end_at' => '2026-12-11T09:00',
        ]))->assertSessionHasErrors('end_at');
    }

    public function test_settings_music_ticker_and_clock(): void
    {
        $this->admin()->put('/admin/settings', [
            'music_files' => [
                UploadedFile::fake()->create('zz test song.mp3', 300, 'audio/mpeg'),
                UploadedFile::fake()->create('zz test เพลงสอง.mp3', 300, 'audio/mpeg'),
            ],
            'music_volume' => 40, 'music_enabled' => 1, 'music_shuffle' => 1,
            'ticker_enabled' => 1, 'ticker_text' => "ข่าว 1\n\nข่าว 2\nข่าว 3\nข่าว 4",
            'ticker_color' => '#FFFFFF', 'ticker_bg' => '#B91C1C', 'ticker_speed' => 'fast', 'ticker_position' => 'top',
            'clock_enabled' => 1, 'clock_show_date' => 1,
            'orientation' => 'landscape', 'standby_mode' => 'coming_soon', 'standby_title' => 'Coming Soon',
            'standby_subtitle' => 'เร็ว ๆ นี้', 'standby_title_color' => '#FFFFFF', 'standby_bg_color' => '#0F172A',
            'standby_show_clock' => 1, 'standby_show_next' => 1,
        ])->assertRedirect('/admin/settings')->assertSessionHasNoErrors();
        $this->created = array_merge($this->created, Setting::musicPlaylist());
        $this->assertSame(['uploads/music/zz test song.mp3', 'uploads/music/zz test เพลงสอง.mp3'], Setting::musicPlaylist());

        $json = $this->getJson('/api/display')->json();
        $this->assertTrue($json['music']['enabled']);
        $this->assertTrue($json['music']['shuffle']);
        $this->assertSame(40, $json['music']['volume']);
        $this->assertSame('/uploads/music/zz%20test%20song.mp3', $json['music']['tracks'][0]['url']);
        $this->assertSame('zz test เพลงสอง', $json['music']['tracks'][1]['name']);
        $this->assertSame(['ข่าว 1', 'ข่าว 2', 'ข่าว 3'], $json['screen']['ticker']['messages']);
        $this->assertSame(260, $json['screen']['ticker']['speed']);
        $this->assertTrue($json['screen']['clock']['enabled']);

        $this->admin()->get('/admin/settings')->assertOk()->assertSee('zz test song')->assertSee('คลังเพลง');

        // re-order, untick one, delete the other's file; a file copied into the folder shows up in the library
        $dropped = public_path('uploads/music/zz test dropped.mp3');
        file_put_contents($dropped, 'x');
        $this->created[] = 'uploads/music/zz test dropped.mp3';
        $base = ['music_volume' => 40, 'ticker_color' => '#FFFFFF', 'ticker_bg' => '#B91C1C', 'ticker_speed' => 'fast',
            'ticker_position' => 'top', 'orientation' => 'landscape', 'standby_mode' => 'coming_soon',
            'standby_title_color' => '#FFFFFF', 'standby_bg_color' => '#0F172A'];
        $this->admin()->put('/admin/settings', $base + [
            'music_playlist' => ['uploads/music/zz test dropped.mp3', 'uploads/music/zz test song.mp3', '../../.env'],
            'music_delete' => ['uploads/music/zz test เพลงสอง.mp3', '../.env'],
        ])->assertSessionHasNoErrors();
        $this->assertSame(['uploads/music/zz test dropped.mp3', 'uploads/music/zz test song.mp3'], Setting::musicPlaylist());
        $this->assertFileDoesNotExist(public_path('uploads/music/zz test เพลงสอง.mp3'));
        $this->assertFileExists(base_path('.env'));
    }

    public function test_toggle_and_duplicate(): void
    {
        $slide = Slide::create(array_merge($this->validPayload(), ['bg_color2' => null]));
        $this->admin()->post("/admin/slides/{$slide->id}/toggle")->assertRedirect();
        $this->assertFalse($slide->fresh()->is_active);
        $this->admin()->post("/admin/slides/{$slide->id}/duplicate")->assertRedirect();
        $this->assertSame(2, Slide::count());
    }

    public function test_device_registers_on_poll_and_receives_one_shot_command(): void
    {
        $this->getJson('/api/display?device=tv-abc123&model=Xiaomi%20MiBox&screen=3840x2160&showing=')->assertOk();
        $device = Device::where('uid', 'tv-abc123')->firstOrFail();
        $this->assertSame('Xiaomi MiBox', $device->model);
        $this->assertSame('3840x2160', $device->screen);
        $this->assertTrue($device->isOnline());

        // anonymous / malformed ids are not registered
        $this->getJson('/api/display?device=<bad>')->assertOk();
        $this->assertSame(1, Device::count());

        $this->admin()->put("/admin/devices/{$device->id}", ['name' => 'ทีวีล็อบบี้'])->assertRedirect();
        $this->admin()->post("/admin/devices/{$device->id}/command", ['command' => 'identify'])->assertRedirect();

        $cmd = $this->getJson('/api/display?device=tv-abc123')->json('command');
        $this->assertSame(['name' => 'identify', 'label' => 'ทีวีล็อบบี้', 'ip' => '127.0.0.1'], $cmd);
        $this->assertNull($this->getJson('/api/display?device=tv-abc123')->json('command'));

        $this->admin()->get('/admin/devices')->assertOk()->assertSee('ทีวีล็อบบี้');
        $this->admin()->getJson('/admin/devices/status')->assertOk()->assertJsonPath('0.online', true);
    }

    public function test_open_display_previews_a_device_or_one_slide_read_only(): void
    {
        $lobby = Device::create(['uid' => 'tv-lobby', 'name' => 'lobby', 'command' => 'identify']);
        $hall = Device::create(['uid' => 'tv-hall', 'name' => 'hall']);
        $base = array_merge($this->validPayload(), ['bg_color2' => null]);
        Slide::create(array_merge($base, ['title' => 'lobby only', 'device_ids' => [$lobby->id]]));
        Slide::create(array_merge($base, ['title' => 'everyone']));
        $hidden = Slide::create(array_merge($base, ['title' => 'secret', 'is_active' => false]));

        // device preview: same playlist as the device, no new device row, command left for the real TV
        $r = $this->getJson('/api/display?preview='.$lobby->id)->assertOk();
        $this->assertSame(['lobby only', 'everyone'], collect($r->json('slides'))->pluck('title')->all());
        $this->assertSame('lobby', $r->json('preview'));
        $this->assertNull($r->json('command'));
        $this->assertSame('identify', $lobby->fresh()->command);
        $this->assertSame(2, Device::count());
        $this->assertSame(['everyone'], collect($this->getJson('/api/display?preview='.$hall->id)->json('slides'))->pluck('title')->all());

        // single-slide preview shows even a hidden slide, but only to an admin
        $this->assertSame(['secret'], collect($this->admin()->getJson('/api/display?slide='.$hidden->id)->json('slides'))->pluck('title')->all());
        config(['app.admin_password' => 'pw']);
        $this->flushSession();
        $this->assertSame([], $this->getJson('/api/display?slide='.$hidden->id)->json('slides'));

        $this->admin()->get('/admin/devices')->assertSee('/display?preview='.$lobby->id, false);
        $this->admin()->get('/admin')->assertSee('/display?slide='.$hidden->id, false);
    }

    public function test_album_accepts_any_real_mp4_but_rejects_disguised_files(): void
    {
        $real = function (string $name, string $bytes) {
            $path = tempnam(sys_get_temp_dir(), 'up');
            file_put_contents($path, $bytes);

            return new UploadedFile($path, $name, null, null, true);
        };
        // MP4s whose brand makes the server read them as video/3gpp or video/quicktime (camera / phone / x264 tools)
        $box = fn (string $type, string $brand) => pack('N', 24).$type.$brand.pack('N', 0).'isommp42'.str_repeat("\0", 64);
        $this->admin()->post('/admin/slides', $this->validPayload([
            'kind' => 'album', 'title' => '', 'channel' => 3,
            'zone_files' => [2 => [$real('File_1_x264.mp4', $box('ftyp', '3gp4')), $real('qt.mp4', $box('ftyp', 'qt  '))]],
        ]))->assertSessionHasNoErrors();
        $items = Slide::where('channel', 3)->firstOrFail()->zones[Slide::ALBUM_ZONE]['items'];
        $this->assertSame(['video', 'video'], array_column($items, 'kind'));
        $this->assertStringEndsWith('.mp4', $items[0]['path']);

        // a script or text renamed to .mp4 / .jpg is still refused, with the file name in the message
        $this->admin()->post('/admin/slides', $this->validPayload([
            'kind' => 'album', 'title' => '', 'channel' => 4,
            'zone_files' => [2 => [$real('evil.mp4', '<?php echo 1; ?>'), $real('fake.jpg', 'hello')]],
        ]))->assertSessionHasErrors(['zone_files.2.0', 'zone_files.2.1']);
        $this->assertStringContainsString('evil.mp4', session('errors')->first('zone_files.2.0'));
        $this->assertNull(Slide::where('channel', 4)->first());
    }

    public function test_album_slide_channel_play_mode_storage_and_clear(): void
    {
        // an album needs at least one file; the title is optional
        $this->admin()->post('/admin/slides', $this->validPayload(['kind' => 'album', 'title' => '']))
            ->assertSessionHasErrors('zone_files');
        $this->admin()->post('/admin/slides', $this->validPayload([
            'kind' => 'album', 'title' => '', 'channel' => 2,
            'zones' => [2 => ['seconds' => 5, 'fit' => 'contain']],
            'zone_files' => [2 => [UploadedFile::fake()->image('a.jpg', 800, 600), UploadedFile::fake()->create('โรงงาน clip.mp4', 300, 'video/mp4')]],
        ]))->assertSessionHasNoErrors();
        $this->admin()->post('/admin/slides', $this->validPayload(['title' => 'hello', 'channel' => 1]))->assertSessionHasNoErrors();
        $this->admin()->post('/admin/slides', $this->validPayload(['title' => 'bad', 'channel' => 12]))->assertSessionHasErrors('channel');

        $album = Slide::where('kind', 'album')->firstOrFail();
        $this->assertSame('', $album->title);
        $this->assertSame('อัลบั้ม 2 ไฟล์', $album->label());
        $this->assertSame('โรงงาน clip.mp4', $album->zones[Slide::ALBUM_ZONE]['items'][1]['name']);
        $this->admin()->get("/admin/slides/{$album->id}/edit")->assertSee('<div class="fn">โรงงาน clip.mp4</div>', false);

        $r = $this->getJson('/api/display?device=tv-box1&free=3221225472&total=8589934592&cache=125829120')->assertOk();
        $a = collect($r->json('slides'))->firstWhere('kind', 'album');
        $this->assertSame(2, $a['channel']);
        $this->assertCount(2, $a['album']['items']);
        $this->assertSame('contain', $a['album']['fit']);
        $this->assertSame(5, $a['album']['seconds']);
        $this->assertSame([], $a['zones']); // the album is not an extra zone
        $this->assertSame(['mode' => 'loop', 'channel' => null], $r->json('play'));

        // storage reported by the app shows on the devices page
        $box = Device::where('uid', 'tv-box1')->firstOrFail();
        $this->assertSame('ว่าง 3 GB / 8 GB · ไฟล์ในเครื่อง 120 MB', $box->storageText());
        $this->admin()->get('/admin/devices')->assertSee('ว่าง 3 GB / 8 GB')->assertSee('ค้างช่อง 2: 🖼 อัลบั้มรูป / วิดีโอ');

        // the device's play mode is sent to the TV, and changes the version so the TV re-applies it
        $v1 = $r->json('version');
        $this->admin()->put("/admin/devices/{$box->id}", ['name' => 'box', 'play' => 'fixed:2'])->assertSessionHasNoErrors();
        $r2 = $this->getJson('/api/display?device=tv-box1');
        $this->assertSame(['mode' => 'fixed', 'channel' => 2], $r2->json('play'));
        $this->assertNotSame($v1, $r2->json('version'));
        $this->admin()->put("/admin/devices/{$box->id}", ['play' => 'fixed:0'])->assertSessionHasErrors('play');

        // clear-the-box command reaches the TV once
        $this->admin()->post("/admin/devices/{$box->id}/command", ['command' => 'clear'])->assertSessionHasNoErrors();
        $this->assertSame('clear', $this->getJson('/api/display?device=tv-box1')->json('command.name'));

        // removing a file from the album
        $this->admin()->put("/admin/slides/{$album->id}", $this->validPayload([
            'kind' => 'album', 'title' => '', 'zones' => [2 => ['remove' => [0]]],
        ]))->assertSessionHasNoErrors()->assertRedirect("/admin/slides/{$album->id}/edit");
        $this->assertCount(1, $album->fresh()->zones[Slide::ALBUM_ZONE]['items']);
        $this->admin()->get('/admin')->assertSee('📡 ช่อง 2: 🖼 อัลบั้มรูป / วิดีโอ')->assertSee('อัลบั้ม 1 ไฟล์');
        $this->admin()->get("/admin/slides/{$album->id}/edit")->assertOk()->assertSee('อัลบั้มรูป / วิดีโอ')->assertSee('ช่อง 2: 🖼 อัลบั้มรูป / วิดีโอ</option>', false);

        // a copy keeps the album files but not the channel number; the form lists channels in use
        $this->admin()->post("/admin/slides/{$album->id}/duplicate")->assertRedirect();
        $copy = Slide::latest('id')->first();
        $this->assertNull($copy->channel);
        $this->assertCount(1, $copy->zones[Slide::ALBUM_ZONE]['items']);
        $this->admin()->get("/admin/slides/{$copy->id}/edit")->assertSee('ช่อง 2: 🖼 อัลบั้มรูป / วิดีโอ</option>', false);

        // "create channel N instead" starts a new slide on that channel; editing a slide with a channel offers it
        $this->admin()->get('/admin/slides/create?channel=5')->assertOk()->assertSee('name="channel" id="channelValue" value="5"', false);
        $this->admin()->get("/admin/slides/{$album->id}/edit")->assertSee('ย้ายรายการนี้ไปช่องอื่น');

        // removing every file of an existing album is allowed; the TV then skips it
        $this->admin()->put("/admin/slides/{$copy->id}", $this->validPayload([
            'kind' => 'album', 'title' => '', 'zones' => [2 => ['remove' => [0]]],
        ]))->assertSessionHasNoErrors()->assertSessionHas('status', fn ($m) => str_contains($m, 'ยังไม่มีไฟล์'));
        $this->assertTrue($copy->fresh()->isEmptyAlbum());
        $this->assertNotContains($copy->id, collect($this->getJson('/api/display')->json('slides'))->pluck('id')->all());

        // a named channel shows its name; switching a channel off takes it off the TV (and off the remote)
        $album->update(['name' => 'ภาพกิจกรรม']);
        $this->admin()->get('/admin')->assertSee('📡 ช่อง 2: ภาพกิจกรรม');
        $this->admin()->put("/admin/slides/{$album->id}", $this->validPayload(['kind' => 'album', 'title' => '', 'name' => 'ภาพกิจกรรม', 'channel' => 2, 'is_active' => '0']))
            ->assertSessionHasNoErrors();
        $this->assertFalse($album->fresh()->is_active);
        $this->assertNull(collect($this->getJson('/api/display?device=tv-box1')->json('slides'))->firstWhere('channel', 2));
        $this->admin()->get('/admin')->assertSee('⚫ ปิดอยู่');
        $this->admin()->get("/admin/slides/{$album->id}/edit")->assertSee('value="0" checked', false);
    }

    public function test_slides_can_target_specific_devices(): void
    {
        $lobby = Device::create(['uid' => 'tv-lobby', 'name' => 'lobby']);
        Device::create(['uid' => 'tv-hall', 'name' => 'hall']);

        $this->admin()->post('/admin/slides', $this->validPayload(['title' => 'lobby only', 'target' => 'selected', 'device_ids' => [$lobby->id]]))
            ->assertSessionHasNoErrors();
        $this->admin()->post('/admin/slides', $this->validPayload(['title' => 'everyone', 'target' => 'all']))
            ->assertSessionHasNoErrors();
        $this->admin()->post('/admin/slides', $this->validPayload(['title' => 'bad', 'target' => 'selected']))
            ->assertSessionHasErrors('device_ids');

        $titles = fn ($uid) => collect($this->getJson('/api/display?device='.$uid)->json('slides'))->pluck('title')->all();
        $this->assertSame(['lobby only', 'everyone'], $titles('tv-lobby'));
        $this->assertSame(['everyone'], $titles('tv-hall'));
        $this->assertSame(['everyone'], collect($this->getJson('/api/display')->json('slides'))->pluck('title')->all());

        // the devices page no longer lists each device's slides (that lives on the slide list, filtered by device)
        $this->admin()->get('/admin/devices')->assertOk()->assertDontSee('ข้อความของเครื่องนี้')->assertDontSee('lobby only');

        // slide list filtered by device
        $hall = Device::where('uid', 'tv-hall')->first();
        $this->admin()->get('/admin?device='.$hall->id)->assertOk()->assertSee('everyone')->assertDontSee('lobby only');
        $this->admin()->get('/admin?device='.$lobby->id)->assertOk()->assertSee('everyone')->assertSee('lobby only');

        // "+ add for this device" starts with that device ticked and "selected" chosen
        $form = $this->admin()->get('/admin/slides/create?device='.$hall->id)->assertOk()->getContent();
        $this->assertMatchesRegularExpression('/name="target" value="selected" checked/', $form);
        $this->assertMatchesRegularExpression('/name="device_ids\[\]" value="'.$hall->id.'" checked/', $form);
        $this->assertDoesNotMatchRegularExpression('/name="device_ids\[\]" value="'.$lobby->id.'" checked/', $form);
    }

    public function test_popup_send_now_schedule_target_and_stop(): void
    {
        Carbon::setTestNow('2026-12-10 10:00:00');
        $lobby = Device::create(['uid' => 'tv-lobby']);
        Device::create(['uid' => 'tv-hall']);

        $base = ['style' => 'center', 'text_color' => '#FFFFFF', 'bg_color' => '#B91C1C', 'font_size' => 90, 'chime' => 1];

        // now, 5 minutes, everyone
        $this->admin()->post('/admin/popups', $base + ['message' => "ยินดีต้อนรับ\nคุณสมชาย", 'start_mode' => 'now', 'duration' => 5, 'target' => 'all'])
            ->assertSessionHasNoErrors();
        // later, lobby only, until stopped, image only
        $this->admin()->post('/admin/popups', $base + [
            'image_file' => UploadedFile::fake()->image('p.png', 200, 200),
            'start_mode' => 'later', 'starts_at' => '2026-12-10T11:00', 'duration' => 0,
            'target' => 'selected', 'device_ids' => [$lobby->id],
        ])->assertSessionHasNoErrors();
        $this->created[] = Popup::whereNotNull('image')->value('image');
        // neither text nor image
        $this->admin()->post('/admin/popups', $base + ['start_mode' => 'now', 'duration' => 5, 'target' => 'all'])
            ->assertSessionHasErrors('message');

        $pop = fn ($uid) => $this->getJson('/api/display?device='.$uid)->json('popups');
        $now = $pop('tv-hall');
        $this->assertCount(1, $now);
        $this->assertSame(300000, $now[0]['remaining_ms']);

        Carbon::setTestNow('2026-12-10 11:01:00');   // first expired, second started
        $this->assertCount(1, $pop('tv-lobby'));
        $this->assertNull($pop('tv-lobby')[0]['remaining_ms']);
        $this->assertCount(0, $pop('tv-hall'));

        $this->admin()->get('/admin/popups')->assertOk()->assertSee('คุณสมชาย');
        $this->admin()->post('/admin/popups/stop-all')->assertRedirect();
        $this->assertCount(0, $pop('tv-lobby'));

        $first = Popup::orderBy('id')->first();
        $this->admin()->post("/admin/popups/{$first->id}/resend")->assertRedirect();
        $this->assertCount(1, $pop('tv-hall'));
        Carbon::setTestNow();
    }

    public function test_split_screen_zones_upload_remove_and_display(): void
    {
        $this->admin()->post('/admin/slides', $this->validPayload([
            'layout' => 'main-two',
            'zones' => [
                ['type' => 'media', 'fit' => 'contain', 'bg' => '#111111', 'seconds' => 6, 'sound' => 1],
                ['type' => 'web', 'url' => 'https://example.com/board'],
            ],
            'zone_files' => [[
                UploadedFile::fake()->image('a.jpg', 3000, 1000),
                UploadedFile::fake()->create('b.mp4', 200, 'video/mp4'),
            ]],
        ]))->assertSessionHasNoErrors();

        $slide = Slide::firstOrFail();
        $this->created = $slide->zoneFiles();
        $this->assertCount(2, $slide->zones[0]['items']);
        $this->assertSame(['image', 'video'], array_column($slide->zones[0]['items'], 'kind'));
        $this->assertSame(1920, getimagesize(public_path($slide->zones[0]['items'][0]['path']))[0]);

        $s = $this->getJson('/api/display')->json('slides.0');
        $this->assertSame('main-two', $s['layout']);
        $this->assertCount(2, $s['zones']);
        $this->assertSame('contain', $s['zones'][0]['fit']);
        $this->assertTrue($s['zones'][0]['sound']);
        $this->assertStringStartsWith('/uploads/slides/', $s['zones'][0]['items'][1]['src']);
        $this->assertSame('web', $s['zones'][1]['type']);
        $this->assertSame('https://example.com/board', $s['zones'][1]['url']);

        // remove the image, keep the video; switching to a 1-zone layout sends only zone B
        $first = $slide->zones[0]['items'][0]['path'];
        $this->admin()->put("/admin/slides/{$slide->id}", $this->validPayload([
            'layout' => 'main-side',
            'zones' => [['type' => 'media', 'remove' => [0], 'seconds' => 6], ['type' => 'web', 'url' => 'https://example.com/board']],
        ]))->assertSessionHasNoErrors();
        $this->assertFileDoesNotExist(public_path($first));
        $slide->refresh();
        $this->assertCount(1, $slide->zones[0]['items']);
        $this->assertCount(1, $this->getJson('/api/display')->json('slides.0.zones'));

        // bad URL
        $this->admin()->put("/admin/slides/{$slide->id}", $this->validPayload([
            'layout' => 'half', 'zones' => [['type' => 'web', 'url' => 'javascript:alert(1)']],
        ]))->assertSessionHasErrors('zones.0.url');

        // duplicate copies zone files, delete removes them
        $this->admin()->post("/admin/slides/{$slide->id}/duplicate");
        $copy = Slide::latest('id')->first();
        $this->created = array_merge($this->created, $copy->zoneFiles());
        $this->assertNotSame($slide->zoneFiles(), $copy->zoneFiles());
        $this->assertFileExists(public_path($copy->zoneFiles()[0]));
        $kept = $slide->zoneFiles()[0];
        $this->admin()->delete("/admin/slides/{$slide->id}");
        $this->assertFileDoesNotExist(public_path($kept));
    }

    public function test_pinned_channel_shows_at_once_despite_schedule_and_target(): void
    {
        Carbon::setTestNow('2026-12-18 14:00:00');
        Setting::put('orientation', 'landscape');
        $other = Device::create(['uid' => 'tv-other', 'name' => 'other']);
        $base = array_merge($this->validPayload(), ['bg_color2' => null]);
        Slide::create(array_merge($base, ['title' => 'video', 'channel' => 3]));
        // channel 1: another device only, and not due until next year (its portrait orientation travels with it)
        $welcome = Slide::create(array_merge($base, [
            'title' => 'welcome', 'name' => 'welcome', 'channel' => 1, 'orientation' => 'portrait',
            'device_ids' => [$other->id], 'start_at' => '2027-01-01 09:00:00',
        ]));

        $titles = fn () => collect($this->getJson('/api/display?device=tv-sam')->json('slides'))->pluck('title')->all();
        $this->assertSame(['video'], $titles());
        $tv = Device::where('uid', 'tv-sam')->firstOrFail();

        // pin channel 1: it goes on screen now, in playlist order; the TV turns to portrait only for that slide
        $this->admin()->put("/admin/devices/{$tv->id}", ['name' => 'sam', 'play' => 'fixed:1'])->assertSessionHasNoErrors();
        $r = $this->getJson('/api/display?device=tv-sam');
        $this->assertSame(['video', 'welcome'], collect($r->json('slides'))->pluck('title')->all());
        $this->assertSame('landscape', $r->json('orientation'));
        $this->assertSame(['video' => 'any', 'welcome' => 'portrait'], collect($r->json('slides'))->pluck('orientation', 'title')->all());
        $this->assertSame(['video'], collect($this->getJson('/api/display?device=tv-other')->json('slides'))->pluck('title')->all());
        $this->assertSame(['video', 'welcome'], collect($this->getJson('/api/display?preview='.$tv->id)->json('slides'))->pluck('title')->all());

        // a switched-off slide stays off even when pinned, and the devices page says so
        $welcome->update(['is_active' => false]);
        $this->assertSame(['video'], $titles());
        $this->admin()->get('/admin/devices')->assertSee('ค้างช่อง 1: welcome (ปิดอยู่ / ไม่มีไฟล์)')->assertSee('ค้างช่อง 2: (ยังไม่มีรายการ)');

        // back to loop: the pinned slide's own rules apply again
        $welcome->update(['is_active' => true]);
        $this->assertSame(['video', 'welcome'], $titles());
        $this->admin()->put("/admin/devices/{$tv->id}", ['play' => 'loop'])->assertSessionHasNoErrors();
        $this->assertSame(['video'], $titles());
    }

    public function test_orientation_default_device_override_and_per_slide_orientation(): void
    {
        Setting::put('orientation', 'landscape');
        $base = array_merge($this->validPayload(), ['bg_color2' => null]);
        Slide::create(array_merge($base, ['title' => 'any', 'orientation' => 'any']));
        Slide::create(array_merge($base, ['title' => 'land', 'orientation' => 'landscape']));
        Slide::create(array_merge($base, ['title' => 'port', 'orientation' => 'portrait']));

        // a slide's orientation is not a filter: every TV gets every slide, with the orientation to turn to
        $plan = fn ($q) => collect($this->getJson('/api/display'.$q)->json('slides'))->pluck('orientation', 'title')->all();
        $all = ['any' => 'any', 'land' => 'landscape', 'port' => 'portrait'];

        $this->assertSame('landscape', $this->getJson('/api/display?device=tv-1')->json('orientation'));
        $this->assertSame($all, $plan('?device=tv-1'));

        $dev = Device::where('uid', 'tv-1')->first();
        $this->admin()->put("/admin/devices/{$dev->id}", ['name' => 'Lobby', 'orientation' => 'portrait-ccw'])->assertRedirect();
        $this->assertSame('portrait-ccw', $this->getJson('/api/display?device=tv-1')->json('orientation'));
        $this->assertSame($all, $plan('?device=tv-1'));

        // Return / P+ / P- on the remote: the TV turns itself and the server remembers it
        $r = $this->getJson('/api/display?device=tv-1&set_orient=landscape');
        $this->assertSame('landscape', $r->json('orientation'));
        $this->assertSame('landscape', $dev->fresh()->orientation);
        $this->assertSame('landscape', $this->getJson('/api/display?device=tv-1')->json('orientation')); // it stays
        $this->getJson('/api/display?device=tv-1&set_orient=upside-down'); // unknown values are ignored
        $this->assertSame('landscape', $dev->fresh()->orientation);
        $this->getJson('/api/display?preview='.$dev->id.'&set_orient=portrait'); // a preview never changes the device
        $this->assertSame('landscape', $dev->fresh()->orientation);
        $this->getJson('/api/display?device=tv-1&set_orient=portrait-ccw');
        $this->assertSame('portrait-ccw', $dev->fresh()->orientation);

        // preview override for a plain browser + global default
        $this->assertSame($all, $plan('?orient=portrait'));
        $this->assertSame('portrait', $this->getJson('/api/display?orient=portrait')->json('orientation'));
        Setting::put('orientation', 'portrait');
        $this->assertSame('portrait', $this->getJson('/api/display')->json('orientation'));

        // the landscape / portrait buttons above the preview save the slide's orientation at once
        $any = Slide::where('title', 'any')->firstOrFail();
        $this->admin()->postJson("/admin/slides/{$any->id}/orientation", ['orientation' => 'portrait'])
            ->assertOk()->assertExactJson(['orientation' => 'portrait']);
        $this->assertSame('portrait', $any->fresh()->orientation);
        $this->assertSame('portrait', $plan('?device=tv-1')['any']);
        $this->admin()->postJson("/admin/slides/{$any->id}/orientation", ['orientation' => 'sideways'])->assertStatus(422);
        $this->admin()->postJson("/admin/slides/{$any->id}/orientation", ['orientation' => 'any'])->assertOk();
        $this->admin()->get("/admin/slides/{$any->id}/edit")->assertSee('\\/admin\\/slides\\/'.$any->id.'\\/orientation', false)
            ->assertSee('เปลี่ยนแนวของรายการนี้บนทีวีทันที');
        $this->admin()->get('/admin/slides/create')->assertSee('มีผลเมื่อกดบันทึก');

        // the edit form says what the setting does
        $this->admin()->get('/admin/slides/'.Slide::where('title', 'port')->value('id').'/edit')
            ->assertOk()->assertSee('แนวการแสดงของรายการนี้')->assertSee('แนวตั้งเสมอ (หมุนภาพ)');
    }

    public function test_coming_soon_shows_next_scheduled_slide(): void
    {
        Carbon::setTestNow('2026-12-10 20:00:00'); // Thursday evening
        $base = array_merge($this->validPayload(), ['bg_color2' => null]);
        Slide::create(array_merge($base, ['name' => 'office hours', 'time_from' => '08:00:00', 'time_to' => '17:00:59']));
        Slide::create(array_merge($base, ['name' => 'saturday event', 'days' => '6']));
        Slide::create(array_merge($base, ['name' => 'old', 'end_at' => '2026-12-01 00:00:00']));

        $json = $this->getJson('/api/display')->json();
        $this->assertSame([], $json['slides']);
        $this->assertSame('coming_soon', $json['standby']['mode']);
        $this->assertSame('office hours', $json['standby']['next']['name']);
        $this->assertSame('พรุ่งนี้ 08:00 น.', $json['standby']['next']['label']);

        // Friday 18:00: office hours over, Saturday event starts at midnight
        Carbon::setTestNow('2026-12-11 18:00:00');
        $next = $this->getJson('/api/display')->json('standby.next');
        $this->assertSame('saturday event', $next['name']);
        $this->assertSame('พรุ่งนี้ 00:00 น.', $next['label']);

        // something on air → no "next"
        Carbon::setTestNow('2026-12-11 09:00:00');
        $this->assertNull($this->getJson('/api/display')->json('standby.next'));

        // far-future start date
        Carbon::setTestNow('2026-12-11 18:00:00');
        Slide::query()->delete();
        Slide::create(array_merge($base, ['name' => 'new year', 'start_at' => '2027-01-01 09:00:00']));
        $this->assertSame('ศ. 1 ม.ค. 09:00 น.', $this->getJson('/api/display')->json('standby.next.label'));
        Carbon::setTestNow();
    }

    public function test_slide_music_own_off_and_fallback(): void
    {
        // upload from the slide form -> stored in the music library
        $this->admin()->post('/admin/slides', $this->validPayload([
            'music_mode' => 'own', 'music_volume' => 55, 'wait_music' => 1,
            'music_file' => UploadedFile::fake()->create('zz test march.mp3', 300, 'audio/mpeg'),
        ]))->assertSessionHasNoErrors();

        $slide = Slide::firstOrFail();
        $this->created[] = $slide->music;
        $this->assertSame('uploads/music/zz test march.mp3', $slide->music);
        $this->assertSame('zz test march', $slide->music_name);

        $m = $this->getJson('/api/display')->json('slides.0.music');
        $this->assertSame(['mode' => 'own', 'url' => '/uploads/music/zz%20test%20march.mp3', 'volume' => 55, 'wait' => true], $m);

        // the form offers "loop the song" or "move on when it ends"
        $this->admin()->get("/admin/slides/{$slide->id}/edit")->assertOk()
            ->assertSee('เล่นวนซ้ำ')->assertSee('name="wait_music" value="1" checked', false);
        $this->admin()->put("/admin/slides/{$slide->id}", $this->validPayload([
            'music_mode' => 'own', 'music_library' => $slide->music, 'wait_music' => 0,
        ]))->assertSessionHasNoErrors();
        $this->assertFalse($this->getJson('/api/display')->json('slides.0.music.wait'));
        $this->admin()->get("/admin/slides/{$slide->id}/edit")->assertSee('name="wait_music" value="0" checked', false);
        $this->admin()->put("/admin/slides/{$slide->id}", $this->validPayload([
            'music_mode' => 'own', 'music_library' => $slide->music, 'wait_music' => 1,
        ]))->assertSessionHasNoErrors();

        // wrong file type / song not in the library
        $this->admin()->put("/admin/slides/{$slide->id}", $this->validPayload([
            'music_mode' => 'own', 'music_file' => UploadedFile::fake()->create('x.exe', 10),
        ]))->assertSessionHasErrors('music_file');
        $this->admin()->put("/admin/slides/{$slide->id}", $this->validPayload([
            'music_mode' => 'own', 'music_library' => '../../.env',
        ]))->assertSessionHasErrors('music_library');

        // pick another library song from the list
        $other = 'uploads/music/zz test other.mp3';
        file_put_contents(public_path($other), 'x');
        $this->created[] = $other;
        $this->admin()->put("/admin/slides/{$slide->id}", $this->validPayload([
            'music_mode' => 'own', 'music_library' => $other,
        ]))->assertSessionHasNoErrors();
        $this->assertSame($other, $slide->fresh()->music);
        $this->assertFileExists(public_path('uploads/music/zz test march.mp3')); // library songs are never deleted by slides

        // "off" silences the slide
        $this->admin()->put("/admin/slides/{$slide->id}", $this->validPayload(['music_mode' => 'off', 'music_library' => $other]))->assertSessionHasNoErrors();
        $this->assertSame(['mode' => 'off', 'url' => null, 'volume' => 80, 'wait' => false], $this->getJson('/api/display')->json('slides.0.music'));

        // duplicate shares the library song; deleting a slide keeps it
        $this->admin()->post("/admin/slides/{$slide->id}/duplicate");
        $copy = Slide::latest('id')->first();
        $this->assertSame($other, $copy->music);
        $this->admin()->get("/admin/slides/{$copy->id}/edit")->assertOk()->assertSee('เลือกเพลงจากคลัง')->assertSee('zz test other');
        $this->admin()->delete("/admin/slides/{$copy->id}");
        $this->assertFileExists(public_path($other));

        // no song picked (or the file vanished) -> falls back to the shared background music
        $this->admin()->put("/admin/slides/{$slide->id}", $this->validPayload(['music_mode' => 'own', 'music_library' => '']))->assertSessionHasNoErrors();
        $this->assertNull($slide->fresh()->music);
        $this->assertSame('global', $slide->fresh()->displayMusic()['mode']);
    }

    public function test_slide_ticker_global_own_and_off(): void
    {
        // screen-wide ticker from the settings page
        \App\Models\Setting::put('ticker_enabled', '1');
        \App\Models\Setting::put('ticker_text', "ข่าวรวม");

        $this->admin()->post('/admin/slides', $this->validPayload(['title' => 'uses global', 'sort_order' => 1]))->assertSessionHasNoErrors();
        $this->admin()->post('/admin/slides', $this->validPayload([
            'title' => 'own ticker', 'sort_order' => 2, 'ticker_mode' => 'own',
            'ticker_text' => "หนึ่ง\nสอง\nสาม\nสี่", 'ticker_color' => '#000000', 'ticker_bg' => '#FDE68A',
            'ticker_speed' => 'fast', 'ticker_position' => 'top',
        ]))->assertSessionHasNoErrors();
        $this->admin()->post('/admin/slides', $this->validPayload(['title' => 'no ticker', 'sort_order' => 3, 'ticker_mode' => 'off']))->assertSessionHasNoErrors();
        $this->admin()->post('/admin/slides', $this->validPayload(['title' => 'bad', 'ticker_mode' => 'own', 'ticker_text' => '']))
            ->assertSessionHasErrors('ticker_text');

        $res = $this->getJson('/api/display')->assertOk();
        $t = collect($res->json('slides'))->keyBy('title')->map(fn ($s) => $s['ticker']);
        $this->assertSame(['ข่าวรวม'], $t['uses global']['messages']);
        $this->assertTrue($t['uses global']['enabled']);
        $this->assertSame(['หนึ่ง', 'สอง', 'สาม'], $t['own ticker']['messages']);   // max 3 lines
        $this->assertSame(['#000000', '#FDE68A', 'top', 260], [$t['own ticker']['color'], $t['own ticker']['bg'], $t['own ticker']['position'], $t['own ticker']['speed']]);
        $this->assertFalse($t['no ticker']['enabled']);
        // the screen-wide ticker is still sent for the Coming Soon screen
        $this->assertSame(['ข่าวรวม'], $res->json('screen.ticker.messages'));

        $this->admin()->get('/admin')->assertSee('ข้อความวิ่งเฉพาะ')->assertSee('ไม่มีข้อความวิ่ง');
        $slide = \App\Models\Slide::where('title', 'own ticker')->first();
        $this->admin()->get("/admin/slides/{$slide->id}/edit")->assertOk()->assertSee('หนึ่ง');
    }
}
