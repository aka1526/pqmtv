/* Shared slide renderer (ES5 so it runs in the older WebViews found on TV boxes).
 *
 * The screen is a fixed-size "stage": 1920x1080 for landscape, 1080x1920 for portrait.
 * A slide fills the stage and is split into zones by its layout:
 *   zone A = the welcome message (text, picture, background colour/image/video)
 *   zone B, C = extra media (images/videos that rotate) or a web page
 * In portrait, side-by-side zones become stacked (top/bottom).
 */
(function (window) {
    'use strict';

    var STAGE_W = 1920, STAGE_H = 1080;

    // zone rectangles in % of the stage (landscape): [left, top, width, height]; first entry = zone A
    var LAYOUTS = {
        'full':      [[0, 0, 100, 100]],
        'main-side': [[0, 0, 66.6667, 100], [66.6667, 0, 33.3333, 100]],
        'side-main': [[33.3333, 0, 66.6667, 100], [0, 0, 33.3333, 100]],
        'half':      [[0, 0, 50, 100], [50, 0, 50, 100]],
        'three':     [[0, 0, 33.3333, 100], [33.3333, 0, 33.3333, 100], [66.6667, 0, 33.3333, 100]],
        'main-two':  [[0, 0, 66.6667, 100], [66.6667, 0, 33.3333, 50], [66.6667, 50, 33.3333, 50]]
    };

    function esc(s) {
        return String(s == null ? '' : s)
            .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;').replace(/'/g, '&#39;');
    }

    function multiline(s) {
        return esc(s).replace(/\r?\n/g, '<br>');
    }

    function num(v, def) {
        var n = parseInt(v, 10);
        return isNaN(n) ? def : n;
    }

    function hex(v, def) { return /^#[0-9a-f]{6}$/i.test(v || '') ? v : def; }

    function fontFamily(f) {
        if (!f || f === 'system') return '"Noto Sans Thai", "Leelawadee UI", Tahoma, sans-serif';
        return '"' + f + '", "Noto Sans Thai", Tahoma, sans-serif';
    }

    function hexToRgba(hexColor, alpha) {
        var m = /^#?([0-9a-f]{2})([0-9a-f]{2})([0-9a-f]{2})$/i.exec(hexColor || '');
        if (!m) return 'rgba(0,0,0,' + alpha + ')';
        return 'rgba(' + parseInt(m[1], 16) + ',' + parseInt(m[2], 16) + ',' + parseInt(m[3], 16) + ',' + alpha + ')';
    }

    /** Zone rectangles for a layout, swapped to top/bottom stacking in portrait. */
    function zoneRects(layout, portrait) {
        var rects = LAYOUTS[layout] || LAYOUTS.full, out = [];
        for (var i = 0; i < rects.length; i++) {
            var r = rects[i];
            out.push(portrait ? [r[1], r[0], r[3], r[2]] : r);
        }
        return out;
    }

    function place(el, r) {
        el.style.left = r[0] + '%';
        el.style.top = r[1] + '%';
        el.style.width = r[2] + '%';
        el.style.height = r[3] + '%';
    }

    /** Zone A: the welcome message with its own background. */
    function buildMain(s, narrow) {
        var zone = document.createElement('div');
        zone.className = 'wd-zone wd-main' + (narrow ? ' wd-narrow' : '');

        var bg = hex(s.bg_color, '#000000');
        zone.style.background = s.bg_color2
            ? 'linear-gradient(135deg, ' + bg + ' 0%, ' + hex(s.bg_color2, bg) + ' 100%)'
            : bg;
        if (s.bg_color2) zone.style.backgroundColor = bg;

        var html = '';
        if (s.bg_image) {
            html += '<div class="wd-bgimg" style="background-image:url(\'' + esc(s.bg_image) + '\');'
                + 'background-size:' + (s.bg_fit === 'contain' ? 'contain' : 'cover') + '"></div>';
        }
        if (s.bg_video) {
            // src is attached only while the slide is on screen (cheap TV boxes have few video decoders)
            html += '<video class="wd-bgvideo" data-src="' + esc(s.bg_video) + '" muted playsinline webkit-playsinline'
                + ' preload="none"' + (s.bg_image ? ' poster="' + esc(s.bg_image) + '"' : '')
                + ' style="object-fit:' + (s.bg_fit === 'contain' ? 'contain' : 'cover') + '"></video>';
        }
        if (num(s.bg_overlay, 0) > 0) {
            html += '<div class="wd-overlay" style="opacity:' + (num(s.bg_overlay, 0) / 100) + '"></div>';
        }

        var align = s.text_align || 'center';
        html += '<div class="wd-content wd-pos-' + esc(s.image_position || 'top') + ' wd-v-' + esc(s.v_align || 'center')
            + ' wd-h-' + esc(align) + '">';
        if (s.image) {
            var side = s.image_position === 'left' || s.image_position === 'right';
            html += '<img class="wd-img" src="' + esc(s.image) + '" alt="" style="'
                + (side ? 'width:' : 'height:') + num(s.image_size, 300) + 'px">';
        }
        html += '<div class="wd-text" style="text-align:' + esc(align) + ';font-family:' + esc(fontFamily(s.font)) + '">';
        if (s.title) {
            html += '<div class="wd-title" style="color:' + esc(s.title_color) + ';font-size:' + num(s.title_size, 120) + 'px">'
                + multiline(s.title) + '</div>';
        }
        if (s.subtitle) {
            html += '<div class="wd-subtitle" style="color:' + esc(s.subtitle_color) + ';font-size:'
                + num(s.subtitle_size, 56) + 'px">' + multiline(s.subtitle) + '</div>';
        }
        html += '</div></div>';

        zone.innerHTML = html;
        return zone;
    }

    /** Zone B / C: rotating images & videos, or a web page. Media is loaded only when started. */
    function buildExtra(z) {
        var zone = document.createElement('div');
        zone.className = 'wd-zone wd-extra';
        z = z || {};
        zone.style.background = hex(z.bg, '#000000');
        zone._wd = { conf: z, idx: -1, timer: null };

        if (z.type === 'web') {
            if (z.url) {
                var f = document.createElement('iframe');
                f.className = 'wd-web';
                f.setAttribute('data-src', z.url);
                f.setAttribute('frameborder', '0');
                f.setAttribute('scrolling', 'no');
                f.setAttribute('allow', 'autoplay');
                zone.appendChild(f);
            } else {
                zone.innerHTML = '<div class="wd-zone-empty">🌐 (ยังไม่ได้ใส่ URL)</div>';
            }
            return zone;
        }

        var items = z.items || [];
        if (!items.length) {
            zone.innerHTML = '<div class="wd-zone-empty">(ยังไม่มีรูป/วิดีโอ)</div>';
            return zone;
        }
        var fit = z.fit === 'contain' ? 'contain' : 'cover';
        for (var i = 0; i < items.length; i++) {
            var it = items[i], m;
            if (it.kind === 'video') {
                m = document.createElement('video');
                m.setAttribute('data-src', it.src);
                m.setAttribute('playsinline', '');
                m.setAttribute('webkit-playsinline', '');
                m.setAttribute('preload', 'none');
                m.muted = true;
            } else {
                m = document.createElement('img');
                m.setAttribute('data-src', it.src);
                m.alt = '';
            }
            m.className = 'wd-item';
            m.style.objectFit = fit;
            zone.appendChild(m);
        }
        return zone;
    }

    /**
     * Builds the DOM element for one slide.
     * opts.portrait: lay zones out for a 1080x1920 stage.
     */
    function buildSlide(s, opts) {
        opts = opts || {};
        var el = document.createElement('div');
        el.className = 'wd-slide wd-anim-' + String(s.animation || 'none').replace(/[^a-z-]/g, '') + (s.text_shadow ? ' wd-shadow' : '');

        var rects = zoneRects(s.layout, !!opts.portrait);
        var stageW = opts.portrait ? STAGE_H : STAGE_W;
        // an album slide plays pictures / videos in zone A instead of the welcome message
        var main = s.kind === 'album' ? buildExtra(s.album) : buildMain(s, rects[0][2] / 100 * stageW < 800);
        if (s.kind === 'album') main.className += ' wd-album';
        place(main, rects[0]);
        el.appendChild(main);

        var zones = s.zones || [];
        for (var i = 1; i < rects.length; i++) {
            var extra = buildExtra(zones[i - 1]);
            place(extra, rects[i]);
            el.appendChild(extra);
        }
        return el;
    }

    /** Sets the stage to 1920x1080 or 1080x1920. */
    function setStageSize(stage, portrait) {
        stage.style.width = (portrait ? STAGE_H : STAGE_W) + 'px';
        stage.style.height = (portrait ? STAGE_W : STAGE_H) + 'px';
    }

    /**
     * Scales the stage to fit (letterboxed, centred) inside its viewport.
     * rotate: 0, 90 or -90 degrees — used when a TV is hung in portrait but the box outputs landscape.
     */
    function fitStage(viewport, stage, rotate) {
        rotate = rotate || 0;
        var vw = viewport.clientWidth, vh = viewport.clientHeight;
        var W = stage.offsetWidth || STAGE_W, H = stage.offsetHeight || STAGE_H;
        var turned = rotate % 180 !== 0;
        var scale = Math.min(vw / (turned ? H : W), vh / (turned ? W : H));
        var x = (vw - W) / 2, y = (vh - H) / 2;
        var t = 'translate(' + x + 'px,' + y + 'px) rotate(' + rotate + 'deg) scale(' + scale + ')';
        stage.style.webkitTransform = t;
        stage.style.transform = t;
    }

    /** Restarts CSS entrance animations on an element that becomes active again. */
    function activate(el) {
        el.className = el.className.replace(/\s*wd-active/g, '');
        void el.offsetWidth; // force reflow so the animation replays
        el.className += ' wd-active';
    }

    function playSafe(v, allowSound) {
        var p = v.play();
        if (p && p.catch) {
            p.catch(function () { // browser blocked sound: play silently instead
                if (!allowSound) return;
                v.muted = true;
                var q = v.play();
                if (q && q.catch) q.catch(function () {});
            });
        }
    }

    // ---- extra zone playlist -------------------------------------------
    function zoneShow(zone, i, mute) {
        var st = zone._wd, items = zone.getElementsByClassName('wd-item');
        if (!items.length) return;
        clearTimeout(st.timer);
        var prev = items[st.idx];
        st.idx = i % items.length;
        var cur = items[st.idx];
        var seconds = Math.max(2, num(st.conf.seconds, 8));

        if (prev && prev !== cur) {
            prev.className = 'wd-item';
            if (prev.tagName === 'VIDEO') {
                setTimeout(function () { prev.pause(); prev.removeAttribute('src'); try { prev.load(); } catch (e) { /* */ } }, 900);
            }
        }
        if (!cur.getAttribute('src')) cur.setAttribute('src', cur.getAttribute('data-src'));
        cur.className = 'wd-item wd-on';

        // st.onDone (album slides): called each time the last item finishes, so the slideshow can move on
        function next() {
            if (st.onDone && st.idx + 1 >= items.length) { st.onDone(); return; } // the slideshow moves on
            zoneShow(zone, st.idx + 1, mute);
        }
        var single = items.length === 1;
        if (cur.tagName === 'VIDEO') {
            cur.muted = mute || !st.conf.sound;
            cur.loop = single && !st.onDone;
            try { cur.currentTime = 0; } catch (e) { /* */ }
            playSafe(cur, !cur.muted);
            if (!cur.loop) {
                cur.onended = next;
                cur.onerror = function () { st.timer = setTimeout(next, seconds * 1000); };
            }
        } else if (!single || st.onDone) {
            st.timer = setTimeout(next, seconds * 1000);
        }
    }

    function startZones(el, mute) {
        var zones = el.getElementsByClassName('wd-extra');
        for (var i = 0; i < zones.length; i++) {
            var z = zones[i], f = z.getElementsByTagName('iframe')[0];
            if (f && !f.getAttribute('src')) f.setAttribute('src', f.getAttribute('data-src'));
            if (z._wd && z._wd.idx < 0) zoneShow(z, 0, mute);
        }
    }

    function stopZones(el) {
        var zones = el.getElementsByClassName('wd-extra');
        for (var i = 0; i < zones.length; i++) {
            var z = zones[i];
            if (z._wd) { clearTimeout(z._wd.timer); z._wd.idx = -1; z._wd.onDone = null; }
            var vids = z.getElementsByTagName('video');
            for (var j = 0; j < vids.length; j++) {
                vids[j].onended = vids[j].onerror = null;
                vids[j].pause();
                vids[j].removeAttribute('src');
                try { vids[j].load(); } catch (e) { /* */ }
            }
            var imgs = z.getElementsByClassName('wd-item');
            for (var k = 0; k < imgs.length; k++) imgs[k].className = 'wd-item';
            var f = z.getElementsByTagName('iframe')[0];
            if (f) f.removeAttribute('src');
        }
    }

    /**
     * Starts the slide's media: background video (from the beginning) and the extra zones.
     * opts.loop: repeat the background video; opts.mute: force silence (admin preview);
     * opts.keepVideo: leave an already-playing background video alone (admin preview);
     * opts.onAlbumDone: album slides call this after their last picture / video.
     * Returns the background <video> element or null.
     */
    function startMedia(el, s, opts) {
        opts = opts || {};
        var album = el.querySelector('.wd-album');
        if (album && album._wd) album._wd.onDone = opts.onAlbumDone || null;
        startZones(el, !!opts.mute);
        var v = el.querySelector('.wd-bgvideo');
        if (!v) return null;
        if (opts.keepVideo) return v;
        if (!v.getAttribute('src')) v.setAttribute('src', v.getAttribute('data-src'));
        v.muted = !!opts.mute || !s.video_sound;
        v.loop = !!opts.loop;
        try { v.currentTime = 0; } catch (e) { /* not loaded yet */ }
        playSafe(v, !v.muted);
        return v;
    }

    /** Stops all media on the slide and frees the decoders. */
    function stopMedia(el) {
        if (!el) return;
        stopZones(el);
        var v = el.querySelector('.wd-bgvideo');
        if (!v) return;
        v.onended = v.onerror = null;
        v.pause();
        v.removeAttribute('src');
        try { v.load(); } catch (e) { /* ignore */ }
    }

    window.WelcomeRender = {
        STAGE_W: STAGE_W,
        STAGE_H: STAGE_H,
        LAYOUTS: LAYOUTS,
        buildSlide: buildSlide,
        setStageSize: setStageSize,
        fitStage: fitStage,
        activate: activate,
        startMedia: startMedia,
        stopMedia: stopMedia,
        hexToRgba: hexToRgba
    };
})(window);
