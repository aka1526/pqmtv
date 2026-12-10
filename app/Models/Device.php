<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Device extends Model
{
    /** A device that has not polled for this long is shown as offline (it polls every 5 s). */
    public const ONLINE_SECONDS = 30;

    protected $fillable = ['uid', 'name', 'ip', 'model', 'screen', 'orientation', 'current_slide_id', 'command', 'last_seen_at'];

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
