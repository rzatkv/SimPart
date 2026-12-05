<template>
  <footer class="site-footer">
    <div class="container">
      <div class="footer-grid">
        <div class="footer-about">
          <div class="footer-logo"><SimPartLogo size="lg" /></div>
          <p>
            سیم‌پارت فروشگاه آنلاین سیم‌کارت و گوشی موبایل است؛ سیم‌کارت‌های دائمی و اعتباری و شماره‌های رند
            اپراتورهای همراه اول، ایرانسل، رایتل، شاتل موبایل، سامانتل، آپتل و آذین‌تل، به‌همراه گوشی‌های موبایل،
            لوازم جانبی، تلفن ثابت و دامنه.
          </p>
        </div>
        <div>
          <h4>سیم‌کارت</h4>
          <ul class="footer-links">
            <li><a :href="link('/sim/mci')" @click.prevent="go('/sim/mci')">سیم‌کارت همراه اول</a></li>
            <li><a :href="link('/sim/irancell')" @click.prevent="go('/sim/irancell')">سیم‌کارت ایرانسل</a></li>
            <li><a :href="link('/sim/rightel')" @click.prevent="go('/sim/rightel')">سیم‌کارت رایتل</a></li>
            <li><a :href="link('/sim/shatel')" @click.prevent="go('/sim/shatel')">سیم‌کارت شاتل موبایل</a></li>
            <li><a :href="link('/sim/samantel')" @click.prevent="go('/sim/samantel')">سیم‌کارت سامانتل</a></li>
            <li><a :href="link('/sim/aptel')" @click.prevent="go('/sim/aptel')">سیم‌کارت آپتل</a></li>
            <li><a :href="link('/sim/azintel')" @click.prevent="go('/sim/azintel')">سیم‌کارت آذین‌تل</a></li>
            <li><a :href="link('/pricing')" @click.prevent="go('/pricing')">قیمت‌گذاری سیم‌کارت</a></li>
            <li><a :href="link('/detector')" @click.prevent="go('/detector')">تشخیص نوع رند</a></li>
          </ul>
        </div>
        <div>
          <h4>گوشی و لوازم جانبی</h4>
          <ul class="footer-links">
            <li><a :href="link('/phones')" @click.prevent="go('/phones')">گوشی موبایل</a></li>
            <li><a :href="link('/accessories')" @click.prevent="go('/accessories')">لوازم جانبی</a></li>
          </ul>
        </div>
        <div>
          <h4>تلفن ثابت و دامنه</h4>
          <ul class="footer-links">
            <li><a :href="link('/landline')" @click.prevent="go('/landline')">تلفن ثابت</a></li>
            <li><a :href="link('/domain')" @click.prevent="go('/domain')">دامنه</a></li>
          </ul>
        </div>
        <div>
          <h4>دسترسی سریع</h4>
          <ul class="footer-links">
            <li><a :href="link('/')" @click.prevent="go('/')">صفحه اصلی</a></li>
            <li><a :href="link('/blog')" @click.prevent="go('/blog')">وبلاگ</a></li>
            <li><a :href="link('/post-ad')" @click.prevent="go('/post-ad')">ثبت آگهی</a></li>
            <li><a :href="link('/login')" @click.prevent="go('/login')">ورود / ثبت‌نام</a></li>
            <li><button @click="$emit('track-order')">پیگیری سفارش</button></li>
          </ul>
          <h4 class="footer-subhead">خدمات مشتریان</h4>
          <ul class="footer-links">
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

      <div class="prefix-farm">
        <h4>سیم‌کارت بر اساس پیش‌شماره</h4>
        <div v-for="op in OPERATORS" :key="op.key" class="prefix-row">
          <span class="prefix-op">{{ op.name }}</span>
          <a
            v-for="prefix in op.prefixes"
            :key="`${op.key}-${prefix}`"
            class="prefix-chip"
            dir="ltr"
            :href="link(`/sim/${op.key}/${prefix}`)"
            @click.prevent="go(`/sim/${op.key}/${prefix}`)"
          >
            {{ prefix }}
          </a>
        </div>
      </div>

      <p class="copyright">© ۱۴۰۵ سیم‌پارت — کلیه‌ی حقوق مادی و معنوی این وب‌سایت محفوظ است.</p>
    </div>
  </footer>
</template>

<script setup>
import SimPartLogo from './SimPartLogo.vue'
import { OPERATORS } from '../data/store.js'
import { go, link } from '../router.js'

defineEmits(['track-order'])
</script>

<style scoped>
/* Six columns: about (wide) + four link columns + trust badges. */
.footer-grid {
  grid-template-columns: 1.6fr 1fr 1fr 1fr 1fr 1.3fr;
  gap: 28px;
}
.footer-subhead { margin-top: 22px; }
.footer-logo { margin-bottom: 12px; }

.prefix-farm {
  margin-top: 36px;
  padding-top: 22px;
  border-top: 1px solid var(--border);
}
.prefix-farm h4 { margin: 0 0 14px; font-size: 15px; font-weight: 800; }
.prefix-row {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 8px;
  padding: 7px 0;
  border-bottom: 1px dashed var(--border);
}
.prefix-row:last-child { border-bottom: 0; }
.prefix-op {
  min-width: 96px;
  color: var(--muted);
  font-size: 13.5px;
  font-weight: 700;
}
.prefix-chip {
  padding: 4px 10px;
  border: 1px solid var(--border);
  border-radius: 999px;
  background: var(--surface);
  color: var(--text);
  font-size: 13px;
  font-weight: 600;
  letter-spacing: 0.5px;
}
.prefix-chip:hover {
  border-color: var(--accent-a);
  color: var(--accent-a);
}

@media (max-width: 1024px) {
  .footer-grid { grid-template-columns: 1fr 1fr 1fr; }
  .footer-about { grid-column: 1 / -1; }
}
@media (max-width: 560px) {
  .footer-grid { grid-template-columns: 1fr; }
  .prefix-op { min-width: 0; width: 100%; }
}
</style>
