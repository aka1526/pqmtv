<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'จัดการข้อความต้อนรับ') — {{ config('app.name') }}</title>
    <link rel="stylesheet" href="{{ asset('fonts/fonts.css') }}">
    <link rel="stylesheet" href="{{ asset('css/welcome-render.css') }}?v={{ filemtime(public_path('css/welcome-render.css')) }}">
    <style>
        :root {
            --bg: #f4f5f7; --card: #fff; --ink: #1f2937; --muted: #6b7280; --line: #e5e7eb;
            --brand: #1e3a8a; --brand-ink: #fff; --accent: #f59e0b; --danger: #b91c1c; --ok: #047857;
            --radius: 10px;
        }
        * { box-sizing: border-box; }
        body { margin: 0; background: var(--bg); color: var(--ink); font: 15px/1.5 "Sarabun", Tahoma, sans-serif; }
        a { color: var(--brand); }
        header.top {
            background: var(--brand); color: var(--brand-ink); padding: 0 24px; height: 60px;
            display: flex; align-items: center; gap: 24px;
        }
        header.top .brand { font: 600 20px "Kanit", sans-serif; color: #fff; text-decoration: none; margin-right: auto; }
        header.top nav { display: flex; gap: 6px; align-items: center; }
        header.top nav a, header.top nav button {
            color: #dbeafe; text-decoration: none; padding: 8px 12px; border-radius: 6px; font: inherit;
            background: none; border: 0; cursor: pointer;
        }
        header.top nav a:hover, header.top nav button:hover { background: rgba(255,255,255,.12); color: #fff; }
        main { max-width: 1400px; margin: 0 auto; padding: 24px; }
        h1 { font: 600 24px "Kanit", sans-serif; margin: 0 0 4px; }
        .sub { color: var(--muted); margin: 0 0 20px; }
        .flash { background: #ecfdf5; border: 1px solid #a7f3d0; color: var(--ok); padding: 10px 14px; border-radius: var(--radius); margin-bottom: 18px; }
        .errors { background: #fef2f2; border: 1px solid #fecaca; color: var(--danger); padding: 10px 14px; border-radius: var(--radius); margin-bottom: 18px; }
        .errors ul { margin: 0; padding-left: 18px; }
        .btn {
            display: inline-flex; align-items: center; gap: 6px; padding: 8px 14px; border-radius: 8px;
            border: 1px solid var(--line); background: #fff; color: var(--ink); text-decoration: none;
            font: inherit; cursor: pointer; white-space: nowrap;
        }
        .btn:hover { border-color: #9ca3af; }
        .btn-primary { background: var(--brand); border-color: var(--brand); color: #fff; }
        .btn-primary:hover { background: #172554; border-color: #172554; }
        .btn-danger { color: var(--danger); }
        .btn-danger:hover { border-color: var(--danger); }
        .btn-sm { padding: 5px 10px; font-size: 14px; }
        .card { background: var(--card); border: 1px solid var(--line); border-radius: var(--radius); }
        label { font-weight: 600; display: block; margin-bottom: 4px; }
        input[type=text], input[type=number], input[type=password], textarea, select {
            width: 100%; padding: 8px 10px; border: 1px solid #d1d5db; border-radius: 8px; font: inherit; background: #fff;
        }
        textarea { resize: vertical; }
        input:focus, textarea:focus, select:focus { outline: 2px solid #93c5fd; border-color: #60a5fa; }
        .hint { color: var(--muted); font-size: 13px; font-weight: 400; }
    </style>
    @stack('head')
    <style>
        /* ---- Colour theme: after the page styles so it applies to every admin page ---- */
        :root { --brand: #4f46e5; --brand-2: #7c3aed; --pink: #db2777; --bg: #f5f6fb; --line: #e4e7f2; }
        body {
            background:
                radial-gradient(1100px 420px at 8% -8%, #e0e7ff 0, transparent 60%),
                radial-gradient(900px 380px at 96% -6%, #fce7f3 0, transparent 55%),
                var(--bg);
            min-height: 100vh;
        }
        a { color: var(--brand); }
        header.top {
            background: linear-gradient(100deg, #3730a3 0%, #6d28d9 55%, #be185d 100%);
            box-shadow: 0 8px 24px -14px rgba(76, 29, 149, .8);
        }
        header.top nav a { color: #e0e7ff; }
        header.top nav a.active { background: rgba(255, 255, 255, .2); color: #fff; font-weight: 600; box-shadow: inset 0 -3px 0 #fde68a; }
        h1 {
            background: linear-gradient(90deg, #3730a3, #7c3aed 55%, #db2777);
            -webkit-background-clip: text; background-clip: text; color: transparent; display: inline-block;
        }
        .btn:hover { border-color: #a5b4fc; color: #3730a3; }
        .btn-primary { background: linear-gradient(135deg, #4f46e5, #7c3aed); border-color: transparent; color: #fff; box-shadow: 0 8px 18px -10px rgba(79, 70, 229, .9); }
        .btn-primary:hover { background: linear-gradient(135deg, #4338ca, #6d28d9); border-color: transparent; color: #fff; }
        .btn-danger, .btn-danger:hover { color: var(--danger); }
        .btn-danger:hover { border-color: #fca5a5; background: #fef2f2; }
        .card, fieldset { border-color: var(--line); box-shadow: 0 1px 2px rgba(15, 23, 42, .04), 0 12px 30px -20px rgba(79, 70, 229, .45); }
        fieldset { border-top: 4px solid #818cf8; }
        fieldset:nth-of-type(6n+2) { border-top-color: #c084fc; }
        fieldset:nth-of-type(6n+3) { border-top-color: #f472b6; }
        fieldset:nth-of-type(6n+4) { border-top-color: #fb923c; }
        fieldset:nth-of-type(6n+5) { border-top-color: #2dd4bf; }
        fieldset:nth-of-type(6n+6) { border-top-color: #60a5fa; }
        legend { color: #4338ca; }
        .seg input:checked + span { background: linear-gradient(135deg, #4f46e5, #7c3aed); color: #fff; }
        th { background: linear-gradient(90deg, #eef2ff, #f5f3ff); color: #4338ca; }
        tbody tr:hover td { background: #fafaff; }
        .flash { background: linear-gradient(90deg, #ecfdf5, #f0fdfa); border-color: #99f6e4; color: #0f766e; }
        input:focus, textarea:focus, select:focus { outline: 2px solid #c4b5fd; border-color: #8b5cf6; }
        input[type=checkbox], input[type=radio], input[type=range] { accent-color: #7c3aed; }
        .tv-info code { background: #ede9fe; color: #6d28d9; }
        .badge.on { background: #dcfce7; color: #15803d; }
        .plist .only { background: #ede9fe; color: #6d28d9; }
    </style>
</head>
<body>
<header class="top">
    <a class="brand" href="{{ route('slides.index') }}">ข้อความต้อนรับ · Welcome Display</a>
    <nav>
        <a href="{{ route('slides.index') }}" @class(['active' => request()->routeIs('slides.index')])>📋 รายการทั้งหมด</a>
        <a href="{{ route('slides.create') }}" @class(['active' => request()->routeIs('slides.create', 'slides.edit')])>＋ เพิ่มข้อความ</a>
        <a href="{{ route('popups.index') }}" @class(['active' => request()->routeIs('popups.*')])>📢 ข้อความด่วน</a>
        <a href="{{ route('devices.index') }}" @class(['active' => request()->routeIs('devices.*')])>📺 อุปกรณ์</a>
        <a href="{{ route('settings.edit') }}" @class(['active' => request()->routeIs('settings.*')])>⚙️ ตั้งค่าหน้าจอ</a>
        <a href="{{ route('display') }}" target="_blank">เปิดจอแสดงผล ↗</a>
        @if (config('app.admin_password') !== '')
            <form method="POST" action="{{ route('logout') }}" style="margin:0">
                @csrf
                <button type="submit">ออกจากระบบ</button>
            </form>
        @endif
    </nav>
</header>
<main>
    @if (session('status'))
        <div class="flash">{{ session('status') }}</div>
    @endif
    @if ($errors->any())
        <div class="errors"><ul>@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
    @endif
    @yield('content')
</main>
<script src="{{ asset('js/welcome-render.js') }}?v={{ filemtime(public_path('js/welcome-render.js')) }}"></script>
@stack('scripts')
</body>
</html>
