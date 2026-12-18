@extends('layouts.admin')

@php
    $editing = $slide->exists;
    $v = fn ($field) => old($field, $slide->{$field});
    $useGradient = old('use_gradient', $slide->bg_color2 ? 1 : 0);
    $dt = fn ($field) => old($field, $slide->{$field} ? $slide->{$field}->format('Y-m-d\\TH:i') : '');
    $tm = fn ($field) => old($field, $slide->{$field} ? substr($slide->{$field}, 0, 5) : '');
    $days = old('days', $slide->dayList());
    $targetIds = array_map('intval', (array) old('device_ids', $slide->device_ids ?? []));
    $target = old('target', $slide->device_ids ? 'selected' : 'all');
    $layout = old('layout', $slide->layout ?: 'full');
    $zonesData = array_values((array) $slide->zones);
    $existingZoneItems = array_map(fn ($z) => array_map(fn ($i) => ['src' => '/'.$i['path'], 'kind' => $i['kind']], $z['items'] ?? []), $zonesData);
    $zoneDefault = ['type' => 'media', 'url' => null, 'fit' => 'cover', 'bg' => '#000000', 'seconds' => 8, 'sound' => false, 'items' => []];
@endphp

@section('title', $editing ? 'แก้ไขข้อความต้อนรับ' : 'เพิ่มข้อความต้อนรับ')

