<template>
  <section class="section">
    <div class="container">
      <div class="section-head">
        <h2>اعلان‌های <span class="grad">من</span></h2>
        <p>
          اعلان‌های مربوط به سفارش‌ها، کیف پول و خبرهای سیم‌پارت.
          <span v-if="unreadNotificationsCount > 0">({{ faDigits(unreadNotificationsCount) }} اعلان خوانده‌نشده)</span>
        </p>
      </div>

      <div v-if="notifications.length > 0" class="notif-actions">
        <button
          type="button"
          class="ghost-btn"
          :disabled="unreadNotificationsCount === 0"
          @click="markAllNotificationsRead"
        >
          علامت‌گذاری همه به‌عنوان خوانده‌شده
        </button>
      </div>

      <div v-if="notifications.length === 0" class="empty-note">اعلانی ندارید.</div>

      <div v-else class="notif-list">
        <article
          v-for="n in notifications"
          :key="n.id"
          class="notif-card"
          :class="{ unread: !n.read }"
        >
          <button type="button" class="notif-head" @click="toggle(n)">
            <span class="notif-dot" :aria-label="n.read ? 'خوانده‌شده' : 'خوانده‌نشده'" />
            <span class="notif-title">
              <b>{{ n.title }}</b>
              <small>{{ n.dateFa }}</small>
            </span>
            <span class="notif-chevron">{{ openId === n.id ? '▲' : '▼' }}</span>
          </button>
          <div v-if="openId === n.id" class="notif-body">
            <p>{{ n.text }}</p>
          </div>
        </article>
      </div>
    </div>
  </section>
</template>

<script setup>
import { ref } from 'vue'
import { faDigits } from '../../data/store.js'
import {
  notifications,
  unreadNotificationsCount,
  markNotificationRead,
  markAllNotificationsRead,
} from '../../data/panel.js'

const openId = ref('')

function toggle(n) {
  if (openId.value === n.id) {
    openId.value = ''
    return
  }
  openId.value = n.id
  markNotificationRead(n.id)
}
</script>

<style scoped>
.notif-actions { display: flex; justify-content: flex-start; margin-bottom: 16px; max-width: 760px; }
.notif-actions .ghost-btn:disabled { opacity: 0.45; cursor: default; }
.notif-list { display: flex; flex-direction: column; gap: 12px; max-width: 760px; }
.notif-card {
  background: var(--surface); border: 1px solid var(--border);
  border-radius: var(--radius); overflow: hidden;
}
.notif-card.unread { border-color: var(--accent-a); }
.notif-head {
  width: 100%; display: flex; align-items: center; gap: 12px;
  background: none; border: 0; padding: 16px 18px; cursor: pointer;
  font-family: inherit; text-align: start; color: var(--text);
}
.notif-dot {
  width: 10px; height: 10px; flex: none; border-radius: 50%;
  background: var(--border);
}
.notif-card.unread .notif-dot { background: var(--accent-a); }
.notif-title { flex: 1; display: flex; flex-direction: column; gap: 2px; min-width: 0; }
.notif-title b { font-size: 15px; }
.notif-title small { font-size: 12px; color: var(--muted); }
.notif-chevron { color: var(--muted); font-size: 12px; flex: none; }
.notif-body { padding: 0 18px 18px 40px; }
.notif-body p { margin: 0; font-size: 14px; color: var(--muted); line-height: 2; }
.empty-note {
  background: var(--surface); border: 1px solid var(--border); border-radius: var(--radius);
  padding: 32px 20px; text-align: center; color: var(--muted); font-size: 16px; line-height: 2;
}
.ghost-btn {
  background: transparent; color: var(--text); border: 1px solid var(--border);
  border-radius: 12px; padding: 10px 18px; font-weight: 700; font-family: inherit;
  cursor: pointer; text-decoration: none; display: inline-block; font-size: 14px;
}
@media (max-width: 560px) {
  .notif-head { padding: 14px; }
  .notif-body { padding: 0 14px 14px 34px; }
}
</style>
