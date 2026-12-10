/* Urgent message ("pop-up") renderer, shared by the TV display and the admin preview. ES5. */
(function (window) {
    'use strict';

    var CSS = ''
        + '.pp{position:absolute;left:0;top:0;width:100%;height:100%;z-index:20;font-family:"Kanit","Noto Sans Thai",Tahoma,sans-serif;}'
        + '.pp-in{-webkit-animation:ppIn .6s ease both;animation:ppIn .6s ease both;}'
        + '@-webkit-keyframes ppIn{from{opacity:0;-webkit-transform:scale(.92);}to{opacity:1;-webkit-transform:none;}}'
        + '@keyframes ppIn{from{opacity:0;transform:scale(.92);}to{opacity:1;transform:none;}}'
        + '.pp-box{box-sizing:border-box;display:-webkit-box;display:-webkit-flex;display:flex;-webkit-flex-direction:column;flex-direction:column;'
        + '-webkit-align-items:center;align-items:center;-webkit-justify-content:center;justify-content:center;text-align:center;}'
        + '.pp-fullscreen .pp-box{position:absolute;left:0;top:0;right:0;bottom:0;padding:80px 120px;}'
        + '.pp-center{background:rgba(0,0,0,.55);}'
        + '.pp-center .pp-box{position:absolute;left:8%;right:8%;top:50%;max-height:85%;'
        + '-webkit-transform:translateY(-50%);transform:translateY(-50%);padding:70px 90px;border-radius:40px;box-shadow:0 30px 90px rgba(0,0,0,.5);}'
        + '.pp-banner .pp-box{position:absolute;left:0;right:0;bottom:0;min-height:170px;padding:24px 60px;-webkit-flex-direction:row;flex-direction:row;'
        + 'text-align:left;box-shadow:0 -10px 40px rgba(0,0,0,.35);}'
        + '.pp-img{display:block;max-width:100%;object-fit:contain;}'
        + '.pp-fullscreen .pp-img{max-height:620px;margin-bottom:40px;}'
        + '.pp-center .pp-img{max-height:460px;margin-bottom:36px;border-radius:16px;}'
        + '.pp-banner .pp-img{height:130px;margin-right:40px;border-radius:12px;}'
        + '.pp-msg{font-weight:600;line-height:1.25;word-wrap:break-word;max-width:100%;}'
        + '.pp-banner .pp-msg{-webkit-flex:1;flex:1;}';

    function injectCss() {
        if (document.getElementById('pp-css')) return;
        var st = document.createElement('style');
        st.id = 'pp-css';
        st.appendChild(document.createTextNode(CSS));
        (document.head || document.getElementsByTagName('head')[0]).appendChild(st);
    }

    function hex(v, def) { return /^#[0-9a-f]{6}$/i.test(v || '') ? v : def; }

    /** Builds the pop-up element. Text is set with textContent (no HTML injection). */
    function build(p, animate) {
        injectCss();
        var style = p.style === 'fullscreen' || p.style === 'banner' ? p.style : 'center';
        var el = document.createElement('div');
        el.className = 'pp pp-' + style + (animate ? ' pp-in' : '');

        var box = document.createElement('div');
        box.className = 'pp-box';
        var bg = hex(p.bg_color, '#B91C1C');
        if (style === 'fullscreen') el.style.background = bg; else box.style.background = bg;

        if (p.image) {
            var img = document.createElement('img');
            img.className = 'pp-img';
            img.src = p.image;
            box.appendChild(img);
        }
        if (p.message) {
            var msg = document.createElement('div');
            msg.className = 'pp-msg';
            msg.style.color = hex(p.text_color, '#FFFFFF');
            var size = parseInt(p.font_size, 10);
            msg.style.fontSize = (isNaN(size) ? 90 : Math.max(20, Math.min(300, size))) + 'px';
            var lines = String(p.message).split(/\r?\n/);
            for (var i = 0; i < lines.length; i++) {
                if (i) msg.appendChild(document.createElement('br'));
                msg.appendChild(document.createTextNode(lines[i]));
            }
            box.appendChild(msg);
        }
        el.appendChild(box);
        return el;
    }

    /** Short two-tone "ding" via Web Audio (no sound file needed). */
    var ctx = null;
    function chime() {
        try {
            var AC = window.AudioContext || window.webkitAudioContext;
            if (!AC) return;
            ctx = ctx || new AC();
            if (ctx.resume) ctx.resume();
            var now = ctx.currentTime;
            [[880, 0], [1318.5, 0.18]].forEach(function (n) {
                var o = ctx.createOscillator(), g = ctx.createGain();
                o.type = 'sine';
                o.frequency.value = n[0];
                g.gain.setValueAtTime(0.0001, now + n[1]);
                g.gain.exponentialRampToValueAtTime(0.5, now + n[1] + 0.02);
                g.gain.exponentialRampToValueAtTime(0.0001, now + n[1] + 0.9);
                o.connect(g); g.connect(ctx.destination);
                o.start(now + n[1]); o.stop(now + n[1] + 1);
            });
        } catch (e) { /* audio not available */ }
    }

    window.PopupRender = { build: build, chime: chime };
})(window);
