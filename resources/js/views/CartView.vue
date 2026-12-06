<template>
  <section class="section">
    <div class="container">
      <div class="section-head">
        <h2>سبد <span class="grad">خرید</span> <span class="cart-head-count" v-if="cart.length">({{ faDigits(cartCount) }} کالا)</span></h2>
        <p>کالاهای انتخاب‌شده شما؛ پیش از ثبت سفارش بازبینی کنید</p>
      </div>

      <!-- Empty cart -->
      <div v-if="cart.length === 0 && saved.length === 0" class="empty-note">
        سبد خرید شما خالی است.
        <div class="empty-actions">
          <a class="slide-cta" :href="link('/sim')">مشاهده سیم‌کارت‌ها</a>
          <a class="ghost-btn" :href="link('/phones')">مشاهده گوشی‌ها</a>
        </div>
      </div>

      <div v-else class="cart-layout">
        <!-- Items + saved for later -->
        <div class="cart-main">
          <div v-if="cart.length" class="cart-list">
            <article v-for="item in cart" :key="item.key" class="cart-row">
              <CartItemThumb :item="item" />
              <div class="cart-row-info">
                <b class="cart-row-title" dir="ltr" v-if="item.kind === 'sim' || item.kind === 'landline' || item.kind === 'domain'">{{ faDigits(item.title) }}</b>
                <b class="cart-row-title" v-else>{{ item.title }}</b>
                <span class="cart-row-sub">{{ item.subtitle }}</span>
                <span v-if="item.discountPct" class="discount-badge">٪{{ faDigits(item.discountPct) }} تخفیف</span>
              </div>
              <div class="cart-row-buy">
                <div class="cart-row-price">
                  <s v-if="item.discountPct" class="old-price">{{ faPrice(lineOriginal(item)) }} تومان</s>
                  <b>{{ faPrice(item.price) }} تومان</b>
                </div>
                <div v-if="canStep(item)" class="qty-stepper" role="group" aria-label="تعداد">
                  <button type="button" class="qty-btn" @click="setQty(item.key, item.qty + 1)" aria-label="بیشتر">+</button>
                  <span class="qty-num">{{ faDigits(item.qty) }}</span>
                  <button type="button" class="qty-btn" @click="setQty(item.key, item.qty - 1)" aria-label="کمتر">−</button>
                </div>
                <span v-else class="qty-fixed">{{ faDigits(item.qty) }} عدد</span>
                <div class="cart-row-total">
                  <span>جمع</span>
                  <b>{{ faPrice(item.price * item.qty) }} تومان</b>
                </div>
                <div class="cart-row-actions">
                  <button type="button" class="row-link" @click="saveForLater(item.key)">انتقال به خرید بعدی</button>
                  <button type="button" class="row-link danger" @click="removeFromCart(item.key)">حذف</button>
                </div>
              </div>
            </article>
          </div>
          <p v-else class="empty-note">سبد خرید شما خالی است.</p>

          <!-- Saved for later -->
          <div v-if="saved.length" class="saved-block">
            <h3>خرید بعدی ({{ faDigits(saved.length) }})</h3>
            <article v-for="item in saved" :key="item.key" class="cart-row saved-row">
              <CartItemThumb :item="item" />
              <div class="cart-row-info">
                <b class="cart-row-title">{{ item.title }}</b>
                <span class="cart-row-sub">{{ item.subtitle }}</span>
              </div>
              <div class="cart-row-buy">
                <div class="cart-row-price">
                  <b>{{ faPrice(item.price) }} تومان</b>
                </div>
                <div class="cart-row-actions">
                  <button type="button" class="row-link" @click="moveSavedToCart(item.key)">انتقال به سبد خرید</button>
                  <button type="button" class="row-link danger" @click="removeSaved(item.key)">حذف</button>
                </div>
              </div>
            </article>
          </div>
        </div>

        <!-- Summary sidebar -->
        <aside v-if="cart.length" class="cart-summary" aria-label="خلاصه سبد خرید">
          <h3>خلاصه سفارش</h3>
          <div class="summary-row">
            <span>قیمت کالاها ({{ faDigits(cartCount) }} کالا)</span>
            <b>{{ faPrice(cartTotal) }} تومان</b>
          </div>
          <div v-if="cartDiscountTotal > 0" class="summary-row discount">
            <span>تخفیف کالاها<span v-if="promo"> + کد {{ promo.code }}</span></span>
            <b>− {{ faPrice(cartDiscountTotal) }} تومان</b>
          </div>
          <div class="promo-box">
            <label for="promo-input">کد تخفیف</label>
            <div class="promo-row">
              <input
                id="promo-input"
                v-model="promoInput"
                type="text"
                dir="ltr"
                placeholder="SIMPART10"
                :disabled="!!promo"
              />
              <button v-if="!promo" type="button" class="ghost-btn small" @click="submitPromo">ثبت کد</button>
              <button v-else type="button" class="ghost-btn small" @click="clearPromo">حذف کد</button>
            </div>
            <p v-if="promoError" class="field-error">{{ promoError }}</p>
            <p v-if="promo" class="promo-ok">کد {{ promo.code }} اعمال شد — {{ faDigits(promo.pct) }}٪ تخفیف</p>
            <p class="promo-hint">کدهای نمایشی: SIMPART10 (۱۰٪ تخفیف) — WELCOME5 (۵٪ تخفیف)</p>
          </div>
          <div class="summary-row">
            <span>هزینه ارسال</span>
            <b v-if="cartShipping === 0">رایگان</b>
            <b v-else>{{ faPrice(cartShipping) }} تومان</b>
          </div>
          <p v-if="cartShipping > 0" class="ship-note">
            برای ارسال رایگان {{ faPrice(FREE_SHIPPING_MIN - (cartTotal - cartDiscountTotal)) }} تومان دیگر خرید کنید.
          </p>
          <div class="summary-row total">
            <span>مبلغ قابل پرداخت</span>
            <b>{{ faPrice(cartPayable) }} تومان</b>
          </div>
          <button type="button" class="slide-cta summary-cta" @click="go('/checkout')">ثبت سفارش</button>
          <p class="drawer-note">پرداخت فعلاً غیرفعال است — نسخه نمایشی؛ سفارش فقط ثبت می‌شود و کد پیگیری می‌گیرید.</p>
          <button type="button" class="track-link" @click="$emit('track-order')">پیگیری سفارش</button>
        </aside>
      </div>
    </div>
  </section>
