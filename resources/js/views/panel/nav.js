// Sidebar tree for the SimPart user panel.
// Layout/fields adapted from the rond.ir panel inspection (2026-12-05);
// routes and labels are SimPart's own.
//
// BUYER-ONLY (user correction, 2026-12-05 19:43, confirmed by the parent
// coordinator): SimPart does NOT take ads — in the panel the user BUYS the
// number. No listing/ad-posting, no tariffs, no store creation, no ad
// contact info. Panel = orders (SP- tracking), addresses, favorites,
// wallet, notifications, profile, contact info, tickets, messages, visits.
// rond's «تلفن ثابت و دامنه» group is NOT in this panel either (header
// decision 2026-12-05). Paths are hash-router paths (see src/router.js).

export const PANEL_NAV = [
  {
    title: null,
    items: [
      { label: 'داشبورد', path: '/panel' },
      { label: 'سفارش‌های من', path: '/panel/orders' },
      { label: 'آدرس‌های من', path: '/panel/addresses' },
      { label: 'نشان شده‌ها', path: '/panel/bookmarks' },
      { label: 'کیف پول و تراکنش‌ها', path: '/panel/wallet' },
      { label: 'اعلان‌ها', path: '/panel/notifications' },
      { label: 'نشست‌های فعال', path: '/panel/sessions' },
    ],
  },
  {
    title: 'اطلاعات کاربری',
    items: [
      { label: 'حساب کاربری', path: '/panel/profile' },
      { label: 'تغییر رمز عبور', path: '/panel/change-password' },
      { label: 'اطلاعات تماس', path: '/panel/contacts' },
    ],
  },
  {
    title: null,
    items: [
      { label: 'صندوق پیام', path: '/panel/messages' },
      { label: 'تیکت‌های پشتیبانی', path: '/panel/tickets' },
      { label: 'آخرین بازدیدها', path: '/panel/visits' },
    ],
  },
]

export const PANEL_NAV_FLAT = PANEL_NAV.flatMap((group) => group.items)
