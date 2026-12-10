<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Support\MusicLibrary;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class SettingsController extends Controller
{
    public function edit()
    {
        return view('admin.settings', [
            'music' => Setting::music(),
            'library' => MusicLibrary::all(),
            'playlist' => Setting::musicPlaylist(),
            'screen' => Setting::screen(),
            'standby' => Setting::standby(),
            'orientation' => Setting::defaultOrientation(),
        ]);
    }

    public function update(Request $request)
    {
        $request->validate([
            // mpga = how PHP identifies MP3 files
            'music_files' => 'nullable|array|max:20',
            'music_files.*' => ['file', 'mimes:mp3,mpga,m4a,aac,ogg,oga,wav', 'max:51200'],
            'music_playlist' => 'nullable|array',
            'music_playlist.*' => 'string',
            'music_delete' => 'nullable|array',
            'music_delete.*' => 'string',
            'music_volume' => 'required|integer|min:0|max:100',
            'ticker_text' => 'nullable|string|max:3000',
            'ticker_color' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'ticker_bg' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'ticker_speed' => 'required|in:slow,medium,fast',
            'ticker_position' => 'required|in:top,bottom',
            'orientation' => 'required|in:landscape,portrait,portrait-ccw',
            'standby_mode' => 'required|in:coming_soon,black',
            'standby_title' => 'nullable|string|max:100',
            'standby_subtitle' => 'nullable|string|max:200',
            'standby_title_color' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'standby_bg_color' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'standby_logo_file' => 'nullable|file|mimes:jpg,jpeg,png,webp,gif,svg|max:10240',
            'standby_bg_file' => 'nullable|file|mimes:jpg,jpeg,png,webp|max:20480',
        ], [
            'music_files.*.mimes' => 'รองรับไฟล์เสียง mp3, m4a, aac, ogg, wav',
            'music_files.*.max' => 'ไฟล์เพลงต้องไม่เกิน 50MB',
        ]);

        Setting::put('music_enabled', $request->boolean('music_enabled') ? '1' : '0');
        Setting::put('music_volume', (string) $request->integer('music_volume'));
        Setting::put('music_shuffle', $request->boolean('music_shuffle') ? '1' : '0');

        // up to 3 ticker messages, one per line (same idea as SmartScheduler's line ticker)
        $lines = array_slice(array_values(array_filter(array_map('trim', preg_split('/\r?\n/', (string) $request->input('ticker_text'))))), 0, 3);
        Setting::put('ticker_text', implode("\n", $lines));
        Setting::put('ticker_enabled', $request->boolean('ticker_enabled') ? '1' : '0');
        foreach (['ticker_color', 'ticker_bg', 'ticker_speed', 'ticker_position'] as $key) {
            Setting::put($key, $request->input($key));
        }
        Setting::put('clock_enabled', $request->boolean('clock_enabled') ? '1' : '0');
        Setting::put('clock_show_date', $request->boolean('clock_show_date') ? '1' : '0');

        Setting::put('orientation', $request->input('orientation'));
        foreach (['standby_mode', 'standby_title', 'standby_subtitle', 'standby_title_color', 'standby_bg_color'] as $key) {
            Setting::put($key, (string) $request->input($key));
        }
        Setting::put('standby_show_clock', $request->boolean('standby_show_clock') ? '1' : '0');
        Setting::put('standby_show_next', $request->boolean('standby_show_next') ? '1' : '0');
        foreach (['standby_logo' => 'standby_logo_file', 'standby_bg_image' => 'standby_bg_file'] as $key => $field) {
            if ($request->boolean('remove_'.$key)) {
                $this->deleteUpload(Setting::get($key));
                Setting::put($key, null);
            }
            if ($file = $request->file($field)) {
                $this->deleteUpload(Setting::get($key));
                Setting::put($key, $this->store($file, 'uploads/standby'));
            }
        }

        // music library: delete ticked files, add uploads, then save the playlist in the order shown
        $delete = (array) $request->input('music_delete', []);
        foreach ($delete as $path) {
            MusicLibrary::delete($path);
        }
        $playlist = array_values(array_unique(array_filter(
            (array) $request->input('music_playlist', []),
            fn ($p) => ! in_array($p, $delete, true) && MusicLibrary::has($p)
        )));
        foreach ((array) $request->file('music_files', []) as $file) {
            $playlist[] = MusicLibrary::store($file); // new songs join the playlist straight away
        }
        Setting::put('music_playlist', json_encode($playlist, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

        return redirect()->route('settings.edit')->with('status', 'บันทึกการตั้งค่าหน้าจอแล้ว — ทีวีจะอัปเดตภายใน 5 วินาที');
    }

    private function store($file, string $dir): string
    {
        if (! is_dir(public_path($dir))) {
            mkdir(public_path($dir), 0775, true);
        }
        $name = Str::uuid()->toString().'.'.strtolower($file->getClientOriginalExtension() ?: $file->extension());
        $file->move(public_path($dir), $name);

        return $dir.'/'.$name;
    }

    private function deleteUpload(?string $path): void
    {
        if ($path && str_starts_with($path, 'uploads/') && is_file(public_path($path))) {
            @unlink(public_path($path));
        }
    }
}
