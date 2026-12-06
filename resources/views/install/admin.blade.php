@extends('install.layout')
@section('step_title', 'مدیر')
@section('s1', 'done')
@section('s2', 'done')
@section('s3', 'done')
@section('s4', 'on')
@section('content')
<p class="sub">حساب مدیر کل سایت را بسازید. با همین ایمیل و رمز وارد پنل ادمین (<code>/admin</code>) می‌شوید.</p>
@if (! empty($duplicateError))
  <div class="err">{{ $duplicateError }}</div>
@endif
<form method="POST" action="{{ route('install.admin') }}">
  @csrf
  <label for="name">نام و نام خانوادگی</label>
  <input type="text" id="name" name="name" value="{{ old('name') }}" required>
  @if (! empty($errors) && $errors->has('name'))
    <div class="field-error">{{ $errors->first('name') }}</div>
  @endif
  <label for="email">ایمیل</label>
  <input type="email" id="email" name="email" value="{{ old('email') }}" required>
  @if (! empty($errors) && $errors->has('email'))
    <div class="field-error">{{ $errors->first('email') }}</div>
  @endif
  <label for="password">رمز عبور (حداقل ۶ کاراکتر)</label>
  <input type="password" id="password" name="password" autocomplete="new-password" required>
  @if (! empty($errors) && $errors->has('password'))
    <div class="field-error">{{ $errors->first('password') }}</div>
  @endif
  <label for="password_confirmation">تکرار رمز عبور</label>
  <input type="password" id="password_confirmation" name="password_confirmation" autocomplete="new-password" required>
  <div>
    <button class="btn" type="submit">ساخت مدیر و پایان نصب</button>
  </div>
</form>
@endsection
