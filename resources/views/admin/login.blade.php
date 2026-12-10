<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>เข้าสู่ระบบ — {{ config('app.name') }}</title>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Kanit:wght@600&family=Sarabun:wght@400;600&display=swap">
    <style>
        body { margin: 0; min-height: 100vh; display: grid; place-items: center; background: linear-gradient(135deg, #1e3a8a, #7c3aed); font: 15px/1.5 "Sarabun", Tahoma, sans-serif; }
        form { background: #fff; padding: 32px; border-radius: 14px; width: min(360px, 90vw); box-shadow: 0 20px 50px rgba(0,0,0,.25); }
        h1 { font: 600 22px "Kanit", sans-serif; margin: 0 0 20px; color: #1e3a8a; }
        input { width: 100%; padding: 10px 12px; border: 1px solid #d1d5db; border-radius: 8px; font: inherit; box-sizing: border-box; }
        button { width: 100%; margin-top: 14px; padding: 10px; border: 0; border-radius: 8px; background: #1e3a8a; color: #fff; font: 600 16px inherit; cursor: pointer; }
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
