<?php

namespace App\Http\Controllers;

use App\Models\Device;
use App\Models\Slide;
use App\Support\MusicLibrary;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class SlideController extends Controller
{
    private const UPLOAD_DIR = 'uploads/slides';

    public function index(Request $request)
    {
        $slides = Slide::orderBy('sort_order')->orderBy('id')->get();
        $devices = Device::orderBy('name')->orderBy('id')->get();

        // ?device= shows only the slides that device plays (its own + the ones for every device)
        $device = $devices->firstWhere('id', (int) $request->query('device'));
        if ($device) {
            $slides = $slides->filter(fn (Slide $s) => Device::targets($s->device_ids, $device))->values();
        }

        return view('admin.index', compact('slides', 'devices', 'device'));
    }

    public function create(Request $request)
    {
        $slide = new Slide([
            'title' => 'ยินดีต้อนรับ',
            'subtitle' => 'Welcome',
            'sort_order' => (int) Slide::max('sort_order') + 1,
        ]);
        // Fill in the column defaults so the form and preview start from sensible values.
        $slide->forceFill(array_merge([
            'title_color' => '#FFFFFF', 'subtitle_color' => '#FDE68A', 'title_size' => 120,
            'subtitle_size' => 56, 'font' => 'Kanit', 'text_align' => 'center', 'v_align' => 'center',
            'text_shadow' => true, 'animation' => 'fade-up', 'bg_color' => '#1E3A8A',
            'bg_color2' => '#7C3AED', 'bg_fit' => 'cover', 'bg_overlay' => 30, 'video_sound' => false, 'wait_video' => true, 'image_position' => 'top',
            'image_size' => 320, 'duration' => 10, 'is_active' => true,
        ], $slide->getAttributes()));

        // "➕ สร้างช่อง N ใหม่" from the channel picker: start on that channel
        $ch = (int) $request->query('channel');
        if ($ch >= 1 && $ch <= 9) {
            $slide->channel = $ch;
            $slide->name = null;
        }

        // "+ เพิ่มข้อความให้เครื่องนี้" on the devices page: start with that device ticked
        if ($id = (int) $request->query('device')) {
            if (Device::whereKey($id)->exists()) {
                $slide->device_ids = [$id];
            }
        }

        return view('admin.form', ['slide' => $slide, 'devices' => \App\Models\Device::orderBy('name')->orderBy('id')->get()]);
    }

    public function store(Request $request)
    {
        $slide = new Slide($this->validated($request));
        $this->handleImages($request, $slide);
        $this->handleZones($request, $slide);
        $slide->save();

        // stay on the form (now editing the new slide) so changes can continue right away
        return redirect()->route('slides.edit', $slide)->with('status', 'บันทึกแล้ว — จอทีวีจะแสดงภายในไม่กี่วินาที');
    }

    public function edit(Slide $slide)
    {
        return view('admin.form', ['slide' => $slide, 'devices' => \App\Models\Device::orderBy('name')->orderBy('id')->get()]);
    }

    public function update(Request $request, Slide $slide)
    {
        $slide->fill($this->validated($request, $slide));
        $this->handleImages($request, $slide);
        $this->handleZones($request, $slide);
        $slide->save();

        return redirect()->route('slides.edit', $slide)->with('status', $slide->isEmptyAlbum()
            ? 'บันทึกแล้ว — ⚠️ อัลบั้มนี้ยังไม่มีไฟล์ ทีวีจะข้ามช่องนี้ไปจนกว่าจะเพิ่มรูปหรือวิดีโอ'
            : 'บันทึกแล้ว — จอทีวีจะเปลี่ยนภายในไม่กี่วินาที');
    }

    public function destroy(Slide $slide)
    {
        $this->deleteFile($slide->bg_image);
        $this->deleteFile($slide->image);
        $this->deleteFile($slide->bg_video);
        $this->deleteFile($slide->music);
        foreach ($slide->zoneFiles() as $f) {
            $this->deleteFile($f);
        }
        $slide->delete();

        return redirect()->route('slides.index')->with('status', 'ลบแล้ว');
    }

    public function toggle(Slide $slide)
    {
        $slide->update(['is_active' => ! $slide->is_active]);

        return back()->with('status', $slide->is_active ? 'เปิดแสดงบนจอแล้ว' : 'ซ่อนจากจอแล้ว');
    }

    /**
     * The landscape / portrait buttons above the preview (and the orientation picker) on the edit form:
     * saves just this, so the TV turns within one poll without pressing "บันทึก".
     */
    public function orientation(Request $request, Slide $slide)
    {
        $data = $request->validate(['orientation' => 'required|in:any,landscape,portrait']);
        $slide->update($data);

        return response()->json(['orientation' => $slide->displayOrientation()]);
    }

    public function duplicate(Slide $slide)
    {
        $copy = $slide->replicate();
        $copy->name = trim(($slide->name ?: Str::limit($slide->title, 30)).' (สำเนา)');
        $copy->bg_image = $this->copyFile($slide->bg_image);
        $copy->image = $this->copyFile($slide->image);
        $copy->bg_video = $this->copyFile($slide->bg_video);
        // library songs are shared, only an old per-slide upload needs its own copy
        $copy->music = MusicLibrary::has($slide->music) ? $slide->music : $this->copyFile($slide->music);
        $copy->music_name = $copy->music ? $slide->music_name : null;
        $zones = (array) $slide->zones;
        foreach ($zones as $zi => $zone) {
            foreach ($zone['items'] ?? [] as $ii => $item) {
                $zones[$zi]['items'][$ii]['path'] = $this->copyFile($item['path']);
            }
            $zones[$zi]['items'] = array_values(array_filter($zones[$zi]['items'] ?? [], fn ($i) => $i['path']));
        }
        $copy->zones = $zones ?: null;
        $copy->channel = null; // one slide per channel: the copy gets its own number when edited
        $copy->sort_order = (int) Slide::max('sort_order') + 1;
        $copy->save();

        return redirect()->route('slides.edit', $copy)->with('status', 'คัดลอกแล้ว แก้ไขได้เลย');
    }

    // ---------------------------------------------------------------------

    private function validated(Request $request, ?Slide $slide = null): array
    {
        $hex = ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'];
        $img = ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,gif', 'max:20480'];

        $data = $request->validate([
            'name' => 'nullable|string|max:100',
            'kind' => 'nullable|in:welcome,album',
            'channel' => 'nullable|integer|between:1,9',
            'title' => 'nullable|string|max:500',
            'subtitle' => 'nullable|string|max:1000',
            'title_color' => $hex,
            'subtitle_color' => $hex,
            'title_size' => 'required|integer|min:20|max:400',
            'subtitle_size' => 'required|integer|min:12|max:300',
            'font' => ['required', Rule::in(Slide::FONTS)],
            'text_align' => 'required|in:left,center,right',
            'v_align' => 'required|in:top,center,bottom',
            'animation' => 'required|in:none,fade-up,zoom,slide',
            'bg_color' => $hex,
            'bg_color2' => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'bg_fit' => 'required|in:cover,contain',
            'bg_overlay' => 'required|integer|min:0|max:90',
            'image_position' => 'required|in:top,bottom,left,right',
            'image_size' => 'required|integer|min:40|max:1000',
            'duration' => 'required|integer|min:2|max:3600',
            'sort_order' => 'required|integer|min:0|max:100000',
            'start_at' => 'nullable|date',
            'end_at' => 'nullable|date|after:start_at',
            'days' => 'nullable|array',
            'days.*' => 'integer|between:1,7',
            'time_from' => 'nullable|date_format:H:i',
            'time_to' => 'nullable|date_format:H:i',
            'target' => 'nullable|in:all,selected',
            'device_ids' => 'nullable|array|required_if:target,selected',
            'device_ids.*' => 'integer|exists:devices,id',
            'bg_image_file' => $img,
            'image_file' => $img,
            // 100 MB (php.ini post_max_size is 100M); H.264 MP4 plays on virtually every TV box
            'bg_video_file' => ['nullable', self::mediaRule(images: false)],
            'music_mode' => 'nullable|in:global,own,off',
            'ticker_mode' => 'nullable|in:global,own,off',
            'ticker_text' => 'nullable|string|max:3000|required_if:ticker_mode,own',
            'ticker_color' => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'ticker_bg' => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'ticker_speed' => 'nullable|in:slow,medium,fast',
            'ticker_position' => 'nullable|in:top,bottom',
            'music_volume' => 'nullable|integer|min:0|max:100',
            // mp3 is the main target; the rest also play in Android WebView. 50 MB like the shared music.
            'music_file' => ['nullable', 'file', 'mimes:mp3,mpga,m4a,mp4,aac,ogg,oga,wav', 'max:51200'],
            'music_library' => ['nullable', 'string', 'max:300', function ($attr, $value, $fail) {
                if (! MusicLibrary::has($value) && ! (str_starts_with($value, self::UPLOAD_DIR.'/') && is_file(public_path($value)))) {
                    $fail('ไม่พบเพลงนี้ในคลังเพลง (อาจถูกลบไปแล้ว)');
                }
            }],
            'layout' => ['required', Rule::in(array_keys(Slide::LAYOUTS))],
            'orientation' => 'required|in:any,landscape,portrait',
            'zones' => 'nullable|array|max:3',
            'zones.*.type' => 'nullable|in:media,web',
            'zones.*.url' => 'nullable|url:http,https|max:2000',
            'zones.*.fit' => 'nullable|in:cover,contain',
            'zones.*.bg' => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'zones.*.seconds' => 'nullable|integer|min:2|max:3600',
            'zones.*.remove' => 'nullable|array',
            'zone_files' => 'nullable|array|max:3',
            'zone_files.*' => 'nullable|array|max:20',
            'zone_files.*.*' => [self::mediaRule()],
        ], [
            'title.required_unless' => 'กรุณาใส่ข้อความต้อนรับ',
            'channel.between' => 'เลขช่องต้องเป็น 1-9',
            'end_at.after' => 'วันเวลาสิ้นสุดต้องอยู่หลังวันเวลาเริ่ม',
            'device_ids.required_if' => 'กรุณาเลือกเครื่องอย่างน้อย 1 เครื่อง',
            'ticker_text.required_if' => 'กรุณาใส่ข้อความวิ่งของรายการนี้ (หรือเลือก "ใช้ตัวอักษรวิ่งรวม")',
            'zones.*.url.url' => 'URL ของช่อง B/C ต้องขึ้นต้นด้วย http:// หรือ https://',
            '*.max' => 'ไฟล์หรือข้อความใหญ่เกินกำหนด',
            'music_file.mimes' => 'ไฟล์เพลงต้องเป็น mp3, m4a, aac, ogg หรือ wav',
            'music_file.max' => 'ไฟล์เพลงต้องไม่เกิน 50MB',
            '*.mimes' => 'ชนิดไฟล์ไม่รองรับ (รูป: jpg, png, webp, gif · วิดีโอ: mp4, webm)',
        ]);

        $data['kind'] = $data['kind'] ?? 'welcome';
        $data['title'] = $data['title'] ?? ''; // the welcome title is optional
        if ($data['kind'] === 'album') {
            // a new album needs at least one picture / video. An existing one may be emptied (all files
            // ticked for removal): it is then skipped on the TV until files are added again.
            if (! $slide?->exists && ! $request->file('zone_files.'.Slide::ALBUM_ZONE)) {
                throw \Illuminate\Validation\ValidationException::withMessages(['zone_files' => 'กรุณาเลือกรูปหรือวิดีโอใส่อัลบั้มอย่างน้อย 1 ไฟล์']);
            }
        }
        $data['text_shadow'] = $request->boolean('text_shadow');
        $data['is_active'] = $request->boolean('is_active');
        $days = array_map('intval', $data['days'] ?? []);
        sort($days);
        $data['days'] = $days && count($days) < 7 ? implode(',', array_unique($days)) : null;
        $data['device_ids'] = ($data['target'] ?? 'all') === 'selected' ? array_map('intval', $data['device_ids'] ?? []) : null;
        unset($data['target']);

        // store full times; "to" includes its whole minute
        $data['time_from'] = ! empty($data['time_from']) ? $data['time_from'].':00' : null;
        $data['time_to'] = ! empty($data['time_to']) ? $data['time_to'].':59' : null;
        $data['video_sound'] = $request->boolean('video_sound');
        $data['wait_video'] = $request->boolean('wait_video');
        $data['music_mode'] = $data['music_mode'] ?? 'global';
        $data['music_volume'] = $data['music_volume'] ?? 80;
        $data['wait_music'] = $request->boolean('wait_music');
        $data['ticker_mode'] = $data['ticker_mode'] ?? 'global';
        $data['ticker_text'] = implode("\n", \App\Models\Setting::tickerLines($data['ticker_text'] ?? '')) ?: null;
        foreach (['ticker_color' => '#FFFFFF', 'ticker_bg' => '#B91C1C', 'ticker_speed' => 'medium', 'ticker_position' => 'bottom'] as $k => $def) {
            $data[$k] = $data[$k] ?? $def;
        }
        if (! $request->boolean('use_gradient')) {
            $data['bg_color2'] = null;
        }
        unset($data['bg_image_file'], $data['image_file'], $data['bg_video_file'], $data['music_file'], $data['music_library'], $data['zones'], $data['zone_files']);

        return $data;
    }

    private const IMAGE_EXTS = ['jpg', 'jpeg', 'png', 'webp', 'gif'];

    private const VIDEO_EXTS = ['mp4', 'm4v', 'webm'];

    private const IMAGE_MAX_MB = 20;

    private const VIDEO_MAX_MB = 500;

    /**
     * Picture / video upload check with Thai messages naming the file. Laravel's "mimes" rule rejects many
     * ordinary MP4s: when the "moov" box comes first or the brand is "qt", the server reads the content as
     * video/quicktime (→ .mov) or application/octet-stream. Here a file with a video extension passes when its
     * content is any video (or unknown binary); it is stored under its own .mp4/.webm name and served with nosniff.
     */
    private static function mediaRule(bool $images = true, bool $videos = true): \Closure
    {
        return function (string $attr, $file, \Closure $fail) use ($images, $videos) {
            if (! $file instanceof UploadedFile) {
                return $fail('ไฟล์ที่ส่งมาไม่ถูกต้อง');
            }
            $name = $file->getClientOriginalName();
            if (! $file->isValid()) {
                return $fail(match ($file->getError()) {
                    UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => "ไฟล์ {$name} ใหญ่เกินที่เซิร์ฟเวอร์รับได้ (upload_max_filesize = ".ini_get('upload_max_filesize').')',
                    UPLOAD_ERR_PARTIAL => "อัปโหลด {$name} ไม่ครบ (เน็ตหลุดระหว่างส่ง) ลองใหม่อีกครั้ง",
                    UPLOAD_ERR_NO_TMP_DIR, UPLOAD_ERR_CANT_WRITE => "เซิร์ฟเวอร์เขียนไฟล์ชั่วคราวไม่ได้ ({$name}) ตรวจสิทธิ์โฟลเดอร์ upload_tmp_dir",
                    default => "อัปโหลด {$name} ไม่สำเร็จ: ".$file->getErrorMessage(),
                });
            }
            $ext = strtolower($file->getClientOriginalExtension());
            $mime = (string) $file->getMimeType();
            $isImage = $images && in_array($ext, self::IMAGE_EXTS, true) && str_starts_with($mime, 'image/');
            $isVideo = $videos && in_array($ext, self::VIDEO_EXTS, true)
                && (str_starts_with($mime, 'video/') || in_array($mime, ['application/octet-stream', 'application/mp4', 'audio/mp4'], true));
            if (! $isImage && ! $isVideo) {
                $allowed = implode(', ', array_merge($images ? ['jpg', 'png', 'webp', 'gif'] : [], $videos ? ['mp4', 'm4v', 'webm'] : []));

                return $fail("ไฟล์ {$name} ไม่รองรับ (เนื้อไฟล์เป็น {$mime}) · ใช้ได้: {$allowed}");
            }
            $maxMb = $isVideo ? self::VIDEO_MAX_MB : self::IMAGE_MAX_MB;
            if ($file->getSize() > $maxMb * 1024 * 1024) {
                $fail(sprintf('ไฟล์ %s ขนาด %.0f MB ใหญ่เกินกำหนด (%s ไม่เกิน %d MB)', $name, $file->getSize() / 1048576, $isVideo ? 'วิดีโอ' : 'รูป', $maxMb));
            }
        };
    }

    private function handleImages(Request $request, Slide $slide): void
    {
        foreach (['bg_image' => 3840, 'image' => 1600, 'bg_video' => 0] as $field => $maxSide) {
            if ($request->boolean("remove_{$field}")) {
                $this->deleteFile($slide->{$field});
                $slide->{$field} = null;
            }
            $file = $request->file("{$field}_file");
            if ($file) {
                $this->deleteFile($slide->{$field});
                $slide->{$field} = $this->saveUpload($file, $maxSide);
            }
        }

        // song: a new upload goes into the music library; otherwise the song picked from the library list
        $music = $slide->music;
        if ($file = $request->file('music_file')) {
            $music = MusicLibrary::store($file);
        } elseif ($request->boolean('remove_music')) {
            $music = null;
        } elseif ($request->exists('music_library')) {
            $music = $request->input('music_library') ?: null;
        }
        if ($music !== $slide->music) {
            $this->deleteFile($slide->music); // only removes an old per-slide upload, never a library song
            $slide->music = $music;
            $slide->music_name = $music ? MusicLibrary::name($music) : null;
        }
    }

    /**
     * Extra zones B / C of a split-screen layout, plus the album (zones[2]). Settings come from zones[i][...], new media from
     * zone_files[i][] (several files at once), and zones[i][remove][] lists item indexes to delete.
     * Zones beyond the chosen layout are kept (not shown) so switching layouts back loses nothing.
     */
    private function handleZones(Request $request, Slide $slide): void
    {
        $zones = (array) $slide->zones;
        $input = (array) $request->input('zones', []);
        $files = (array) $request->file('zone_files', []);

        for ($i = 0; $i <= Slide::ALBUM_ZONE; $i++) {
            if (! isset($input[$i]) && empty($files[$i])) {
                continue;
            }
            $in = (array) ($input[$i] ?? []);
            $z = $zones[$i] ?? ['type' => 'media', 'url' => null, 'fit' => 'cover', 'bg' => '#000000', 'seconds' => 8, 'sound' => false, 'items' => []];
            $z['type'] = $i !== Slide::ALBUM_ZONE && ($in['type'] ?? $z['type']) === 'web' ? 'web' : 'media';
            $z['url'] = array_key_exists('url', $in) ? ($in['url'] ?: null) : $z['url'];
            $z['fit'] = ($in['fit'] ?? $z['fit']) === 'contain' ? 'contain' : 'cover';
            $z['bg'] = $in['bg'] ?? $z['bg'];
            $z['seconds'] = (int) ($in['seconds'] ?? $z['seconds']);
            $z['sound'] = ! empty($in['sound']);

            $remove = array_map('intval', (array) ($in['remove'] ?? []));
            $kept = [];
            foreach ($z['items'] ?? [] as $idx => $item) {
                if (in_array($idx, $remove, true)) {
                    $this->deleteFile($item['path']);
                } else {
                    $kept[] = $item;
                }
            }
            foreach ((array) ($files[$i] ?? []) as $file) {
                $ext = strtolower($file->getClientOriginalExtension() ?: $file->extension());
                $video = in_array($ext, ['mp4', 'm4v', 'webm'], true);
                $kept[] = [
                    'path' => $this->saveUpload($file, $video ? 0 : 1920),
                    'kind' => $video ? 'video' : 'image',
                    'name' => Str::limit($file->getClientOriginalName(), 120), // shown in the editor
                ];
            }
            $z['items'] = $kept;
            $zones[$i] = $z;
        }

        // keep slot numbers (2 = album) by filling the gaps, so it is stored as a JSON list
        if ($zones) {
            for ($k = 0; $k < max(array_keys($zones)); $k++) {
                $zones[$k] ??= ['type' => 'media', 'url' => null, 'fit' => 'cover', 'bg' => '#000000', 'seconds' => 8, 'sound' => false, 'items' => []];
            }
            ksort($zones);
        }
        $slide->zones = $zones ?: null;
    }

    /**
     * Stores the upload under public/uploads/slides, shrinking very large photos so TV boxes cope.
     * $maxSide = 0 stores the file untouched (videos).
     */
    private function saveUpload(UploadedFile $file, int $maxSide): string
    {
        $dir = public_path(self::UPLOAD_DIR);
        if (! is_dir($dir)) {
            mkdir($dir, 0775, true);
        }
        $ext = strtolower($file->getClientOriginalExtension() ?: $file->extension());
        $name = Str::uuid()->toString().'.'.$ext;
        $file->move($dir, $name);
        if ($maxSide > 0) {
            $this->shrink($dir.DIRECTORY_SEPARATOR.$name, $ext, $maxSide);
        }

        return self::UPLOAD_DIR.'/'.$name;
    }

    private function shrink(string $path, string $ext, int $maxSide): void
    {
        if ($ext === 'gif' || ! function_exists('imagecreatefromstring')) {
            return; // keep GIF animation as-is
        }
        $info = @getimagesize($path);
        if (! $info || max($info[0], $info[1]) <= $maxSide) {
            return;
        }
        $src = @imagecreatefromstring(file_get_contents($path));
        if (! $src) {
            return;
        }
        $ratio = $maxSide / max($info[0], $info[1]);
        $w = (int) round($info[0] * $ratio);
        $h = (int) round($info[1] * $ratio);
        $dst = imagecreatetruecolor($w, $h);
        imagealphablending($dst, false);
        imagesavealpha($dst, true);
        imagecopyresampled($dst, $src, 0, 0, 0, 0, $w, $h, $info[0], $info[1]);

        match ($ext) {
            'png' => imagepng($dst, $path, 6),
            'webp' => imagewebp($dst, $path, 85),
            default => imagejpeg($dst, $path, 85),
        };
        imagedestroy($src);
        imagedestroy($dst);
    }

    private function copyFile(?string $relative): ?string
    {
        if (! $relative || ! is_file(public_path($relative))) {
            return null;
        }
        $new = self::UPLOAD_DIR.'/'.Str::uuid()->toString().'.'.pathinfo($relative, PATHINFO_EXTENSION);
        copy(public_path($relative), public_path($new));

        return $new;
    }

    private function deleteFile(?string $relative): void
    {
        if ($relative && str_starts_with($relative, self::UPLOAD_DIR.'/') && is_file(public_path($relative))) {
            @unlink(public_path($relative));
        }
    }
}
