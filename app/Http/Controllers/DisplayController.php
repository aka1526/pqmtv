<?php

namespace App\Http\Controllers;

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
        $device = $this->checkIn($request);

        // ?orient= lets a plain browser preview portrait mode; otherwise the device / default setting decides
        $orientation = $request->query('orient');
        if (! array_key_exists((string) $orientation, Device::ORIENTATIONS)) {
            $orientation = $device ? $device->effectiveOrientation() : Setting::defaultOrientation();
        }

        $onAir = Slide::onAirNow($device, $orientation);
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
                    $nextName = $s->name ?: \Illuminate\Support\Str::limit(str_replace("\n", ' ', $s->title), 60);
                }
            }
        }
        $popups = Popup::activeNow()->orderByDesc('starts_at')->orderByDesc('id')->get()
            ->filter(fn (Popup $p) => Device::targets($p->device_ids, $device))
            ->map->toDisplayArray()->values();

        // one-shot remote command (reload / identify)
        $command = null;
        if ($device && $device->command) {
            $command = ['name' => $device->command, 'label' => $device->label(), 'ip' => $device->ip];
            $device->forceFill(['command' => null])->save();
        }

        return response()
            ->json([
                // Changes whenever the on-air set changes: edits, reordering, or a schedule window opening/closing.
                'version' => md5(json_encode([$slides, $orientation])),
                'orientation' => $orientation,
                'standby' => Setting::standby($next, $nextName),
                'slides' => $slides,
                'popups' => $popups,
                'music' => Setting::music(),
                'screen' => $screen,
                'command' => $command,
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
