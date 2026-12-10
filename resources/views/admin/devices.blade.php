@extends('layouts.admin')

@section('title', 'อุปกรณ์')

@push('head')
<style>
    .head { display: flex; align-items: flex-end; gap: 10px; margin-bottom: 18px; flex-wrap: wrap; }
    .head > div { margin-right: auto; }
    .head form { margin: 0; }
    table { width: 100%; border-collapse: collapse; background: #fff; }
    th, td { text-align: left; padding: 12px 14px; border-bottom: 1px solid var(--line); vertical-align: middle; }
    th { font-size: 13px; color: var(--muted); font-weight: 600; background: #f9fafb; }
    tr:last-child td { border-bottom: 0; }
    .dot { display: inline-flex; align-items: center; gap: 6px; font-weight: 600; font-size: 14px; white-space: nowrap; }
    .dot::before { content: ""; width: 10px; height: 10px; border-radius: 50%; background: #9ca3af; }
    .dot.on { color: var(--ok); } .dot.on::before { background: #10b981; box-shadow: 0 0 0 3px #d1fae5; }
    .dot.off { color: var(--muted); }
    .name-form { display: flex; gap: 6px; margin: 0; flex-wrap: wrap; }
    .name-form input { min-width: 160px; flex: 1; }
    .name-form select { width: auto; flex: 1; min-width: 200px; }
    .sub2 { color: var(--muted); font-size: 13px; }
    .plist { font-size: 14px; min-width: 200px; } .plist div { margin: 2px 0; } .plist .later a { color: var(--muted); } .plist-act { margin-top: 8px; display: flex; gap: 6px; flex-wrap: wrap; }
    .sub2.low { color: #b91c1c; font-weight: 600; }
    .plist .only { display: inline-block; margin-left: 6px; padding: 0 6px; border-radius: 6px; background: #e0e7ff; color: #3730a3; font-size: 12px; }
    .actions { display: flex; gap: 6px; flex-wrap: wrap; }
    .actions form { margin: 0; }
    .empty { padding: 40px 20px; text-align: center; color: var(--muted); }
    .table-wrap { overflow-x: auto; border-radius: var(--radius); border: 1px solid var(--line); }
</style>
@endpush

@section('content')
<div class="head">
    <div>
        <h1>อุปกรณ์ (ทีวี / หน้าจอ)</h1>
        <p class="sub" style="margin:0">เครื่องที่เปิดแอป Welcome TV หรือหน้า /display จะขึ้นรายการเองอัตโนมัติ · สถานะอัปเดตทุก 5 วินาที</p>
    </div>
    @if ($devices->isNotEmpty())
        <form method="POST" action="{{ route('devices.commandAll') }}">
            @csrf <input type="hidden" name="command" value="identify">
            <button class="btn" type="submit">🔎 แสดงชื่อบนทุกจอ</button>
        </form>
        <form method="POST" action="{{ route('devices.commandAll') }}">
            @csrf <input type="hidden" name="command" value="reload">
            <button class="btn" type="submit">🔄 โหลดใหม่ทุกเครื่อง</button>
        </form>
    @endif
</div>

@if ($devices->isEmpty())
    <div class="card empty">
        ยังไม่มีเครื่องเชื่อมต่อ<br>
        เปิดแอป Welcome TV บนกล่องทีวี หรือเปิด <a href="{{ route('display') }}" target="_blank">/display</a> ในเบราว์เซอร์
    </div>
@else
    <div class="table-wrap">
        <table>
            <thead>
            <tr><th>สถานะ</th><th>ชื่อเครื่อง</th><th>รุ่น / IP / จอ</th><th>กำลังแสดง</th><th>ข้อความของเครื่องนี้</th><th>คำสั่ง</th></tr>
            </thead>
            <tbody>
            @php
                // channel number -> first slide using it (what the remote / "fixed" mode would show)
                $channelNames = \App\Models\Slide::whereNotNull('channel')->orderBy('sort_order')->orderBy('id')->get()
                    ->unique('channel')->mapWithKeys(fn ($s) => [$s->channel => \Illuminate\Support\Str::limit($s->label(), 30)]);
            @endphp
            @foreach ($devices as $d)
                <tr data-id="{{ $d->id }}">
                    <td>
                        <span class="dot {{ $d->isOnline() ? 'on' : 'off' }}" data-f="dot">{{ $d->isOnline() ? 'ออนไลน์' : 'ออฟไลน์' }}</span>
                        <div class="sub2" data-f="seen">{{ $d->last_seen_at?->diffForHumans() }}</div>
                    </td>
                    <td>
                        <form class="name-form" method="POST" action="{{ route('devices.update', $d) }}">
                            @csrf @method('PUT')
                            <input type="text" name="name" value="{{ $d->name }}" placeholder="เช่น ทีวีล็อบบี้ ชั้น 1" maxlength="100">
                            <select name="orientation" title="แนวจอ">
                                <option value="">แนวจอ: ตามค่าเริ่มต้น ({{ \App\Models\Device::ORIENTATIONS[\App\Models\Setting::defaultOrientation()] }})</option>
                                @foreach (\App\Models\Device::ORIENTATIONS as $ov => $ol)
                                    <option value="{{ $ov }}" @selected($d->orientation === $ov)>{{ $ol }}</option>
                                @endforeach
                            </select>
                            @php $playNow = $d->play_mode === 'fixed' ? 'fixed:'.$d->play_channel : ($d->play_mode ?: 'loop'); @endphp
                            <select name="play" title="โหมดเล่น (กดเลขบนรีโมทเปลี่ยนชั่วคราวได้ · กด OK กลับมาโหมดนี้)">
                                <option value="loop" @selected($playNow === 'loop')>🔁 วนตามลำดับ</option>
                                <option value="shuffle" @selected($playNow === 'shuffle')>🔀 สุ่ม</option>
                                @for ($ch = 1; $ch <= 9; $ch++)
                                    <option value="fixed:{{ $ch }}" @selected($playNow === "fixed:$ch")>📌 ค้างช่อง {{ $ch }}{{ isset($channelNames[$ch]) ? ' · '.$channelNames[$ch] : ' (ยังไม่มีรายการ)' }}</option>
                                @endfor
                            </select>
                            <button class="btn btn-sm" type="submit">บันทึก</button>
                        </form>
                    </td>
                    <td>
                        <div>{{ \Illuminate\Support\Str::limit($d->model, 50) ?: '-' }}</div>
                        <div class="sub2"><span data-f="ip">{{ $d->ip }}</span>{{ $d->screen ? ' · '.$d->screen : '' }}</div>
                        <div class="sub2 {{ $d->storageLow() ? 'low' : '' }}" data-f="storage" title="พื้นที่เก็บข้อมูลของกล่อง (แอปรายงานมาทุก 5 วินาที)">{{ $d->storageText() ? '💾 '.$d->storageText() : '' }}</div>
                    </td>
                    <td data-f="showing">{{ $d->currentSlide ? ($d->currentSlide->name ?: \Illuminate\Support\Str::limit($d->currentSlide->title, 40)) : '-' }}</td>
                    <td class="plist">
                        @forelse ($playlists[$d->id] as $p)
                            <div class="{{ $p['on_air'] ? '' : 'later' }}" title="{{ $p['on_air'] ? 'กำลังวนแสดง' : 'รอตามตารางเวลา / หมดเวลาแล้ว' }}">
                                <a href="{{ route('slides.edit', $p['slide']) }}">{{ \Illuminate\Support\Str::limit($p['slide']->label(), 40) }}</a>
                                @if ($p['only_here'])<span class="only">เฉพาะเครื่องที่เลือก</span>@endif
                                @unless ($p['on_air'])<span class="sub2">· ยังไม่ถึงเวลา</span>@endunless
                            </div>
                        @empty
                            <span class="sub2">ไม่มี — จอจะขึ้นหน้า Coming Soon</span>
                        @endforelse
                        <div class="plist-act">
                            <a class="btn btn-sm" href="{{ route('slides.create', ['device' => $d->id]) }}">+ เพิ่มข้อความให้เครื่องนี้</a>
                            <a class="btn btn-sm" href="{{ route('slides.index', ['device' => $d->id]) }}">ดูรายการ</a>
                        </div>
                    </td>
                    <td>
                        <div class="actions">
                            <a class="btn btn-sm" href="{{ route('display', ['preview' => $d->id]) }}" target="_blank" rel="noopener" title="ดูหน้าจอที่เครื่องนี้แสดงอยู่ (เปิดดูอย่างเดียว ไม่ลงทะเบียนเป็นเครื่องใหม่)">🖥️ เปิดจอแสดงผล</a>
                            <form method="POST" action="{{ route('devices.command', $d) }}">
                                @csrf <input type="hidden" name="command" value="identify">
                                <button class="btn btn-sm" type="submit" title="แสดงชื่อเครื่องบนจอ 15 วินาที">🔎 ระบุจอ</button>
                            </form>
                            <form method="POST" action="{{ route('devices.command', $d) }}">
                                @csrf <input type="hidden" name="command" value="reload">
                                <button class="btn btn-sm" type="submit">🔄 โหลดใหม่</button>
                            </form>
                            <form method="POST" action="{{ route('devices.command', $d) }}" onsubmit="return confirm('ลบรูป วิดีโอ เพลง และข้อมูลที่กล่องนี้เก็บไว้ แล้วโหลดใหม่จากเซิร์ฟเวอร์?\n(ระหว่างโหลดใหม่ ถ้าเน็ตหลุด จอจะแสดงไม่ได้จนกว่าเน็ตกลับมา)')">
                                @csrf <input type="hidden" name="command" value="clear">
                                <button class="btn btn-sm" type="submit" title="ลบไฟล์ที่กล่องเก็บไว้ทั้งหมด แล้วดาวน์โหลดใหม่">🧹 ล้างข้อมูลในกล่อง</button>
                            </form>
                            <form method="POST" action="{{ route('devices.destroy', $d) }}" onsubmit="return confirm('ลบเครื่องนี้ออกจากรายการ?')">
                                @csrf @method('DELETE')
                                <button class="btn btn-sm btn-danger" type="submit">ลบ</button>
                            </form>
                        </div>
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
@endif
@endsection

@push('scripts')
<script>
(function () {
    var url = @json(route('devices.status'));
    function refresh() {
        var xhr = new XMLHttpRequest();
        xhr.open('GET', url, true);
        xhr.setRequestHeader('Accept', 'application/json');
        xhr.onload = function () {
            if (xhr.status !== 200) return;
            JSON.parse(xhr.responseText).forEach(function (d) {
                var row = document.querySelector('tr[data-id="' + d.id + '"]');
                if (!row) return;
                var dot = row.querySelector('[data-f=dot]');
                dot.className = 'dot ' + (d.online ? 'on' : 'off');
                dot.textContent = d.online ? 'ออนไลน์' : 'ออฟไลน์';
                row.querySelector('[data-f=seen]').textContent = d.last_seen || '';
                row.querySelector('[data-f=showing]').textContent = d.showing || '-';
                var st = row.querySelector('[data-f=storage]');
                st.textContent = d.storage ? '💾 ' + d.storage : '';
                st.className = 'sub2' + (d.storage_low ? ' low' : '');
                row.querySelector('[data-f=ip]').textContent = d.ip || '';
            });
        };
        xhr.send();
    }
    setInterval(refresh, 5000);
})();
</script>
@endpush
