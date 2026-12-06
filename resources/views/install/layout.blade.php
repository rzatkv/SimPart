<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>نصب سیم‌پارت — @yield('step_title', 'نصب')</title>
<style>
  * { box-sizing: border-box; }
  body { margin: 0; font-family: Tahoma, 'Segoe UI', sans-serif; background: #0d1026; color: #e7e9f5; min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 24px; }
  .card { width: 100%; max-width: 640px; background: #171b3a; border: 1px solid #2a2f5e; border-radius: 18px; padding: 28px; box-shadow: 0 20px 60px rgba(0,0,0,.5); }
  h1 { margin: 0 0 4px; font-size: 22px; }
  .sub { color: #9aa3c7; margin: 0 0 20px; font-size: 14px; line-height: 1.8; }
  .steps { display: flex; gap: 6px; margin-bottom: 22px; flex-wrap: wrap; }
  .steps span { flex: 1; min-width: 70px; text-align: center; font-size: 12px; color: #9aa3c7; background: #22264a; border-radius: 999px; padding: 6px 4px; }
  .steps span.on { background: #7c3aed; color: #fff; font-weight: 700; }
  .steps span.done { background: #14532d; color: #bbf7d0; }
  label { display: block; font-size: 13px; margin: 14px 0 5px; color: #c6cbe8; }
  input[type=text], input[type=password], input[type=email], input[type=number] { width: 100%; padding: 11px 12px; border-radius: 10px; border: 1px solid #2a2f5e; background: #0d1026; color: #fff; font: inherit; direction: ltr; text-align: left; }
  input[name$="name"], input[name="name"] { direction: rtl; text-align: right; }
  .row { display: flex; gap: 12px; }
  .row > div { flex: 1; }
  .btn { display: inline-block; margin-top: 22px; padding: 12px 26px; border: none; border-radius: 12px; background: linear-gradient(135deg, #ec008c, #7c3aed); color: #fff; font: inherit; font-weight: 700; cursor: pointer; text-decoration: none; }
  .btn.ghost { background: transparent; border: 1px solid #2a2f5e; color: #c6cbe8; }
  .err { background: #450a0a; border: 1px solid #7f1d1d; color: #fecaca; border-radius: 10px; padding: 12px 14px; font-size: 13px; line-height: 1.8; margin-top: 14px; }
  .ok { background: #052e16; border: 1px solid #14532d; color: #bbf7d0; border-radius: 10px; padding: 12px 14px; font-size: 13px; line-height: 1.8; margin-top: 14px; }
  .warn { background: #422006; border: 1px solid #713f12; color: #fde68a; border-radius: 10px; padding: 12px 14px; font-size: 13px; line-height: 1.8; margin-top: 14px; }
  .field-error { color: #fca5a5; font-size: 12px; margin-top: 4px; }
  table { width: 100%; border-collapse: collapse; font-size: 13px; }
  td { padding: 9px 6px; border-bottom: 1px solid #2a2f5e; vertical-align: top; line-height: 1.7; }
  td:last-child { text-align: left; white-space: nowrap; }
  .pass { color: #4ade80; font-weight: 700; }
  .fail { color: #f87171; font-weight: 700; }
  .detail { color: #9aa3c7; font-size: 12px; }
  pre { background: #0d1026; border: 1px solid #2a2f5e; border-radius: 10px; padding: 12px; font-size: 12px; overflow: auto; direction: ltr; text-align: left; max-height: 260px; }
  code { direction: ltr; }
</style>
</head>
<body>
<div class="card">
  <h1>نصب سیم‌پارت</h1>
  <p class="sub">نصب‌کننده‌ی وب — بدون SSH، فقط با مرورگر. بعد از پایان نصب، این صفحه قفل می‌شود.</p>
  <div class="steps">
    <span class="@yield('s1')">۱. پیش‌نیازها</span>
    <span class="@yield('s2')">۲. دیتابیس</span>
    <span class="@yield('s3')">۳. راه‌اندازی</span>
    <span class="@yield('s4')">۴. مدیر</span>
    <span class="@yield('s5')">۵. پایان</span>
  </div>
  @yield('content')
</div>
</body>
</html>
