@extends('layouts.admin')

@section('title', 'ข้อความด่วน')

@push('head')
<style>
    .layout { display: grid; grid-template-columns: minmax(360px, 520px) 1fr; gap: 24px; align-items: start; }
    @media (max-width: 1000px) { .layout { grid-template-columns: 1fr; } }
    fieldset { border: 1px solid var(--line); border-radius: var(--radius); background: #fff; padding: 18px; margin: 0 0 16px; }
    legend { font: 600 16px "Kanit", sans-serif; float: left; width: 100%; padding: 0; margin-bottom: 12px; }
    .f { margin-bottom: 14px; clear: both; }
    .f:last-child { margin-bottom: 0; }
    .cols { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; clear: both; }
    .seg { display: inline-flex; border: 1px solid #d1d5db; border-radius: 8px; overflow: hidden; flex-wrap: wrap; }
    .seg label { margin: 0; font-weight: 400; cursor: pointer; }
    .seg input { display: none; }
    .seg span { display: block; padding: 6px 12px; border-left: 1px solid #d1d5db; }
    .seg label:first-child span { border-left: 0; }
    .seg input:checked + span { background: var(--brand); color: #fff; }
    .color { display: flex; gap: 8px; align-items: center; }
    .color input[type=color] { width: 46px; height: 38px; padding: 2px; border: 1px solid #d1d5db; border-radius: 8px; background: #fff; flex-shrink: 0; }
    .color input[type=text] { font-family: monospace; text-transform: uppercase; }
    .check { display: flex; gap: 8px; align-items: center; font-weight: 600; cursor: pointer; }
    .check input { width: 18px; height: 18px; }
    input[type=datetime-local] { width: 100%; padding: 8px 10px; border: 1px solid #d1d5db; border-radius: 8px; font: inherit; }
    .quick { display: flex; gap: 6px; flex-wrap: wrap; margin-top: 8px; }
    .quick button { font-size: 13px; padding: 4px 10px; }
    .send { width: 100%; justify-content: center; padding: 12px; font-size: 17px; background: #b91c1c; border-color: #b91c1c; }
    .send:hover { background: #991b1b; border-color: #991b1b; }

    .pv { aspect-ratio: 16 / 9; width: 100%; border-radius: var(--radius); background: linear-gradient(135deg, #1e3a8a, #7c3aed); position: relative; overflow: hidden; margin-bottom: 20px; box-shadow: 0 10px 30px rgba(0,0,0,.18); }
    .pv .stage { position: absolute; left: 0; top: 0; width: 1920px; height: 1080px; transform-origin: 0 0; }

    h2 { font: 600 18px "Kanit", sans-serif; margin: 0 0 10px; display: flex; align-items: center; gap: 10px; }
    h2 form { margin: 0 0 0 auto; }
    .item { padding: 12px 14px; display: flex; gap: 12px; align-items: center; margin-bottom: 8px; }
    .swatch { width: 44px; height: 44px; border-radius: 8px; flex-shrink: 0; display: grid; place-items: center; font-weight: 700; overflow: hidden; }
    .swatch img { width: 100%; height: 100%; object-fit: cover; }
    .item .body { flex: 1; min-width: 0; }
    .item .msg { font-weight: 600; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .item .meta { color: var(--muted); font-size: 13px; }
    .item form { margin: 0; }
    .badge { display: inline-block; padding: 1px 8px; border-radius: 99px; font-size: 12px; font-weight: 600; }
    .badge.live { background: #fee2e2; color: #b91c1c; }
    .badge.scheduled { background: #e0e7ff; color: #3730a3; }
    .badge.ended { background: #f3f4f6; color: var(--muted); }
    .none { color: var(--muted); padding: 14px; }
</style>
@endpush

@section('content')
<h1>📢 ข้อความด่วน (Pop-up)</h1>
<p class="sub">ส่งข้อความหรือรูปขึ้นทับจอทีวีทันที หรือตั้งเวลาล่วงหน้า — เช่น "ขอต้อนรับคุณ... ที่มาถึงแล้ว", ประกาศเรียกพบ, แจ้งเหตุฉุกเฉิน</p>

<div class="layout">
    <form method="POST" action="{{ route('popups.store') }}" enctype="multipart/form-data" id="popupForm">
        @csrf
        <fieldset>
            <legend>ข้อความ</legend>
            <div class="f">
                <textarea name="message" id="message" rows="3" placeholder="เช่น ยินดีต้อนรับ คุณสมชาย ใจดี">{{ old('message') }}</textarea>
            </div>
            <div class="f">
                <label>รูปภาพ <span class="hint">(ไม่บังคับ — แสดงคู่กับข้อความ หรือรูปอย่างเดียว)</span></label>
                <input type="file" name="image_file" id="image_file" accept="image/*">
            </div>
            <div class="f">
                <label>รูปแบบ</label>
                <div class="seg">
                    @foreach (['center' => 'กล่องกลางจอ', 'fullscreen' => 'เต็มจอ', 'banner' => 'แถบล่าง'] as $v => $l)
                        <label><input type="radio" name="style" value="{{ $v }}" @checked(old('style', 'center') === $v)><span>{{ $l }}</span></label>
                    @endforeach
                </div>
            </div>
            <div class="cols">
                <div class="f">
                    <label>สีตัวอักษร</label>
                    <div class="color"><input type="color" value="{{ old('text_color', '#FFFFFF') }}" data-sync="text_color"><input type="text" id="text_color" name="text_color" value="{{ old('text_color', '#FFFFFF') }}" maxlength="7"></div>
                </div>
                <div class="f">
                    <label>สีพื้น</label>
                    <div class="color"><input type="color" value="{{ old('bg_color', '#B91C1C') }}" data-sync="bg_color"><input type="text" id="bg_color" name="bg_color" value="{{ old('bg_color', '#B91C1C') }}" maxlength="7"></div>
                </div>
            </div>
            <div class="f">
                <label>ขนาดตัวอักษร</label>
                <input type="number" name="font_size" id="font_size" min="20" max="300" value="{{ old('font_size', 90) }}">
            </div>
            <div class="f">
                <input type="hidden" name="chime" value="0">
                <label class="check"><input type="checkbox" name="chime" value="1" @checked(old('chime', 1))> เสียงเตือน "ติ๊ง" ตอนขึ้นจอ</label>
            </div>
        </fieldset>

        <fieldset>
            <legend>เวลาและเครื่อง</legend>
            <div class="f">
                <label>เริ่ม</label>
                <div class="seg">
                    <label><input type="radio" name="start_mode" value="now" @checked(old('start_mode', 'now') === 'now') onchange="startAt.style.display='none'"><span>ทันที</span></label>
                    <label><input type="radio" name="start_mode" value="later" @checked(old('start_mode') === 'later') onchange="startAt.style.display='block'"><span>ตั้งเวลา</span></label>
                </div>
                <div id="startAt" style="margin-top:8px;display:{{ old('start_mode') === 'later' ? 'block' : 'none' }}">
                    <input type="datetime-local" name="starts_at" value="{{ old('starts_at') }}">
                </div>
            </div>
            <div class="f">
                <label for="duration">แสดงนาน (นาที) <span class="hint">0 = จนกว่าจะกดหยุด</span></label>
                <input type="number" id="duration" name="duration" min="0" max="10080" value="{{ old('duration', 5) }}">
                <div class="quick">
                    @foreach ([1 => '1 นาที', 5 => '5 นาที', 15 => '15 นาที', 30 => '30 นาที', 60 => '1 ชม.', 0 => 'จนกว่าจะหยุด'] as $m => $l)
                        <button type="button" class="btn btn-sm" onclick="document.getElementById('duration').value={{ $m }}">{{ $l }}</button>
                    @endforeach
                </div>
            </div>
            <div class="f">
                <label>ส่งไปที่</label>
                <div class="seg" style="margin-bottom:8px">
                    <label><input type="radio" name="target" value="all" @checked(old('target', 'all') === 'all') onchange="devPick.style.display='none'"><span>ทุกเครื่อง</span></label>
                    <label><input type="radio" name="target" value="selected" @checked(old('target') === 'selected') onchange="devPick.style.display='block'"><span>เลือกเครื่อง</span></label>
                </div>
                <div id="devPick" style="display:{{ old('target') === 'selected' ? 'block' : 'none' }}">
                    @forelse ($devices as $d)
                        <label class="check" style="font-weight:400"><input type="checkbox" name="device_ids[]" value="{{ $d->id }}" @checked(in_array($d->id, array_map('intval', (array) old('device_ids', [])), true))> {{ $d->label() }} <span class="hint">{{ $d->isOnline() ? '● ออนไลน์' : 'ออฟไลน์' }}</span></label>
                    @empty
                        <div class="hint">ยังไม่มีเครื่องเชื่อมต่อ</div>
                    @endforelse
                </div>
            </div>
        </fieldset>

        <button type="submit" class="btn btn-primary send">📢 ส่งขึ้นจอ</button>
    </form>

    <div>
        <div class="pv wd-viewport" id="pv"><div class="stage" id="pvStage"></div></div>

        <h2>
            กำลังแสดง / ตั้งเวลาไว้
            @if ($ongoing->isNotEmpty())
                <form method="POST" action="{{ route('popups.stopAll') }}" onsubmit="return confirm('หยุดข้อความด่วนทั้งหมด?')">
                    @csrf <button class="btn btn-sm btn-danger" type="submit">⏹ หยุดทั้งหมด</button>
                </form>
            @endif
        </h2>
        @forelse ($ongoing as $p)
            @include('admin.partials.popup-item', ['p' => $p])
        @empty
            <div class="card none">ไม่มีข้อความด่วนที่กำลังแสดง</div>
        @endforelse

        <h2 style="margin-top:24px">ประวัติล่าสุด</h2>
        @forelse ($history as $p)
            @include('admin.partials.popup-item', ['p' => $p])
        @empty
            <div class="card none">ยังไม่มีประวัติ</div>
        @endforelse
    </div>
</div>
@endsection

@push('scripts')
<script src="{{ asset('js/popup-render.js') }}?v={{ filemtime(public_path('js/popup-render.js')) }}"></script>
<script>
(function () {
    var form = document.getElementById('popupForm');
    var pv = document.getElementById('pv'), stage = document.getElementById('pvStage');
    var localImg = null;

    function val(n) {
        var el = form.elements[n];
        if (el && el.length && !el.tagName) { for (var i = 0; i < el.length; i++) if (el[i].checked) return el[i].value; return null; }
        return el ? el.value : null;
    }
    function render() {
        stage.innerHTML = '';
        var data = { style: val('style'), message: val('message'), text_color: val('text_color'), bg_color: val('bg_color'), font_size: val('font_size'), image: localImg };
        if (!data.message && !data.image) data.message = '(ตัวอย่างข้อความด่วน)';
        stage.appendChild(PopupRender.build(data, false));
        var s = pv.clientWidth / 1920;
        stage.style.transform = 'scale(' + s + ')';
    }
    var syncs = form.querySelectorAll('[data-sync]');
    for (var i = 0; i < syncs.length; i++) (function (src) {
        var dst = document.getElementById(src.getAttribute('data-sync'));
        src.addEventListener('input', function () { dst.value = src.value.toUpperCase(); render(); });
        dst.addEventListener('input', function () { if (/^#[0-9a-f]{6}$/i.test(dst.value)) src.value = dst.value; });
    })(syncs[i]);
    document.getElementById('image_file').addEventListener('change', function () {
        if (localImg) URL.revokeObjectURL(localImg);
        localImg = this.files && this.files[0] ? URL.createObjectURL(this.files[0]) : null;
        render();
    });
    form.addEventListener('input', render);
    form.addEventListener('change', render);
    window.addEventListener('resize', render);
    render();
})();
</script>
@endpush
