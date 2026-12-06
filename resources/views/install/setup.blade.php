@extends('install.layout')
@section('step_title', 'راه‌اندازی')
@section('s1', 'done')
@section('s2', 'done')
@section('s3', 'on')
@section('content')
<p class="sub">اتصال به دیتابیس برقرار شد. با زدن دکمه‌ی زیر، نصب‌کننده فایل <code>.env</code> را می‌سازد و شما را به مرحله‌ی بعد می‌برد؛ مایگریشن و سید در مرحله‌ی بعد اجرا می‌شوند.</p>
<table>
  <tr><td>آدرس سایت</td><td><code>{{ $appUrl }}</code></td></tr>
  <tr><td>هاست دیتابیس</td><td><code>{{ $db['host'] }}:{{ $db['port'] }}</code></td></tr>
  <tr><td>نام دیتابیس</td><td><code>{{ $db['database'] }}</code></td></tr>
  <tr><td>کاربر دیتابیس</td><td><code>{{ $db['username'] }}</code></td></tr>
</table>
@if ($hasEnv)
  <div class="warn">فایل .env از قبل وجود دارد — یک نسخه‌ی پشتیبان (.env.backup) گرفته می‌شود و فقط APP_URL و تنظیمات دیتابیس جایگزین می‌شوند.</div>
@endif
@if (! empty($setupError))
  <div class="err">{{ $setupError }}</div>
@endif
<form method="POST" action="{{ route('install.setup') }}">
  @csrf
  <button class="btn" type="submit">ساخت .env و ادامه</button>
  <a class="btn ghost" href="{{ route('install.database') }}">بازگشت</a>
</form>
@endsection