@push('head')
<style>
    /* news ticker in the preview: same size and motion as the real screen (display.blade.php) */
    #pvTicker { position: absolute; left: 0; right: 0; height: 76px; z-index: 5; display: none; overflow: hidden; font-family: "Kanit", Tahoma, sans-serif; }
    #pvTicker.top { top: 0; } #pvTicker.bottom { bottom: 0; }
    #pvTicker span { position: absolute; left: 0; top: 0; white-space: nowrap; line-height: 76px; font-size: 42px; font-weight: 600; animation: pvTicker linear infinite; }
    .layout { display: grid; grid-template-columns: minmax(380px, 520px) 1fr; gap: 24px; align-items: start; }
    @media (max-width: 980px) { .layout { grid-template-columns: 1fr; } .preview-col { order: -1; position: static !important; } }
    fieldset { border: 0; margin: 0 0 16px; padding: 18px; background: #fff; border: 1px solid var(--line); border-radius: var(--radius); }
    .ch-move-d { margin-top: 8px; font-size: 14px; } .ch-move-d summary { cursor: pointer; color: #6d28d9; }
    .ch-move { margin-top: 10px; padding: 10px 12px; border-radius: 10px; background: #fff7ed; border: 1px solid #fdba74; color: #9a3412; font-size: 14px; }
    fieldset.kind-box { border: 2px solid #fbcfe8; background: #fff8fc; }
    fieldset.target-box { border: 2px solid #c7d2fe; background: #f8faff; }
    legend { font: 600 16px "Kanit", sans-serif; padding: 0; float: left; width: 100%; margin-bottom: 12px; }
    .f { margin-bottom: 14px; clear: both; }
    .f:last-child { margin-bottom: 0; }
    .cols { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; clear: both; }
    .cols3 { grid-template-columns: 1fr 1fr 1fr; }
    .color { display: flex; gap: 8px; align-items: center; }
    .color input[type=color] { width: 46px; height: 38px; padding: 2px; border: 1px solid #d1d5db; border-radius: 8px; background: #fff; cursor: pointer; flex-shrink: 0; }
    .color input[type=text] { font-family: monospace; text-transform: uppercase; }
    .range { display: flex; gap: 10px; align-items: center; }
    .range input[type=range] { flex: 1; }
    .range input[type=number] { width: 84px; }
    .check { display: flex; gap: 8px; align-items: center; font-weight: 600; cursor: pointer; }
    .check input { width: 18px; height: 18px; }
    .seg { display: inline-flex; border: 1px solid #d1d5db; border-radius: 8px; overflow: hidden; }
    .seg label { margin: 0; font-weight: 400; cursor: pointer; }
    .seg input { display: none; }
    input[type=datetime-local], input[type=time] { width: 100%; padding: 8px 10px; border: 1px solid #d1d5db; border-radius: 8px; font: inherit; }
    .seg span { display: block; padding: 6px 12px; border-left: 1px solid #d1d5db; }
    .seg label:first-child span { border-left: 0; }
    .seg input:checked + span { background: var(--brand); color: #fff; }
    .upload { border: 1px dashed #cbd5e1; border-radius: 8px; padding: 10px; display: flex; gap: 12px; align-items: center; }
    .upload img { width: 96px; height: 54px; object-fit: cover; border-radius: 6px; background: #e5e7eb; flex-shrink: 0; }
    .upload .side { flex: 1; min-width: 0; }
    .upload input[type=file] { width: 100%; }
    .swatches { display: flex; gap: 6px; flex-wrap: wrap; margin-top: 8px; }
    .swatches button { width: 26px; height: 26px; border-radius: 6px; border: 1px solid rgba(0,0,0,.15); cursor: pointer; padding: 0; }
    .preview-col { position: sticky; top: 16px; }
    .preview { aspect-ratio: 16 / 9; width: 100%; border-radius: var(--radius); box-shadow: 0 10px 30px rgba(0,0,0,.18); }
    .preview.portrait { aspect-ratio: 9 / 16; width: auto; height: min(72vh, 760px); margin: 0 auto; }
    .layouts { display: grid; grid-template-columns: repeat(3, 1fr); gap: 8px; clear: both; }
    .layouts label { margin: 0; cursor: pointer; }
    .layouts input { display: none; }
    .layouts .card-l { display: block; border: 2px solid var(--line); border-radius: 8px; padding: 8px; text-align: center; font-size: 13px; font-weight: 400; background: #fff; }
    .layouts input:checked + .card-l { border-color: var(--brand); background: #eef2ff; font-weight: 600; }
    .lay-ico { display: block; position: relative; width: 64px; height: 36px; margin: 0 auto 6px; }
    .lay-ico i { position: absolute; box-sizing: border-box; border: 2px solid #fff; border-radius: 3px; background: #94a3b8; }
    .lay-ico i:first-child { background: var(--brand); }
    .zone-ed { border: 1px dashed #cbd5e1; border-radius: 8px; padding: 12px; margin-top: 12px; clear: both; }
    .zone-ed h3 { font: 600 15px "Kanit", sans-serif; margin: 0 0 10px; }
    .items { display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 8px; }
    .items .it { width: 120px; font-size: 12px; text-align: center; }
    .items .it .vid { position: relative; overflow: hidden; }
    .items .it .vid video { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; }
    .items .it .vid span { position: absolute; left: 4px; bottom: 2px; font-size: 14px; }
    .items .it .fn { margin-top: 2px; font-size: 11px; color: var(--muted, #64748b); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .items .it img, .items .it .vid { width: 120px; height: 68px; object-fit: cover; border-radius: 6px; background: #1e293b; display: grid; place-items: center; color: #fff; font-size: 20px; }
    .items .it label { font-weight: 400; display: flex; gap: 4px; align-items: center; justify-content: center; margin-top: 2px; }
    .preview-bar { display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px; }
    .preview-bar h2 { font: 600 16px "Kanit", sans-serif; margin: 0; }
    .savebar { display: flex; gap: 10px; margin-top: 16px; }
    .savebar .btn-primary { padding: 10px 22px; font-size: 16px; }
</style>
@endpush

@section('content')
<h1>{{ $editing ? 'แก้ไขข้อความต้อนรับ' : 'เพิ่มข้อความต้อนรับ' }}</h1>
<p class="sub">ภาพตัวอย่างด้านขวาเหมือนบนจอทีวี 65 นิ้ว — สลับดูแนวนอน / แนวตั้งได้</p>

<form id="slideForm" method="POST" enctype="multipart/form-data"
      action="{{ $editing ? route('slides.update', $slide) : route('slides.store') }}">
    @csrf
    @if ($editing) @method('PUT') @endif

    <div class="layout">
        <div>
            @php $kind = old('kind', $slide->kind ?: 'welcome'); @endphp
            <fieldset class="kind-box">
                <legend>📡 ช่องรายการ</legend>
                <div class="f">
                    <label for="channel">เลขช่องบนรีโมท <span class="hint">(กดเลขนี้บนรีโมททีวี = ค้างที่รายการนี้ · กด 0 = สุ่ม · กด OK = กลับไปวนตามปกติ)</span></label>
                    @php
                        // channels already taken by other slides, so it is clear that one slide = one channel
                        $usedChannels = \App\Models\Slide::whereNotNull('channel')->when($slide->exists, fn ($q) => $q->whereKeyNot($slide->id))
                            ->orderBy('sort_order')->orderBy('id')->get()->groupBy('channel');
                    @endphp
                    {{-- The picker works as a channel switcher: a channel with a slide opens that slide, an empty one starts a
                         new slide for it. The number saved for this slide is the hidden input (moved via "ย้ายรายการนี้ไปช่องอื่น"). --}}
                    @php $chosenChannel = (string) old('channel', $slide->channel); @endphp
                    <input type="hidden" name="channel" id="channelValue" value="{{ $chosenChannel }}">
                    <select id="channel" style="max-width:520px">
                        <option value="">— ไม่กำหนด —</option>
                        @for ($ch = 1; $ch <= 9; $ch++)
                            @php
                                $others = isset($usedChannels[$ch]) ? \Illuminate\Support\Str::limit($usedChannels[$ch]->map->channelName(24)->implode(', '), 60) : '';
                                $mine = $chosenChannel === (string) $ch;
                                $myName = trim((string) old('name', $slide->name));
                                $text = $mine ? ($myName !== '' ? $myName : \App\Models\Slide::KINDS[$kind === 'album' ? 'album' : 'welcome']).($others ? ' (ซ้ำกับ '.$others.')' : '') : ($others ?: 'ว่าง');
                            @endphp
                            <option value="{{ $ch }}" data-others="{{ $others }}" data-edit="{{ isset($usedChannels[$ch]) ? route('slides.edit', $usedChannels[$ch]->first()) : '' }}" @selected($mine)>ช่อง {{ $ch }}: {{ $text }}</option>
                        @endfor
                    </select>
                    <div class="hint" style="margin-top:4px">เลือกช่องเพื่อสลับไปแก้ช่องนั้น · ช่องที่ "ว่าง" = สร้างช่องใหม่</div>
                    @if ($slide->exists)
                        <details class="ch-move-d" @if ((string) $slide->channel !== $chosenChannel) open @endif>
                            <summary>ย้ายรายการนี้ไปช่องอื่น…</summary>
                            <select id="channelMoveSel" style="max-width:320px;margin-top:6px">
                                <option value="__">— เลือกช่องที่จะย้ายไป —</option>
                                <option value="">ไม่กำหนดเลขช่อง</option>
                                @for ($ch = 1; $ch <= 9; $ch++)
                                    @if ((string) $slide->channel !== (string) $ch && ! isset($usedChannels[$ch]))
                                        <option value="{{ $ch }}">ช่อง {{ $ch }} (ว่าง)</option>
                                    @endif
                                @endfor
                            </select>
                        </details>
                        <div id="channelMove" class="ch-move" style="display:none">
                            ⚠️ เมื่อกดบันทึก รายการนี้จะย้ายจาก{{ $slide->channel ? 'ช่อง '.$slide->channel : 'ไม่มีเลขช่อง' }} ไป<b id="chMoveTo"></b>
                            <button type="button" class="btn btn-sm" id="chKeep" style="margin-left:8px">ยกเลิกการย้าย</button>
                        </div>
                    @endif
                </div>
                <div class="f" style="margin-top:12px">
                    <label>🎞 ประเภทรายการ</label>
                    <div class="seg">
                        @foreach (\App\Models\Slide::KINDS as $kv => $kl)
                            <label><input type="radio" name="kind" value="{{ $kv }}" @checked($kind === $kv)><span>{{ $kl }}</span></label>
                        @endforeach
                    </div>
                </div>
                <div class="f" style="margin-top:12px">
                    <label>สถานะช่อง <span class="hint">(ปิด = ไม่ขึ้นบนจอทีวี และกดเลขบนรีโมทไม่ได้ · ข้อมูลยังอยู่ เปิดกลับได้ทุกเมื่อ)</span></label>
                    @php $on = (bool) old('is_active', $slide->exists ? $slide->is_active : true); @endphp
                    <div class="seg onoff">
                        <label><input type="radio" name="is_active" value="1" @checked($on)><span>🟢 เปิด</span></label>
                        <label><input type="radio" name="is_active" value="0" @checked(! $on)><span>⚫ ปิด</span></label>
                    </div>
                </div>
                <div class="f" style="margin-top:12px">
                    <label for="name">🏷 ชื่อช่อง / ชื่อรายการ <span class="hint">(ขึ้นในหน้ารายการ หน้าอุปกรณ์ และป้ายมุมจอตอนกดเลขบนรีโมท)</span></label>
                    <input type="text" id="name" name="name" value="{{ $v('name') }}" maxlength="100" placeholder="เช่น ต้อนรับลูกค้า, ภาพกิจกรรม, วิดีโอแนะนำบริษัท">
                </div>
            </fieldset>

            <fieldset class="album-only">
                <legend>🖼 อัลบั้มรูป / วิดีโอ <span class="hint">(เล่นเต็มช่องทีละไฟล์ · รูปขึ้นตามวินาทีที่ตั้ง · วิดีโอเล่นจนจบ)</span></legend>
                @error('zone_files')<div class="hint" style="color:#b91c1c">{{ $message }}</div>@enderror
                @include('admin._zone_editor', ['zi' => \App\Models\Slide::ALBUM_ZONE, 'album' => true])
                <div class="hint" style="margin-top:8px">เมื่อมีหลายรายการ ทีวีจะเล่นอัลบั้มจนครบทุกไฟล์ก่อน แล้วค่อยไปรายการถัดไป · ถ้าค้างช่องไว้ อัลบั้มจะวนไปเรื่อย ๆ</div>
            </fieldset>

            <fieldset class="target-box">
                <legend>📺 แสดงที่เครื่อง <span class="hint">(ทีวีแต่ละเครื่องแสดงข้อความต่างกันได้)</span></legend>
                <div class="f" style="margin-bottom:0">
                    <div class="seg" style="margin-bottom:8px">
                        <label><input type="radio" name="target" value="all" @checked($target === 'all') onchange="document.getElementById('devPick').style.display='none'"><span>ทุกเครื่อง</span></label>
                        <label><input type="radio" name="target" value="selected" @checked($target === 'selected') onchange="document.getElementById('devPick').style.display='block'"><span>เลือกเครื่อง</span></label>
                    </div>
                    <div id="devPick" style="display:{{ $target === 'selected' ? 'block' : 'none' }}">
                        @forelse ($devices as $d)
                            <label class="check" style="font-weight:400"><input type="checkbox" name="device_ids[]" value="{{ $d->id }}" @checked(in_array($d->id, $targetIds, true))> <strong>{{ $d->label() }}</strong> <span class="hint">{{ $d->name ? $d->ip.' · ' : '' }}{{ $d->isOnline() ? '● ออนไลน์' : 'ออฟไลน์' }}</span></label>
                        @empty
                            <div class="hint">ยังไม่มีเครื่อง — เปิดแอปบนทีวีก่อน เครื่องจะมาอยู่ที่หน้า "อุปกรณ์" เอง</div>
                        @endforelse
                        @if ($devices->isNotEmpty())
                            <div class="hint" style="margin-top:6px">ติ๊กได้หลายเครื่อง · ไม่รู้ว่าเครื่องไหนคือทีวีตัวไหน: ไปที่หน้า <a href="{{ route('devices.index') }}" target="_blank">อุปกรณ์</a> กด "🔎 ระบุจอ" ชื่อจะขึ้นบนทีวีเครื่องนั้น แล้วตั้งชื่อเครื่องไว้ (เช่น ทีวีล็อบบี้ ชั้น 1)</div>
                        @endif
                    </div>
                </div>
            </fieldset>

            <fieldset>
                <legend>รูปแบบจอ <span class="hint">(แบ่งจอ / แนวจอ)</span></legend>
                <div class="layouts">
                    @foreach (\App\Models\Slide::LAYOUTS as $lv => [$ll, $lc])
                        <label><input type="radio" name="layout" value="{{ $lv }}" @checked($layout === $lv)><span class="card-l"><span class="lay-ico" data-layout="{{ $lv }}"></span>{{ $ll }}</span></label>
                    @endforeach
                </div>
                <div class="hint" style="margin-top:6px">ช่องสีน้ำเงิน = ข้อความต้อนรับ (A) · ช่องสีเทา = B, C ใส่รูป/วิดีโอวนเล่น หรือเว็บไซต์ · จอแนวตั้งจะเรียงช่องจากบนลงล่าง</div>

                @for ($zi = 0; $zi < 2; $zi++)
                    @include('admin._zone_editor', ['zi' => $zi, 'album' => false])
                @endfor

                <div class="f" style="margin-top:14px">
                    <label for="orientation">แนวการแสดงของรายการนี้ <span class="hint">(ทีวีหมุนภาพให้เองเมื่อถึงรายการนี้)</span></label>
                    <select id="orientation" name="orientation">
                        @foreach (['any' => 'ตามแนวจอของทีวีแต่ละเครื่อง', 'landscape' => 'แนวนอนเสมอ', 'portrait' => 'แนวตั้งเสมอ (หมุนภาพ)'] as $ov => $ol)
                            <option value="{{ $ov }}" @selected(old('orientation', $slide->orientation ?: 'any') === $ov)>{{ $ol }}</option>
                        @endforeach
                    </select>
                    <div class="hint" style="margin-top:6px">
                        ทุกเครื่องได้รายการนี้ และ<b>หมุนภาพตามที่เลือกไว้ตรงนี้</b>ขณะแสดงรายการนี้ แล้วหมุนกลับเมื่อถึงรายการถัดไป<br>
                        "ตามแนวจอของทีวี" = ใช้ "แนวจอ" ของแต่ละเครื่องที่หน้า <a href="{{ route('devices.index') }}">อุปกรณ์</a> (หรือปุ่ม ↩ บนรีโมท)<br>
                        "แนวตั้งเสมอ" บนทีวีที่ตั้งเป็นแนวตั้งทวนเข็ม จะหมุนทวนเข็มตามเครื่องนั้น · บนทีวี Samsung วิดีโออาจไม่หมุนตาม (รูปและข้อความหมุนได้)
                    </div>
                </div>
            </fieldset>

            <fieldset class="welcome-only">
                <legend>ข้อความ</legend>
                <div class="f">
                    <label for="title">ข้อความต้อนรับ (หัวเรื่อง) <span class="hint">(ไม่บังคับ)</span></label>
                    <textarea id="title" name="title" rows="2">{{ $v('title') }}</textarea>
                </div>
                <div class="f">
                    <label for="subtitle">ข้อความรอง <span class="hint">(ไม่บังคับ — เช่น ชื่อแขก, ชื่องาน)</span></label>
                    <textarea id="subtitle" name="subtitle" rows="2">{{ $v('subtitle') }}</textarea>
                </div>
                <div class="cols">
                    <div class="f">
                        <label>สีหัวเรื่อง</label>
                        <div class="color"><input type="color" data-sync="title_color" value="{{ $v('title_color') }}"><input type="text" id="title_color" name="title_color" value="{{ $v('title_color') }}" maxlength="7"></div>
                    </div>
                    <div class="f">
                        <label>สีข้อความรอง</label>
                        <div class="color"><input type="color" data-sync="subtitle_color" value="{{ $v('subtitle_color') }}"><input type="text" id="subtitle_color" name="subtitle_color" value="{{ $v('subtitle_color') }}" maxlength="7"></div>
                    </div>
                </div>
                <div class="f">
                    <label>ขนาดหัวเรื่อง <span class="hint">(px บนจอ 1920×1080)</span></label>
                    <div class="range"><input type="range" min="20" max="400" data-sync="title_size" value="{{ $v('title_size') }}"><input type="number" id="title_size" name="title_size" min="20" max="400" value="{{ $v('title_size') }}"></div>
                </div>
                <div class="f">
                    <label>ขนาดข้อความรอง</label>
                    <div class="range"><input type="range" min="12" max="300" data-sync="subtitle_size" value="{{ $v('subtitle_size') }}"><input type="number" id="subtitle_size" name="subtitle_size" min="12" max="300" value="{{ $v('subtitle_size') }}"></div>
                </div>
                <div class="cols">
                    <div class="f">
                        <label for="font">ฟอนต์</label>
                        <select id="font" name="font">
                            @foreach (\App\Models\Slide::FONTS as $font)
                                <option value="{{ $font }}" @selected($v('font') === $font) style="font-family:'{{ $font }}'">{{ $font === 'system' ? 'ฟอนต์ของเครื่อง' : $font }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="f">
                        <label for="animation">เอฟเฟกต์ตอนแสดง</label>
                        <select id="animation" name="animation">
                            @foreach (['fade-up' => 'ลอยขึ้น', 'zoom' => 'ซูม', 'slide' => 'เลื่อนเข้า', 'none' => 'ไม่มี'] as $val => $label)
                                <option value="{{ $val }}" @selected($v('animation') === $val)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="f">
                    <label>จัดตำแหน่งข้อความ</label>
                    <div class="seg">
                        @foreach (['left' => 'ชิดซ้าย', 'center' => 'กึ่งกลาง', 'right' => 'ชิดขวา'] as $val => $label)
                            <label><input type="radio" name="text_align" value="{{ $val }}" @checked($v('text_align') === $val)><span>{{ $label }}</span></label>
                        @endforeach
                    </div>
                    &nbsp;
                    <div class="seg">
                        @foreach (['top' => 'บน', 'center' => 'กลาง', 'bottom' => 'ล่าง'] as $val => $label)
                            <label><input type="radio" name="v_align" value="{{ $val }}" @checked($v('v_align') === $val)><span>{{ $label }}</span></label>
                        @endforeach
                    </div>
                </div>
                <div class="f">
                    <input type="hidden" name="text_shadow" value="0">
                    <label class="check"><input type="checkbox" name="text_shadow" value="1" @checked($v('text_shadow'))> เงาตัวอักษร (อ่านง่ายบนรูปพื้นหลัง)</label>
                </div>
            </fieldset>

            <fieldset class="welcome-only">
                <legend>พื้นหลัง</legend>
                <div class="cols">
                    <div class="f">
                        <label>สีพื้นหลัง</label>
                        <div class="color"><input type="color" data-sync="bg_color" value="{{ $v('bg_color') }}"><input type="text" id="bg_color" name="bg_color" value="{{ $v('bg_color') }}" maxlength="7"></div>
                    </div>
                    <div class="f">
                        <label class="check" style="margin-bottom:4px"><input type="hidden" name="use_gradient" value="0"><input type="checkbox" id="use_gradient" name="use_gradient" value="1" @checked($useGradient)> ไล่สีไปเป็น</label>
                        <div class="color"><input type="color" data-sync="bg_color2" value="{{ $v('bg_color2') ?: '#7C3AED' }}"><input type="text" id="bg_color2" name="bg_color2" value="{{ $v('bg_color2') ?: '#7C3AED' }}" maxlength="7"></div>
                    </div>
                </div>
                <div class="swatches" title="ชุดสีสำเร็จรูป">
                    @foreach ([['#1E3A8A','#7C3AED'],['#7F1D1D','#F59E0B'],['#064E3B','#10B981'],['#0F172A','#334155'],['#831843','#F472B6'],['#78350F','#FBBF24'],['#FFFFFF','#E0F2FE']] as $p)
                        <button type="button" data-c1="{{ $p[0] }}" data-c2="{{ $p[1] }}" style="background:linear-gradient(135deg,{{ $p[0] }},{{ $p[1] }})"></button>
                    @endforeach
                </div>
                <div class="f" style="margin-top:14px">
                    <label>รูปพื้นหลัง <span class="hint">(jpg/png/webp/gif ไม่เกิน 20MB · แนะนำ 3840×2160 สำหรับทีวี 4K)</span></label>
                    <div class="upload">
                        <img id="bg_thumb" src="{{ $slide->bg_image ? '/'.$slide->bg_image : 'data:,' }}" alt="" @if(!$slide->bg_image) style="visibility:hidden" @endif>
                        <div class="side">
                            <input type="file" id="bg_image_file" name="bg_image_file" accept="image/*">
                            @if ($slide->bg_image)
                                <label class="check" style="font-weight:400;margin-top:6px"><input type="checkbox" id="remove_bg_image" name="remove_bg_image" value="1"> ลบรูปพื้นหลัง</label>
                            @endif
                        </div>
                    </div>
                </div>
                <div class="f">
                    <label>วิดีโอพื้นหลัง <span class="hint">(MP4 H.264 แนะนำ · ไม่เกิน 500MB · แสดงทับรูปพื้นหลัง)</span></label>
                    <div class="upload">
                        <div style="width:96px;text-align:center;font-size:30px;flex-shrink:0">🎬</div>
                        <div class="side">
                            @if ($slide->bg_video)
                                <div class="hint" style="margin-bottom:4px">มีวิดีโออยู่แล้ว — เลือกไฟล์ใหม่เพื่อแทนที่</div>
                            @endif
                            <input type="file" id="bg_video_file" name="bg_video_file" accept="video/mp4,video/webm,.mp4,.m4v,.webm">
                            @if ($slide->bg_video)
                                <label class="check" style="font-weight:400;margin-top:6px"><input type="checkbox" id="remove_bg_video" name="remove_bg_video" value="1"> ลบวิดีโอ</label>
                            @endif
                        </div>
                    </div>
                    <div class="cols" style="margin-top:8px">
                        <div>
                            <input type="hidden" name="video_sound" value="0">
                            <label class="check" style="font-weight:400"><input type="checkbox" name="video_sound" value="1" @checked($v('video_sound'))> เปิดเสียงวิดีโอ</label>
                        </div>
                        <div>
                            <input type="hidden" name="wait_video" value="0">
                            <label class="check" style="font-weight:400"><input type="checkbox" name="wait_video" value="1" @checked($v('wait_video'))> แสดงจนวิดีโอจบ</label>
                        </div>
                    </div>
                </div>
                <div class="cols">
                    <div class="f">
                        <label>การวางรูป</label>
                        <div class="seg">
                            <label><input type="radio" name="bg_fit" value="cover" @checked($v('bg_fit') === 'cover')><span>เต็มจอ</span></label>
                            <label><input type="radio" name="bg_fit" value="contain" @checked($v('bg_fit') === 'contain')><span>พอดีรูป</span></label>
                        </div>
                    </div>
                    <div class="f">
                        <label>ความมืดทับรูป</label>
                        <div class="range"><input type="range" min="0" max="90" data-sync="bg_overlay" value="{{ $v('bg_overlay') }}"><input type="number" id="bg_overlay" name="bg_overlay" min="0" max="90" value="{{ $v('bg_overlay') }}"></div>
                    </div>
                </div>
            </fieldset>

            @php $musicMode = old('music_mode', $slide->music_mode ?: 'global'); @endphp
            <fieldset>
                <legend>🎵 เพลงขณะแสดงข้อความนี้ <span class="hint">(MP3)</span></legend>
                <div class="f">
                    <div class="seg">
                        <label><input type="radio" name="music_mode" value="global" @checked($musicMode === 'global')><span>เพลงพื้นหลังรวม</span></label>
                        <label><input type="radio" name="music_mode" value="own" @checked($musicMode === 'own')><span>เพลงของรายการนี้</span></label>
                        <label><input type="radio" name="music_mode" value="off" @checked($musicMode === 'off')><span>ไม่มีเพลง</span></label>
                    </div>
                    <div class="hint" id="musicHint" style="margin-top:6px"></div>
                </div>
                <div id="ownMusic">
                    @php
                        $musicLib = \App\Support\MusicLibrary::all();
                        $musicPick = old('music_library', $slide->music);
                        $legacyMusic = $slide->music && ! collect($musicLib)->contains('path', $slide->music) && is_file(public_path($slide->music));
                    @endphp
                    <div class="f">
                        <label for="music_library">เลือกเพลงจากคลัง <span class="hint">({{ count($musicLib) }} เพลง · จัดการคลังได้ที่หน้า "ตั้งค่าหน้าจอ")</span></label>
                        <div class="upload">
                            <div style="width:96px;text-align:center;font-size:30px;flex-shrink:0">🎵</div>
                            <div class="side">
                                <select id="music_library" name="music_library" style="margin-bottom:6px">
                                    <option value="">— ยังไม่ได้เลือกเพลง —</option>
                                    @if ($legacyMusic)
                                        <option value="{{ $slide->music }}" data-url="/{{ $slide->music }}" selected>{{ $slide->music_name ?: basename($slide->music) }}</option>
                                    @endif
                                    @foreach ($musicLib as $song)
                                        <option value="{{ $song['path'] }}" data-url="{{ $song['url'] }}" @selected($musicPick === $song['path'])>{{ $song['name'] }}</option>
                                    @endforeach
                                </select>
                                <audio id="musicPlayer" controls preload="none" style="width:100%;margin-bottom:6px;display:none"></audio>
                                <label for="music_file" style="font-weight:400;margin-bottom:2px">หรืออัปโหลดเพลงใหม่ <span class="hint">(mp3, m4a, aac, ogg, wav · ไม่เกิน 50MB · เก็บเข้าคลังให้ด้วย)</span></label>
                                <input type="file" id="music_file" name="music_file" accept="audio/*,.mp3,.m4a,.aac,.ogg,.wav">
                            </div>
                        </div>
                    </div>
                    <div class="f">
                        <label>ระดับเสียง</label>
                        <div class="range"><input type="range" min="0" max="100" data-sync="music_volume" value="{{ $v('music_volume') ?? 80 }}"><input type="number" id="music_volume" name="music_volume" min="0" max="100" value="{{ $v('music_volume') ?? 80 }}"></div>
                    </div>
                    <div class="f">
                        <label>เมื่อเพลงจบ</label>
                        <div class="seg">
                            <label><input type="radio" name="wait_music" value="0" @checked(! $v('wait_music'))><span>🔁 เล่นวนซ้ำ</span></label>
                            <label><input type="radio" name="wait_music" value="1" @checked($v('wait_music'))><span>⏭ ไปรายการถัดไป</span></label>
                        </div>
                        <div class="hint" style="margin-top:6px">🔁 เล่นวนซ้ำ = เพลงเล่นวนไปตลอดเวลาที่รายการนี้อยู่บนจอ · ⏭ ไปรายการถัดไป = แสดงจนเพลงจบแล้วเปลี่ยนรายการ (ใช้แทน "แสดงนาน") — ถ้ามีรายการเดียวหรือทีวีปักหมุดช่องนี้ไว้ เพลงจะเล่นวนเสมอ</div>
                    </div>
                </div>
            </fieldset>

            <fieldset>
                <legend>📰 ตัวอักษรวิ่ง <span class="hint">(แถบข้อความวิ่งด้านบน/ล่างของจอ ขณะแสดงรายการนี้)</span></legend>
                @php
                    $tickerMode = old('ticker_mode', $slide->ticker_mode ?: 'global');
                    $globalTicker = \App\Models\Setting::screen()['ticker'];
                @endphp
                <div class="f">
                    <div class="seg">
                        @foreach (\App\Models\Slide::TICKER_MODES as $tv => $tl)
                            <label><input type="radio" name="ticker_mode" value="{{ $tv }}" @checked($tickerMode === $tv)><span>{{ $tl }}</span></label>
                        @endforeach
                    </div>
                    <div class="hint" id="tickerGlobalHint" style="margin-top:6px">
                        ตัวอักษรวิ่งรวม (หน้า <a href="{{ route('settings.edit') }}" target="_blank">ตั้งค่าหน้าจอ</a>):
                        {{ $globalTicker['enabled'] ? implode('  ◆  ', $globalTicker['messages']) : 'ปิดอยู่ — รายการนี้จะไม่มีตัวอักษรวิ่ง' }}
                    </div>
                </div>
                <div id="ownTicker">
                    <div class="f">
                        <label for="ticker_text">ข้อความวิ่ง <span class="hint">(สูงสุด 3 ข้อความ · บรรทัดละ 1 ข้อความ)</span></label>
                        <textarea id="ticker_text" name="ticker_text" rows="3" placeholder="ยินดีต้อนรับสู่บริษัท ...&#10;Wi-Fi: Guest / รหัส 12345678&#10;ห้องประชุมชั้น 3">{{ old('ticker_text', $slide->ticker_text) }}</textarea>
                    </div>
                    <div class="cols">
                        <div class="f">
                            <label>สีตัวอักษร</label>
                            <div class="color"><input type="color" data-sync="ticker_color" value="{{ $v('ticker_color') ?: '#FFFFFF' }}"><input type="text" id="ticker_color" name="ticker_color" value="{{ $v('ticker_color') ?: '#FFFFFF' }}" maxlength="7"></div>
                        </div>
                        <div class="f">
                            <label>สีแถบพื้นหลัง</label>
                            <div class="color"><input type="color" data-sync="ticker_bg" value="{{ $v('ticker_bg') ?: '#B91C1C' }}"><input type="text" id="ticker_bg" name="ticker_bg" value="{{ $v('ticker_bg') ?: '#B91C1C' }}" maxlength="7"></div>
                        </div>
                    </div>
                    <div class="cols">
                        <div class="f">
                            <label for="ticker_speed">ความเร็ว</label>
                            <select id="ticker_speed" name="ticker_speed">
                                @foreach (['slow' => 'ช้า', 'medium' => 'กลาง', 'fast' => 'เร็ว'] as $sv => $sl)
                                    <option value="{{ $sv }}" @selected(($v('ticker_speed') ?: 'medium') === $sv)>{{ $sl }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="f">
                            <label for="ticker_position">ตำแหน่ง</label>
                            <select id="ticker_position" name="ticker_position">
                                <option value="bottom" @selected(($v('ticker_position') ?: 'bottom') === 'bottom')>ด้านล่าง</option>
                                <option value="top" @selected($v('ticker_position') === 'top')>ด้านบน</option>
                            </select>
                        </div>
                    </div>
                </div>
            </fieldset>

            <fieldset class="welcome-only">
                <legend>รูปภาพประกอบ <span class="hint">(โลโก้ / รูปแขก)</span></legend>
                <div class="f">
                    <div class="upload">
                        <img id="img_thumb" src="{{ $slide->image ? '/'.$slide->image : 'data:,' }}" alt="" style="object-fit:contain;@if(!$slide->image)visibility:hidden @endif">
                        <div class="side">
                            <input type="file" id="image_file" name="image_file" accept="image/*">
                            @if ($slide->image)
                                <label class="check" style="font-weight:400;margin-top:6px"><input type="checkbox" id="remove_image" name="remove_image" value="1"> ลบรูปนี้</label>
                            @endif
                        </div>
                    </div>
                </div>
                <div class="f">
                    <label>ตำแหน่งรูป</label>
                    <div class="seg">
                        @foreach (['top' => 'เหนือข้อความ', 'bottom' => 'ใต้ข้อความ', 'left' => 'ซ้าย', 'right' => 'ขวา'] as $val => $label)
                            <label><input type="radio" name="image_position" value="{{ $val }}" @checked($v('image_position') === $val)><span>{{ $label }}</span></label>
                        @endforeach
                    </div>
                </div>
                <div class="f">
                    <label>ขนาดรูป <span class="hint">(ความสูง px — หรือความกว้างเมื่ออยู่ซ้าย/ขวา)</span></label>
                    <div class="range"><input type="range" min="40" max="1000" data-sync="image_size" value="{{ $v('image_size') }}"><input type="number" id="image_size" name="image_size" min="40" max="1000" value="{{ $v('image_size') }}"></div>
                </div>
            </fieldset>

            <fieldset>
                <legend>การแสดงบนจอ</legend>
                <div class="cols">
                    <div class="f">
                        <label for="duration">แสดงนาน (วินาที)</label>
                        <input type="number" id="duration" name="duration" min="2" max="3600" value="{{ $v('duration') }}">
                        <span class="hint">ใช้เมื่อมีหลายรายการวนกัน</span>
                    </div>
                    <div class="f">
                        <label for="sort_order">ลำดับ</label>
                        <input type="number" id="sort_order" name="sort_order" min="0" value="{{ $v('sort_order') }}">
                        <span class="hint">น้อย = แสดงก่อน</span>
                    </div>
                </div>
            </fieldset>
            <fieldset>
                <legend>ตารางเวลาแสดง <span class="hint">(เว้นว่าง = แสดงตลอด)</span></legend>
                <div class="cols">
                    <div class="f">
                        <label for="start_at">เริ่มแสดง</label>
                        <input type="datetime-local" id="start_at" name="start_at" value="{{ $dt('start_at') }}">
                    </div>
                    <div class="f">
                        <label for="end_at">สิ้นสุด</label>
                        <input type="datetime-local" id="end_at" name="end_at" value="{{ $dt('end_at') }}">
                    </div>
                </div>
                <div class="f">
                    <label>วันในสัปดาห์ <span class="hint">(ไม่เลือก = ทุกวัน)</span></label>
                    <div class="seg">
                        @foreach (\App\Models\Slide::DAY_NAMES as $num => $label)
                            <label><input type="checkbox" name="days[]" value="{{ $num }}" @checked(in_array($num, array_map('intval', (array) $days), true))><span>{{ $label }}</span></label>
                        @endforeach
                    </div>
                </div>
                <div class="cols">
                    <div class="f">
                        <label for="time_from">ช่วงเวลาทุกวัน ตั้งแต่</label>
                        <input type="time" id="time_from" name="time_from" value="{{ $tm('time_from') }}">
                    </div>
                    <div class="f">
                        <label for="time_to">ถึง</label>
                        <input type="time" id="time_to" name="time_to" value="{{ $tm('time_to') }}">
                        <span class="hint">ข้ามเที่ยงคืนได้ เช่น 22:00 – 02:00</span>
                    </div>
                </div>
            </fieldset>
        </div>

        <div class="preview-col">
            <div class="preview-bar">
                <h2>ตัวอย่างบนจอ</h2>
                <span style="display:flex;gap:6px">
                    <span class="seg">
                        <label><input type="radio" name="_pv" value="land" id="pvLand"><span>▭ แนวนอน</span></label>
                        <label><input type="radio" name="_pv" value="port" id="pvPort"><span>▯ แนวตั้ง</span></label>
                    </span>
                    <button type="button" class="btn btn-sm" id="replay">▶ เล่นเอฟเฟกต์</button>
                </span>
            </div>
            <div class="hint" id="pvStatus" style="margin:-4px 0 8px;min-height:1.2em">ปุ่ม ▭ แนวนอน / ▯ แนวตั้ง {{ $slide->exists ? 'เปลี่ยนแนวของรายการนี้บนทีวีทันที' : 'เลือกแนวของรายการนี้ (มีผลเมื่อกดบันทึก)' }}</div>
            <div class="preview wd-viewport" id="preview"><div class="wd-stage" id="previewStage"></div></div>
            <div class="savebar">
                <button type="submit" class="btn btn-primary">💾 บันทึก</button>
                <a class="btn" href="{{ route('slides.index') }}">ยกเลิก</a>
            </div>
        </div>
    </div>
</form>
@endsection

@push('scripts')
<script>
(function () {
    var form = document.getElementById('slideForm');
    var viewport = document.getElementById('preview');
    var stage = document.getElementById('previewStage');
    var existing = {
        bg_image: @json($slide->bg_image ? '/'.$slide->bg_image : null),
        image: @json($slide->image ? '/'.$slide->image : null),
        bg_video: @json($slide->bg_video ? '/'.$slide->bg_video : null)
    };
    var local = { bg_image: null, image: null, bg_video: null };
    var existingZones = @json($existingZoneItems);
    var localZoneFiles = [[], [], []];
    var portraitPreview = @json(($slide->orientation ?? 'any') === 'portrait');

    // layout icons
    var icons = document.querySelectorAll('.lay-ico');
    for (var li = 0; li < icons.length; li++) {
        var rects = WelcomeRender.LAYOUTS[icons[li].getAttribute('data-layout')] || [];
        for (var ri = 0; ri < rects.length; ri++) {
            var b = document.createElement('i');
            b.style.left = rects[ri][0] + '%'; b.style.top = rects[ri][1] + '%';
            b.style.width = rects[ri][2] + '%'; b.style.height = rects[ri][3] + '%';
            icons[li].appendChild(b);
        }
    }

    function zoneCount() { return (WelcomeRender.LAYOUTS[val('layout')] || [0]).length - 1; }

    function zoneData(i) {
        var removed = {}, rm = form.querySelectorAll('input[name="zones[' + i + '][remove][]"]');
        for (var k = 0; k < rm.length; k++) if (rm[k].checked) removed[rm[k].value] = true;
        var items = [];
        var ex = existingZones[i] || [];
        for (var e = 0; e < ex.length; e++) if (!removed[e]) items.push(ex[e]);
        items = items.concat(localZoneFiles[i]);
        var sound = form.querySelector('input[name="zones[' + i + '][sound]"]');
        return {
            type: val('zones[' + i + '][type]'), url: val('zones[' + i + '][url]'),
            fit: val('zones[' + i + '][fit]'), bg: val('zones[' + i + '][bg]'),
            seconds: val('zones[' + i + '][seconds]'), sound: !!(sound && sound.checked), items: items
        };
    }

    function syncZoneEditors() {
        var n = zoneCount();
        var eds = document.querySelectorAll('.zone-ed:not(.album-ed)');
        for (var k = 0; k < eds.length; k++) {
            eds[k].style.display = k < n ? 'block' : 'none';
            var web = val('zones[' + k + '][type]') === 'web';
            eds[k].querySelector('.z-web').style.display = web ? 'block' : 'none';
            eds[k].querySelector('.z-media').style.display = web ? 'none' : 'block';
        }
    }

    var zf = document.querySelectorAll('.zone-files');
    for (var zi = 0; zi < zf.length; zi++) zf[zi].addEventListener('change', function () {
        var i = parseInt(this.getAttribute('data-zone'), 10);
        for (var k = 0; k < localZoneFiles[i].length; k++) URL.revokeObjectURL(localZoneFiles[i][k].src);
        localZoneFiles[i] = [];
        for (var f = 0; f < this.files.length; f++) {
            localZoneFiles[i].push({ src: URL.createObjectURL(this.files[f]), kind: /^video\//.test(this.files[f].type) ? 'video' : 'image' });
        }
        render(true);
    });

    function val(name) {
        var el = form.elements[name];
        if (!el) return null;
        if (el.length && !el.tagName) { // radio group
            for (var i = 0; i < el.length; i++) if (el[i].checked) return el[i].value;
            return null;
        }
        return el.value;
    }
    function checked(id) { var el = document.getElementById(id); return !!(el && el.checked); }
    function lastCheckbox(name) {
        var els = form.querySelectorAll('input[type=checkbox][name="' + name + '"]');
        return els.length ? els[els.length - 1].checked : false;
    }

    function current() {
        return {
            title: val('title'), subtitle: val('subtitle'),
            title_color: val('title_color'), subtitle_color: val('subtitle_color'),
            title_size: val('title_size'), subtitle_size: val('subtitle_size'),
            font: val('font'), text_align: val('text_align'), v_align: val('v_align'),
            text_shadow: lastCheckbox('text_shadow'), animation: val('animation'),
            bg_color: val('bg_color'), bg_color2: checked('use_gradient') ? val('bg_color2') : null,
            bg_image: local.bg_image || (checked('remove_bg_image') ? null : existing.bg_image),
            bg_fit: val('bg_fit'), bg_overlay: val('bg_overlay'),
            bg_video: local.bg_video || (checked('remove_bg_video') ? null : existing.bg_video),
            video_sound: lastCheckbox('video_sound'),
            image: local.image || (checked('remove_image') ? null : existing.image),
            image_position: val('image_position'), image_size: val('image_size'),
            layout: val('layout'), zones: [zoneData(0), zoneData(1)],
            kind: val('kind'), album: zoneData(2)
        };
    }

    var shown = null, shownVideo = null, shownZones = null;
    function render(animate) {
        syncZoneEditors();
        var data = current();
        viewport.className = 'preview wd-viewport' + (portraitPreview ? ' portrait' : '');
        WelcomeRender.setStageSize(stage, portraitPreview);
        var el = WelcomeRender.buildSlide(data, { portrait: portraitPreview });
        if (!animate) el.className = el.className.replace(/wd-anim-\S+/, 'wd-anim-none');

        // keep running zone players (B/C) when nothing about them changed
        var zonesKey = JSON.stringify([data.layout, data.zones, data.kind, data.album, portraitPreview]);
        var keepZones = shown && shownZones === zonesKey;
        if (keepZones) {
            var oldExtras = shown.querySelectorAll('.wd-extra'), newExtras = el.querySelectorAll('.wd-extra');
            for (var x = 0; x < newExtras.length && x < oldExtras.length; x++) newExtras[x].parentNode.replaceChild(oldExtras[x], newExtras[x]);
        }

        // keep the running preview video (avoid restarting it on every keystroke)
        var keepVideo = shown && shownVideo === data.bg_video && shown.querySelector('.wd-bgvideo');
        var newVideo = el.querySelector('.wd-bgvideo');
        if (keepVideo && newVideo) {
            keepVideo.style.objectFit = newVideo.style.objectFit;
            keepVideo.muted = true;
            newVideo.parentNode.replaceChild(keepVideo, newVideo);
        }
        if (shown) {
            // stop whatever was not carried over to the new element
            var oldVid = shown.querySelector('.wd-bgvideo');
            if (oldVid && !(keepVideo && newVideo)) { oldVid.pause(); oldVid.removeAttribute('src'); }
            if (!keepZones) WelcomeRender.stopMedia(shown);
        }
        if (shown && shown.parentNode === stage) stage.removeChild(shown);
        stage.insertBefore(el, pvTicker); // the ticker stays on top and keeps scrolling across re-renders
        WelcomeRender.activate(el);
        WelcomeRender.startMedia(el, data, { loop: true, mute: true, keepVideo: !!(keepVideo && newVideo) });
        shown = el; shownVideo = data.bg_video; shownZones = zonesKey;
        WelcomeRender.fitStage(viewport, stage);
        renderTicker();
    }

    // ---- news ticker preview (mirrors Slide::displayTicker: global / own / off) ----
    var pvTicker = document.createElement('div'), pvTickerText = document.createElement('span'), pvTickerKf = document.createElement('style');
    pvTicker.id = 'pvTicker';
    pvTicker.appendChild(pvTickerText);
    stage.appendChild(pvTicker);
    document.head.appendChild(pvTickerKf);
    var globalTicker = @json($globalTicker);
    var tickerSpeeds = @json(\App\Models\Setting::TICKER_SPEEDS);
    var pvTickerKey = null;
    function tickerConf() {
        var r = document.querySelector('input[name=ticker_mode]:checked'), mode = r ? r.value : 'global';
        if (mode === 'off') return { enabled: false };
        if (mode !== 'own') return globalTicker;
        var lines = (val('ticker_text') || '').split('\n').map(function (l) { return l.trim(); }).filter(Boolean).slice(0, 3);
        return {
            enabled: lines.length > 0, messages: lines,
            color: val('ticker_color'), bg: val('ticker_bg'),
            speed: tickerSpeeds[val('ticker_speed')] || 150, position: val('ticker_position')
        };
    }
    function renderTicker() {
        var t = tickerConf() || {}, stageW = stage.offsetWidth || 1920;
        var key = JSON.stringify([t, stageW]);
        if (key === pvTickerKey) return; // unchanged: let it keep scrolling
        pvTickerKey = key;
        if (!t.enabled) { pvTicker.style.display = 'none'; return; }
        pvTickerKf.textContent = '@keyframes pvTicker{from{transform:translateX(' + stageW + 'px)}to{transform:translateX(-100%)}}';
        pvTicker.className = t.position === 'top' ? 'top' : 'bottom';
        pvTicker.style.display = 'block';
        pvTicker.style.background = t.bg;
        pvTickerText.style.color = t.color;
        pvTickerText.textContent = t.messages.join('          ◆          ');
        pvTickerText.style.animationDuration = (stageW + pvTickerText.offsetWidth) / Math.max(20, t.speed || 150) + 's';
        pvTickerText.style.animationName = 'none'; // restart from the right edge
        void pvTickerText.offsetWidth;
        pvTickerText.style.animationName = '';
    }

    var t;
    function schedule() { clearTimeout(t); t = setTimeout(function () { render(false); }, 80); }

    // colour pickers / sliders <-> text and number inputs
    var syncs = form.querySelectorAll('[data-sync]');
    for (var i = 0; i < syncs.length; i++) (function (src) {
        var dst = document.getElementById(src.getAttribute('data-sync'));
        src.addEventListener('input', function () { dst.value = src.value.toUpperCase ? (src.type === 'color' ? src.value.toUpperCase() : src.value) : src.value; schedule(); });
        dst.addEventListener('input', function () {
            if (src.type !== 'color' || /^#[0-9a-f]{6}$/i.test(dst.value)) src.value = dst.value;
        });
    })(syncs[i]);

    // gradient presets
    var sw = document.querySelectorAll('.swatches button');
    for (var j = 0; j < sw.length; j++) sw[j].addEventListener('click', function () {
        var c1 = this.getAttribute('data-c1'), c2 = this.getAttribute('data-c2');
        document.getElementById('bg_color').value = c1;
        document.getElementById('bg_color2').value = c2;
        form.querySelector('[data-sync=bg_color]').value = c1;
        form.querySelector('[data-sync=bg_color2]').value = c2;
        document.getElementById('use_gradient').checked = true;
        // light presets need dark text
        if (c1 === '#FFFFFF') {
            document.getElementById('title_color').value = '#1E3A8A';
            form.querySelector('[data-sync=title_color]').value = '#1E3A8A';
            document.getElementById('subtitle_color').value = '#334155';
            form.querySelector('[data-sync=subtitle_color]').value = '#334155';
        }
        render(false);
    });

    // local image previews before upload
    function watchFile(inputId, key, thumbId) {
        document.getElementById(inputId).addEventListener('change', function () {
            if (local[key]) URL.revokeObjectURL(local[key]);
            local[key] = this.files && this.files[0] ? URL.createObjectURL(this.files[0]) : null;
            var thumb = document.getElementById(thumbId);
            thumb.src = local[key] || existing[key] || 'data:,';
            thumb.style.visibility = (local[key] || existing[key]) ? 'visible' : 'hidden';
            render(true);
        });
    }
    watchFile('bg_image_file', 'bg_image', 'bg_thumb');
    watchFile('image_file', 'image', 'img_thumb');
    document.getElementById('bg_video_file').addEventListener('change', function () {
        if (local.bg_video) URL.revokeObjectURL(local.bg_video);
        local.bg_video = this.files && this.files[0] ? URL.createObjectURL(this.files[0]) : null;
        render(true);
    });

    // ---- per-slide music ----
    var musicPlayer = document.getElementById('musicPlayer'), localMusic = null;
    var MUSIC_HINTS = {
        global: 'เล่นเพลงพื้นหลังที่ตั้งไว้ในหน้า "ตั้งค่าหน้าจอ" (ถ้ามี)',
        own: 'เพลงพื้นหลังรวมจะหยุดชั่วคราว แล้วเล่นเพลงนี้ตั้งแต่ต้นทุกครั้งที่ข้อความนี้ขึ้นจอ',
        off: 'จอเงียบขณะแสดงข้อความนี้ (เสียงวิดีโอยังเล่นได้ถ้าเปิดไว้)'
    };
    // slide type: an album hides the welcome text / background / picture sections
    function kindChanged() {
        var album = val('kind') === 'album';
        Array.prototype.forEach.call(document.querySelectorAll('.welcome-only'), function (f) { f.style.display = album ? 'none' : ''; });
        Array.prototype.forEach.call(document.querySelectorAll('.album-only'), function (f) { f.style.display = album ? '' : 'none'; });
        channelLabels();
    }
    // channel picker: the chosen number shows this slide's type, the others show what uses them
    var kindNames = @json(\App\Models\Slide::KINDS);
    var channelSelect = document.getElementById('channel');
    var channelValue = document.getElementById('channelValue');
    function channelLabels() {
        var name = (val('name') || '').trim();
        var mine = name || kindNames[val('kind') === 'album' ? 'album' : 'welcome'];
        Array.prototype.forEach.call(channelSelect.options, function (o) {
            if (!o.value) return;
            var others = o.getAttribute('data-others');
            o.textContent = 'ช่อง ' + o.value + ': ' + (o.value === channelValue.value ? mine + (others ? ' (ซ้ำกับ ' + others + ')' : '') : (others || 'ว่าง'));
        });
        channelSelect.value = channelValue.value;
    }

    // unsaved changes: ask before switching to another channel
    var dirty = false;
    function markDirty(e) { if (e.target.id !== 'channel' && e.target.id !== 'channelMoveSel') dirty = true; }
    form.addEventListener('input', markDirty);
    form.addEventListener('change', markDirty);
    form.addEventListener('submit', function () { dirty = false; });

    var EDITING = @json($slide->exists), originalChannel = @json((string) $slide->channel), createUrl = @json(route('slides.create'));
    channelSelect.addEventListener('change', function () {
        var v = channelSelect.value;
        if (v === channelValue.value) return;
        var opt = channelSelect.options[channelSelect.selectedIndex];
        var other = opt.getAttribute('data-edit');
        if (!EDITING && !other) { channelValue.value = v; channelLabels(); return; } // new slide: just pick its number
        if (!other && !v) { moveTo(''); return; }                                     // "ไม่กำหนด" = take this slide off its number
        if (dirty && !confirm('มีการแก้ไขที่ยังไม่ได้บันทึก — ออกจากหน้านี้โดยไม่บันทึก?')) { channelLabels(); return; }
        location.href = other || createUrl + '?channel=' + v;
    });

    // moving this slide to another number (explicit, from "ย้ายรายการนี้ไปช่องอื่น…")
    var chMove = document.getElementById('channelMove'), moveSel = document.getElementById('channelMoveSel');
    function moveTo(v) {
        channelValue.value = v;
        channelLabels();
        if (!chMove) return;
        var moving = v !== originalChannel;
        chMove.style.display = moving ? 'block' : 'none';
        document.getElementById('chMoveTo').textContent = v ? 'ช่อง ' + v : 'ไม่มีเลขช่อง';
    }
    if (moveSel) {
        moveSel.addEventListener('change', function () { if (moveSel.value !== '__') moveTo(moveSel.value); });
        document.getElementById('chKeep').addEventListener('click', function () { moveSel.value = '__'; moveTo(originalChannel); });
        if (channelValue.value !== originalChannel) moveTo(channelValue.value);
    }
    document.getElementById('name').addEventListener('input', channelLabels);
    Array.prototype.forEach.call(document.querySelectorAll('input[name=kind]'), function (r) {
        r.addEventListener('change', kindChanged);
    });
    kindChanged();

    function tickerModeChanged() {
        var r = document.querySelector('input[name=ticker_mode]:checked');
        var mode = r ? r.value : 'global';
        document.getElementById('ownTicker').style.display = mode === 'own' ? '' : 'none';
        document.getElementById('tickerGlobalHint').style.display = mode === 'global' ? '' : 'none';
    }
    Array.prototype.forEach.call(document.querySelectorAll('input[name=ticker_mode]'), function (r) {
        r.addEventListener('change', tickerModeChanged);
    });
    tickerModeChanged();

    function musicModeChanged() {
        var mode = (form.querySelector('input[name=music_mode]:checked') || {}).value || 'global';
        document.getElementById('ownMusic').style.display = mode === 'own' ? '' : 'none';
        document.getElementById('musicHint').textContent = MUSIC_HINTS[mode];
        if (mode !== 'own') musicPlayer.pause();
    }
    Array.prototype.forEach.call(form.querySelectorAll('input[name=music_mode]'), function (r) {
        r.addEventListener('change', musicModeChanged);
    });
    musicModeChanged();
    var musicSelect = document.getElementById('music_library');
    function musicPicked() {
        var opt = musicSelect.options[musicSelect.selectedIndex];
        var url = opt && opt.getAttribute('data-url');
        musicPlayer.pause();
        if (url) { musicPlayer.src = url; musicPlayer.style.display = ''; }
        else { musicPlayer.removeAttribute('src'); musicPlayer.style.display = 'none'; }
    }
    musicSelect.addEventListener('change', function () {
        var f = document.getElementById('music_file');
        if (f.value) { f.value = ''; if (localMusic) { URL.revokeObjectURL(localMusic); localMusic = null; } }
        musicPicked();
    });
    musicPicked();
    document.getElementById('music_file').addEventListener('change', function () {
        if (localMusic) URL.revokeObjectURL(localMusic);
        localMusic = this.files && this.files[0] ? URL.createObjectURL(this.files[0]) : null;
        if (localMusic) { musicSelect.value = ''; musicPlayer.src = localMusic; musicPlayer.style.display = ''; }
        else musicPicked();
    });
    function musicVolumeChanged() {
        musicPlayer.volume = Math.max(0, Math.min(100, +document.getElementById('music_volume').value || 0)) / 100;
    }
    form.addEventListener('input', function (e) {
        var t = e.target;
        if (t.id === 'music_volume' || t.getAttribute('data-sync') === 'music_volume') musicVolumeChanged();
    });
    musicVolumeChanged();

    form.addEventListener('input', schedule);
    form.addEventListener('change', schedule);
    document.getElementById('replay').addEventListener('click', function () { render(true); });
    var pvLand = document.getElementById('pvLand'), pvPort = document.getElementById('pvPort');
    (portraitPreview ? pvPort : pvLand).checked = true;
    // The preview buttons are also the slide's orientation: they set the picker below and, for a saved
    // slide, store it at once so the TV turns with the preview (no need to press "บันทึก").
    var orientSel = document.getElementById('orientation'), pvStatus = document.getElementById('pvStatus');
    var orientUrl = @json($slide->exists ? route('slides.orientation', $slide) : null);
    function saveOrientation() {
        if (!orientUrl) { pvStatus.textContent = 'เลือกแนวแล้ว — มีผลบนทีวีเมื่อกดบันทึก'; return; }
        pvStatus.textContent = 'กำลังส่งแนวใหม่ไปที่ทีวี...';
        var xhr = new XMLHttpRequest();
        xhr.open('POST', orientUrl, true);
        xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
        xhr.setRequestHeader('Accept', 'application/json');
        xhr.setRequestHeader('X-CSRF-TOKEN', form.querySelector('input[name=_token]').value);
        xhr.onload = function () {
            pvStatus.textContent = xhr.status === 200
                ? '✓ บันทึกแนวแล้ว — ทีวีจะหมุนตามภายใน 5 วินาที'
                : 'บันทึกแนวไม่สำเร็จ (' + xhr.status + ') — ลองกดบันทึกด้านล่างแทน';
        };
        xhr.onerror = function () { pvStatus.textContent = 'บันทึกแนวไม่สำเร็จ — ตรวจการเชื่อมต่อ'; };
        xhr.send('orientation=' + encodeURIComponent(orientSel.value));
    }
    pvLand.addEventListener('change', function () { portraitPreview = false; orientSel.value = 'landscape'; render(true); saveOrientation(); });
    pvPort.addEventListener('change', function () { portraitPreview = true; orientSel.value = 'portrait'; render(true); saveOrientation(); });
    orientSel.addEventListener('change', function () {
        if (this.value === 'portrait') { portraitPreview = true; pvPort.checked = true; }
        if (this.value === 'landscape') { portraitPreview = false; pvLand.checked = true; }
        saveOrientation();
    });
    window.addEventListener('resize', function () { WelcomeRender.fitStage(viewport, stage); });
    render(true);
})();
</script>
@endpush
