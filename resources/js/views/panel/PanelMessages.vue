<template>
  <section class="section">
    <div class="container">
      <div class="section-head">
        <h2>پیام‌های <span class="grad">من</span></h2>
        <p>
          پیام‌های دریافتی از پشتیبانی و مدیریت سیم‌پارت.
          <span v-if="unreadCount > 0">({{ faDigits(unreadCount) }} پیام خوانده‌نشده)</span>
        </p>
      </div>

      <div v-if="messages.length === 0" class="empty-note">پیامی ندارید.</div>

      <div v-else class="msg-list">
        <article
          v-for="m in messages"
          :key="m.id"
          class="msg-card"
          :class="{ unread: !m.read }"
        >
          <button type="button" class="msg-head" @click="toggle(m)">
            <span class="msg-dot" :aria-label="m.read ? 'خوانده‌شده' : 'خوانده‌نشده'" />
            <span class="msg-title">
              <b>{{ m.subject }}</b>
              <small>از {{ m.sender }} — {{ m.dateFa }}</small>
            </span>
            <span class="msg-chevron">{{ openId === m.id ? '▲' : '▼' }}</span>
          </button>
          <div v-if="openId === m.id" class="msg-body">
            <p>{{ m.body }}</p>
          </div>
        </article>
      </div>
    </div>
  </section>
</template>

<script setup>
import { ref, computed } from 'vue'
import { faDigits } from '../../data/store.js'
import { messages, markMessageRead } from '../../data/panel.js'

const openId = ref('')

const unreadCount = computed(() => messages.value.filter((m) => !m.read).length)

function toggle(m) {
  if (openId.value === m.id) {
    openId.value = ''
    return
  }
  openId.value = m.id
  markMessageRead(m.id)
}
</script>

<style scoped>
.msg-list { display: flex; flex-direction: column; gap: 12px; max-width: 760px; }
.msg-card {
  background: var(--surface); border: 1px solid var(--border);
  border-radius: var(--radius); overflow: hidden;
}
.msg-card.unread { border-color: var(--accent-a); }
.msg-head {
  width: 100%; display: flex; align-items: center; gap: 12px;
  background: none; border: 0; padding: 16px 18px; cursor: pointer;
  font-family: inherit; text-align: start; color: var(--text);
}
.msg-dot {
  width: 10px; height: 10px; flex: none; border-radius: 50%;
  background: var(--border);
}
.msg-card.unread .msg-dot { background: var(--accent-a); }
.msg-title { flex: 1; display: flex; flex-direction: column; gap: 2px; min-width: 0; }
.msg-title b { font-size: 15px; }
.msg-title small { font-size: 12px; color: var(--muted); }
.msg-chevron { color: var(--muted); font-size: 12px; flex: none; }
.msg-body { padding: 0 18px 18px 40px; }
.msg-body p { margin: 0; font-size: 14px; color: var(--muted); line-height: 2; }
.empty-note {
  background: var(--surface); border: 1px solid var(--border); border-radius: var(--radius);
  padding: 32px 20px; text-align: center; color: var(--muted); font-size: 16px; line-height: 2;
}
</style>
