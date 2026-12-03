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
      </div>
      <p class="copyright">© ۱۴۰۵ سیم‌پارت — تمامی حقوق محفوظ است.</p>
    </div>
  </footer>
</template>

<script setup>
import SimPartLogo from './SimPartLogo.vue'

defineEmits(['navigate'])
</script>
