@extends('install.layout')
@section('step_title', 'پایان نصب')
@section('s1', 'done')
@section('s2', 'done')
@section('s3', 'done')
@section('s4', 'done')
@section('s5', 'on')
@section('content')
<div class="ok">نصب سیم‌پارت با موفقیت انجام شد. نصب‌کننده قفل شد و دیگر در دسترس نیست.</div>
<p class="sub">سایت حالا از همین اپ لاراول سرو می‌شود: فروشگاه (Vue + Inertia) و API زیر <code>/api/v1</code> — یک ریپو، یک اپ، یک دیپلوی.</p>
<div>
  <a class="btn" href="/">مشاهده فروشگاه</a>
  <a class="btn ghost" href="/admin">ورود به پنل ادمین</a>
</div>
@endsection
