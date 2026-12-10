@extends('layouts.admin')

@section('title', 'ตั้งค่าหน้าจอ')

@php
    $t = $screen['ticker'];
    $c = $screen['clock'];
    $sb = $standby;
@endphp

@push('head')
<style>
    .wrap { max-width: 720px; }
    fieldset { border: 1px solid var(--line); border-radius: var(--radius); background: #fff; padding: 20px; margin: 0 0 16px; }
    legend { font: 600 17px "Kanit", sans-serif; float: left; width: 100%; padding: 0; margin-bottom: 4px; }
    legend + .hint { display: block; clear: both; margin-bottom: 14px; }
    .f { margin-bottom: 16px; clear: both; }
    .f:last-child { margin-bottom: 0; }
    .cols { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; }
    .now { background: #f8fafc; border: 1px solid var(--line); border-radius: 8px; padding: 12px; }
    .now audio { width: 100%; }
    .range { display: flex; gap: 10px; align-items: center; }
    .range input[type=range] { flex: 1; }
    .range output { width: 48px; text-align: right; font-weight: 600; }
    .check { display: flex; gap: 8px; align-items: center; font-weight: 600; cursor: pointer; }
    .check input { width: 18px; height: 18px; }
    .color { display: flex; gap: 8px; align-items: center; }
    .color input[type=color] { width: 46px; height: 38px; padding: 2px; border: 1px solid #d1d5db; border-radius: 8px; background: #fff; flex-shrink: 0; }
    .color input[type=text] { font-family: monospace; text-transform: uppercase; }
    .seg { display: inline-flex; border: 1px solid #d1d5db; border-radius: 8px; overflow: hidden; }
    .seg label { margin: 0; font-weight: 400; cursor: pointer; }
    .seg input { display: none; }
    .seg span { display: block; padding: 6px 12px; border-left: 1px solid #d1d5db; }
    .seg label:first-child span { border-left: 0; }
    .seg input:checked + span { background: var(--brand); color: #fff; }
    .ticker-demo { margin-top: 12px; overflow: hidden; border-radius: 6px; height: 40px; position: relative; font: 600 20px "Kanit", sans-serif; }
    .ticker-demo span { position: absolute; white-space: nowrap; line-height: 40px; animation: demoScroll 14s linear infinite; }
    @keyframes demoScroll { from { left: 100%; } to { left: -150%; } }
    .songs { border: 1px solid var(--line); border-radius: 8px; overflow: hidden; }
    .song { display: flex; align-items: center; gap: 8px; padding: 6px 10px; border-top: 1px solid var(--line); background: #fff; }
    .song:first-child { border-top: 0; }
    .song.on { background: #eef2ff; }
    .song.gone { opacity: .45; text-decoration: line-through; }
    .song .no { width: 22px; text-align: center; font-weight: 600; color: var(--brand); flex-shrink: 0; }
    .song .pick { flex: 1; min-width: 0; font-weight: 400; }
    .song .nm { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .song .size { color: #64748b; font-size: 12px; flex-shrink: 0; }
    .song .ico { border: 1px solid #d1d5db; background: #fff; border-radius: 6px; width: 30px; height: 28px; cursor: pointer; padding: 0; flex-shrink: 0; }
    .song .ico.playing { background: var(--brand); color: #fff; }
    .song .del { display: flex; gap: 4px; align-items: center; font-size: 13px; font-weight: 400; color: #b91c1c; margin: 0; cursor: pointer; flex-shrink: 0; }
</style>
@endpush

@section('content')
<h1>ตั้งค่าหน้าจอ</h1>
<p class="sub">ใช้กับทุกข้อความต้อนรับบนจอทีวี — บันทึกแล้วจอจะอัปเดตเองภายใน 5 วินาที</p>

<form class="wrap" method="POST" action="{{ route('settings.update') }}" enctype="multipart/form-data">
    @csrf @method('PUT')

    <fieldset>
        <legend>🖥 แนวจอเริ่มต้น</legend>
        <span class="hint">ใช้กับทุกเครื่องที่ไม่ได้ตั้งแนวจอเอง (ตั้งรายเครื่องได้ที่หน้า "อุปกรณ์") · ทีวีแขวนแนวตั้งแต่กล่องส่งภาพแนวนอน ระบบจะหมุนภาพให้</span>
        <div class="f">
            <select name="orientation">
                @foreach (\App\Models\Device::ORIENTATIONS as $ov => $ol)
                    <option value="{{ $ov }}" @selected(old('orientation', $orientation) === $ov)>{{ $ol }}</option>
                @endforeach
            </select>
            <div class="hint" style="margin-top:6px">ถ้าภาพกลับหัว ให้สลับเป็น "หมุนภาพทวนเข็ม" · ทดสอบบนคอมได้ที่ <a href="{{ route('display') }}?orient=portrait" target="_blank">/display?orient=portrait</a></div>
        </div>
    </fieldset>

    <fieldset>
        <legend>🌙 หน้าจอพัก "Coming Soon"</legend>
        <span class="hint">แสดงเมื่อไม่มีข้อความต้อนรับที่ถึงเวลาแสดง (เช่น นอกเวลาทำการ / ยังไม่ถึงวันงาน)</span>
        <div class="f">
            <div class="seg">
                <label><input type="radio" name="standby_mode" value="coming_soon" @checked($sb['mode'] === 'coming_soon')><span>หน้า Coming Soon</span></label>
                <label><input type="radio" name="standby_mode" value="black" @checked($sb['mode'] === 'black')><span>จอดำ (ปิดเพลงด้วย)</span></label>
            </div>
        </div>
        <div class="cols">
            <div class="f">
                <label for="standby_title">ข้อความหลัก</label>
                <input type="text" id="standby_title" name="standby_title" value="{{ old('standby_title', $sb['title']) }}" maxlength="100">
            </div>
            <div class="f">
                <label for="standby_subtitle">ข้อความรอง</label>
                <input type="text" id="standby_subtitle" name="standby_subtitle" value="{{ old('standby_subtitle', $sb['subtitle']) }}" maxlength="200">
            </div>
            <div class="f">
                <label>สีข้อความหลัก</label>
                <div class="color"><input type="color" value="{{ $sb['title_color'] }}" oninput="this.nextElementSibling.value=this.value.toUpperCase()"><input type="text" name="standby_title_color" value="{{ old('standby_title_color', $sb['title_color']) }}" maxlength="7"></div>
            </div>
            <div class="f">
                <label>สีพื้นหลัง</label>
                <div class="color"><input type="color" value="{{ $sb['bg_color'] }}" oninput="this.nextElementSibling.value=this.value.toUpperCase()"><input type="text" name="standby_bg_color" value="{{ old('standby_bg_color', $sb['bg_color']) }}" maxlength="7"></div>
            </div>
        </div>
        <div class="cols">
            <div class="f">
                <label>โลโก้ <span class="hint">(png โปร่งใสดีที่สุด)</span></label>
                @if ($sb['logo'])
                    <img src="{{ $sb['logo'] }}" alt="" style="max-height:60px;max-width:100%;display:block;margin-bottom:6px;background:#334155;padding:6px;border-radius:6px">
                    <label class="check" style="font-weight:400"><input type="checkbox" name="remove_standby_logo" value="1"> ลบโลโก้</label>
                @endif
                <input type="file" name="standby_logo_file" accept="image/*">
            </div>
            <div class="f">
                <label>รูปพื้นหลัง</label>
                @if ($sb['bg_image'])
                    <img src="{{ $sb['bg_image'] }}" alt="" style="height:60px;display:block;margin-bottom:6px;border-radius:6px">
                    <label class="check" style="font-weight:400"><input type="checkbox" name="remove_standby_bg_image" value="1"> ลบรูปพื้นหลัง</label>
                @endif
                <input type="file" name="standby_bg_file" accept="image/*">
            </div>
        </div>
        <div class="f">
            <input type="hidden" name="standby_show_clock" value="0">
            <label class="check"><input type="checkbox" name="standby_show_clock" value="1" @checked($sb['show_clock'])> แสดงนาฬิกาใหญ่และวันที่</label>
        </div>
        <div class="f">
            <input type="hidden" name="standby_show_next" value="0">
            <label class="check"><input type="checkbox" name="standby_show_next" value="1" @checked($sb['show_next'])> แสดง "ถัดไป: ... · วันนี้ 08:00 น." (รายการที่จะเริ่มถัดไป)</label>
        </div>
    </fieldset>

    @php
        // playlist songs first (in playlist order), then the rest of the library
        $byPath = collect($library)->keyBy('path');
        $songs = collect($playlist)->map(fn ($p) => $byPath[$p])->concat(collect($library)->whereNotIn('path', $playlist))->values();
    @endphp
    <fieldset>
        <legend>🎵 เพลงพื้นหลัง (MP3)</legend>
        <span class="hint">ติ๊กเพลงจากคลังเพื่อเล่นวนต่อกันตลอดทุกสไลด์ · ถ้าสไลด์มีวิดีโอที่เปิดเสียง เพลงจะเบาลงอัตโนมัติ · สไลด์ที่ตั้ง "เพลงของรายการนี้" จะหยุดเพลงนี้ชั่วคราว</span>
        <div class="f">
            <label>คลังเพลง <span class="hint">({{ count($library) }} เพลง · ติ๊กเลือก แล้วเรียงลำดับด้วยปุ่ม ↑ ↓)</span></label>
            @if ($songs->isEmpty())
                <div class="now hint">ยังไม่มีเพลง — อัปโหลดด้านล่าง หรือคัดลอกไฟล์ใส่โฟลเดอร์ <code>web\public\uploads\music</code> แล้วรีเฟรชหน้านี้</div>
            @else
                <div class="songs" id="songs">
                    @foreach ($songs as $song)
                        <div class="song">
                            <span class="no"></span>
                            <label class="check pick"><input type="checkbox" name="music_playlist[]" value="{{ $song['path'] }}" @checked(in_array($song['path'], $playlist, true))> <span class="nm" title="{{ $song['name'] }}">{{ $song['name'] }}</span></label>
                            <span class="size">{{ number_format($song['size'] / 1048576, 1) }} MB</span>
                            <button type="button" class="ico play" data-src="{{ $song['url'] }}" title="ฟังเพลง">▶</button>
                            <button type="button" class="ico" data-move="-1" title="เลื่อนขึ้น">↑</button>
                            <button type="button" class="ico" data-move="1" title="เลื่อนลง">↓</button>
                            <label class="del" title="ลบไฟล์ออกจากคลัง"><input type="checkbox" name="music_delete[]" value="{{ $song['path'] }}"> ลบ</label>
                        </div>
                    @endforeach
                </div>
                <div class="hint" style="margin-top:6px">เพิ่มเพลงได้ 2 ทาง: อัปโหลดด้านล่าง หรือคัดลอกไฟล์ใส่โฟลเดอร์ <code>web\public\uploads\music</code> แล้วรีเฟรชหน้านี้</div>
            @endif
            <audio id="songPreview" preload="none"></audio>
        </div>
        <div class="f">
            <label for="music_files">อัปโหลดเพลงเข้าคลัง <span class="hint">(เลือกได้หลายไฟล์ · mp3, m4a, aac, ogg, wav · ไฟล์ละไม่เกิน 50MB · จะถูกเพิ่มในรายการเล่นทันที)</span></label>
            <input type="file" id="music_files" name="music_files[]" accept="audio/*,.mp3,.m4a" multiple>
        </div>
        <div class="f">
            <label>ระดับเสียง</label>
            <div class="range">
                <input type="range" name="music_volume" min="0" max="100" value="{{ old('music_volume', $music['volume']) }}" oninput="this.nextElementSibling.value=this.value+'%'">
                <output>{{ old('music_volume', $music['volume']) }}%</output>
            </div>
        </div>
        <div class="cols">
            <div class="f">
                <input type="hidden" name="music_enabled" value="0">
                <label class="check"><input type="checkbox" name="music_enabled" value="1" @checked($music['enabled'] || ! $music['tracks'])> เปิดเพลงบนจอทีวี</label>
            </div>
            <div class="f">
                <input type="hidden" name="music_shuffle" value="0">
                <label class="check"><input type="checkbox" name="music_shuffle" value="1" @checked($music['shuffle'])> สุ่มลำดับเพลง</label>
            </div>
        </div>
    </fieldset>

    <fieldset>
        <legend>📰 ตัวอักษรวิ่งรวม (News Ticker)</legend>
        <span class="hint">ค่ากลางสำหรับรายการที่เลือก "ใช้ตัวอักษรวิ่งรวม" และหน้า Coming Soon · ถ้าต้องการข้อความวิ่งต่างกันในแต่ละรายการ ตั้งได้ในหน้าแก้ไขข้อความ (ส่วน 📰 ตัวอักษรวิ่ง) · ใส่ได้สูงสุด 3 ข้อความ (บรรทัดละ 1 ข้อความ)</span>
        <div class="f">
            <input type="hidden" name="ticker_enabled" value="0">
            <label class="check"><input type="checkbox" name="ticker_enabled" value="1" @checked(old('ticker_enabled', $t['enabled']))> แสดงตัวอักษรวิ่ง</label>
        </div>
        <div class="f">
            <label for="ticker_text">ข้อความ</label>
            <textarea id="ticker_text" name="ticker_text" rows="3" placeholder="ยินดีต้อนรับสู่บริษัท ...&#10;Wi-Fi: Guest / รหัส 12345678&#10;ห้องประชุมชั้น 3">{{ old('ticker_text', $t['raw']) }}</textarea>
        </div>
        <div class="cols">
            <div class="f">
                <label>สีตัวอักษร</label>
                <div class="color"><input type="color" value="{{ $t['color'] }}" oninput="this.nextElementSibling.value=this.value.toUpperCase();demo()"><input type="text" id="ticker_color" name="ticker_color" value="{{ old('ticker_color', $t['color']) }}" maxlength="7" oninput="demo()"></div>
            </div>
            <div class="f">
                <label>สีแถบพื้นหลัง</label>
                <div class="color"><input type="color" value="{{ $t['bg'] }}" oninput="this.nextElementSibling.value=this.value.toUpperCase();demo()"><input type="text" id="ticker_bg" name="ticker_bg" value="{{ old('ticker_bg', $t['bg']) }}" maxlength="7" oninput="demo()"></div>
            </div>
            <div class="f">
                <label for="ticker_speed">ความเร็ว</label>
                <select id="ticker_speed" name="ticker_speed">
                    @foreach (['slow' => 'ช้า', 'medium' => 'กลาง', 'fast' => 'เร็ว'] as $val => $label)
                        <option value="{{ $val }}" @selected(old('ticker_speed', $t['speed_name']) === $val)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="f">
                <label for="ticker_position">ตำแหน่ง</label>
                <select id="ticker_position" name="ticker_position">
                    <option value="bottom" @selected(old('ticker_position', $t['position']) === 'bottom')>ด้านล่าง</option>
                    <option value="top" @selected(old('ticker_position', $t['position']) === 'top')>ด้านบน</option>
                </select>
            </div>
        </div>
        <div class="ticker-demo" id="tickerDemo"><span></span></div>
    </fieldset>

    <fieldset>
        <legend>🕒 นาฬิกา</legend>
        <span class="hint">แสดงมุมขวาของจอ ฝั่งเดียวกับตัวอักษรวิ่ง</span>
        <div class="f">
            <input type="hidden" name="clock_enabled" value="0">
            <label class="check"><input type="checkbox" name="clock_enabled" value="1" @checked($c['enabled'])> แสดงนาฬิกา</label>
        </div>
        <div class="f">
            <input type="hidden" name="clock_show_date" value="0">
            <label class="check" style="font-weight:400"><input type="checkbox" name="clock_show_date" value="1" @checked($c['show_date'])> แสดงวันที่ด้วย</label>
        </div>
    </fieldset>

    <button class="btn btn-primary" type="submit" style="padding:10px 22px;font-size:16px">💾 บันทึก</button>
</form>
@endsection

@push('scripts')
<script>
    function demo() {
        var box = document.getElementById('tickerDemo');
        var lines = document.getElementById('ticker_text').value.split(/\n/).map(function (s) { return s.trim(); }).filter(Boolean).slice(0, 3);
        box.style.background = document.getElementById('ticker_bg').value;
        box.style.color = document.getElementById('ticker_color').value;
        box.firstChild.textContent = lines.length ? lines.join('     ◆     ') : '(ตัวอย่างตัวอักษรวิ่ง)';
    }
    document.getElementById('ticker_text').addEventListener('input', demo);
    demo();

    // ---- music library list: numbering, reorder, preview ----
    (function () {
        var list = document.getElementById('songs');
        if (!list) return;
        var preview = document.getElementById('songPreview'), playingBtn = null;

        function refresh() {
            var n = 0;
            list.querySelectorAll('.song').forEach(function (row) {
                var on = row.querySelector('input[name="music_playlist[]"]').checked;
                var gone = row.querySelector('input[name="music_delete[]"]').checked;
                row.classList.toggle('on', on && !gone);
                row.classList.toggle('gone', gone);
                row.querySelector('.no').textContent = on && !gone ? ++n : '';
            });
        }
        function stop() {
            preview.pause();
            if (playingBtn) { playingBtn.textContent = '▶'; playingBtn.classList.remove('playing'); playingBtn = null; }
        }
        list.addEventListener('change', refresh);
        list.addEventListener('click', function (e) {
            var btn = e.target.closest('button');
            if (!btn) return;
            var row = btn.closest('.song');
            if (btn.dataset.move) {
                var sib = btn.dataset.move === '-1' ? row.previousElementSibling : row.nextElementSibling;
                if (sib) list.insertBefore(row, btn.dataset.move === '-1' ? sib : sib.nextElementSibling);
                refresh();
            } else if (btn.dataset.src) {
                var again = btn === playingBtn;
                stop();
                if (again) return;
                preview.src = btn.dataset.src;
                preview.play();
                playingBtn = btn; btn.textContent = '■'; btn.classList.add('playing');
            }
        });
        preview.addEventListener('ended', stop);
        refresh();
    })();
</script>
@endpush
