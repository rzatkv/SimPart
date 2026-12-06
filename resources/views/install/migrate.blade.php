@extends('install.layout')
@section('step_title', 'مایگریشن')
@section('s1', 'done')
@section('s2', 'done')
@section('s3', 'on')
@section('content')
@if ($ok)
  <div class="ok">مایگریشن و سید با موفقیت اجرا شدند.</div>
  @if (! empty($log))
    <pre>{{ implode("\n", $log) }}</pre>
  @endif
  <a class="btn" href="{{ route('install.admin') }}">ادامه — ساخت مدیر</a>
@else
  <div class="err">اجرای مایگریشن ناموفق بود: {{ $error }}</div>
  @if (! empty($log))
    <pre>{{ implode("\n", $log) }}</pre>
  @endif
  <p class="sub">مشکل را رفع کنید (معمولاً دسترسی کاربر دیتابیس یا جدول‌های قبلی) و دوباره تلاش کنید — نصب‌کننده هنوز قفل نشده است.</p>
  <a class="btn" href="{{ route('install.setup') }}">تلاش دوباره</a>
@endif
@endsection
