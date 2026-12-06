@extends('install.layout')
@section('step_title', 'دیتابیس')
@section('s1', 'done')
@section('s2', 'on')
@section('content')
<p class="sub">اطلاعات دیتابیس MySQL/MariaDB را وارد کنید. دیتابیس باید از قبل در cPanel ساخته شده باشد (MySQL® Databases) و کاربر به آن دسترسی کامل داشته باشد. اتصال همین‌جا آزمایش می‌شود و چیزی ذخیره نمی‌شود تا اتصال برقرار شود.</p>
@if (! empty($connectionError))
  <div class="err">{{ $connectionError }}</div>
@endif
<form method="POST" action="{{ route('install.database') }}">
  @csrf
  <div class="row">
    <div>
      <label for="db_host">هاست دیتابیس</label>
      <input type="text" id="db_host" name="db_host" value="{{ old('db_host', $db['host']) }}" required>
    </div>
    <div>
      <label for="db_port">پورت</label>
      <input type="number" id="db_port" name="db_port" value="{{ old('db_port', $db['port']) }}" required>
    </div>
  </div>
  <label for="db_database">نام دیتابیس</label>
  <input type="text" id="db_database" name="db_database" value="{{ old('db_database', $db['database']) }}" required>
  @if (! empty($errors) && $errors->has('db_database'))
    <div class="field-error">{{ $errors->first('db_database') }}</div>
  @endif
  <label for="db_username">نام کاربری دیتابیس</label>
  <input type="text" id="db_username" name="db_username" value="{{ old('db_username', $db['username']) }}" required>
  <label for="db_password">رمز دیتابیس</label>
  <input type="password" id="db_password" name="db_password" value="{{ old('db_password', $db['password']) }}" autocomplete="new-password">
  <div>
    <button class="btn" type="submit">آزمایش اتصال و ادامه</button>
    <a class="btn ghost" href="{{ route('install.requirements') }}">بازگشت</a>
  </div>
</form>
@endsection
