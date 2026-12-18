<?php

namespace App\Models;

use App\Support\MusicLibrary;
use Illuminate\Database\Eloquent\Model;

class Slide extends Model
{
    public const FONTS = ['Kanit', 'Prompt', 'Sarabun', 'Mitr', 'Chakra Petch', 'Itim', 'system'];

    protected $fillable = [
        'name', 'title', 'subtitle', 'title_color', 'subtitle_color', 'title_size', 'subtitle_size',
        'font', 'text_align', 'v_align', 'text_shadow', 'animation',
        'bg_color', 'bg_color2', 'bg_image', 'bg_fit', 'bg_overlay', 'bg_video', 'video_sound', 'wait_video',
        'music_mode', 'music_volume', 'wait_music',
        'ticker_mode', 'ticker_text', 'ticker_color', 'ticker_bg', 'ticker_speed', 'ticker_position',
        'image', 'image_position', 'image_size',
        'duration', 'is_active', 'sort_order',
        'start_at', 'end_at', 'days', 'time_from', 'time_to', 'device_ids',
        'layout', 'zones', 'orientation', 'kind', 'channel',
    ];

    /** Layouts: label + number of extra zones (B, C) besides the main welcome zone A. */
    public const LAYOUTS = [
        'full' => ['เต็มจอ', 0],
        'main-side' => ['หลัก 2/3 + ข้าง 1/3', 1],
        'side-main' => ['ข้าง 1/3 + หลัก 2/3', 1],
        'half' => ['ครึ่ง / ครึ่ง', 1],
        'three' => ['3 ส่วนเท่ากัน', 2],
        'main-two' => ['หลัก 2/3 + 2 ช่องซ้อน', 2],
    ];

    /** Slide types: a welcome message, or an album (pictures / videos playing full-size in zone A). */
    public const KINDS = ['welcome' => '💬 ข้อความต้อนรับ', 'album' => '🖼 อัลบั้มรูป / วิดีโอ'];

    /** zones[0], zones[1] = extra zones B / C; zones[2] = the album of an album slide (same shape). */
    public const ALBUM_ZONE = 2;

        public const DAY_NAMES = [1 => 'จ.', 2 => 'อ.', 3 => 'พ.', 4 => 'พฤ.', 5 => 'ศ.', 6 => 'ส.', 7 => 'อา.'];

    protected $casts = [
        'text_shadow' => 'boolean',
        'is_active' => 'boolean',
        'video_sound' => 'boolean',
        'wait_video' => 'boolean',
        'wait_music' => 'boolean',
        'music_volume' => 'integer',
        'title_size' => 'integer',
        'subtitle_size' => 'integer',
        'bg_overlay' => 'integer',
        'image_size' => 'integer',
        'duration' => 'integer',
        'sort_order' => 'integer',
        'start_at' => 'datetime',
        'end_at' => 'datetime',
        'device_ids' => 'array',
        'zones' => 'array',
    ];

    public function scopePlaylist($query)
    {
        return $query->where('is_active', true)->orderBy('sort_order')->orderBy('id');
    }

    /** Active slides whose schedule and device targeting allow them on screen right now. */
    public static function onAirNow(?Device $device = null): \Illuminate\Support\Collection
    {
        $now = now();

        return static::playlist()->get()
            ->filter(fn (Slide $s) => $s->scheduleState($now) === 'on' && $s->showsOn($device) && ! $s->isEmptyAlbum())
            ->values();
    }

    /**
     * The admin pinned a device to $channel ("ค้างช่อง N"): that channel's slide goes on screen right away,
     * even outside its schedule or device targeting. A switched-off slide ("ปิด") stays off.
     */
    public static function withPinnedChannel(\Illuminate\Support\Collection $onAir, ?int $channel): \Illuminate\Support\Collection
    {
        if (! $channel || $onAir->contains(fn (Slide $s) => (int) $s->channel === $channel)) {
            return $onAir;
        }
        $pinned = static::pinnedFor($channel);

        return $pinned ? $onAir->push($pinned)->sortBy([['sort_order', 'asc'], ['id', 'asc']])->values() : $onAir;
    }

    /** First switched-on, non-empty slide on $channel, ignoring schedule / targeting. */
    public static function pinnedFor(int $channel): ?Slide
    {
        return static::playlist()->where('channel', $channel)->get()->first(fn (Slide $s) => ! $s->isEmptyAlbum());
    }

    /**
     * Device targeting (schedule not included). The slide's orientation is not a filter: every TV gets the
     * slide and turns its picture to the slide's orientation while it is on screen (see displayOrientation()).
     */
    public function showsOn(?Device $device): bool
    {
        return Device::targets($this->device_ids, $device);
    }

