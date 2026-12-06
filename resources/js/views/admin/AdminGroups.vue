<template>
  <section class="admin-groups">
    <div class="page-head">
      <div>
        <h2>گروه‌های کاربری</h2>
        <p>گروه‌بندی کاربران، تعیین درصد تخفیف هر گروه و مشاهده‌ی اعضای آن.</p>
      </div>
      <button
        v-if="canEdit"
        type="button"
        class="btn-primary"
        @click="startCreate"
      >
        گروه جدید
      </button>
    </div>

    <div v-if="groups.length === 0" class="empty-note">هنوز گروهی ثبت نشده است.</div>

    <div v-else class="table-wrap">
      <table class="data-table">
        <thead>
          <tr>
            <th>نام گروه</th>
            <th>نشان</th>
            <th>درصد تخفیف</th>
            <th>تعداد اعضا</th>
            <th>توضیحات</th>
            <th></th>
          </tr>
        </thead>
        <tbody>
          <tr
            v-for="g in groups"
            :key="g.id"
            :class="{ selected: selectedId === g.id }"
          >
            <td>
              <span class="group-name">
                <span class="color-dot" :style="{ background: g.color }" />
                <b>{{ g.name }}</b>
              </span>
            </td>
            <td>
              <span class="group-badge" :style="badgeStyle(g)">{{ g.badge }}</span>
            </td>
            <td>{{ faDigits(g.discountPercent) }}٪</td>
            <td>{{ faDigits(memberCount(g.id)) }} نفر</td>
            <td class="desc-cell">{{ g.description || '—' }}</td>
            <td>
              <div class="row-actions">
                <button type="button" class="btn-ghost" @click="showMembers(g)">اعضا</button>
                <button
                  v-if="canEdit"
                  type="button"
                  class="btn-ghost"
                  @click="startEdit(g)"
                >
                  ویرایش
                </button>
                <button
                  v-if="canEdit && g.id !== DEFAULT_GROUP_ID"
                  type="button"
                  class="btn-danger"
                  @click="askDelete(g)"
                >
                  حذف
                </button>
              </div>
            </td>
          </tr>
        </tbody>
      </table>
    </div>

    <!-- Create / edit form -->
    <div v-if="editing" class="form-card">
      <h3>{{ editing.id ? 'ویرایش گروه' : 'گروه جدید' }}</h3>
      <div class="form-grid">
        <div class="form-field">
          <label for="grp-name">نام گروه</label>
          <input id="grp-name" v-model="form.name" class="form-input" type="text" placeholder="مثلاً مشتریان ویژه" />
        </div>
        <div class="form-field">
          <label for="grp-badge">نشان</label>
          <input id="grp-badge" v-model="form.badge" class="form-input" type="text" placeholder="مثلاً ویژه" />
        </div>
        <div class="form-field">
          <label for="grp-color">رنگ گروه</label>
          <div class="color-row">
            <input id="grp-color" v-model="form.color" class="color-input" type="color" aria-label="رنگ گروه" />
            <div class="swatches">
              <button
                v-for="c in COLOR_PRESETS"
                :key="c"
                type="button"
                class="swatch"
                :class="{ on: form.color === c }"
                :style="{ background: c }"
                :aria-label="'رنگ ' + c"
                @click="form.color = c"
              />
            </div>
          </div>
        </div>
        <div class="form-field">
          <label for="grp-discount">درصد تخفیف (۰ تا ۱۰۰)</label>
          <input
            id="grp-discount"
            v-model.number="form.discountPercent"
            class="form-input"
            type="number"
            min="0"
            max="100"
            step="1"
          />
        </div>
        <div class="form-field wide">
          <label for="grp-desc">توضیحات</label>
          <textarea id="grp-desc" v-model="form.description" class="form-input" rows="2" placeholder="توضیح کوتاه درباره‌ی این گروه…" />
        </div>
        <div class="form-field wide">
          <label for="grp-notes">یادداشت</label>
          <textarea id="grp-notes" v-model="form.notes" class="form-input" rows="2" placeholder="یادداشت داخلی (فقط برای مدیران)…" />
        </div>
      </div>
      <p v-if="formError" class="field-error">{{ formError }}</p>
      <div class="form-actions">
        <button type="button" class="btn-primary" @click="saveForm">ذخیره گروه</button>
        <button type="button" class="btn-ghost" @click="cancelForm">انصراف</button>
      </div>
    </div>

    <!-- Delete confirm -->
    <div v-if="deleteTarget" class="confirm-card">
      <h3>حذف گروه «{{ deleteTarget.name }}»؟</h3>
      <p>
        با حذف این گروه، {{ faDigits(memberCount(deleteTarget.id)) }} عضو آن به گروه
        «مشتریان عادی» منتقل می‌شوند و تخفیف گروهی آن‌ها حذف خواهد شد.
      </p>
      <div class="form-actions">
        <button type="button" class="btn-danger" @click="confirmDelete">حذف گروه</button>
        <button type="button" class="btn-ghost" @click="deleteTarget = null">انصراف</button>
      </div>
    </div>

    <!-- Members of the selected group -->
    <div v-if="selectedGroup" class="members-card">
      <div class="members-head">
        <h3>اعضای گروه «{{ selectedGroup.name }}»</h3>
        <span class="count-chip">{{ faDigits(members.length) }} نفر</span>
      </div>
      <p v-if="members.length === 0" class="muted-note">
        هنوز کاربری در این گروه نیست؛ از صفحه‌ی مدیریت کاربران می‌توانید کاربران را به این گروه منتقل کنید.
      </p>
      <ul v-else class="members-list">
        <li v-for="m in members" :key="m.mobile">
          <span class="member-name">{{ m.name || '—' }}</span>
          <span class="member-mobile" dir="ltr">{{ faDigits(m.mobile || '') }}</span>
          <span class="group-badge" :style="badgeStyle(selectedGroup)">{{ selectedGroup.badge }}</span>
        </li>
      </ul>
    </div>

    <p v-if="!canEdit" class="perm-note">ویرایش گروه‌ها فقط برای مدیر امکان‌پذیر است.</p>
  </section>
