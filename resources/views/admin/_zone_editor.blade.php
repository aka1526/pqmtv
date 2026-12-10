{{-- Editor for one media zone: extra zones B / C ($zi = 0, 1) or the album of an album slide ($zi = 2, $album = true). --}}
@php $z = array_merge($zoneDefault, $zonesData[$zi] ?? []); $zt = $album ? 'media' : old("zones.$zi.type", $z['type']); @endphp
<div class="zone-ed{{ $album ? ' album-ed' : '' }}" data-zone="{{ $zi }}">
    @unless ($album)<h3>ช่อง {{ $zi === 0 ? 'B' : 'C' }}</h3>@endunless
    <div class="f" @if ($album) style="display:none" @endif>
        <div class="seg">
            <label><input type="radio" name="zones[{{ $zi }}][type]" value="media" @checked($zt === 'media')><span>🖼 รูป / วิดีโอ (วนเล่น)</span></label>
            <label><input type="radio" name="zones[{{ $zi }}][type]" value="web" @checked($zt === 'web')><span>🌐 เว็บไซต์ (URL)</span></label>
        </div>
    </div>
    <div class="z-web" style="{{ $zt === 'web' ? '' : 'display:none' }}">
        <div class="f">
            <input type="text" name="zones[{{ $zi }}][url]" value="{{ old("zones.$zi.url", $z['url']) }}" placeholder="https://...">
            <span class="hint">บางเว็บไม่อนุญาตให้ฝังในหน้าอื่น (จะขึ้นว่าง) — เหมาะกับ Google Slides/Calendar แบบ embed, หน้าเว็บของบริษัทเอง</span>
        </div>
    </div>
    <div class="z-media" style="{{ $zt === 'web' ? 'display:none' : '' }}">
        @if (! empty($z['items']))
            <div class="items">
                @foreach ($z['items'] as $ii => $item)
                    @php $fileName = $item['name'] ?? basename($item['path']); @endphp
                    <div class="it" title="{{ $fileName }}">
                        @if ($item['kind'] === 'video')
                            {{-- first frame as the thumbnail, plus the file name (videos all look alike otherwise) --}}
                            <div class="vid"><video src="/{{ $item['path'] }}#t=0.5" preload="metadata" muted playsinline></video><span>🎬</span></div>
                            <div class="fn">{{ $fileName }}</div>
                        @else
                            <img src="/{{ $item['path'] }}" alt="">
                        @endif
                        <label><input type="checkbox" name="zones[{{ $zi }}][remove][]" value="{{ $ii }}" data-src="/{{ $item['path'] }}"> ลบ</label>
                    </div>
                @endforeach
            </div>
        @endif
        <div class="f">
            <label>เพิ่มรูป / วิดีโอ <span class="hint">(เลือกได้หลายไฟล์ · รูป jpg png webp gif ไม่เกิน 20MB · วิดีโอ mp4 webm ไม่เกิน 500MB)</span></label>
            <input type="file" name="zone_files[{{ $zi }}][]" multiple accept="image/*,video/mp4,video/webm,.mp4,.m4v,.webm" class="zone-files" data-zone="{{ $zi }}">
        </div>
        <div class="cols">
            <div class="f">
                <label>รูปละ (วินาที)</label>
                <input type="number" name="zones[{{ $zi }}][seconds]" min="2" max="3600" value="{{ old("zones.$zi.seconds", $z['seconds']) }}">
            </div>
            <div class="f">
                <label>สีพื้นช่อง</label>
                <div class="color"><input type="color" value="{{ $z['bg'] }}" oninput="this.nextElementSibling.value=this.value.toUpperCase()"><input type="text" name="zones[{{ $zi }}][bg]" value="{{ old("zones.$zi.bg", $z['bg']) }}" maxlength="7"></div>
            </div>
        </div>
        <div class="f" style="display:flex;gap:16px;flex-wrap:wrap;align-items:center">
            <div class="seg">
                <label><input type="radio" name="zones[{{ $zi }}][fit]" value="cover" @checked(old("zones.$zi.fit", $z['fit']) === 'cover')><span>เต็มช่อง</span></label>
                <label><input type="radio" name="zones[{{ $zi }}][fit]" value="contain" @checked(old("zones.$zi.fit", $z['fit']) === 'contain')><span>พอดีรูป</span></label>
            </div>
            <label class="check" style="font-weight:400"><input type="checkbox" name="zones[{{ $zi }}][sound]" value="1" @checked(old("zones.$zi.sound", $z['sound']))> เปิดเสียงวิดีโอ</label>
        </div>
    </div>
</div>
