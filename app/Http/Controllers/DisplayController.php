<?php

namespace App\Http\Controllers;

use App\Http\Middleware\AdminAuth;
use App\Models\Device;
use App\Models\Popup;
use App\Models\Setting;
use App\Models\Slide;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class DisplayController extends Controller
{
    /** Full-screen page opened by the Android TV app (or any browser). */
    public function show()
    {
        return view('display');
    }

    /** Playlist JSON polled by the display page every few seconds. Also acts as the device heartbeat. */
    public function data(Request $request)
    {
        // ?preview=<device id> (the "open display" button on the devices page) shows what that device shows,
        // read-only: no check-in, and its pending remote command is left for the real device
        // ?slide=<id> (the "open display" button on a slide card) plays just that one slide, even if it is
        // hidden or outside its schedule. Admins only, so hidden / upcoming slides don't leak to the public.
        $previewSlide = $request->filled('slide') && AdminAuth::check($request)
            ? Slide::find(ctype_digit((string) $request->query('slide')) ? (int) $request->query('slide') : 0)
            : null;
        $previewing = $request->filled('preview') || $request->filled('slide');
        $device = $request->filled('slide') ? null : ($previewing
            ? Device::find(ctype_digit((string) $request->query('preview')) ? (int) $request->query('preview') : 0)
            : $this->checkIn($request));

        // ?orient= lets a plain browser preview portrait mode; otherwise the device / default setting decides
        $orientation = $request->query('orient');
        if (! array_key_exists((string) $orientation, Device::ORIENTATIONS)) {
            $orientation = $device ? $device->effectiveOrientation() : Setting::defaultOrientation();
        }

        if ($previewSlide && in_array($previewSlide->orientation, ['landscape', 'portrait'], true)
            && str_starts_with($orientation, 'portrait') !== ($previewSlide->orientation === 'portrait')) {
            $orientation = $previewSlide->orientation; // show the slide the way it was designed
        }

        $onAir = $request->filled('slide')
            ? collect($previewSlide ? [$previewSlide] : [])
            : Slide::onAirNow($device, $orientation);
        $play = Device::playFor($device);
        if ($play['mode'] === 'fixed' && ! $request->filled('slide')) {
            $onAir = Slide::withPinnedChannel($onAir, $play['channel']);
        }
        $slides = $onAir->map->toDisplayArray()->values();
        $screen = Setting::screen();

        // nothing on air: work out what comes next for the "Coming Soon" screen
        $next = null;
        $nextName = null;
        if ($onAir->isEmpty()) {
            foreach (Slide::playlist()->get() as $s) {
                if (! $s->showsOn($device, $orientation)) {
                    continue;
                }
                $at = $s->nextStart();
                if ($at && ($next === null || $at->lt($next))) {
                    $next = $at;
                    $nextName = $s->label();
                }
            }
        }
        $popups = $request->filled('slide') ? collect() : Popup::activeNow()->orderByDesc('starts_at')->orderByDesc('id')->get()
            ->filter(fn (Popup $p) => Device::targets($p->device_ids, $device))
            ->map->toDisplayArray()->values();

        // one-shot remote command (reload / identify)
        $command = null;
        if ($device && $device->command && ! $previewing) {
            $command = ['name' => $device->command, 'label' => $device->label(), 'ip' => $device->ip];
            $device->forceFill(['command' => null])->save();
        }

        return response()
            ->json([
                // Changes whenever the on-air set changes: edits, reordering, or a schedule window opening/closing.
                'version' => md5(json_encode([$slides, $orientation, $play])),
                'orientation' => $orientation,
                'standby' => Setting::standby($next, $nextName),
                'slides' => $slides,
                'popups' => $popups,
                'music' => Setting::music(),
                'screen' => $screen,
                'command' => $command,
                'play' => $play,
                'preview' => match (true) {
                    $request->filled('slide') => $previewSlide
                        ? 'รายการ: '.$previewSlide->label()
                        : 'ไม่พบรายการนี้ (หรือยังไม่ได้เข้าสู่ระบบ)',
                    $previewing => $device?->label() ?? 'ไม่พบเครื่องนี้',
                    default => null,
                },
            ])
            ->header('Cache-Control', 'no-store');
    }

    /** Registers / refreshes the polling device. Returns null for anonymous callers. */
    private function checkIn(Request $request): ?Device
    {
        $uid = (string) $request->query('device', '');
        if (! preg_match('/^[A-Za-z0-9_-]{4,64}$/', $uid)) {
            return null;
        }

        $device = Device::firstOrNew(['uid' => $uid]);
        $showing = $request->query('showing');
        $model = (string) $request->query('model', '');
        if ($model === '') {
            $model = $device->model ?: (string) $request->userAgent();
        }
        $screen = (string) $request->query('screen', '');

        // the TV app reports its storage: free / total bytes and what its media cache uses
        foreach (['free' => 'storage_free', 'total' => 'storage_total', 'cache' => 'cache_bytes'] as $q => $col) {
            $n = $request->query($q);
            if (is_string($n) && ctype_digit($n) && strlen($n) < 16) {
                $device->{$col} = (int) $n;
            }
        }
        // P+ / P- on the remote turned the screen: remember it, exactly as if the devices page had set it
        $turn = (string) $request->query('set_orient', '');
        if (array_key_exists($turn, Device::ORIENTATIONS)) {
            $device->orientation = $turn;
        }
        $device->fill([
            'ip' => $request->ip(),
            'model' => Str::limit($model, 147),
            'screen' => preg_match('/^\d{2,5}x\d{2,5}$/', $screen) ? $screen : $device->screen,
            'current_slide_id' => is_numeric($showing) ? (int) $showing : null,
            'last_seen_at' => now(),
        ]);
        $device->save();

        return $device;
    }
}
