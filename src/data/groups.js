// User groups for the SimPart admin panel (static demo — no backend).
// Groups live in localStorage (simpart-user-groups); membership (one group
// per user, default عادی) lives in simpart-user-group-map {mobile: groupId}.
// Group discount applies at checkout (CheckoutView reads getGroupDiscount)
// and group targeting is used by campaigns (campaign.targetGroupId).
import { listAdminUsers } from './admin.js'
import { toEnDigits } from './cart.js'

const GROUPS_KEY = 'simpart-user-groups'
const MAP_KEY = 'simpart-user-group-map'

export const DEFAULT_GROUP_ID = 'regular'

function load(key, fallback) {
  try {
    const raw = localStorage.getItem(key)
    if (raw === null || raw === undefined) return fallback
    return JSON.parse(raw)
  } catch {
    return fallback
  }
}

function save(key, value) {
  try {
    localStorage.setItem(key, JSON.stringify(value))
  } catch {
    /* storage unavailable — groups live for this session only */
  }
}

function cleanMobile(mobile) {
  return toEnDigits(String(mobile || '')).replace(/[\s-]/g, '')
}

function clampPercent(value) {
  const n = Number(value)
  if (!Number.isFinite(n)) return 0
  return Math.min(100, Math.max(0, Math.round(n)))
}

export const GROUP_SEEDS = [
  {
    id: 'regular',
    name: 'مشتریان عادی',
    description: 'گروه پیش‌فرض همه‌ی کاربران؛ بدون تخفیف گروهی.',
    badge: 'عادی',
    color: '#64748b',
    discountPercent: 0,
    notes: 'گروه پیش‌فرض؛ قابل حذف نیست.',
  },
  {
    id: 'vip',
    name: 'مشتریان ویژه',
    description: 'مشتریان وفادار و ویژه‌ی سیم‌پارت.',
    badge: 'ویژه',
    color: '#f09010',
    discountPercent: 10,
    notes: '',
  },
  {
    id: 'partner',
    name: 'همکاران',
    description: 'همکاران و فروشندگان طرف قرارداد.',
    badge: 'همکار',
    color: '#01455f',
    discountPercent: 15,
    notes: '',
  },
]

function seedGroups() {
  const seeded = GROUP_SEEDS.map((g) => ({ ...g }))
  save(GROUPS_KEY, seeded)
  return seeded
}

export function listGroups() {
  const stored = load(GROUPS_KEY, null)
  if (!Array.isArray(stored) || stored.length === 0) return seedGroups()
  const groups = stored
    .filter((g) => g && g.id)
    .map((g) => ({
      id: String(g.id),
      name: String(g.name || ''),
      description: String(g.description || ''),
      badge: String(g.badge || g.name || ''),
      color: String(g.color || '#64748b'),
      discountPercent: clampPercent(g.discountPercent),
      notes: String(g.notes || ''),
    }))
    .filter((g) => g.name)
  // The default group must always exist.
  if (!groups.some((g) => g.id === DEFAULT_GROUP_ID)) {
    groups.unshift({ ...GROUP_SEEDS[0] })
    save(GROUPS_KEY, groups)
  }
  return groups
}

export function getGroup(id) {
  if (!id) return null
  return listGroups().find((g) => String(g.id) === String(id)) || null
}

export function getDefaultGroup() {
  return getGroup(DEFAULT_GROUP_ID) || { ...GROUP_SEEDS[0] }
}

// Create (no id) or update (existing id) a group. Returns the saved group,
// or null when the name is empty.
export function saveGroup(g) {
  const name = String(g?.name || '').trim()
  if (!name) return null
  const groups = listGroups()
  const saved = {
    id: g?.id ? String(g.id) : `g-${Date.now().toString(36)}`,
    name,
    description: String(g?.description || '').trim(),
    badge: String(g?.badge || '').trim() || name,
    color: String(g?.color || '#64748b'),
    discountPercent: clampPercent(g?.discountPercent),
    notes: String(g?.notes || '').trim(),
  }
  const i = groups.findIndex((x) => String(x.id) === saved.id)
  if (i >= 0) groups[i] = saved
  else groups.push(saved)
  save(GROUPS_KEY, groups)
  return saved
}

// Delete a group; its members move back to the default group (their map
// entries are removed, so getUserGroup falls back to عادی). The default
// group itself cannot be deleted. Returns true when a group was removed.
export function deleteGroup(id) {
  if (!id || String(id) === DEFAULT_GROUP_ID) return false
  const groups = listGroups()
  if (!groups.some((g) => String(g.id) === String(id))) return false
  save(GROUPS_KEY, groups.filter((g) => String(g.id) !== String(id)))
  const map = load(MAP_KEY, {})
  let changed = false
  Object.keys(map || {}).forEach((mobile) => {
    if (String(map[mobile]) === String(id)) {
      delete map[mobile]
      changed = true
    }
  })
  if (changed) save(MAP_KEY, map)
  return true
}

function loadMap() {
  const raw = load(MAP_KEY, {})
  return raw && typeof raw === 'object' ? raw : {}
}

// The user's group (object). Users with no assignment are in the default
// group; assignments pointing at a deleted group fall back to default too.
export function getUserGroup(mobile) {
  const clean = cleanMobile(mobile)
  if (!clean) return getDefaultGroup()
  const map = loadMap()
  const groupId = map[clean]
  if (groupId) {
    const group = getGroup(groupId)
    if (group) return group
  }
  return getDefaultGroup()
}

// Assign a user to a group. groupId 'regular' (or empty) clears the
// assignment back to the default group. Returns false for an unknown group.
export function assignUserToGroup(mobile, groupId) {
  const clean = cleanMobile(mobile)
  if (!clean) return false
  const target = groupId ? String(groupId) : DEFAULT_GROUP_ID
  if (target !== DEFAULT_GROUP_ID && !getGroup(target)) return false
  const map = loadMap()
  if (target === DEFAULT_GROUP_ID) delete map[clean]
  else map[clean] = target
  save(MAP_KEY, map)
  return true
}

// Users (real + demo seeds, same list as the admin users table) that belong
// to this group. Users with no assignment count as members of 'regular'.
export function listGroupMembers(groupId) {
  const target = groupId ? String(groupId) : DEFAULT_GROUP_ID
  let users = []
  try {
    users = listAdminUsers() || []
  } catch {
    users = []
  }
  return users.filter((u) => getUserGroup(u.mobile).id === target)
}

// Discount percent (0–100) for the user's group; 0 when the user has no
// group or the group has no discount.
export function getGroupDiscount(mobile) {
  const group = getUserGroup(mobile)
  return clampPercent(group?.discountPercent)
}
