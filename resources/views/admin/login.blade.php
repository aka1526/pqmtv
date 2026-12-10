<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>เข้าสู่ระบบ — {{ config('app.name') }}</title>
    <link rel="stylesheet" href="{{ asset('fonts/fonts.css') }}">
    <style>
        body { margin: 0; min-height: 100vh; display: grid; place-items: center; background: linear-gradient(120deg, #3730a3 0%, #6d28d9 55%, #be185d 100%); font: 15px/1.5 "Sarabun", Tahoma, sans-serif; }
        form { background: #fff; padding: 32px; border-radius: 14px; width: min(360px, 90vw); box-shadow: 0 20px 50px rgba(0,0,0,.25); }
        h1 { font: 600 22px "Kanit", sans-serif; margin: 0 0 20px; background: linear-gradient(90deg, #3730a3, #7c3aed 55%, #db2777); -webkit-background-clip: text; background-clip: text; color: transparent; }
        form { border-top: 5px solid #a78bfa; }
        input:focus { outline: 2px solid #c4b5fd; border-color: #8b5cf6; }
        input { width: 100%; padding: 10px 12px; border: 1px solid #d1d5db; border-radius: 8px; font: inherit; box-sizing: border-box; }
        button { width: 100%; margin-top: 14px; padding: 10px; border: 0; border-radius: 8px; background: linear-gradient(135deg, #4f46e5, #7c3aed); color: #fff; font-weight: 600; font-size: 16px; font-family: inherit; cursor: pointer; }
        .err { color: #b91c1c; margin-top: 8px; }
    </style>
</head>
<body>
<form method="POST" action="{{ route('login') }}">
    @csrf
    <h1>จัดการข้อความต้อนรับ</h1>
    <label for="password">รหัสผ่าน</label>
    <input id="password" type="password" name="password" autofocus required>
    @error('password')<div class="err">{{ $message }}</div>@enderror
    <button type="submit">เข้าสู่ระบบ</button>
</form>
</body>
</html>
