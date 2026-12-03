<template>
  <footer class="site-footer">
    <div class="container">
      <div class="footer-grid">
        <div>
          <div class="footer-logo"><SimPartLogo size="lg" /></div>
          <p>
            سیم‌پارت فروشگاه آنلاین سیم‌کارت و گوشی موبایل است؛ سیم‌کارت‌های دائمی و اعتباری و شماره‌های رند
            اپراتورهای همراه اول، ایرانسل، رایتل و شاتل موبایل، به‌همراه گوشی‌های موبایل، بسته‌های اینترنت و شارژ مستقیم.
          </p>
        </div>
        <div>
          <h4>دسترسی سریع</h4>
          <ul class="footer-links">
            <li><button @click="$emit('navigate', 'home')">صفحه اصلی</button></li>
            <li><button @click="$emit('navigate', 'products')">فروشگاه</button></li>
            <li><button @click="$emit('navigate', 'top')">محصولات برتر</button></li>
            <li><button @click="$emit('navigate', 'best')">پرفروش‌ترین‌ها</button></li>
            <li><button @click="$emit('navigate', 'phones')">گوشی‌های موبایل</button></li>
            <li><button @click="$emit('navigate', 'operators')">اپراتورها</button></li>
            <li><button @click="$emit('navigate', 'track')">پیگیری سفارش</button></li>
          </ul>
        </div>
        <div>
          <h4>خدمات مشتریان</h4>
          <ul class="footer-links">
            <li><button @click="$emit('navigate', 'track')">پیگیری سفارش</button></li>
            <li><a href="#" @click.prevent>قوانین و مقررات</a></li>
            <li><a href="#" @click.prevent>حریم خصوصی</a></li>
            <li><a href="#" @click.prevent>سوالات متداول</a></li>
          </ul>
        </div>
        <div>
          <h4>نمادهای اعتماد</h4>
          <div class="trust-badges">
            <a class="trust-badge" href="https://enamad.ir" target="_blank" rel="noopener">
              <span class="trust-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                  <path d="M12 22s8-3.6 8-10V5.5L12 2 4 5.5V12c0 6.4 8 10 8 10z" />
                  <path d="m8.5 11.5 2.5 2.5 4.5-5" />
                </svg>
              </span>
              <span class="trust-text">
                <b>نماد اعتماد الکترونیکی</b>
                <span class="trust-sub">اینماد</span>
              </span>
            </a>
            <a class="trust-badge" href="https://samandehi.ir" target="_blank" rel="noopener">
              <span class="trust-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                  <circle cx="12" cy="9" r="5.5" />
                  <path d="m9.5 9 1.8 1.8L15 7" />
                  <path d="M9 13.5 7.5 21 12 18.5 16.5 21 15 13.5" />
                </svg>
              </span>
              <span class="trust-text">
                <b>نشان ملی ثبت رسانه‌های دیجیتال</b>
                <span class="trust-sub">ساماندهی</span>
              </span>
            </a>
          </div>
        </div>
      </div>
      <p class="copyright">© ۱۴۰۵ سیم‌پارت — کلیه‌ی حقوق مادی و معنوی این وب‌سایت محفوظ است.</p>
    </div>
  </footer>
</template>

<script setup>
import SimPartLogo from './SimPartLogo.vue'

defineEmits(['navigate'])
</script>