</template>

<script setup>
import { ref } from 'vue'
import {
  cart, saved, cartCount, cartTotal, cartDiscountTotal, cartShipping, cartPayable,
  promo, applyPromo, clearPromo, setQty, removeFromCart, saveForLater,
  moveSavedToCart, removeSaved, lineOriginal, FREE_SHIPPING_MIN,
} from '../data/cart.js'
import { faDigits, faPrice } from '../data/store.js'
import { go, link } from '../router.js'
import CartItemThumb from '../components/CartItemThumb.vue'

defineEmits(['track-order'])

const promoInput = ref('')
const promoError = ref('')

// Only phones + accessories have a meaningful quantity; a SIM number, a
// landline, a domain or a pack is unique — exactly 1.
function canStep(item) {
  return item.kind === 'phone' || item.kind === 'accessory'
}

async function submitPromo() {
  const res = await applyPromo(promoInput.value)
  if (!res.ok) {
    promoError.value = res.error
    return
  }
  promoError.value = ''
  promoInput.value = ''
}
</script>

<style scoped>
.cart-head-count { font-size: 18px; color: var(--muted); }
.cart-layout {
  display: grid;
  grid-template-columns: minmax(0, 1fr) 340px;
  gap: 22px;
  align-items: start;
}
.cart-list { display: flex; flex-direction: column; gap: 14px; }
.cart-row {
  display: flex;
  gap: 16px;
  align-items: flex-start;
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: var(--radius);
  padding: 16px;
}
.cart-row-info { display: flex; flex-direction: column; gap: 4px; min-width: 0; flex: 1; }
.cart-row-title { font-size: 16px; color: var(--text); overflow-wrap: anywhere; }
.cart-row-sub { font-size: 13px; color: var(--muted); line-height: 1.8; }
.cart-row-buy {
  display: flex;
  flex-direction: column;
  align-items: flex-end;
  gap: 8px;
  flex: none;
  text-align: end;
}
.cart-row-price { display: flex; flex-direction: column; gap: 2px; }
.cart-row-price b { font-size: 16px; color: var(--text); }
.qty-stepper {
  display: flex;
  align-items: center;
  gap: 2px;
  border: 1px solid var(--border);
  border-radius: 10px;
  overflow: hidden;
}
.qty-stepper .qty-btn {
  width: 32px;
  height: 32px;
  border: 0;
  background: var(--surface-strong);
  color: var(--text);
  font-size: 18px;
  cursor: pointer;
}
.qty-stepper .qty-num { min-width: 28px; text-align: center; font-weight: 700; }
.qty-fixed { font-size: 13px; color: var(--muted); }
.cart-row-total { font-size: 13px; color: var(--muted); display: flex; gap: 6px; align-items: baseline; }
.cart-row-total b { color: var(--text); font-size: 15px; }
.cart-row-actions { display: flex; gap: 12px; flex-wrap: wrap; }
.row-link {
  background: none;
  border: 0;
  padding: 0;
  color: var(--accent-a);
  font-size: 13px;
  font-weight: 600;
  cursor: pointer;
  font-family: inherit;
}
.row-link.danger { color: #ef4444; }
.saved-block { margin-top: 26px; }
.saved-block h3 { margin: 0 0 12px; font-size: 18px; color: var(--text); }
.saved-row { opacity: 0.92; }
.cart-summary {
  position: sticky;
  top: 84px;
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: var(--radius);
  padding: 20px;
  display: flex;
  flex-direction: column;
  gap: 12px;
}
.cart-summary h3 { margin: 0; font-size: 18px; color: var(--text); }
.summary-row {
  display: flex;
  justify-content: space-between;
  gap: 12px;
  font-size: 14px;
  color: var(--text);
}
.summary-row.discount b { color: #dc2626; }
.summary-row.total { border-top: 1px solid var(--border); padding-top: 12px; font-size: 16px; font-weight: 800; }
.summary-row.total b { color: var(--accent-a); }
.promo-box { display: flex; flex-direction: column; gap: 8px; }
.promo-box label { font-size: 13px; font-weight: 700; color: var(--text); }
.promo-row { display: flex; gap: 8px; }
.promo-row input {
  flex: 1;
  min-width: 0;
  background: var(--bg);
  color: var(--text);
  border: 1px solid var(--border);
  border-radius: 10px;
  padding: 10px 12px;
  font-family: inherit;
  font-size: 14px;
  text-transform: uppercase;
}
.promo-row input:disabled { opacity: 0.6; }
.field-error { margin: 0; color: #ef4444; font-size: 13px; }
.promo-ok { margin: 0; color: #16a34a; font-size: 13px; }
.promo-hint { margin: 0; color: var(--muted); font-size: 12px; line-height: 1.8; }
.ship-note { margin: 0; color: var(--muted); font-size: 12px; line-height: 1.8; }
.summary-cta { width: 100%; padding: 13px; font-size: 16px; }
.ghost-btn {
  background: transparent;
  color: var(--text);
  border: 1px solid var(--border);
  border-radius: 10px;
  padding: 10px 16px;
  font-weight: 700;
  font-family: inherit;
  cursor: pointer;
  text-decoration: none;
  display: inline-block;
  text-align: center;
}
.ghost-btn.small { padding: 8px 14px; font-size: 13px; white-space: nowrap; }
.track-link { color: var(--accent-a); font-size: 14px; font-weight: 700; text-align: center; background: none; border: 0; cursor: pointer; font-family: inherit; }
.empty-note {
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: var(--radius);
  padding: 32px 20px;
  text-align: center;
  color: var(--muted);
  font-size: 16px;
  line-height: 2;
}
.empty-actions { display: flex; gap: 10px; justify-content: center; flex-wrap: wrap; margin-top: 14px; }
.drawer-note { margin: 0; color: var(--muted); font-size: 12px; line-height: 1.8; text-align: center; }
@media (max-width: 886px) {
  .cart-layout { grid-template-columns: 1fr; }
  .cart-summary { position: static; }
}
@media (max-width: 560px) {
  .cart-row { flex-wrap: wrap; }
  .cart-row-buy { width: 100%; align-items: flex-start; text-align: start; }
}
</style>
