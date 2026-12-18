@extends('layouts.admin')

@section('title', 'รายการข้อความต้อนรับ')

@push('head')
<style>
    .head { display: flex; align-items: flex-end; gap: 16px; margin-bottom: 20px; }
    .head > div { margin-right: auto; }
    .tv-info { padding: 12px 16px; margin-bottom: 20px; display: flex; gap: 10px; align-items: center; flex-wrap: wrap; }
    .tv-info code { background: #eef2ff; color: var(--brand); padding: 2px 8px; border-radius: 6px; font-size: 15px; }
    .grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(320px, 1fr)); gap: 18px; }
    .slide-card { overflow: hidden; display: flex; flex-direction: column; }
    .slide-card.off { opacity: .55; }
    .thumb { aspect-ratio: 16 / 9; width: 100%; }
    .meta { padding: 12px 14px 4px; }
    .meta strong { display: block; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .meta .row { color: var(--muted); font-size: 13px; display: flex; gap: 12px; flex-wrap: wrap; }
    .badge { display: inline-block; padding: 1px 8px; border-radius: 99px; font-size: 12px; font-weight: 600; }
    .badge.on { background: #d1fae5; color: var(--ok); }
    .badge.off { background: #f3f4f6; color: var(--muted); }
    .badge.ch { background: #fef3c7; color: #92400e; }
    .actions { padding: 10px 14px 14px; display: flex; gap: 6px; flex-wrap: wrap; margin-top: auto; }
    .actions form { margin: 0; }
    .empty { padding: 60px 20px; text-align: center; color: var(--muted); }
    .dev-filter { display: flex; gap: 10px; align-items: center; flex-wrap: wrap; margin: -6px 0 18px; }
    .dev-filter label { font-weight: 600; }
    .dev-filter select { width: auto; min-width: 260px; }
</style>
@endpush

@section('content')
<div class="head">
    <div>
        <h1>ข้อความต้อนรับ</h1>
        <p class="sub" style="margin:0">รายการที่ "กำลังแสดง" จะวนบนจอทีวีตามลำดับและตารางเวลา — แก้ไขแล้วจอจะอัปเดตเองภายใน 5 วินาที</p>
    </div>
    <a class="btn btn-primary" href="{{ route('slides.create', $device ? ['device' => $device->id] : []) }}">+ เพิ่มข้อความต้อนรับ{{ $device ? ' ให้เครื่องนี้' : '' }}</a>
</div>

@if ($devices->isNotEmpty())
    <form class="dev-filter" method="GET" action="{{ route('slides.index') }}">
        <label for="devFilter">📺 ดูรายการของเครื่อง</label>
        <select id="devFilter" name="device" onchange="this.form.submit()">
            <option value="">ทุกเครื่อง (แสดงทั้งหมด)</option>
            @foreach ($devices as $d)
                <option value="{{ $d->id }}" @selected($device && $device->id === $d->id)>{{ $d->label() }}</option>
            @endforeach
        </select>
        @if ($device)
            <span class="hint">แสดง {{ $slides->count() }} รายการที่ส่งไปเครื่องนี้ (รวมรายการที่ตั้งเป็น "ทุกเครื่อง")</span>
        @endif
        <noscript><button class="btn btn-sm" type="submit">ดู</button></noscript>
    </form>
@endif

<div class="card tv-info">
    <span>📺 ที่อยู่เซิร์ฟเวอร์สำหรับตั้งค่าในแอป Android TV:</span>
    @php
        $host = request()->getSchemeAndHttpHost();
        if (in_array(request()->getHost(), ['127.0.0.1', 'localhost'], true)) {
            $host = rtrim(config('app.url'), '/');   // the LAN address from .env APP_URL
        }
    @endphp
    <code>{{ $host }}</code>
    <span class="hint">· หน้าจอแสดงผล: <a href="{{ route('display') }}" target="_blank">{{ $host }}/display</a></span>
</div>

@if ($slides->isEmpty())
    <div class="card empty">
        ยังไม่มีข้อความต้อนรับ<br><br>
        <a class="btn btn-primary" href="{{ route('slides.create') }}">+ สร้างรายการแรก</a>
    </div>
@else
    <div class="grid">
        @foreach ($slides as $slide)
            <div class="card slide-card {{ $slide->is_active ? '' : 'off' }}">
                <div class="thumb wd-viewport" data-orientation="{{ $slide->orientation }}" data-slide='@json($slide->toDisplayArray())'><div class="wd-stage"></div></div>
                <div class="meta">
                    <strong title="{{ $slide->title }}">{{ $slide->label() }}</strong>
                    <div class="row">
                        @php $state = $slide->is_active ? $slide->scheduleState() : 'hidden'; @endphp
                        <span class="badge {{ $state === 'on' ? 'on' : 'off' }}">{{ ['on' => '● กำลังแสดง', 'waiting' => 'รอเวลา', 'ended' => 'หมดเวลา', 'hidden' => '⚫ ปิดอยู่'][$state] }}</span>
                        @if ($slide->channel)<span class="badge ch" title="กดเลข {{ $slide->channel }} บนรีโมท">📡 ช่อง {{ $slide->channel }}: {{ $slide->channelName() }}</span>@endif
                        <span>ลำดับ {{ $slide->sort_order }}</span>
                        @if ($slide->isAlbum())
                            <span>🖼 อัลบั้ม {{ count(((array) $slide->zones)[\App\Models\Slide::ALBUM_ZONE]['items'] ?? []) }} ไฟล์ (เล่นจนครบ)</span>
                        @else
                            <span>{{ $slide->duration }} วินาที</span>
                        @endif
                        @if ($slide->layout && $slide->layout !== 'full')<span>▦ {{ \App\Models\Slide::LAYOUTS[$slide->layout][0] ?? $slide->layout }}</span>@endif
                        @if ($slide->orientation === 'portrait')<span>▯ แนวตั้ง</span>@elseif ($slide->orientation === 'landscape')<span>▭ แนวนอน</span>@endif
                        @if ($slide->music_mode === 'own' && $slide->music)<span title="{{ $slide->music_name }}">🎵 เพลงเฉพาะ{{ $slide->wait_music ? ' (จนจบ)' : ' (วนซ้ำ)' }}</span>@elseif ($slide->music_mode === 'off')<span>🔇 ไม่มีเพลง</span>@endif
                        @if ($slide->ticker_mode === 'own')<span title="{{ $slide->ticker_text }}">📰 ข้อความวิ่งเฉพาะ</span>@elseif ($slide->ticker_mode === 'off')<span>📰 ไม่มีข้อความวิ่ง</span>@endif
                        <span>แก้ไข {{ $slide->updated_at?->format('d/m/Y H:i') }}</span>
                    </div>
                    <div class="row" style="margin-top:2px">📺 {{ \App\Models\Device::describeTargets($slide->device_ids) }}</div>
                    @if ($sum = $slide->scheduleSummary())
                        <div class="row" style="margin-top:2px">🗓 {{ $sum }}</div>
                    @endif
                </div>
                <div class="actions">
                    <a class="btn btn-sm" href="{{ route('slides.edit', $slide) }}">แก้ไข</a>
                    <a class="btn btn-sm" href="{{ route('display', ['slide' => $slide->id]) }}" target="_blank" rel="noopener" title="เปิดดูรายการนี้เต็มจอ (ดูได้แม้ซ่อนอยู่หรือยังไม่ถึงเวลา)">🖥️ เปิดจอแสดงผล</a>
                    <form method="POST" action="{{ route('slides.toggle', $slide) }}">
                        @csrf
                        <button class="btn btn-sm" type="submit" title="{{ $slide->is_active ? 'ปิดช่องนี้: ไม่ขึ้นบนจอและกดเลขบนรีโมทไม่ได้' : 'เปิดช่องนี้กลับมาแสดงบนจอ' }}">{{ $slide->is_active ? '⚫ ปิด' : '🟢 เปิด' }}</button>
                    </form>
                    <form method="POST" action="{{ route('slides.duplicate', $slide) }}">
                        @csrf
                        <button class="btn btn-sm" type="submit">คัดลอก</button>
                    </form>
                    <form method="POST" action="{{ route('slides.destroy', $slide) }}" onsubmit="return confirm('ลบรายการนี้และรูปที่อัปโหลดไว้?')">
                        @csrf @method('DELETE')
                        <button class="btn btn-sm btn-danger" type="submit">ลบ</button>
                    </form>
                </div>
            </div>
        @endforeach
    </div>
@endif
@endsection

@push('scripts')
<script>
    (function () {
        var thumbs = document.querySelectorAll('.thumb');
        function render() {
            for (var i = 0; i < thumbs.length; i++) {
                var vp = thumbs[i], stage = vp.querySelector('.wd-stage');
                if (!stage.firstChild) {
                    var data = JSON.parse(vp.getAttribute('data-slide'));
                    var portrait = vp.getAttribute('data-orientation') === 'portrait';
                    WelcomeRender.setStageSize(stage, portrait);
                    var el = WelcomeRender.buildSlide(data, { portrait: portrait });
                    var v = el.querySelector('.wd-bgvideo');
                    if (v) { v.preload = 'metadata'; v.src = v.getAttribute('data-src') + '#t=0.5'; }
                    el.className += ' wd-active';
                    el.className = el.className.replace(/wd-anim-\S+/, 'wd-anim-none');
                    stage.appendChild(el);
                }
                WelcomeRender.fitStage(vp, stage);
            }
        }
        window.addEventListener('resize', render);
        render();
    })();
</script>
@endpush
