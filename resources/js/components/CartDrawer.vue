<template>
  <div v-if="open" class="drawer-overlay" @click.self="$emit('close')">
    <aside class="cart-drawer" aria-label="سبد خرید">
      <div class="drawer-head">
        <h3>سبد خرید</h3>
        <button class="icon-btn" @click="$emit('close')" aria-label="بستن">✕</button>
      </div>

      <div v-if="cart.length === 0" class="empty-cart">
        <p>سبد خرید شما خالی است.</p>
        <button class="slide-cta" @click="goProducts">مشاهده محصولات</button>
      </div>

      <template v-else>
        <div class="cart-items">
          <div v-for="item in cart" :key="item.key" class="cart-item">
            <div class="cart-item-info">
              <b class="cart-item-title">{{ faDigits(item.title) }}</b>
              <span class="cart-item-sub">{{ item.subtitle }}</span>
              <span class="cart-item-price">{{ faPrice(item.price) }} تومان</span>
            </div>
            <div class="cart-item-actions">
              <div class="qty">
                <button class="qty-btn" @click="setQty(item.key, item.qty + 1)" aria-label="بیشتر">+</button>
                <span class="qty-num">{{ faDigits(item.qty) }}</span>
                <button class="qty-btn" @click="setQty(item.key, item.qty - 1)" aria-label="کمتر">−</button>
              </div>
              <button class="cart-remove" @click="removeFromCart(item.key)">حذف</button>
            </div>
            <div class="cart-item-total">{{ faPrice(item.price * item.qty) }} تومان</div>
          </div>
        </div>

        <div class="drawer-foot">
          <div class="drawer-total">
            <span>جمع کل</span>
            <b>{{ faPrice(cartTotal) }} تومان</b>
          </div>
          <p class="drawer-note">پرداخت فعلاً غیرفعال است — نسخه نمایشی؛ سفارش فقط در همین مرورگر ذخیره می‌شود.</p>
          <button class="slide-cta drawer-checkout" @click="$emit('checkout')">ادامه و ثبت سفارش</button>
          <button class="drawer-track" @click="$emit('go-cart')">مشاهده سبد خرید</button>
          <button class="drawer-track" @click="$emit('track-order')">پیگیری سفارش</button>
        </div>
      </template>
    </aside>
  </div>
</template>

<script setup>
import { cart, cartTotal, setQty, removeFromCart } from '../data/cart.js'
import { faDigits, faPrice } from '../data/store.js'

defineProps({
  open: { type: Boolean, default: false },
})

const emit = defineEmits(['close', 'checkout', 'go-cart', 'track-order', 'go-products'])

function goProducts() {
  emit('close')
  emit('go-products')
}
</script>
