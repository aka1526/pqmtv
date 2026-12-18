<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no">
    <title>{{ config('app.name') }}</title>
    <link rel="stylesheet" href="{{ asset('fonts/fonts.css') }}">
    <link rel="stylesheet" href="{{ asset('css/welcome-render.css') }}?v={{ filemtime(public_path('css/welcome-render.css')) }}">
    <style>
        html, body { margin: 0; padding: 0; width: 100%; height: 100%; background: #000; overflow: hidden; cursor: none; }
        #viewport { position: absolute; left: 0; top: 0; width: 100%; height: 100%; }
        #offline {
            position: fixed; right: 20px; bottom: 16px; display: none; z-index: 10;
            background: rgba(185, 28, 28, .85); color: #fff; padding: 6px 14px; border-radius: 6px;
            font: 16px Tahoma, sans-serif;
        }

        /* ---- "Coming Soon" / standby screen (shown when nothing is on air) ---- */
        #standby {
            position: absolute; left: 0; top: 0; width: 100%; height: 100%; z-index: 2; display: none;
            background-position: center; background-size: cover; color: #fff; text-align: center;
            font-family: "Kanit", Tahoma, sans-serif;
        }
        #standby .sb-in {
            position: absolute; left: 6%; right: 6%; top: 50%;
            -webkit-transform: translateY(-50%); transform: translateY(-50%);
        }
        #standby img { display: block; margin: 0 auto 50px; max-width: 70%; max-height: 300px; }
        #standby .sb-title { font-size: 130px; font-weight: 600; line-height: 1.15; letter-spacing: 2px; }
        #standby .sb-sub { font-size: 52px; opacity: .85; margin-top: 18px; }
        #standby .sb-time { font-size: 150px; font-weight: 300; margin-top: 60px; line-height: 1; }
        #standby .sb-date { font-size: 44px; opacity: .8; margin-top: 16px; }
        #standby .sb-next {
            display: inline-block; margin-top: 60px; padding: 18px 40px; border-radius: 60px;
            background: rgba(255, 255, 255, .14); font-size: 40px;
        }
        #standby .sb-next b { font-weight: 600; }
        #standby.sb-black { background: #000 !important; }
        #standby.sb-black .sb-in { display: none; }
        .stage-black .ov, .stage-black #clock, .stage-standby-clock #clock { display: none !important; }

        /* ---- screen overlays (inside the stage, above the slides) ---- */
        .ov { position: absolute; left: 0; right: 0; height: 76px; z-index: 5; display: none; font-family: "Kanit", Tahoma, sans-serif; }
        .ov.top { top: 0; } .ov.bottom { bottom: 0; }
        #ticker { overflow: hidden; }
        #ticker span {
            position: absolute; left: 0; top: 0; white-space: nowrap; line-height: 76px; font-size: 42px; font-weight: 600;
            -webkit-animation: wdTicker linear infinite; animation: wdTicker linear infinite;
        }
        #clock {
            position: absolute; right: 0; z-index: 6; height: 76px; padding: 0 30px; display: none;
            background: #0f172a; color: #fff; font: 600 40px/76px "Kanit", Tahoma, sans-serif; white-space: nowrap;
        }
        #clock.top { top: 0; border-bottom-left-radius: 14px; } #clock.bottom { bottom: 0; border-top-left-radius: 14px; }
        #clock small { font-size: 28px; font-weight: 400; opacity: .85; margin-right: 18px; }
        #identify {
            position: absolute; left: 0; top: 0; width: 100%; height: 100%; z-index: 30; display: none;
            background: rgba(2, 6, 23, .96); color: #fff; text-align: center; font-family: "Kanit", Tahoma, sans-serif;
        }
        #identify div { position: absolute; left: 0; right: 0; top: 50%; -webkit-transform: translateY(-50%); transform: translateY(-50%); }
        #identify b { display: block; font-size: 120px; font-weight: 600; }
        #identify span { font-size: 50px; opacity: .8; }
        #soundHint {
            position: fixed; left: 20px; bottom: 16px; display: none; z-index: 10; cursor: pointer;
            background: rgba(15, 23, 42, .8); color: #fff; padding: 6px 14px; border-radius: 6px;
            font: 16px Tahoma, sans-serif;
        }
    </style>
    <style id="tickerKf"></style>