</template>

<script setup>
import { ref, computed } from 'vue'
import { faDigits } from '../../data/store.js'
import { canAdmin } from '../../data/admin.js'
import {
  DEFAULT_GROUP_ID,
  listGroups,
  saveGroup,
  deleteGroup,
  listGroupMembers,
} from '../../data/groups.js'

const canEdit = canAdmin('users.edit')

const COLOR_PRESETS = ['#64748b', '#01455f', '#f09010', '#7c3aed', '#16a34a', '#dc2626', '#0891b2', '#db2777']

const groups = ref([])
const members = ref([])
const selectedId = ref(null)
const editing = ref(false)
const formError = ref('')
const deleteTarget = ref(null)
const form = ref({
  id: '',
  name: '',
  description: '',
  badge: '',
  color: '#01455f',
  discountPercent: 0,
  notes: '',
})

const selectedGroup = computed(() => groups.value.find((g) => g.id === selectedId.value) || null)

function reload() {
  try {
    groups.value = listGroups()
  } catch {
    groups.value = []
  }
  refreshMembers()
}

function refreshMembers() {
  if (!selectedId.value) {
    members.value = []
    return
  }
  try {
    members.value = listGroupMembers(selectedId.value)
  } catch {
    members.value = []
  }
}

reload()

function memberCount(groupId) {
  if (selectedId.value === groupId) return members.value.length
  try {
    return listGroupMembers(groupId).length
  } catch {
    return 0
  }
}

function badgeStyle(g) {
  return {
    background: `${g.color}1f`,
    color: g.color,
    border: `1px solid ${g.color}66`,
  }
}

function blankForm() {
  return {
    id: '',
    name: '',
    description: '',
    badge: '',
    color: '#01455f',
    discountPercent: 0,
    notes: '',
  }
}

function startCreate() {
  form.value = blankForm()
  formError.value = ''
  deleteTarget.value = null
  editing.value = true
}

function startEdit(g) {
  form.value = { ...g }
  formError.value = ''
  deleteTarget.value = null
  editing.value = true
}

function cancelForm() {
  editing.value = false
  formError.value = ''
  form.value = blankForm()
}

function saveForm() {
  if (!form.value.name.trim()) {
    formError.value = 'نام گروه را وارد کنید.'
    return
  }
  const saved = saveGroup({
    id: form.value.id || undefined,
    name: form.value.name,
    description: form.value.description,
    badge: form.value.badge,
    color: form.value.color,
    discountPercent: form.value.discountPercent,
    notes: form.value.notes,
  })
  if (!saved) {
    formError.value = 'ذخیره‌ی گروه انجام نشد؛ نام گروه را بررسی کنید.'
    return
  }
  editing.value = false
  formError.value = ''
  reload()
}

function askDelete(g) {
  deleteTarget.value = g
  editing.value = false
}

function confirmDelete() {
  if (!deleteTarget.value) return
  const wasSelected = selectedId.value === deleteTarget.value.id
  deleteGroup(deleteTarget.value.id)
  deleteTarget.value = null
  if (wasSelected) selectedId.value = null
  reload()
}

function showMembers(g) {
  selectedId.value = g.id
  refreshMembers()
}
</script>

