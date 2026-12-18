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
        main { padding: 24px; } /* full width of the browser on every admin page */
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
        /* ---- Colour theme: after the page styles so it applies to every admin page.
           Flat colours only (no gradients): white surfaces, one violet accent, dark ink. ---- */
        :root {
            --brand: #6a3de8; --brand-dark: #5529cf; --brand-soft: #ece7fd; --brand-line: #d9cdfb;
            --ink: #17132e; --muted: #625d7c; --bg: #f6f4fc; --line: #e6e2f3; --night: #1d1442;
            --danger: #dc2648; --ok: #0b7a43; --radius: 16px;
        }
        ::selection { background: var(--brand); color: #fff; }
        body { background: var(--bg); min-height: 100vh; color: var(--ink); }
        a { color: var(--brand); }

        header.top { height: 66px; background: #fff; color: var(--ink); border-bottom: 1px solid var(--line); }
        header.top .brand { color: var(--ink); font: 600 20px "Kanit", sans-serif; display: flex; align-items: center; gap: 10px; }
        header.top .brand::before { content: ""; width: 30px; height: 30px; border-radius: 9px; background: var(--brand) url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%23fff' stroke-width='2.2' stroke-linecap='round' stroke-linejoin='round'%3E%3Crect x='3' y='5' width='18' height='12' rx='2.5'/%3E%3Cpath d='M8 21h8M12 17v4'/%3E%3C/svg%3E") center / 18px no-repeat; }
        header.top nav { gap: 8px; }
        header.top nav a, header.top nav button { color: var(--muted); border-radius: 99px; padding: 9px 18px; font: 600 15px "Prompt", "Sarabun", sans-serif; transition: background .15s, color .15s; }
        header.top nav a:hover, header.top nav button:hover { background: var(--brand-soft); color: var(--brand-dark); }
        header.top nav a.active { background: var(--brand); color: #fff; box-shadow: 0 10px 20px -10px rgba(106, 61, 232, .8); }
        header.top nav button { border: 1px solid var(--line); }

        h1 { font-size: 28px; color: var(--ink); display: inline-block; }
        .sub, .hint { color: var(--muted); }

        .btn {
            border: 1px solid #d9d4ea; border-radius: 99px; background: #fff; color: var(--ink); font-weight: 600;
            transition: transform .15s, box-shadow .15s, border-color .15s, background .15s, color .15s;
        }
        .btn:hover { border-color: var(--brand); color: var(--brand-dark); background: #fff; transform: translateY(-1px); box-shadow: 0 8px 16px -12px rgba(106, 61, 232, .9); }
        .btn-primary { background: var(--brand); border-color: var(--brand); color: #fff; box-shadow: 0 12px 22px -12px rgba(106, 61, 232, .95); }
        .btn-primary:hover { background: var(--brand-dark); border-color: var(--brand-dark); color: #fff; }
        .btn-danger, .btn-danger:hover { color: var(--danger); }
        .btn-danger:hover { border-color: var(--danger); background: #fff1f3; box-shadow: none; }

        .card, fieldset { border-color: var(--line); border-radius: 18px; box-shadow: 0 1px 2px rgba(23, 19, 46, .04), 0 16px 32px -26px rgba(23, 19, 46, .45); }
        fieldset.kind-box, fieldset.target-box { border: 2px solid var(--brand-line); background: #faf8ff; }
        legend { color: var(--ink); }
        legend::before { content: ""; display: inline-block; width: 6px; height: 16px; margin-right: 9px; border-radius: 3px; background: var(--brand); vertical-align: -2px; }

        /* slide list */
        .slide-card { transition: transform .18s, box-shadow .18s, border-color .18s; }
        .slide-card:hover { transform: translateY(-4px); border-color: var(--brand); box-shadow: 0 24px 40px -26px rgba(106, 61, 232, .75); }
        .slide-card .meta strong { font: 600 17px "Kanit", sans-serif; color: var(--ink); margin-bottom: 4px; }
        .badge { padding: 2px 10px; }
        .badge.on { background: #dff7e8; color: var(--ok); }
        .badge.off { background: #eeecf5; color: var(--muted); }
        .badge.ch { background: var(--brand-soft); color: var(--brand-dark); }
        .tv-info { background: var(--night); border-color: var(--night); color: #fff; }
        .tv-info code { background: #fff; color: var(--brand-dark); border-radius: 99px; padding: 3px 12px; font-weight: 600; }
        .tv-info .hint { color: #c9c2ea; }
        .tv-info a { color: #fff; }
        .plist .only { background: var(--brand-soft); color: var(--brand-dark); }

        .seg { border: 1px solid #d9d4ea; border-radius: 12px; background: #fff; }
        .seg span { border-left-color: #d9d4ea; transition: background .15s, color .15s; }
        .seg label:hover span { background: var(--brand-soft); }
        .seg input:checked + span, .seg label:hover input:checked + span { background: var(--brand); color: #fff; }
        th { background: #f1eefb; color: var(--muted); }
        tbody tr:hover td { background: #fbfaff; }
        .flash { background: #dff7e8; border-color: #a9e6c1; color: var(--ok); font-weight: 600; border-radius: 14px; }
        .errors { background: #fff1f3; border-color: #fbc5cf; border-radius: 14px; }
        input[type=text], input[type=number], input[type=password], textarea, select { border: 1px solid #d9d4ea; border-radius: 12px; }
        input:focus, textarea:focus, select:focus { outline: 3px solid rgba(106, 61, 232, .22); border-color: var(--brand); }
        input[type=checkbox], input[type=radio], input[type=range] { accent-color: var(--brand); }
        @media (prefers-reduced-motion: reduce) { .btn, .slide-card { transition: none; } }
    </style>
</head>
<body>
<header class="top">
    <a class="brand" href="{{ route('slides.index') }}">ข้อความต้อนรับ · Welcome Display</a>
    <nav>
        <a href="{{ route('slides.index') }}" @class(['active' => request()->routeIs('slides.index')])>📋 รายการทั้งหมด</a>
        <a href="{{ route('slides.create') }}" @class(['active' => request()->routeIs('slides.create', 'slides.edit')])>＋ เพิ่มข้อความ</a>
        <a href="{{ route('devices.index') }}" @class(['active' => request()->routeIs('devices.*')])>📺 อุปกรณ์</a>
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
