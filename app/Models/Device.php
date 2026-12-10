<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Device extends Model
{
    /** A device that has not polled for this long is shown as offline (it polls every 5 s). */
    public const ONLINE_SECONDS = 30;

    protected $fillable = ['uid', 'name', 'ip', 'model', 'screen', 'orientation', 'current_slide_id', 'command', 'last_seen_at', 'play_mode', 'play_channel',
        'storage_free', 'storage_total', 'cache_bytes'];

    /** How the device runs through its slides. The remote's number keys override this on the TV until OK is pressed. */
    public const PLAY_MODES = ['loop' => '🔁 วนตามลำดับ', 'shuffle' => '🔀 สุ่ม', 'fixed' => '📌 ค้างช่อง'];

    public static function bytes(?int $b): string
    {
        if ($b === null) {
            return '-';
        }
        foreach (['GB' => 1 << 30, 'MB' => 1 << 20, 'KB' => 1 << 10] as $unit => $size) {
            if ($b >= $size) {
                return round($b / $size, $b >= 10 * $size ? 0 : 1).' '.$unit;
            }
        }

        return $b.' B';
    }

    /** "ว่าง 3.2 GB / 8 GB · ไฟล์ในเครื่อง 120 MB", or null when the device never reported it (browsers, old app). */
    public function storageText(): ?string
    {
        if ($this->storage_free === null) {
            return null;
        }

        return 'ว่าง '.self::bytes($this->storage_free).' / '.self::bytes($this->storage_total)
            .($this->cache_bytes !== null ? ' · ไฟล์ในเครื่อง '.self::bytes($this->cache_bytes) : '');
    }

    /** Free space under 500 MB: new videos may no longer fit. */
    public function storageLow(): bool
    {
        return $this->storage_free !== null && $this->storage_free < 500 * (1 << 20);
    }

    /** Sent to the TV: ['mode' => loop|shuffle|fixed, 'channel' => 1-9|null]. */
    public static function playFor(?self $device): array
    {
        $mode = $device && array_key_exists((string) $device->play_mode, self::PLAY_MODES) ? $device->play_mode : 'loop';
        $channel = $mode === 'fixed' ? (int) $device->play_channel : null;
        if ($mode === 'fixed' && ($channel < 1 || $channel > 9)) {
            $mode = 'loop';
            $channel = null;
        }

        return ['mode' => $mode, 'channel' => $channel];
    }

    public const ORIENTATIONS = [
        'landscape' => 'แนวนอน',
        'portrait' => 'แนวตั้ง (หมุนภาพตามเข็ม)',
        'portrait-ccw' => 'แนวตั้ง (หมุนภาพทวนเข็ม)',
    ];

    /** Orientation this device should render in: its own setting, else the screen-wide default. */
    public function effectiveOrientation(): string
    {
        return $this->orientation ?: Setting::defaultOrientation();
    }

    protected $casts = ['last_seen_at' => 'datetime'];

    public function isOnline(): bool
    {
        return $this->last_seen_at && $this->last_seen_at->gt(now()->subSeconds(self::ONLINE_SECONDS));
    }

    public function label(): string
    {
        return $this->name ?: ($this->model ? $this->model.' ('.$this->ip.')' : 'เครื่อง #'.$this->id);
    }

    public function currentSlide()
    {
        return $this->belongsTo(Slide::class, 'current_slide_id');
    }

    /** True when a target list (null = everyone) includes this device. */
    public static function targets(?array $deviceIds, ?Device $device): bool
    {
        if ($deviceIds === null || $deviceIds === []) {
            return true;
        }

        return $device !== null && in_array($device->id, array_map('intval', $deviceIds), true);
    }

    public static function describeTargets(?array $deviceIds): string
    {
        if (! $deviceIds) {
            return 'ทุกเครื่อง';
        }
        $names = static::whereIn('id', $deviceIds)->get()->map->label();

        return $names->isEmpty() ? '(เครื่องที่เลือกถูกลบไปแล้ว)' : $names->implode(', ');
    }
}