<style scoped>
.admin-groups { display: flex; flex-direction: column; gap: 16px; max-width: 100%; }
.page-head { display: flex; justify-content: space-between; align-items: flex-start; gap: 12px; flex-wrap: wrap; }
.page-head h2 { margin: 0; font-size: 20px; color: var(--text); }
.page-head p { margin: 6px 0 0; font-size: 14px; color: var(--muted); line-height: 1.9; }
.count-chip {
  background: var(--surface); border: 1px solid var(--border); border-radius: 999px;
  padding: 6px 14px; font-size: 13px; font-weight: 700; color: var(--text); white-space: nowrap;
}
.btn-primary {
  background: var(--accent-grad); color: #fff; border: 0; border-radius: 12px;
  padding: 11px 22px; cursor: pointer; font-family: inherit; font-size: 14px; font-weight: 700;
}
.btn-ghost {
  background: var(--bg); color: var(--text); border: 1px solid var(--border);
  border-radius: 10px; padding: 7px 14px; cursor: pointer; font-family: inherit; font-size: 13px; font-weight: 700;
}
.btn-ghost:hover { background: var(--surface-strong); }
.btn-danger {
  background: transparent; color: #dc2626; border: 1px solid #fca5a5;
  border-radius: 10px; padding: 7px 14px; cursor: pointer; font-family: inherit; font-size: 13px; font-weight: 700;
}
.btn-danger:hover { background: #fef2f2; }
html[data-theme="dark"] .btn-danger:hover { background: #450a0a; }
.table-wrap {
  background: var(--surface); border: 1px solid var(--border); border-radius: var(--radius);
  overflow-x: auto; max-width: 100%;
}
.data-table { width: 100%; border-collapse: collapse; min-width: 640px; }
.data-table th, .data-table td {
  padding: 12px 14px; text-align: right; font-size: 14px; color: var(--text);
  border-bottom: 1px solid var(--border); white-space: nowrap;
}
.data-table th { font-size: 13px; color: var(--muted); }
.data-table tbody tr:last-child td { border-bottom: 0; }
.data-table tbody tr.selected td { background: var(--chip-bg); }
.data-table td b { font-weight: 700; }
.desc-cell { white-space: normal; min-width: 180px; line-height: 1.8; color: var(--muted); }
.group-name { display: inline-flex; align-items: center; gap: 8px; }
.color-dot { width: 14px; height: 14px; border-radius: 50%; flex: none; display: inline-block; }
.group-badge {
  border-radius: 999px; padding: 4px 12px; font-size: 12px; font-weight: 700; white-space: nowrap;
}
.row-actions { display: flex; gap: 8px; flex-wrap: wrap; }
.form-card, .confirm-card, .members-card {
  background: var(--surface); border: 1px solid var(--border); border-radius: var(--radius);
  padding: 20px; max-width: 100%;
}
.form-card h3, .confirm-card h3, .members-card h3 { margin: 0 0 16px; font-size: 17px; color: var(--text); }
.confirm-card p { margin: 0 0 16px; font-size: 14px; color: var(--muted); line-height: 2; }
.form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; }
.form-field { display: flex; flex-direction: column; gap: 6px; min-width: 0; }
.form-field.wide { grid-column: 1 / -1; }
.form-field label { font-size: 14px; font-weight: 700; color: var(--text); }
.color-row { display: flex; align-items: center; gap: 12px; flex-wrap: wrap; }
.color-input {
  width: 52px; height: 40px; padding: 2px; border: 1px solid var(--border);
  border-radius: 10px; background: var(--bg); cursor: pointer;
}
.swatches { display: flex; gap: 8px; flex-wrap: wrap; }
.swatch {
  width: 28px; height: 28px; border-radius: 50%; border: 2px solid transparent;
  cursor: pointer; padding: 0;
}
.swatch.on { border-color: var(--text); }
.field-error { color: #ef4444; font-size: 13px; margin: 12px 0 0; }
.form-actions { display: flex; gap: 10px; flex-wrap: wrap; margin-top: 16px; }
.members-head { display: flex; justify-content: space-between; align-items: center; gap: 12px; flex-wrap: wrap; }
.members-head h3 { margin: 0; }
.muted-note { margin: 12px 0 0; font-size: 14px; color: var(--muted); line-height: 2; }
.members-list { list-style: none; margin: 14px 0 0; padding: 0; display: flex; flex-direction: column; }
.members-list li {
  display: flex; align-items: center; gap: 14px; flex-wrap: wrap;
  padding: 10px 0; border-top: 1px solid var(--border); font-size: 14px; color: var(--text);
}
.member-name { font-weight: 700; }
.member-mobile { color: var(--muted); }
.empty-note {
  background: var(--surface); border: 1px solid var(--border); border-radius: var(--radius);
  padding: 32px 20px; text-align: center; color: var(--muted); font-size: 15px; line-height: 2;
}
.perm-note { margin: 0; font-size: 13px; color: var(--muted); line-height: 1.9; text-align: center; }
@media (max-width: 560px) {
  .form-grid { grid-template-columns: 1fr; }
  .page-head h2 { font-size: 18px; }
  .form-card, .confirm-card, .members-card { padding: 16px 14px; }
}
</style>
