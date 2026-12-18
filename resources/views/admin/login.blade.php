<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>เข้าสู่ระบบ — {{ config('app.name') }}</title>
    <link rel="stylesheet" href="{{ asset('fonts/fonts.css') }}">
    <style>
        :root {
            --ink: #1e1b4b;
            --soft: #6b6a8a;
            --indigo: #3b1fd6;
            --violet: #7c3aed;
            --pink: #d946ef;
            --field: #f3f1ff;
        }
        * { box-sizing: border-box; }
        html, body { height: 100%; }
        body {
            margin: 0; min-height: 100vh; display: grid; place-items: center; overflow: hidden; position: relative;
            padding: 24px; color: var(--ink); background: #f7f5ff;
            font: 15px/1.6 "Prompt", "Sarabun", Tahoma, sans-serif;
        }

        /* ---- soft shapes behind the card ---- */
        .blob { position: fixed; z-index: 0; filter: saturate(1.1); animation: morph 18s ease-in-out infinite, drift 22s ease-in-out infinite; }
        .b1 { width: 62vmax; height: 62vmax; right: -24vmax; top: -30vmax; background: linear-gradient(140deg, #4a22e8, #7c3aed 60%, #c026d3); }
        .b2 { width: 52vmax; height: 52vmax; left: -26vmax; bottom: -30vmax; background: linear-gradient(40deg, #2f17c9, #6d28d9 55%, #a855f7); animation-delay: -6s, -9s; }
        .b3 { width: 20vmax; height: 20vmax; left: 6vw; top: -9vmax; background: linear-gradient(160deg, #a78bfa, #7c3aed); opacity: .55; animation-delay: -11s, -3s; }
        .b4 { width: 15vmax; height: 15vmax; right: 5vw; bottom: -6vmax; background: linear-gradient(160deg, #f0abfc, #c026d3); opacity: .5; animation-delay: -3s, -14s; }
        @keyframes morph {
            0%, 100% { border-radius: 58% 42% 47% 53% / 46% 55% 45% 54%; }
            33% { border-radius: 43% 57% 60% 40% / 58% 42% 58% 42%; }
            66% { border-radius: 52% 48% 38% 62% / 40% 60% 44% 56%; }
        }
        @keyframes drift {
            0%, 100% { transform: translate3d(0, 0, 0) rotate(0deg); }
            50% { transform: translate3d(2.5vmax, -2vmax, 0) rotate(9deg); }
        }

        /* ---- the card ---- */
        .card {
            position: relative; z-index: 1; width: min(960px, 100%); min-height: 560px;
            display: grid; grid-template-columns: 46% 54%; overflow: hidden;
            background: #fff; border-radius: 30px;
            box-shadow: 0 40px 90px -30px rgba(49, 20, 160, .55), 0 12px 30px -12px rgba(49, 20, 160, .25);
            animation: rise .9s cubic-bezier(.2, .9, .25, 1) both;
        }
        .card.bad { animation: rise .9s cubic-bezier(.2, .9, .25, 1) both, shake .5s .15s; }
        @keyframes rise { from { opacity: 0; transform: translateY(34px) scale(.97); } to { opacity: 1; transform: none; } }
        @keyframes shake { 20%, 60% { transform: translateX(-9px); } 40%, 80% { transform: translateX(9px); } }

        /* left: the form */
        .side { padding: 46px 52px 34px; display: flex; flex-direction: column; position: relative; z-index: 2; background: #fff; }
        .brand { display: flex; align-items: center; gap: 10px; font: 600 15px "Kanit", sans-serif; letter-spacing: .04em; color: var(--indigo); }
        .brand i { width: 34px; height: 34px; border-radius: 11px; display: grid; place-items: center; background: linear-gradient(135deg, var(--indigo), var(--violet) 60%, var(--pink)); box-shadow: 0 8px 18px -6px rgba(92, 40, 220, .7); }
        .brand svg { width: 19px; height: 19px; stroke: #fff; }
        .mid { margin: auto 0; padding: 26px 0; text-align: center; }
        h1 { margin: 0; font: 600 34px/1.25 "Kanit", sans-serif; }
        .sub { margin: 4px 0 30px; color: var(--soft); }
        .field {
            position: relative; display: flex; align-items: center; height: 58px; border-radius: 29px;
            background: var(--field); box-shadow: 0 14px 26px -16px rgba(76, 40, 200, .55);
            border: 2px solid transparent; transition: border-color .2s, box-shadow .2s, background .2s;
        }
        .field:focus-within { border-color: #a78bfa; background: #fff; box-shadow: 0 16px 30px -14px rgba(92, 40, 220, .6); }
        .field .ico { width: 46px; height: 46px; margin-left: 5px; flex-shrink: 0; border-radius: 50%; display: grid; place-items: center; background: linear-gradient(135deg, var(--indigo), var(--violet)); }
        .field .ico svg { width: 20px; height: 20px; stroke: #fff; }
        .field input {
            flex: 1; min-width: 0; height: 100%; padding: 0 6px 0 14px; border: 0; outline: 0; background: transparent;
            font: inherit; font-size: 16px; color: var(--ink); letter-spacing: .04em;
        }
        .field input::placeholder { color: #a5a3c4; letter-spacing: 0; }
        .field input:-webkit-autofill { -webkit-box-shadow: 0 0 0 60px var(--field) inset; -webkit-text-fill-color: var(--ink); }
        .eye { width: 44px; height: 44px; margin-right: 7px; flex-shrink: 0; border: 0; border-radius: 50%; background: transparent; cursor: pointer; display: grid; place-items: center; color: #8b7fd6; }
        .eye:hover, .eye:focus-visible { background: #e9e5ff; color: var(--indigo); outline: 0; }
        .eye svg { width: 21px; height: 21px; stroke: currentColor; }
        .eye .off { display: none; }
        .eye.on .off { display: block; }
        .note { min-height: 24px; margin: 10px 4px 0; font-size: 14px; text-align: left; padding-left: 20px; }
        .err { color: #c81e4a; font-weight: 600; }
        .caps { color: #b45309; display: none; }
        .go {
            position: relative; overflow: hidden; margin-top: 12px; height: 54px; padding: 0 46px; border: 0; border-radius: 27px; cursor: pointer;
            font: 600 16px "Kanit", sans-serif; letter-spacing: .08em; color: #fff;
            background: linear-gradient(100deg, var(--indigo), var(--violet) 55%, var(--pink));
            box-shadow: 0 18px 30px -12px rgba(92, 40, 220, .8); transition: transform .18s, box-shadow .18s;
        }
        .go::after { content: ""; position: absolute; inset: 0; background: linear-gradient(100deg, transparent 30%, rgba(255, 255, 255, .45) 50%, transparent 70%); transform: translateX(-110%); }
        .go:hover { transform: translateY(-2px); box-shadow: 0 22px 34px -12px rgba(92, 40, 220, .9); }
        .go:hover::after { transform: translateX(110%); transition: transform .8s; }
        .go:active { transform: translateY(0); }
        .go:focus-visible { outline: 3px solid #c4b5fd; outline-offset: 3px; }
        .go[disabled] { opacity: .75; cursor: progress; }
        .foot { font-size: 12.5px; color: #a09ebd; text-align: center; }

        /* right: the sky and the cloud */
        .hero { position: relative; overflow: hidden; background: linear-gradient(150deg, #3415d1 0%, #6d28d9 48%, #b524dc 100%); display: grid; place-items: center; }
        .hero::before { content: ""; position: absolute; inset: -30%; background: radial-gradient(closest-side at 70% 25%, rgba(255, 180, 255, .5), transparent 70%), radial-gradient(closest-side at 25% 80%, rgba(120, 170, 255, .45), transparent 70%); animation: glow 12s ease-in-out infinite alternate; }
        @keyframes glow { to { transform: translate(6%, -5%) scale(1.12); } }
        .sky { position: absolute; inset: 0; width: 100%; height: 100%; }
        .sky .star { fill: #fff; animation: twinkle 3.2s ease-in-out infinite; }
        .sky .star:nth-child(2n) { animation-delay: -1.1s; }
        .sky .star:nth-child(3n) { animation-delay: -2.2s; }
        @keyframes twinkle { 0%, 100% { opacity: .2; } 50% { opacity: 1; } }
        .sky .haze { fill: #fff; opacity: .22; animation: bob 9s ease-in-out infinite; }
        .sky .cloud { fill: #fff; animation: bob 9s ease-in-out -2s infinite; }
        @keyframes bob { 0%, 100% { transform: translateY(0); } 50% { transform: translateY(5px); } }
        .say { position: relative; z-index: 1; max-width: 350px; padding: 0 30px; text-align: center; }
        .tag { display: inline-flex; align-items: center; gap: 8px; padding: 4px 14px; border-radius: 99px; background: #efeaff; color: var(--indigo); font: 600 12px "Kanit", sans-serif; letter-spacing: .16em; }
        .tag b { width: 8px; height: 8px; border-radius: 50%; background: #22c55e; box-shadow: 0 0 0 0 rgba(34, 197, 94, .6); animation: live 1.8s infinite; }
        @keyframes live { to { box-shadow: 0 0 0 9px rgba(34, 197, 94, 0); } }
        h2 { margin: 12px 0 8px; font: 600 31px/1.25 "Kanit", sans-serif; background: linear-gradient(90deg, #2a14b8, #7c3aed 55%, #c026d3); -webkit-background-clip: text; background-clip: text; color: transparent; }
        .say p { margin: 0; color: #55537a; }

        /* staggered entrance */
        .in { opacity: 0; animation: up .7s cubic-bezier(.2, .9, .25, 1) forwards; }
        .d1 { animation-delay: .25s; } .d2 { animation-delay: .35s; } .d3 { animation-delay: .45s; } .d4 { animation-delay: .55s; } .d5 { animation-delay: .7s; } .d6 { animation-delay: .85s; }
        @keyframes up { from { opacity: 0; transform: translateY(16px); } to { opacity: 1; transform: none; } }

        @media (max-width: 760px) {
            body { overflow: auto; padding: 16px; }
            .card { grid-template-columns: 1fr; min-height: 0; border-radius: 24px; }
            .hero { order: -1; min-height: 230px; padding: 34px 0 50px; }
            .hero::after { content: ""; position: absolute; left: 0; right: 0; bottom: -1px; height: 30px; background: radial-gradient(circle at 50% 100%, #fff 0 27px, transparent 28px) repeat-x 50% 100% / 56px 30px; }
            .sky .cloud, .sky .haze { display: none; }
            h2 { color: #fff; background: none; font-size: 27px; }
            .say p { color: #ebe5ff; }
            .side { padding: 26px 26px 24px; }
            .mid { padding: 22px 0; }
            h1 { font-size: 28px; }
        }
        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after { animation-duration: .01s !important; animation-iteration-count: 1 !important; transition: none !important; }
        }
    </style>
</head>
<body>
<div class="blob b1"></div><div class="blob b2"></div><div class="blob b3"></div><div class="blob b4"></div>

<main class="card @error('password') bad @enderror">
    <section class="side">
        <div class="brand in d1">
            <i><svg viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" width="18" height="12" rx="2.5"/><path d="M8 21h8M12 17v4"/></svg></i>
            WELCOME DISPLAY
        </div>

        <form class="mid" method="POST" action="{{ route('login') }}" id="loginForm">
            @csrf
            <h1 class="in d2">สวัสดี!</h1>
            <div class="sub in d3">เข้าสู่ระบบเพื่อจัดการจอต้อนรับ</div>

            <div class="field in d4">
                <span class="ico"><svg viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="5" y="11" width="14" height="10" rx="2.5"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/></svg></span>
                <input id="password" type="password" name="password" placeholder="รหัสผ่าน" aria-label="รหัสผ่าน" autocomplete="current-password" autofocus required>
                <button type="button" class="eye" id="eye" aria-label="แสดงรหัสผ่าน" title="แสดง / ซ่อนรหัสผ่าน">
                    <svg viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/><path class="off" d="M4 4l16 16"/></svg>
                </button>
            </div>
            <div class="note">
                @error('password')<span class="err" id="err">{{ $message }}</span>@enderror
                <span class="caps" id="caps">⇪ เปิด Caps Lock อยู่</span>
            </div>

            <button type="submit" class="go in d5" id="go">เข้าสู่ระบบ</button>
        </form>

        <div class="foot in d6">{{ config('app.name') }} · ระบบจอประชาสัมพันธ์</div>
    </section>

    <section class="hero">
        <svg class="sky" viewBox="0 0 520 560" preserveAspectRatio="xMinYMid slice" aria-hidden="true">
            <g>
                <circle class="star" cx="96" cy="44" r="2.2"/><circle class="star" cx="188" cy="78" r="1.5"/><circle class="star" cx="262" cy="32" r="2.6"/>
                <circle class="star" cx="352" cy="66" r="1.7"/><circle class="star" cx="438" cy="38" r="2.3"/><circle class="star" cx="486" cy="92" r="1.4"/>
                <circle class="star" cx="74" cy="508" r="1.8"/><circle class="star" cx="170" cy="532" r="2.4"/><circle class="star" cx="276" cy="500" r="1.5"/>
                <circle class="star" cx="368" cy="528" r="2.2"/><circle class="star" cx="458" cy="496" r="1.7"/><circle class="star" cx="318" cy="96" r="1.3"/>
            </g>
            <g class="haze">
                <circle cx="34" cy="172" r="92"/><circle cx="140" cy="186" r="72"/><circle cx="240" cy="160" r="88"/><circle cx="348" cy="182" r="74"/><circle cx="440" cy="156" r="84"/><circle cx="524" cy="188" r="66"/>
                <circle cx="24" cy="386" r="84"/><circle cx="122" cy="374" r="74"/><circle cx="226" cy="396" r="86"/><circle cx="328" cy="374" r="72"/><circle cx="424" cy="394" r="88"/><circle cx="520" cy="370" r="66"/>
            </g>
            <g class="cloud">
                <rect x="-20" y="190" width="560" height="170"/>
                <circle cx="-4" cy="44" r="52"/><circle cx="-10" cy="118" r="50"/>
                <circle cx="30" cy="188" r="78"/><circle cx="134" cy="200" r="60"/><circle cx="232" cy="176" r="76"/><circle cx="338" cy="196" r="62"/><circle cx="430" cy="172" r="72"/><circle cx="516" cy="200" r="56"/>
                <circle cx="20" cy="368" r="70"/><circle cx="116" cy="358" r="62"/><circle cx="218" cy="378" r="74"/><circle cx="320" cy="358" r="60"/><circle cx="414" cy="376" r="76"/><circle cx="512" cy="354" r="56"/>
                <circle cx="-10" cy="440" r="48"/><circle cx="-4" cy="516" r="54"/>
            </g>
        </svg>
        <div class="say">
            <span class="tag in d3"><b></b>ON AIR</span>
            <h2 class="in d4">ยินดีต้อนรับกลับมา</h2>
            <p class="in d5">ข้อความต้อนรับ วิดีโอ และเพลง<br>ส่งขึ้นทีวีทุกจอได้จากที่เดียว</p>
        </div>
    </section>
</main>

<script>
(function () {
    var input = document.getElementById('password'), eye = document.getElementById('eye');
    var caps = document.getElementById('caps'), err = document.getElementById('err'), go = document.getElementById('go');
    eye.addEventListener('click', function () {
        var show = input.type === 'password';
        input.type = show ? 'text' : 'password';
        eye.className = show ? 'eye on' : 'eye';
        eye.setAttribute('aria-label', show ? 'ซ่อนรหัสผ่าน' : 'แสดงรหัสผ่าน');
        input.focus();
    });
    function capsCheck(e) {
        var on = !!(e.getModifierState && e.getModifierState('CapsLock'));
        caps.style.display = on && !err ? 'inline' : 'none';
    }
    input.addEventListener('keyup', capsCheck);
    input.addEventListener('keydown', capsCheck);
    input.addEventListener('input', function () { if (err) { err.style.display = 'none'; err = null; } });
    document.getElementById('loginForm').addEventListener('submit', function () {
        go.disabled = true;
        go.textContent = 'กำลังเข้าสู่ระบบ...';
    });
})();
</script>
</body>
</html>
