@extends('install.layout')
@section('step_title', 'پیش‌نیازها')
@section('s1', 'on')
@section('content')
<p class="sub">بررسی پیش‌نیازهای هاست. موارد الزامی باید همه سبز باشند؛ موارد اختیاری فقط هشدار می‌دهند.</p>
<table>
  @foreach ($checks as $check)
    <tr>
      <td>{{ $check['label'] }}<br><span class="detail">{{ $check['detail'] }}</span></td>
      <td class="{{ $check['ok'] ? 'pass' : 'fail' }}">{{ $check['ok'] ? '✓ انجام شد' : ($check['required'] ? '✗ انجام نشد' : 'هشدار') }}</td>
    </tr>
  @endforeach
</table>
@if ($hasEnv)
  <div class="warn">فایل .env از قبل وجود دارد — نصب‌کننده از آن یک نسخه‌ی پشتیبان (.env.backup) می‌گیرد و فقط تنظیمات دیتابیس را جایگزین می‌کند.</div>
@endif
@if ($blocked)
  <div class="err">برخی پیش‌نیازهای الزامی برقرار نیستند. آن‌ها را در هاست رفع کنید و این صفحه را تازه‌سازی کنید.</div>
@else
  <a class="btn" href="{{ route('install.database') }}">ادامه — تنظیم دیتابیس</a>
@endif
@endsection