    /** How the TV plays this slide: 'landscape', 'portrait', or 'any' = the way that TV hangs. */
    public function displayOrientation(): string
    {
        return in_array($this->orientation, ['landscape', 'portrait'], true) ? $this->orientation : 'any';
    }

    public function extraZoneCount(): int
    {
        return self::LAYOUTS[$this->layout][1] ?? 0;
    }

    /** All uploaded files used by this slide (for copy / delete). */
    public function zoneFiles(): array
    {
        $files = [];
        foreach ((array) $this->zones as $zone) {
            foreach ($zone['items'] ?? [] as $item) {
                $files[] = $item['path'];
            }
        }

        return $files;
    }

    /**
     * Earliest moment after $now when this slide will be on air (within ~8 days of its next possible start),
     * or null. Candidates are the only instants an "on" window can begin at: start_at, midnight of a day,
     * and the daily time_from.
     */
    public function nextStart(?\DateTimeInterface $now = null): ?\Illuminate\Support\Carbon
    {
        $now = \Illuminate\Support\Carbon::instance($now ?? now());
        if ($this->end_at && $this->end_at->lte($now)) {
            return null;
        }
        $base = $this->start_at && $this->start_at->gt($now) ? $this->start_at->copy() : $now->copy();

        $candidates = [$base];
        for ($d = 0; $d <= 8; $d++) {
            $day = $base->copy()->startOfDay()->addDays($d);
            $candidates[] = $day;
            if ($this->time_from) {
                [$h, $m, $sec] = array_map('intval', explode(':', $this->time_from.':0:0'));
                $candidates[] = $day->copy()->setTime($h, $m, $sec);
            }
        }

        $best = null;
        foreach ($candidates as $c) {
            if ($c->lte($now) || $c->lt($base)) {
                continue;
            }
            if ($this->scheduleState($c) === 'on' && ($best === null || $c->lt($best))) {
                $best = $c;
            }
        }

        return $best;
    }

    /** @return array<int> ISO weekdays this slide may show on (empty = every day) */
    public function dayList(): array
    {
        return $this->days ? array_map('intval', explode(',', $this->days)) : [];
    }

    /**
     * 'on'      = may show now
     * 'waiting' = schedule starts later / outside today's days or hours
     * 'ended'   = end date has passed
     */
    public function scheduleState(?\DateTimeInterface $at = null): string
    {
        $at = \Illuminate\Support\Carbon::instance($at ?? now());

        if ($this->end_at && $at->gt($this->end_at)) {
            return 'ended';
        }
        if ($this->start_at && $at->lt($this->start_at)) {
            return 'waiting';
        }
        if ($this->days && ! in_array($at->isoWeekday(), $this->dayList(), true)) {
            return 'waiting';
        }
        if ($this->time_from || $this->time_to) {
            $t = $at->format('H:i:s');
            $from = $this->time_from ?: '00:00:00';
            $to = $this->time_to ?: '23:59:59';
            $inside = $from <= $to
                ? ($t >= $from && $t <= $to)
                : ($t >= $from || $t <= $to);            // window crosses midnight, e.g. 22:00-02:00
            if (! $inside) {
                return 'waiting';
            }
        }

        return 'on';
    }

    /** Human readable schedule for the admin list. */
    public function scheduleSummary(): ?string
    {
        $parts = [];
        if ($this->start_at || $this->end_at) {
            $parts[] = ($this->start_at ? $this->start_at->format('d/m/Y H:i') : '…')
                .' – '.($this->end_at ? $this->end_at->format('d/m/Y H:i') : '…');
        }
        if ($this->days) {
            $parts[] = implode(' ', array_map(fn ($d) => self::DAY_NAMES[$d] ?? $d, $this->dayList()));
        }
        if ($this->time_from || $this->time_to) {
            $parts[] = substr($this->time_from ?: '00:00', 0, 5).'–'.substr($this->time_to ?: '23:59', 0, 5).' น.';
        }

        return $parts ? implode(' · ', $parts) : null;
    }

