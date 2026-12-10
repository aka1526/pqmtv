<?php

namespace App\Models;

use App\Support\MusicLibrary;
use Illuminate\Database\Eloquent\Model;

/** Simple key/value store for screen-wide options (background music, ...). */
class Setting extends Model
{
    protected $primaryKey = 'key';
    public $incrementing = false;
    protected $keyType = 'string';
    protected $fillable = ['key', 'value'];

    public static function get(string $key, $default = null)
    {
        $row = static::find($key);

        return $row ? $row->value : $default;
    }

    public static function put(string $key, $value): void
    {
        static::updateOrCreate(['key' => $key], ['value' => $value]);
    }

    public const TICKER_SPEEDS = ['slow' => 80, 'medium' => 150, 'fast' => 260]; // px per second on the 1920 stage

    /** Screen-wide overlays (like a signage player): scrolling news ticker + clock. */
    public static function screen(): array
    {
        return [
            'ticker' => static::ticker(
                (bool) static::get('ticker_enabled', '0'),
                (string) static::get('ticker_text', ''),
                static::get('ticker_color', '#FFFFFF'),
                static::get('ticker_bg', '#B91C1C'),
                static::get('ticker_speed', 'medium'),
                static::get('ticker_position', 'bottom'),
            ),
            'clock' => [
                'enabled' => (bool) static::get('clock_enabled', '0'),
                'show_date' => (bool) static::get('clock_show_date', '1'),
            ],
        ];
    }

    /** Ticker shape sent to the TV; shared by the screen-wide ticker and a slide's own ticker. */
    public static function ticker(bool $enabled, string $text, ?string $color, ?string $bg, ?string $speed, ?string $position): array
    {
        $lines = static::tickerLines($text);
        $speed = array_key_exists((string) $speed, self::TICKER_SPEEDS) ? $speed : 'medium';

        return [
            'enabled' => $enabled && $lines !== [],
            'messages' => $lines,
            'color' => $color ?: '#FFFFFF',
            'bg' => $bg ?: '#B91C1C',
            'speed' => self::TICKER_SPEEDS[$speed],
            'speed_name' => $speed,
            'position' => $position === 'top' ? 'top' : 'bottom',
            'raw' => $text,
        ];
    }

    /** Up to 3 messages, one per line. */
    public static function tickerLines(?string $text): array
    {
        return array_slice(array_values(array_filter(array_map('trim', preg_split('/\r?\n/', (string) $text)))), 0, 3);
    }

    public static function defaultOrientation(): string
    {
        $o = static::get('orientation', 'landscape');

        return array_key_exists($o, Device::ORIENTATIONS) ? $o : 'landscape';
    }

    /** "Coming Soon" / standby screen shown when nothing is on air. */
    public static function standby(?\Illuminate\Support\Carbon $next = null, ?string $nextName = null): array
    {
        $logo = static::get('standby_logo');
        $bg = static::get('standby_bg_image');

        return [
            'mode' => static::get('standby_mode', 'coming_soon') === 'black' ? 'black' : 'coming_soon',
            'title' => static::get('standby_title', 'Coming Soon'),
            'subtitle' => static::get('standby_subtitle', 'พบกันเร็ว ๆ นี้'),
            'title_color' => static::get('standby_title_color', '#FFFFFF'),
            'bg_color' => static::get('standby_bg_color', '#0F172A'),
            'bg_image' => $bg ? '/'.$bg : null,
            'logo' => $logo ? '/'.$logo : null,
            'show_clock' => (bool) static::get('standby_show_clock', '1'),
            'show_next' => (bool) static::get('standby_show_next', '1'),
            'next' => $next ? ['name' => $nextName, 'label' => static::thaiWhen($next)] : null,
        ];
    }

    /** "วันนี้ 08:00 น." / "พรุ่งนี้ 08:00 น." / "ศ. 12 ธ.ค. 08:00 น." */
    public static function thaiWhen(\Illuminate\Support\Carbon $at): string
    {
        $months = ['', 'ม.ค.', 'ก.พ.', 'มี.ค.', 'เม.ย.', 'พ.ค.', 'มิ.ย.', 'ก.ค.', 'ส.ค.', 'ก.ย.', 'ต.ค.', 'พ.ย.', 'ธ.ค.'];
        $time = $at->format('H:i').' น.';
        if ($at->isToday()) {
            return 'วันนี้ '.$time;
        }
        if ($at->isTomorrow()) {
            return 'พรุ่งนี้ '.$time;
        }

        return Slide::DAY_NAMES[$at->isoWeekday()].' '.$at->day.' '.$months[$at->month].' '.$time;
    }

    /** Background music block sent to the display page: a playlist taken from the music library. */
    public static function music(): array
    {
        $tracks = [];
        foreach (static::musicPlaylist() as $path) {
            $tracks[] = ['url' => MusicLibrary::url($path), 'name' => MusicLibrary::name($path)];
        }

        return [
            'tracks' => $tracks,
            'url' => $tracks[0]['url'] ?? null,
            'enabled' => (bool) static::get('music_enabled', '1') && $tracks,
            'volume' => (int) static::get('music_volume', 60),
            'shuffle' => (bool) static::get('music_shuffle', '0'),
        ];
    }

    /** Library paths chosen for the background playlist, in order (files that disappeared are skipped). */
    public static function musicPlaylist(): array
    {
        $raw = static::get('music_playlist');
        $list = $raw !== null ? (array) json_decode($raw, true) : array_filter([static::get('music_file')]); // older single-song setting
        $library = array_column(MusicLibrary::all(), 'path');

        return array_values(array_filter($list, fn ($p) => in_array($p, $library, true)));
    }
}