</head>
<body>
<div id="viewport" class="wd-viewport">
    <div id="stage" class="wd-stage">
        <div id="standby">
            <div class="sb-in">
                <img id="sbLogo" alt="" style="display:none">
                <div class="sb-title" id="sbTitle"></div>
                <div class="sb-sub" id="sbSub"></div>
                <div id="sbClock" style="display:none">
                    <div class="sb-time" id="sbTime"></div>
                    <div class="sb-date" id="sbDate"></div>
                </div>
                <div class="sb-next" id="sbNext" style="display:none"></div>
            </div>
        </div>
        <div id="ticker" class="ov bottom"><span></span></div>
        <div id="clock" class="bottom"></div>
        <div id="identify"><div><b></b><span></span></div></div>
    </div>
</div>
<div id="osd" style="display:none;position:fixed;top:24px;right:28px;z-index:70;padding:10px 22px;border-radius:14px;background:rgba(2,6,23,.78);color:#fde68a;font:600 34px/1.3 Kanit,sans-serif;pointer-events:none"></div>
<div id="previewBadge" style="display:none;position:fixed;top:10px;left:10px;z-index:60;padding:6px 14px;border-radius:999px;background:rgba(17,24,39,.72);color:#fff;font:600 15px/1.4 Kanit,sans-serif;pointer-events:none"></div>
<div id="offline">ขาดการเชื่อมต่อเซิร์ฟเวอร์ — แสดงข้อมูลล่าสุด</div>
<div id="soundHint">🔊 คลิกหรือกดปุ่มใดก็ได้เพื่อเปิดเสียง</div>
<audio id="music" loop preload="auto"></audio>
<audio id="slideMusic" preload="auto"></audio>

