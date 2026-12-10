@php $state = $p->state(); @endphp
<div class="card item">
    <div class="swatch" style="background:{{ $p->bg_color }};color:{{ $p->text_color }}">
        @if ($p->image)<img src="/{{ $p->image }}" alt="">@else Aa @endif
    </div>
    <div class="body">
        <div class="msg">{{ $p->message ?: '(รูปภาพ)' }}</div>
        <div class="meta">
            <span class="badge {{ $state }}">{{ ['live' => '● กำลังแสดง', 'scheduled' => 'ตั้งเวลา', 'ended' => 'จบแล้ว'][$state] }}</span>
            {{ ['center' => 'กล่องกลางจอ', 'fullscreen' => 'เต็มจอ', 'banner' => 'แถบล่าง'][$p->style] ?? $p->style }}
            · {{ $p->starts_at->format('d/m H:i') }} – {{ $p->ends_at ? $p->ends_at->format('d/m H:i') : 'จนกว่าจะหยุด' }}
            · 📺 {{ \App\Models\Device::describeTargets($p->device_ids) }}
        </div>
    </div>
    @if ($state !== 'ended')
        <form method="POST" action="{{ route('popups.stop', $p) }}">
            @csrf <button class="btn btn-sm btn-danger" type="submit">⏹ หยุด</button>
        </form>
    @else
        <form method="POST" action="{{ route('popups.resend', $p) }}">
            @csrf <button class="btn btn-sm" type="submit">↻ ส่งซ้ำ</button>
        </form>
        <form method="POST" action="{{ route('popups.destroy', $p) }}">
            @csrf @method('DELETE') <button class="btn btn-sm" type="submit" title="ลบ">🗑</button>
        </form>
    @endif
</div>
