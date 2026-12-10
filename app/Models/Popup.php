<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Popup extends Model
{
    protected $fillable = [
        'style', 'message', 'text_color', 'bg_color', 'font_size', 'image', 'chime',
        'starts_at', 'ends_at', 'device_ids',
    ];

    protected $casts = [
        'chime' => 'boolean',
        'font_size' => 'integer',
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
        'device_ids' => 'array',
    ];

    /** Pop-ups that are on air now or scheduled for later (not finished). */
    public function scopeOngoing($query)
    {
        return $query->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>', now()));
    }

    public function scopeActiveNow($query)
    {
        return $query->ongoing()->where('starts_at', '<=', now());
    }

    public function state(): string
    {
        if ($this->ends_at && $this->ends_at->lte(now())) {
            return 'ended';
        }

        return $this->starts_at->gt(now()) ? 'scheduled' : 'live';
    }

    public function toDisplayArray(): array
    {
        return [
            'id' => $this->id,
            'style' => $this->style,
            'message' => $this->message,
            'text_color' => $this->text_color,
            'bg_color' => $this->bg_color,
            'font_size' => $this->font_size,
            'image' => $this->image ? '/'.$this->image : null,
            'chime' => $this->chime,
            // remaining time (not a clock time) so a TV box with a wrong clock still hides it on time
            'remaining_ms' => $this->ends_at ? max(0, $this->ends_at->getTimestampMs() - now()->getTimestampMs()) : null,
        ];
    }
}