    /** Shape sent to the display page and used by the admin live preview. */
    public function toDisplayArray(): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'subtitle' => $this->subtitle,
            'title_color' => $this->title_color,
            'subtitle_color' => $this->subtitle_color,
            'title_size' => $this->title_size,
            'subtitle_size' => $this->subtitle_size,
            'font' => $this->font,
            'text_align' => $this->text_align,
            'v_align' => $this->v_align,
            'text_shadow' => $this->text_shadow,
            'animation' => $this->animation,
            'bg_color' => $this->bg_color,
            'bg_color2' => $this->bg_color2,
            // Relative URLs so they work whichever address the TV uses to reach the server.
            'bg_image' => $this->bg_image ? '/'.$this->bg_image : null,
            'bg_fit' => $this->bg_fit,
            'bg_overlay' => $this->bg_overlay,
            'bg_video' => $this->bg_video ? '/'.$this->bg_video : null,
            'video_sound' => $this->video_sound,
            'wait_video' => $this->wait_video,
            'music' => $this->displayMusic(),
            'ticker' => $this->displayTicker(),
            'image' => $this->image ? '/'.$this->image : null,
            'image_position' => $this->image_position,
            'image_size' => $this->image_size,
            'duration' => $this->duration,
            'layout' => $this->layout ?: 'full',
            'orientation' => $this->displayOrientation(),
            'zones' => $this->displayZones(),
            'kind' => $this->isAlbum() ? 'album' : 'welcome',
            'album' => $this->isAlbum() ? self::zoneArray(((array) $this->zones)[self::ALBUM_ZONE] ?? []) : null,
            'channel' => $this->channel,
            'label' => $this->label(),
        ];
    }

    public const TICKER_MODES = ['global' => 'ใช้ตัวอักษรวิ่งรวม', 'own' => 'ข้อความวิ่งของรายการนี้', 'off' => 'ไม่แสดง'];

    /** Ticker shown while this slide is on screen (already resolved: the TV doesn't need the screen-wide one). */
    public function displayTicker(?array $global = null): array
    {
        return match ($this->ticker_mode ?: 'global') {
            'own' => Setting::ticker(true, (string) $this->ticker_text, $this->ticker_color, $this->ticker_bg, $this->ticker_speed, $this->ticker_position),
            'off' => Setting::ticker(false, '', null, null, null, null),
            default => $global ?? Setting::screen()['ticker'],
        };
    }

    /** What the TV plays while this slide is on screen. */
    public function displayMusic(): array
    {
        $mode = $this->music_mode ?: 'global';
        if ($mode === 'own' && ! ($this->music && is_file(public_path($this->music)))) {
            $mode = 'global'; // "own" without a file falls back to the shared background music
        }

        return [
            'mode' => $mode,
            'url' => $mode === 'own' ? MusicLibrary::url($this->music) : null,
            'volume' => (int) ($this->music_volume ?? 80),
            'wait' => $mode === 'own' && (bool) $this->wait_music,
        ];
    }

    public function isAlbum(): bool
    {
        return $this->kind === 'album';
    }

    /** An album whose files were all removed: nothing to show, so the TV skips it. */
    public function isEmptyAlbum(): bool
    {
        return $this->isAlbum() && empty(((array) $this->zones)[self::ALBUM_ZONE]['items'] ?? []);
    }

    /** Short label for lists: the name, else the title, else (album) "อัลบั้ม N รายการ". */
    public function label(): string
    {
        if ($this->name) {
            return $this->name;
        }
        if (trim((string) $this->title) === '') {
            if ($this->isAlbum()) {
                return 'อัลบั้ม '.count(((array) $this->zones)[self::ALBUM_ZONE]['items'] ?? []).' ไฟล์';
            }
            if (trim((string) $this->subtitle) !== '') {
                return \Illuminate\Support\Str::limit(str_replace("\n", ' ', (string) $this->subtitle), 60);
            }

            return '(ไม่มีหัวเรื่อง) #'.$this->id;
        }

        return \Illuminate\Support\Str::limit(str_replace("\n", ' ', (string) $this->title), 60);
    }

    /** Channel name for pickers and cards: the slide's name, else its type ("💬 ข้อความต้อนรับ"). */
    public function channelName(int $limit = 30): string
    {
        return $this->name ? \Illuminate\Support\Str::limit($this->name, $limit) : self::KINDS[$this->isAlbum() ? 'album' : 'welcome'];
    }

    private function displayZones(): array
    {
        return array_map([self::class, 'zoneArray'], array_slice(array_values((array) $this->zones), 0, $this->extraZoneCount()));
    }

    private static function zoneArray(array $z): array
    {
        return [
            'type' => ($z['type'] ?? 'media') === 'web' ? 'web' : 'media',
            'url' => $z['url'] ?? null,
            'fit' => ($z['fit'] ?? 'cover') === 'contain' ? 'contain' : 'cover',
            'bg' => $z['bg'] ?? '#000000',
            'seconds' => (int) ($z['seconds'] ?? 8),
            'sound' => (bool) ($z['sound'] ?? false),
            'items' => array_map(fn ($i) => ['src' => '/'.$i['path'], 'kind' => $i['kind']], $z['items'] ?? []),
        ];
    }
}