<script src="{{ asset('js/welcome-render.js') }}?v={{ filemtime(public_path('js/welcome-render.js')) }}"></script>
<script src="{{ asset('js/popup-render.js') }}?v={{ filemtime(public_path('js/popup-render.js')) }}"></script>
<script>
(function () {
    'use strict';
    var DATA_URL = @json(route('display.data', [], false));
    var POLL_MS = 5000;

    // ---- device identity: the TV app passes ?device=<ANDROID_ID>&model=..., browsers get a stored random id
    function param(name) {
        var m = new RegExp('[?&]' + name + '=([^&]*)').exec(location.search);
        return m ? decodeURIComponent(m[1].replace(/\+/g, ' ')) : '';
    }
    // admin "open display" buttons: ?preview=<device id> or ?slide=<slide id>. Read-only, never registers this browser.
    var PREVIEW = param('preview'), PREVIEW_SLIDE = param('slide');
    if (!/^\d{1,10}$/.test(PREVIEW)) PREVIEW = '';
    if (!/^\d{1,10}$/.test(PREVIEW_SLIDE)) PREVIEW_SLIDE = '';
    if (PREVIEW_SLIDE) PREVIEW = '';
    var DEVICE = PREVIEW || PREVIEW_SLIDE ? '' : param('device');
    if (!PREVIEW && !PREVIEW_SLIDE && !/^[A-Za-z0-9_-]{4,64}$/.test(DEVICE)) {
        try {
            DEVICE = window.localStorage.getItem('wd-device') || '';
            if (!DEVICE) {
                DEVICE = 'web-' + Math.random().toString(36).slice(2, 12) + Date.now().toString(36);
                window.localStorage.setItem('wd-device', DEVICE);
            }
        } catch (e) { DEVICE = ''; }
    }
    var MODEL = param('model');
    var ORIENT = param('orient'); // optional preview override: landscape | portrait | portrait-ccw
    var dpr = window.devicePixelRatio || 1;
    var SCREEN = Math.round(screen.width * dpr) + 'x' + Math.round(screen.height * dpr);

    var viewport = document.getElementById('viewport');
    var stage = document.getElementById('stage');
    var offline = document.getElementById('offline');

    var version = null, slides = [], elements = [], current = -1, timer = null;

    // ---- orientation: portrait = 1080x1920 stage, rotated when the TV hangs sideways
    var orientation = 'landscape', portrait = false, rotation = 0;

    function fit() {
        // rotate only when the screen itself is landscape (a box that already outputs portrait needs no turn)
        var screenPortrait = viewport.clientHeight > viewport.clientWidth;
        WelcomeRender.fitStage(viewport, stage, portrait && !screenPortrait ? rotation : 0);
    }
    window.addEventListener('resize', fit);

    function applyOrientation(o) {
        if (!o || o === orientation) return;
        orientation = o;
        portrait = o.indexOf('portrait') === 0;
        rotation = o === 'portrait' ? 90 : (o === 'portrait-ccw' ? -90 : 0);
        WelcomeRender.setStageSize(stage, portrait);
        fit();
        screenKey = null; // ticker distance depends on the stage width
    }
    WelcomeRender.setStageSize(stage, false);
    fit();

    // Each slide can say how it plays: "landscape", "portrait", or "any" = the way this TV hangs (deviceOrient).
    // The screen turns by itself when such a slide comes up, and turns back for the next one.
    var deviceOrient = 'landscape';
    function slideOrient(s) {
        var o = s && s.orientation;
        if (o === 'landscape') return 'landscape';
        // a TV already set to portrait keeps its own direction (clockwise / counter-clockwise)
        if (o === 'portrait') return deviceOrient.indexOf('portrait') === 0 ? deviceOrient : 'portrait';
        return deviceOrient;
    }
    function slidePortrait(s) { return slideOrient(s).indexOf('portrait') === 0; }
    function syncOrientation() { applyOrientation(current >= 0 && slides[current] ? slideOrient(slides[current]) : deviceOrient); }

    function preload(list, done) {
        var urls = [], i;
        for (i = 0; i < list.length; i++) {
            if (list[i].bg_image) urls.push(list[i].bg_image);
            if (list[i].image) urls.push(list[i].image);
        }
        var left = urls.length;
        if (!left) return done();
        var finished = false;
        function one() { if (--left <= 0 && !finished) { finished = true; done(); } }
        for (i = 0; i < urls.length; i++) {
            var img = new Image();
            img.onload = one; img.onerror = one;
            img.src = urls[i];
        }
        setTimeout(function () { if (!finished) { finished = true; done(); } }, 15000);
    }

    var showToken = 0, shownOnce = false;

    // ---- play mode: loop / shuffle / fixed channel. The server sets the device's mode; the remote's
    // number keys override it (1-9 = stay on that channel, 0 = shuffle, OK = back to the device's mode).
    var playConf = { mode: 'loop', channel: null }, playKey = null;
    var OVERRIDE_KEY = 'wd-play-override';
    var override = null;
    try { if (!PREVIEW && !PREVIEW_SLIDE) override = JSON.parse(window.localStorage.getItem(OVERRIDE_KEY) || 'null'); } catch (e) { override = null; }
    function setOverride(o) {
        override = o;
        try { if (!PREVIEW && !PREVIEW_SLIDE) window.localStorage.setItem(OVERRIDE_KEY, JSON.stringify(o)); } catch (e) { /* private mode */ }
    }
    function playNow() { return override || playConf; }
    function channelIndex(ch) {
        for (var i = 0; i < slides.length; i++) if (+slides[i].channel === +ch) return i;
        return -1;
    }
    function pinnedIndex() { var p = playNow(); return p.mode === 'fixed' ? channelIndex(p.channel) : -1; }
    // the admin pinned a channel that has no slide to show (none on it, switched off, or an empty album)
    function pinMissing(list) {
        if (playConf.mode !== 'fixed') return false;
        for (var i = 0; i < list.length; i++) if (+list[i].channel === +playConf.channel) return false;
        return true;
    }
    function randomIndex(not) {
        if (elements.length < 2) return 0;
        var i;
        do { i = Math.floor(Math.random() * elements.length); } while (i === not);
        return i;
    }
    function startIndex() {
        var pin = pinnedIndex();
        if (pin >= 0) return pin;
        return playNow().mode === 'shuffle' ? randomIndex(-1) : 0;
    }
    function next() { show(playNow().mode === 'shuffle' ? randomIndex(current) : current + 1); }

    var osdBox = document.getElementById('osd'), osdTimer = null;
    function osd(text) {
        osdBox.textContent = text;
        osdBox.style.display = 'block';
        clearTimeout(osdTimer);
        osdTimer = setTimeout(function () { osdBox.style.display = 'none'; }, 3500);
    }
    function modeText(p) {
        if (p.mode === 'shuffle') return '🔀 สุ่ม';
        if (p.mode === 'fixed') return '📌 ช่อง ' + p.channel;
        return '🔁 วนตามลำดับ';
    }
    function remoteKey(n) {
        if (!elements.length) return;
        if (n === 0) {
            setOverride({ mode: 'shuffle' });
            osd('🔀 สุ่ม');
            show(randomIndex(current));
            return;
        }
        var i = channelIndex(n);
        if (i < 0) { osd('ไม่มีรายการช่อง ' + n); return; }
        setOverride({ mode: 'fixed', channel: n });
        osd('📌 ช่อง ' + n + '  ' + (slides[i].label || ''));
        show(i);
    }
    // ---- Return (or P+ / P-) on the remote, PageUp / PageDown on a keyboard, turn the screen:
    // landscape -> portrait -> portrait-ccw -> ... The choice is saved on the server (set_orient), so it
    // survives a restart and the devices page shows it. A slide with its own orientation keeps that one.
    var TURNS = ['landscape', 'portrait', 'portrait-ccw'];
    var TURN_TEXT = { landscape: '🖥 แนวนอน', portrait: '↻ แนวตั้ง (หมุนตามเข็ม)', 'portrait-ccw': '↺ แนวตั้ง (หมุนทวนเข็ม)' };
    var pendingOrient = null; // picked on the remote, not yet confirmed by the server
    function turnScreen(step) {
        if (PREVIEW || PREVIEW_SLIDE || ORIENT || !DEVICE) return; // previews never change a device
        var i = TURNS.indexOf(deviceOrient);
        var o = TURNS[((i < 0 ? 0 : i) + step + TURNS.length) % TURNS.length];
        pendingOrient = o;
        deviceOrient = o;
        syncOrientation();
        var own = current >= 0 && slides[current] && slides[current].orientation;
        osd(TURN_TEXT[o] + (own === 'landscape' || (own === 'portrait' && o === 'landscape') ? '  ·  รายการนี้กำหนดแนวเอง' : ''));
        pollNow();
    }
    // ---- Play/Pause on the remote: on to the next slide now, back to the first after the last
    function nextSlide() {
        if (!elements.length) return;
        if (elements.length < 2) { osd('มีรายการเดียว'); return; }
        var i = (current + 1) % elements.length;
        osd('⏭ ' + (i + 1) + '/' + elements.length + '  ' + (slides[i].label || ''));
        show(i);
    }
    // Samsung (Tizen) only delivers these keys to a page that asks for them
    try {
        var tvKeys = window.tizen && window.tizen.tvinputdevice;
        if (tvKeys) {
            var wanted = ['MediaPlayPause', 'MediaPlay', 'MediaPause', 'MediaTrackNext', 'ChannelUp', 'ChannelDown',
                '0', '1', '2', '3', '4', '5', '6', '7', '8', '9'];
            for (var w = 0; w < wanted.length; w++) { try { tvKeys.registerKey(wanted[w]); } catch (e1) { /* not on this model */ } }
        }
    } catch (e0) { /* not a Samsung TV */ }

    document.addEventListener('keydown', function (e) {
        var k = e.key || '', kc = e.keyCode || 0;
        if (!/^[0-9]$/.test(k) && kc >= 48 && kc <= 57) k = String(kc - 48); // remotes that only send a key code
        if (/^[0-9]$/.test(k)) remoteKey(+k);
        // Samsung key codes: 10252 play/pause, 415 play, 19 pause, 10233 next track, 10009 return, 427 / 428 P+ / P-
        else if (k === 'MediaPlayPause' || k === 'MediaTrackNext' || kc === 10252 || kc === 415 || kc === 19 || kc === 10233) { e.preventDefault(); nextSlide(); }
        else if (kc === 10009 || k === 'ChannelUp' || k === 'PageUp' || kc === 427 || kc === 33) { e.preventDefault(); turnScreen(1); }
        else if (k === 'ChannelDown' || k === 'PageDown' || kc === 428 || kc === 34) { e.preventDefault(); turnScreen(-1); }
        else if (k === 'Enter' && override) {
            setOverride(null);
            osd(modeText(playConf));
            show(startIndex());
        }
    });

    function show(index) {
        clearTimeout(timer);
        shownOnce = true;
        if (!elements.length) { duckMusic(false); syncMusic(null); applyScreen(effectiveScreen()); return; }
        var token = ++showToken;
        var prev = elements[current];
        current = index % elements.length;
        var el = elements[current], s = slides[current];
        var many = elements.length > 1 && pinnedIndex() < 0; // a pinned channel stays on screen
        var album = s.kind === 'album';
        var turned = slideOrient(s) !== orientation;
        applyOrientation(slideOrient(s)); // the screen turns for a slide that has its own orientation
        applyScreen(effectiveScreen()); // a slide can have its own ticker (or none)

        el.style.display = '';
        if (prev && prev !== el) {
            if (turned) prev.style.display = 'none'; // laid out for the other orientation: no cross-fade
            prev.className = prev.className.replace(/\s*wd-active/g, '');
            setTimeout(function () { if (prev !== elements[current]) WelcomeRender.stopMedia(prev); }, 1100);
        }
        WelcomeRender.activate(el);

        var video = WelcomeRender.startMedia(el, s, {
            loop: !many || !s.wait_video,
            onAlbumDone: many && album ? function () { if (token === showToken) next(); } : null
        });
        var waitVideo = !!(video && s.wait_video);
        var m = s.music || {};
        var waitMusic = many && !waitVideo && m.mode === 'own' && !!m.url && !!m.wait;
        var ms = Math.max(2, s.duration) * 1000;
        function fallback() { if (token === showToken) { clearTimeout(timer); timer = setTimeout(next, ms); } }

        duckMusic(!!(video && s.video_sound));
        syncMusic(s, !waitMusic, waitMusic ? fallback : null);

        if (!many) return;
        if (album) {
            timer = setTimeout(next, 30 * 60 * 1000); // the album moves on by itself; this is only a safety net
        } else if (waitVideo) {
            video.onended = function () { if (token === showToken) next(); };
            video.onerror = fallback;
            timer = setTimeout(next, 30 * 60 * 1000); // safety net if "ended" never fires
        } else if (waitMusic) {
            slideMusic.onended = function () { if (token === showToken) next(); };
            slideMusic.onerror = fallback;
            timer = setTimeout(next, 30 * 60 * 1000);
        } else {
            timer = setTimeout(next, ms);
        }
    }

    function apply(list) {
        var old = elements;
        slides = list;
        elements = [];
        for (var i = 0; i < list.length; i++) {
            var el = WelcomeRender.buildSlide(list[i], { portrait: slidePortrait(list[i]) });
            stage.appendChild(el);
            elements.push(el);
        }
        current = -1;
        var before = orientation;
        show(startIndex());
        if (orientation !== before) for (var k = 0; k < old.length; k++) old[k].style.display = 'none';
        if (!list.length) syncOrientation();
        // let the new slide fade in over the old one, then remove the old ones
        setTimeout(function () {
            for (var j = 0; j < old.length; j++) {
                WelcomeRender.stopMedia(old[j]);
                if (old[j].parentNode) old[j].parentNode.removeChild(old[j]);
            }
        }, 1200);
    }

    // ---- "Coming Soon" standby screen ---------------------------------------
    var standby = document.getElementById('standby');
    var standbyKey = null, standbyConf = null;

    function applyStandby(conf, empty) {
        var key = empty ? JSON.stringify(conf) : 'off';
        if (key === standbyKey) return;
        standbyKey = key;
        standbyConf = empty ? conf : null;

        stage.className = stage.className.replace(/\s*stage-(black|standby-clock)/g, '');
        if (!empty || !conf) {
            standby.style.display = 'none';
            if (music.paused && hasMusic()) playMusic();
            return;
        }
        var black = conf.mode === 'black';
        standby.className = black ? 'sb-black' : '';
        standby.style.display = 'block';
        standby.style.backgroundColor = conf.bg_color || '#0F172A';
        standby.style.backgroundImage = conf.bg_image ? 'url("' + conf.bg_image + '")' : 'none';

        var logo = document.getElementById('sbLogo');
        if (conf.logo) { logo.src = conf.logo; logo.style.display = 'block'; } else { logo.style.display = 'none'; }
        var title = document.getElementById('sbTitle');
        title.textContent = conf.title || '';
        title.style.color = conf.title_color || '#FFFFFF';
        document.getElementById('sbSub').textContent = conf.subtitle || '';
        document.getElementById('sbClock').style.display = conf.show_clock ? 'block' : 'none';

        var nextBox = document.getElementById('sbNext');
        if (conf.show_next && conf.next) {
            nextBox.innerHTML = '';
            nextBox.appendChild(document.createTextNode('ถัดไป: '));
            var b = document.createElement('b');
            b.textContent = conf.next.name || '';
            nextBox.appendChild(b);
            nextBox.appendChild(document.createTextNode('  ·  ' + conf.next.label));
            nextBox.style.display = 'inline-block';
        } else {
            nextBox.style.display = 'none';
        }

        if (black) {
            stage.className += ' stage-black';
            music.pause();
            stopSlideMusic();
        } else if (conf.show_clock) {
            stage.className += ' stage-standby-clock';
        }
        tickClock();
    }

    // ---- background music (MP3) ------------------------------------------
    var music = document.getElementById('music');
    var musicConf = { tracks: [], enabled: false, volume: 60, shuffle: false };
    var musicKey = null, order = [], track = 0;
    var ducked = false;

    function hasMusic() { return musicConf.enabled && order.length > 0; }

    function musicVolume() { return Math.max(0, Math.min(1, musicConf.volume / 100)) * (ducked ? 0.15 : 1); }

    function duckMusic(on) {
        ducked = on;
        music.volume = musicVolume();
        slideMusic.volume = slideMusicVolume();
    }

    // What the slide on screen wants: global (shared background music) | own (its MP3) | off.
    function musicMode() {
        var s = elements.length && current >= 0 ? slides[current] : null;
        return s && s.music && s.music.mode ? s.music.mode : 'global';
    }

    function playMusic() {
        if (standbyConf && standbyConf.mode === 'black') return;
        if (!shownOnce) return; // first load: wait until the first slide decides what plays
        if (musicMode() !== 'global') return;
        var p = music.play();
        if (p && p.catch) p.catch(function () { soundHint.style.display = 'block'; });
    }

    function makeOrder() {
        order = [];
        for (var i = 0; i < musicConf.tracks.length; i++) order.push(musicConf.tracks[i].url);
        if (musicConf.shuffle) {
            for (var j = order.length - 1; j > 0; j--) {
                var k = Math.floor(Math.random() * (j + 1)), t = order[j];
                order[j] = order[k]; order[k] = t;
            }
        }
    }

    function loadTrack(i) {
        track = i;
        music.loop = order.length === 1;
        music.src = order[i];
    }

    function nextTrack() {
        if (order.length < 2) return;
        var i = track + 1;
        if (i >= order.length) { if (musicConf.shuffle) makeOrder(); i = 0; }
        loadTrack(i);
        playMusic();
    }
    music.addEventListener('ended', nextTrack);
    music.addEventListener('error', function () { if (music.getAttribute('src')) setTimeout(nextTrack, 2000); });

    function applyMusic(conf) {
        conf = conf || {};
        var tracks = conf.tracks || (conf.url ? [{ url: conf.url }] : []);
        musicConf = { tracks: tracks, enabled: !!conf.enabled, volume: conf.volume == null ? 60 : conf.volume, shuffle: !!conf.shuffle };
        music.volume = musicVolume();
        var key = JSON.stringify([tracks, musicConf.shuffle]);
        if (key !== musicKey) { // playlist changed on the web: start it again from the top
            musicKey = key;
            music.pause();
            makeOrder();
            if (order.length) loadTrack(0); else music.removeAttribute('src');
        }
        if (!hasMusic()) { music.pause(); return; }
        if (music.paused) playMusic();
    }

    // ---- per-slide music: replaces the background music while that slide is shown ----
    var slideMusic = document.getElementById('slideMusic');
    var slideMusicUrl = null, slideMusicVol = 80;

    function slideMusicVolume() { return Math.max(0, Math.min(1, slideMusicVol / 100)) * (ducked ? 0.15 : 1); }

    function stopSlideMusic() {
        slideMusic.onended = slideMusic.onerror = null;
        if (!slideMusic.paused) slideMusic.pause();
    }

    function playSlideMusic(onBlocked) {
        var p = slideMusic.play();
        if (p && p.catch) p.catch(function () {
            soundHint.style.display = 'block';
            if (onBlocked) onBlocked(); // can't wait for "ended" if it never starts
        });
    }

    // s = slide now on screen (null = nothing / standby); loop = repeat the slide's song
    function syncMusic(s, loop, onBlocked) {
        var m = s && s.music ? s.music : { mode: 'global' };
        stopSlideMusic();
        if (m.mode === 'own' && m.url) {
            music.pause();
            if (slideMusicUrl !== m.url) { slideMusic.src = m.url; slideMusicUrl = m.url; }
            else { try { slideMusic.currentTime = 0; } catch (e) { /* not loaded yet */ } }
            slideMusic.loop = loop !== false;
            // some TV browsers ignore "loop": start the song again ourselves when it ends
            if (slideMusic.loop) slideMusic.onended = function () {
                try { slideMusic.currentTime = 0; } catch (e) { /* not seekable */ }
                playSlideMusic();
            };
            slideMusicVol = m.volume == null ? 80 : m.volume;
            slideMusic.volume = slideMusicVolume();
            if (!(standbyConf && standbyConf.mode === 'black')) playSlideMusic(onBlocked);
        } else if (m.mode === 'off') {
            music.pause();
        } else if (music.paused && hasMusic()) {
            playMusic();
        }
    }

    // ---- news ticker + clock --------------------------------------------
    var tickerBox = document.getElementById('ticker');
    var tickerText = tickerBox.firstChild;
    var clockBox = document.getElementById('clock');
    var screenKey = null, clockConf = { enabled: false, show_date: true };
    var screenConf = null; // screen-wide ticker + clock from the server

    /** The slide on screen decides the ticker (already resolved by the server); the clock is screen-wide. */
    function effectiveScreen() {
        var s = slides[current];
        if (screenConf && s && s.ticker) return { ticker: s.ticker, clock: screenConf.clock };
        return screenConf;
    }
    var THAI_DAYS = ['อาทิตย์', 'จันทร์', 'อังคาร', 'พุธ', 'พฤหัสบดี', 'ศุกร์', 'เสาร์'];
    var THAI_MONTHS = ['ม.ค.', 'ก.พ.', 'มี.ค.', 'เม.ย.', 'พ.ค.', 'มิ.ย.', 'ก.ค.', 'ส.ค.', 'ก.ย.', 'ต.ค.', 'พ.ย.', 'ธ.ค.'];
    function pad(n) { return (n < 10 ? '0' : '') + n; }

    function tickClock() {
        var d = new Date();
        var hm = pad(d.getHours()) + ':' + pad(d.getMinutes());
        var date = THAI_DAYS[d.getDay()] + ' ' + d.getDate() + ' ' + THAI_MONTHS[d.getMonth()] + ' ' + (d.getFullYear() + 543);
        if (clockConf.enabled) {
            clockBox.innerHTML = (clockConf.show_date ? '<small>' + date + '</small>' : '') + hm;
        }
        if (standbyConf && standbyConf.show_clock) {
            document.getElementById('sbTime').textContent = hm;
            document.getElementById('sbDate').textContent = 'วัน' + date;
        }
    }
    setInterval(tickClock, 1000);

    function applyScreen(conf) {
        if (!conf) return;
        var key = JSON.stringify(conf);
        if (key === screenKey) return; // unchanged: don't restart the scrolling text
        screenKey = key;
        var t = conf.ticker || {}, c = conf.clock || {};
        var pos = t.position === 'top' ? 'top' : 'bottom';

        if (t.enabled) {
            var stageW = stage.offsetWidth || 1920;
            document.getElementById('tickerKf').textContent =
                '@-webkit-keyframes wdTicker{from{-webkit-transform:translateX(' + stageW + 'px)}to{-webkit-transform:translateX(-100%)}}'
                + '@keyframes wdTicker{from{transform:translateX(' + stageW + 'px)}to{transform:translateX(-100%)}}';
            tickerBox.className = 'ov ' + pos;
            tickerBox.style.display = 'block';
            tickerBox.style.background = t.bg;
            tickerText.style.color = t.color;
            tickerText.textContent = t.messages.join('          ◆          ');
            var width = tickerText.offsetWidth;                 // stage pixels (transform-independent)
            var secs = (stageW + width) / Math.max(20, t.speed || 150);
            tickerText.style.webkitAnimationDuration = secs + 's';
            tickerText.style.animationDuration = secs + 's';
            tickerText.style.webkitAnimationName = 'none';     // restart from the right edge
            tickerText.style.animationName = 'none';
            void tickerText.offsetWidth;
            tickerText.style.webkitAnimationName = '';
            tickerText.style.animationName = '';
        } else {
            tickerBox.style.display = 'none';
        }

        clockConf = { enabled: !!c.enabled, show_date: c.show_date !== false };
        clockBox.className = pos;
        clockBox.style.display = clockConf.enabled ? 'block' : 'none';
        tickClock();
    }

    // ---- urgent pop-up messages ----------------------------------------
    var popupEl = null, popupId = null, popupTimer = null;

    function hidePopup() {
        clearTimeout(popupTimer);
        if (popupEl && popupEl.parentNode) popupEl.parentNode.removeChild(popupEl);
        popupEl = null; popupId = null;
    }

    function applyPopups(list) {
        var p = list[0]; // newest active pop-up wins
        if (!p) { hidePopup(); return; }
        if (p.id === popupId) return;
        hidePopup();
        popupId = p.id;
        popupEl = PopupRender.build(p, true);
        stage.appendChild(popupEl);
        if (p.chime) PopupRender.chime();
        if (p.remaining_ms != null) {
            popupTimer = setTimeout(hidePopup, Math.max(0, p.remaining_ms));
        }
    }

    // ---- remote commands from the admin "devices" page ------------------
    var identifyBox = document.getElementById('identify'), identifyTimer = null;
    var previewBadge = document.getElementById('previewBadge');
    function runCommand(cmd) {
        if (cmd.name === 'reload') {
            location.reload();
        } else if (cmd.name === 'clear') {
            setOverride(null); // forget the remote's channel choice; the browser re-downloads on reload
            location.reload();
        } else if (cmd.name === 'identify') {
            identifyBox.getElementsByTagName('b')[0].textContent = cmd.label || '';
            identifyBox.getElementsByTagName('span')[0].textContent = 'IP ' + (cmd.ip || '-') + '  ·  ' + SCREEN
                + '  ·  ' + (deviceOrient.indexOf('portrait') === 0 ? 'แนวตั้ง' : 'แนวนอน');
            identifyBox.style.display = 'block';
            clearTimeout(identifyTimer);
            identifyTimer = setTimeout(function () { identifyBox.style.display = 'none'; }, 15000);
        }
    }

    // Desktop browsers block sound until the viewer interacts; the TV app allows it.
    var soundHint = document.getElementById('soundHint');
    function unlock() {
        soundHint.style.display = 'none';
        if (musicMode() === 'own') { if (slideMusic.paused && slideMusicUrl) playSlideMusic(); }
        else if (hasMusic()) playMusic();
        var el = elements[current], v = el && el.querySelector('.wd-bgvideo');
        if (v && slides[current].video_sound) { v.muted = false; }
    }
    document.addEventListener('click', unlock);
    document.addEventListener('keydown', unlock);

    var pollTimer = null, pollBusy = false, pollSoon = false;
    function pollNow() { // don't wait for the 5 s tick (a key on the remote changed something)
        if (pollBusy) { pollSoon = true; return; }
        clearTimeout(pollTimer);
        poll();
    }

    function poll() {
        pollBusy = true;
        var sentOrient = pendingOrient;
        var xhr = new XMLHttpRequest();
        var showing = current >= 0 && slides[current] ? slides[current].id : '';
        var qs = (PREVIEW_SLIDE ? '?slide=' + PREVIEW_SLIDE : PREVIEW ? '?preview=' + PREVIEW
            : '?device=' + encodeURIComponent(DEVICE)) + '&screen=' + SCREEN + '&showing=' + showing
            + (MODEL ? '&model=' + encodeURIComponent(MODEL) : '')
            + (ORIENT ? '&orient=' + encodeURIComponent(ORIENT) : '')
            + (sentOrient ? '&set_orient=' + sentOrient : '')
            + '&t=' + new Date().getTime();
        xhr.open('GET', DATA_URL + qs, true);
        xhr.timeout = 10000;
        xhr.onreadystatechange = function () {
            if (xhr.readyState !== 4) return;
            if (xhr.status === 200) {
                offline.style.display = 'none';
                try {
                    var data = JSON.parse(xhr.responseText);
                    var pk = JSON.stringify(data.play || null);
                    var modeChanged = false;
                    if (pk !== playKey) {
                        modeChanged = playKey !== null;
                        if (modeChanged) setOverride(null); // the admin changed this device's mode: it wins
                        playKey = pk;
                        playConf = data.play || { mode: 'loop', channel: null };
                    }
                    // the turn picked on the remote is on its way: an older answer must not turn the screen back
                    if (sentOrient && pendingOrient === sentOrient) pendingOrient = null;
                    if (!pendingOrient && data.orientation) { deviceOrient = data.orientation; syncOrientation(); }
                    applyMusic(data.music);
                    screenConf = data.screen;
                    applyScreen(effectiveScreen());
                    applyStandby(data.standby, !data.slides.length);
                    applyPopups(data.popups || []);
                    if (data.command) runCommand(data.command);
                    if (data.preview) { previewBadge.textContent = '👁 ตัวอย่างจอ · ' + data.preview; previewBadge.style.display = 'block'; }
                    // tell the room what the admin just picked (the version below changes with the mode,
                    // so the slides are re-applied and the pinned channel comes up by itself)
                    if (modeChanged) osd(pinMissing(data.slides) ? '📌 ช่อง ' + playConf.channel + ' ยังไม่มีรายการ · เล่นวนตามลำดับ' : modeText(playConf));
                    if (data.version !== version) {
                        version = data.version;
                        preload(data.slides, function () { apply(data.slides); });
                    }
                } catch (e) { /* ignore a bad response, try again next poll */ }
            } else {
                offline.style.display = 'block';
            }
            pollBusy = false;
            pollTimer = setTimeout(poll, pollSoon ? 0 : POLL_MS);
            pollSoon = false;
        };
        xhr.send();
    }

    poll();
})();
</script>
</body>
</html>
