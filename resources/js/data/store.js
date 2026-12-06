// Demo data for the SimPart landing page (static demo — no backend).
// Prices are realistic Iranian-market demo values in تومان.
//
// Step 5 cutover: the catalog arrays below are reactive() so that
// loadCatalogFromApi() (VITE_USE_API=true) can replace their contents
// from /api/v1 and every view re-renders. With the flag off they hold
// the static seed data, exactly as before.
import { reactive, ref } from 'vue'
import { USE_API, apiFetch } from './api.js'

const FA_DIGITS = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹']

export function faDigits(value) {
  return String(value).replace(/[0-9]/g, (d) => FA_DIGITS[Number(d)])
}

export function faPrice(value) {
  return faDigits(value.toLocaleString('en-US'))
}

export const OPERATORS = reactive([
  { key: 'mci', name: 'همراه اول', color: '#0ea5e9', tagline: 'سیم‌کارت‌های دائمی و اعتباری همراه اول', prefixes: ['0910', '0911', '0912', '0913', '0914', '0915', '0916', '0917', '0918', '0919', '0990', '0991', '0992', '0993', '0996'] },
  { key: 'irancell', name: 'ایرانسل', color: '#eab308', tagline: 'سیم‌کارت‌های دائمی و اعتباری ایرانسل', prefixes: ['0901', '0902', '0903', '0904', '0905', '0930', '0933', '0935', '0936', '0937', '0938', '0939'] },
  { key: 'rightel', name: 'رایتل', color: '#8b5cf6', tagline: 'سیم‌کارت‌های دائمی و اعتباری رایتل', prefixes: ['0920', '0921', '0922'] },
  { key: 'shatel', name: 'شاتل موبایل', color: '#16a34a', tagline: 'سیم‌کارت‌های دائمی و اعتباری شاتل موبایل', prefixes: ['0998'] },
  { key: 'samantel', name: 'سامانتل', color: '#0f766e', tagline: 'سیم‌کارت‌های دائمی و اعتباری سامانتل', prefixes: ['0999'] },
  { key: 'aptel', name: 'آپتل', color: '#ea580c', tagline: 'سیم‌کارت‌های دائمی و اعتباری آپتل', prefixes: ['0999'] },
  { key: 'azintel', name: 'آذین‌تل', color: '#db2777', tagline: 'سیم‌کارت‌های دائمی و اعتباری آذین‌تل', prefixes: ['0999'] },
])

export const operatorByKey = (key) => OPERATORS.find((o) => o.key === key) || OPERATORS[0]

export const CATEGORIES = [
  { key: 'all', label: 'همه محصولات' },
  { key: 'mci', label: 'سیم‌کارت همراه اول' },
  { key: 'irancell', label: 'سیم‌کارت ایرانسل' },
  { key: 'rightel', label: 'سیم‌کارت رایتل' },
  { key: 'shatel', label: 'سیم‌کارت شاتل موبایل' },
  { key: 'round', label: 'سیم‌کارت رند' },
  { key: 'credit', label: 'سیم‌کارت اعتباری' },
  { key: 'permanent', label: 'سیم‌کارت دائمی' },
  { key: 'phones', label: 'گوشی موبایل' },
  { key: 'accessories', label: 'لوازم جانبی' },
]

export const categoryByKey = (key) => CATEGORIES.find((c) => c.key === key) || CATEGORIES[0]

export const PRODUCTS = reactive([
  { id: 1, operator: 'mci', number: '0912 345 6789', type: 'permanent', price: 2450000, top: true, best: false, round: false },
  { id: 2, operator: 'irancell', number: '0935 123 4567', type: 'permanent', price: 890000, top: true, best: false, round: false },
  { id: 3, operator: 'mci', number: '0912 111 2233', type: 'permanent', price: 12000000, top: true, best: false, round: true },
  { id: 4, operator: 'rightel', number: '0920 987 6543', type: 'credit', price: 185000, top: true, best: false, round: false },
  { id: 5, operator: 'irancell', number: '0901 234 5678', type: 'credit', price: 210000, top: false, best: true, round: false, discountPct: 10 },
  { id: 6, operator: 'shatel', number: '0998 123 4567', type: 'credit', price: 150000, top: false, best: true, round: false },
  { id: 7, operator: 'mci', number: '0919 456 7890', type: 'credit', price: 280000, top: false, best: true, round: false },
  { id: 8, operator: 'irancell', number: '0936 000 1234', type: 'permanent', price: 7500000, top: false, best: true, round: true, discountPct: 15 },
  { id: 9, operator: 'rightel', number: '0921 345 6789', type: 'permanent', price: 420000, top: false, best: false, round: false },
  { id: 10, operator: 'shatel', number: '0998 987 1234', type: 'permanent', price: 360000, top: false, best: false, round: false },
  { id: 11, operator: 'mci', number: '0912 999 8877', type: 'permanent', price: 18000000, top: false, best: false, round: true },
  { id: 12, operator: 'irancell', number: '0937 777 6655', type: 'credit', price: 195000, top: false, best: false, round: false },
  // --- Extended catalogue (rond-like rebuild): status = صفر / کارکرده / در حد صفر,
  // condition = نقد / نقد و اقساط. Existing ids 1–12 unchanged.
  { id: 13, operator: 'mci', number: '0912 018 1894', type: 'permanent', price: 210000000, top: true, best: false, round: true, status: 'صفر', condition: 'نقد' },
  { id: 14, operator: 'mci', number: '0912 040 8950', type: 'permanent', price: 145000000, top: true, best: false, round: false, status: 'صفر', condition: 'نقد' },
  { id: 15, operator: 'mci', number: '0912 100 1311', type: 'credit', price: 95000000, top: false, best: true, round: false, status: 'کارکرده', condition: 'نقد و اقساط', discountPct: 5 },
  { id: 16, operator: 'mci', number: '0912 109 1929', type: 'permanent', price: 95000000, top: false, best: false, round: false, status: 'کارکرده', condition: 'نقد و اقساط' },
  { id: 17, operator: 'mci', number: '0912 152 1272', type: 'permanent', price: 1250000000, top: false, best: false, round: true, status: 'در حد صفر', condition: 'نقد و اقساط' },
  { id: 18, operator: 'mci', number: '0912 139 3920', type: 'permanent', price: 1800000000, top: false, best: false, round: true, status: 'کارکرده', condition: 'نقد و اقساط' },
  { id: 19, operator: 'mci', number: '0912 587 5769', type: 'credit', price: 190000000, top: false, best: false, round: false, status: 'کارکرده', condition: 'نقد و اقساط' },
  { id: 20, operator: 'mci', number: '0912 005 7980', type: 'permanent', price: 150000000, top: false, best: false, round: false, status: 'صفر', condition: 'نقد' },
  { id: 21, operator: 'mci', number: '0912 086 2734', type: 'permanent', price: 95000000, top: false, best: false, round: false, status: 'در حد صفر', condition: 'نقد' },
  { id: 22, operator: 'mci', number: '0912 130 1483', type: 'permanent', price: 1050000000, top: false, best: false, round: true, status: 'کارکرده', condition: 'نقد و اقساط' },
  { id: 23, operator: 'mci', number: '0912 484 8464', type: 'credit', price: 650000000, top: false, best: false, round: false, status: 'کارکرده', condition: 'نقد و اقساط' },
  { id: 24, operator: 'mci', number: '0910 111 2233', type: 'permanent', price: 8500000, top: false, best: true, round: true, status: 'صفر', condition: 'نقد' },
  { id: 25, operator: 'mci', number: '0910 222 3344', type: 'credit', price: 3200000, top: false, best: false, round: true, status: 'صفر', condition: 'نقد و اقساط' },
  { id: 26, operator: 'mci', number: '0913 555 6677', type: 'permanent', price: 4800000, top: false, best: false, round: false, status: 'در حد صفر', condition: 'نقد' },
  { id: 27, operator: 'irancell', number: '0935 111 2233', type: 'permanent', price: 6900000, top: true, best: false, round: true, status: 'صفر', condition: 'نقد', discountPct: 10 },
  { id: 28, operator: 'irancell', number: '0935 000 1234', type: 'credit', price: 4100000, top: false, best: false, round: true, status: 'صفر', condition: 'نقد و اقساط' },
  { id: 29, operator: 'irancell', number: '0903 111 2233', type: 'permanent', price: 5300000, top: false, best: true, round: true, status: 'صفر', condition: 'نقد' },
  { id: 30, operator: 'irancell', number: '0905 777 8899', type: 'credit', price: 2600000, top: false, best: false, round: false, status: 'کارکرده', condition: 'نقد و اقساط' },
  { id: 31, operator: 'irancell', number: '0939 123 4567', type: 'permanent', price: 1750000, top: false, best: false, round: false, status: 'در حد صفر', condition: 'نقد' },
  { id: 32, operator: 'rightel', number: '0920 111 2233', type: 'permanent', price: 2900000, top: false, best: true, round: true, status: 'صفر', condition: 'نقد', discountPct: 8 },
  { id: 33, operator: 'rightel', number: '0922 111 2233', type: 'credit', price: 1450000, top: false, best: false, round: true, status: 'صفر', condition: 'نقد و اقساط' },
  { id: 34, operator: 'rightel', number: '0921 777 8888', type: 'permanent', price: 5600000, top: false, best: false, round: true, status: 'در حد صفر', condition: 'نقد' },
  { id: 35, operator: 'shatel', number: '0998 111 2233', type: 'permanent', price: 1950000, top: false, best: false, round: true, status: 'صفر', condition: 'نقد' },
  { id: 36, operator: 'shatel', number: '0998 555 6677', type: 'credit', price: 980000, top: false, best: false, round: false, status: 'کارکرده', condition: 'نقد و اقساط' },
  { id: 37, operator: 'samantel', number: '0999 111 2233', type: 'permanent', price: 2300000, top: false, best: false, round: true, status: 'صفر', condition: 'نقد' },
  { id: 38, operator: 'samantel', number: '0999 555 6677', type: 'credit', price: 1200000, top: false, best: false, round: false, status: 'در حد صفر', condition: 'نقد' },
  { id: 39, operator: 'aptel', number: '0999 222 3344', type: 'permanent', price: 2100000, top: false, best: false, round: true, status: 'صفر', condition: 'نقد و اقساط' },
  { id: 40, operator: 'azintel', number: '0999 333 4455', type: 'credit', price: 1100000, top: false, best: false, round: false, status: 'صفر', condition: 'نقد' },
])

export function matchesCategory(product, categoryKey) {
  if (!categoryKey || categoryKey === 'all') return true
  if (categoryKey === 'round') return product.round
  if (categoryKey === 'credit') return product.type === 'credit'
  if (categoryKey === 'permanent') return product.type === 'permanent'
  return product.operator === categoryKey
}

// Demo mobile phones for sale (static demo — realistic Iranian-market values).
export const PHONES = reactive([
  { id: 'a55', brand: 'سامسونگ', model: 'Galaxy A55 5G', ram: '۸ گیگابایت', storage: '۲۵۶ گیگابایت', price: 21500000 },
  { id: 'rn13pro', brand: 'شیائومی', model: 'Redmi Note 13 Pro', ram: '۸ گیگابایت', storage: '۲۵۶ گیگابایت', price: 14800000, discountPct: 8 },
  { id: 'ip13', brand: 'اپل', model: 'iPhone 13', ram: '۴ گیگابایت', storage: '۱۲۸ گیگابایت', price: 38500000 },
  { id: 'g42', brand: 'نوکیا', model: 'Nokia G42', ram: '۶ گیگابایت', storage: '۱۲۸ گیگابایت', price: 9200000, discountPct: 12 },
  { id: 'a34', brand: 'سامسونگ', model: 'Galaxy A34 5G', ram: '۸ گیگابایت', storage: '۱۲۸ گیگابایت', price: 12800000, discountPct: 5 },
  { id: 'pocox6', brand: 'شیائومی', model: 'Poco X6 Pro', ram: '۱۲ گیگابایت', storage: '۵۱۲ گیگابایت', price: 19500000 },
  { id: 'ip12', brand: 'اپل', model: 'iPhone 12', ram: '۴ گیگابایت', storage: '۱۲۸ گیگابایت', price: 32000000 },
  { id: 's23fe', brand: 'سامسونگ', model: 'Galaxy S23 FE', ram: '۸ گیگابایت', storage: '۲۵۶ گیگابایت', price: 27500000 },
])

export function matchesPhoneCategory(categoryKey) {
  return !categoryKey || categoryKey === 'all' || categoryKey === 'phones'
}

export const TYPE_LABEL = { permanent: 'دائمی', credit: 'اعتباری' }

import { IMG_SIM, IMG_PHONES, IMG_POSTER, VIDEO_PROMO } from './media.js'

export const SLIDES = [
  {
    badge: 'سیم‌کارت',
    title: 'سیم‌کارت رند و معمولی، همه در یک\u00A0جا',
    text: 'شماره‌های رند و به‌یادماندنی و سیم‌کارت‌های دائمی و اعتباری همه اپراتورها، با بهترین قیمت',
    cta: 'مشاهده سیم‌کارت‌ها',
    category: 'all',
    media: 'video',
    video: VIDEO_PROMO,
    poster: IMG_POSTER,
    alt: 'سیم‌کارت‌های رنگی',
  },
  {
    badge: 'پیشنهاد ویژه',
    title: 'سیم‌کارت رند، شماره‌ای خاص برای\u00A0شما',
    text: 'شماره‌های رند و به‌یادماندنی همراه اول و ایرانسل با بهترین قیمت',
    cta: 'مشاهده شماره‌های رند',
    category: 'round',
    media: 'photo',
    image: IMG_SIM,
    alt: 'سیم‌کارت‌های رند',
  },
  {
    badge: 'گوشی‌های موبایل',
    title: 'گوشی‌های روز، با بهترین\u00A0قیمت',
    text: 'سامسونگ، شیائومی، اپل و نوکیا — انتخاب کنید و آنلاین سفارش دهید',
    cta: 'مشاهده گوشی‌ها',
    category: 'phones',
    media: 'photo',
    image: IMG_PHONES,
    alt: 'گوشی‌های موبایل',
  },
]

export const SERVICES = [
  { key: 'buy', title: 'خرید سیم‌کارت', text: 'سیم‌کارت دائمی و اعتباری اپراتورهای مختلف' },
  { key: 'round', title: 'سیم‌کارت رند', text: 'شماره‌های خاص، رند و به‌یادماندنی' },
  { key: 'internet', title: 'بسته‌های اینترنت', text: 'بسته‌های اینترنت همراه برای هر نیاز' },
  { key: 'charge', title: 'شارژ مستقیم', text: 'شارژ مستقیم سیم‌کارت‌های اعتباری' },
]

// ---- Rond-like rebuild data (static demo — no backend) ----

// Demo stats shown on the homepage stats band (SimPart's own demo scale).
export const SIM_STATS = reactive({ available: 12840, advertised: 96400 })

// Phone accessories (لوازم جانبی) — real secondary shop.
export const ACCESSORY_CATEGORIES = [
  { key: 'all', label: 'همه لوازم جانبی' },
  { key: 'case', label: 'قاب و کاور' },
  { key: 'glass', label: 'گلس' },
  { key: 'charger', label: 'شارژر و کابل' },
  { key: 'audio', label: 'هندزفری و هدفون' },
  { key: 'powerbank', label: 'پاوربانک' },
  { key: 'holder', label: 'پایه و هولدر' },
]

export const ACCESSORIES = reactive([
  { id: 'acc1', name: 'قاب محافظ سیلیکونی', category: 'case', brand: 'سامسونگ گلکسی A55', price: 450000, desc: 'سیلیکون نرم، محافظ لنز و دکمه‌ها' },
  { id: 'acc2', name: 'قاب چرمی مگ‌سیف', category: 'case', brand: 'آیفون ۱۳', price: 890000, desc: 'چرم طبیعی، سازگار با شارژر مغناطیسی' },
  { id: 'acc3', name: 'گلس سرامیکی تمام‌چسب', category: 'glass', brand: 'عمومی', price: 280000, desc: 'نشکن، ضد اثر انگشت، نصب آسان', discountPct: 5 },
  { id: 'acc4', name: 'گلس مات ضد خش', category: 'glass', brand: 'شیائومی ردمی نوت ۱۳ پرو', price: 320000, desc: 'ضد بازتاب نور، لمس روان' },
  { id: 'acc5', name: 'شارژر سریع ۲۵ وات', category: 'charger', brand: 'سامسونگ', price: 750000, desc: 'شارژ سریع، همراه با کابل تایپ‌سی' },
  { id: 'acc6', name: 'کابل تایپ‌سی بافته‌شده', category: 'charger', brand: 'انکر', price: 390000, desc: 'طول ۱٫۸ متر، شارژ و انتقال داده' },
  { id: 'acc7', name: 'هندزفری بلوتوثی', category: 'audio', brand: 'شیائومی', price: 1450000, desc: 'حذف نویز، ۲۴ ساعت پخش با کیس', discountPct: 12 },
  { id: 'acc8', name: 'هدفون بی‌سیم پرو', category: 'audio', brand: 'سامسونگ', price: 3200000, desc: 'صدای ۳۶۰ درجه، حذف نویز فعال' },
  { id: 'acc9', name: 'پاوربانک ۲۰۰۰۰ میلی‌آمپر', category: 'powerbank', brand: 'انکر', price: 1850000, desc: 'شارژ سریع دو پورت، نمایشگر دیجیتال', discountPct: 10 },
  { id: 'acc10', name: 'پاوربانک مگ‌سیف ۱۰۰۰۰', category: 'powerbank', brand: 'اپل', price: 2400000, desc: 'چسب مغناطیسی، شارژ بی‌سیم ۱۵ وات' },
  { id: 'acc11', name: 'هولدر مغناطیسی خودرو', category: 'holder', brand: 'عمومی', price: 520000, desc: 'نصب روی دریچه کولر، چرخش ۳۶۰ درجه' },
  { id: 'acc12', name: 'پایه رومیزی گوشی', category: 'holder', brand: 'عمومی', price: 380000, desc: 'آلومینیومی، قابل تنظیم، ضد لغزش' },
])

// Featured sellers (فروشندگان ویژه).
export const SELLERS = [
  { id: 's1', name: 'رامین خیابانی', city: 'تهران', badge: 'بهترین فروشنده', note: 'خریدار 0912، پرداخت فوری، بدون کسر مالیات', numbers: ['0912 110 2323', '0912 129 2020', '0912 103 8111', '0912 134 3138'] },
  { id: 's2', name: 'مرکز خط علیپور', city: 'تهران', badge: 'بهترین فروشنده', note: 'خرید و فروش 0912، تسویه آنی', numbers: ['0912 118 4343', '0912 100 4270', '0912 587 5769'] },
  { id: 's3', name: 'سیم‌کارت سیمرغ', city: 'اصفهان', badge: 'بهترین خریدار', note: 'بالاترین خریدار 0912 در اصفهان', numbers: ['0913 111 2233', '0913 555 6677', '0913 100 2000'] },
  { id: 's4', name: 'مشترکین جم', city: 'شیراز', badge: 'بهترین فروشنده', note: 'خط‌های رند دائمی و اعتباری', numbers: ['0917 111 2233', '0917 555 6677', '0917 100 2000'] },
  { id: 's5', name: 'کسری همراه', city: 'تهران', badge: 'بهترین خریدار', note: 'تسویه نقدی، پرداخت آنلاین', numbers: ['0912 144 6969', '0912 159 7044', '0912 172 1284'] },
  { id: 's6', name: 'مبینا همراه', city: 'مشهد', badge: 'وام و اقساط', note: 'فروش اقساطی با حداقل پیش‌پرداخت', numbers: ['0915 111 2233', '0915 555 6677', '0915 100 2000'] },
]

// SIM packs (سیم‌پک) — bundles of numbers sold together.
export const SIM_PACKS = reactive([
  { id: 'pk1', title: 'پک سیم‌کارت رند همراه اول 0912', operator: 'mci', price: 7900000, desc: 'چهار شماره رند 0912 با ارقام به‌یادماندنی', numbers: ['0933 78 71 666', '0933 78 72 666', '0933 78 73 666', '0933 78 74 666'] },
  { id: 'pk2', title: 'پک چهار شماره ایرانسل 0935', operator: 'irancell', price: 25800000, desc: 'شماره‌های پشت سر هم، مناسب کسب‌وکار', numbers: ['0935 790 2111', '0935 790 3111', '0935 790 4111', '0935 790 5111'] },
  { id: 'pk3', title: 'پک خانوادگی رایتل', operator: 'rightel', price: 9800000, desc: 'چهار خط اعتباری رایتل با شماره‌های نزدیک به هم', numbers: ['0920 111 2233', '0920 111 2234', '0920 111 2235', '0920 111 2236'], discountPct: 10 },
  { id: 'pk4', title: 'پک طلایی همراه اول 0919', operator: 'mci', price: 15800000, desc: 'شماره‌های رند 0919، صفر تا صد به‌نام', numbers: ['0919 100 1001', '0919 100 1002', '0919 100 1003', '0919 100 1004'] },
  { id: 'pk5', title: 'پک اقتصادی شاتل موبایل', operator: 'shatel', price: 13800000, desc: 'چهار خط شاتل با اینترنت هدیه', numbers: ['0998 111 2233', '0998 111 2234', '0998 111 2235', '0998 111 2236'] },
  { id: 'pk6', title: 'پک ویژه ایرانسل 0903', operator: 'irancell', price: 22800000, desc: 'شماره‌های رند 0903، دائمی و به‌نام', numbers: ['0903 320 2333', '0903 320 2444', '0903 320 2555', '0903 320 2666'] },
])

// Blog / news posts (اخبار و وبلاگ).
export const BLOG_POSTS = [
  {
    id: 'b1', slug: 'buy-round-sim-guide', title: 'چطور شماره رند بخریم؟ راهنمای خرید سیم‌کارت رند', category: 'راهنمای خرید', date: '۱۴۰۴/۱۱/۲۸',
    excerpt: 'شماره رند یعنی چه؟ از تشخیص نوع رند تا قیمت‌گذاری و نکاتی که پیش از خرید باید بدانید.',
    body: [
      'شماره رند شماره‌ای است که ارقام آن الگوی خاصی دارند؛ تکراری، ترتیبی، آینه‌ای یا رُند هزارگان. هرچه الگو کمیاب‌تر باشد، قیمت شماره بالاتر می‌رود.',
      'پیش از خرید، حتماً وضعیت سیم‌کارت را بپرسید: صفر، کارکرده یا در حد صفر. سیم‌کارت صفر یعنی هیچ‌وقت فعال نشده و به‌نام کسی نیست؛ کارکرده یعنی سابقه استفاده دارد و باید از بدهی و وضعیت آن مطمئن شوید.',
      'قیمت شماره رند به پیش‌شماره، اپراتور، نوع رند و وضعیت آن بستگی دارد. شماره‌های 0912 معمولاً گران‌ترند چون قدیمی‌ترین و شناخته‌شده‌ترین پیش‌شماره همراه اول‌اند.',
      'در سیم‌پارت همه شماره‌ها با وضعیت و شرایط فروش مشخص ثبت می‌شوند؛ نقد یا اقساط. پیش از نهایی کردن خرید، شماره را با کد پیگیری سفارش دنبال کنید.',
    ],
  },
  {
    id: 'b2', slug: 'permanent-vs-credit', title: 'تفاوت سیم‌کارت دائمی و اعتباری چیست؟', category: 'آموزش', date: '۱۴۰۴/۱۱/۲۵',
    excerpt: 'دائمی یا اعتباری؟ هرکدام چه مزایا و هزینه‌هایی دارند و کدام برای شما مناسب‌تر است؟',
    body: [
      'سیم‌کارت دائمی ماهانه قبض دارد و معمولاً شماره‌های رند آن ارزش بیشتری دارند؛ چون مالکیت آن رسمی‌تر و قابل انتقال است.',
      'سیم‌کارت اعتباری را با شارژ استفاده می‌کنید و هزینه ماهانه ثابتی ندارد؛ برای استفاده روزمره و کسانی که نمی‌خواهند قبض ماهانه داشته باشند مناسب‌تر است.',
      'هنگام خرید هر دو نوع، حتماً انتقال مالکیت را کامل کنید تا بعداً برای فروش یا پیگیری دچار مشکل نشوید.',
    ],
  },
  {
    id: 'b3', slug: 'round-sim-pricing', title: 'قیمت‌گذاری سیم‌کارت رند چگونه انجام می‌شود؟', category: 'راهنمای خرید', date: '۱۴۰۴/۱۱/۲۰',
    excerpt: 'پنج عاملی که قیمت یک شماره رند را تعیین می‌کنند؛ از پیش‌شماره تا نوع الگو.',
    body: [
      'پیش‌شماره اولین عامل است؛ 0912 به‌خاطر قدمت و اعتبار، معمولاً بالاترین قیمت را دارد و بعد 0910 و 0911 می‌آیند.',
      'نوع رند دومین عامل است؛ ارقام کاملاً تکراری مثل 1111 یا 7777 از همه گران‌ترند، بعد ترتیبی و آینه‌ای می‌آیند.',
      'وضعیت سیم‌کارت، اپراتور و دائمی یا اعتباری بودن هم روی قیمت اثر می‌گذارند. سیم‌کارت صفر و دائمی همیشه گران‌تر است.',
      'برای قیمت‌گذاری دقیق شماره خودتان می‌توانید از صفحه قیمت‌گذاری سیم‌کارت سیم‌پارت استفاده کنید.',
    ],
  },
  {
    id: 'b4', slug: 'avoid-sim-fraud', title: 'چطور از کلاهبرداری در خرید سیم‌کارت جلوگیری کنیم؟', category: 'امنیت', date: '۱۴۰۴/۱۱/۱۵',
    excerpt: 'چند نشانه ساده که فروشنده نامعتبر را لو می‌دهد و راه‌های خرید امن.',
    body: [
      'هرگز پیش از دیدن مدارک و انتقال مالکیت، کل مبلغ را واریز نکنید. فروشنده معتبر انتقال مالکیت را در دفتر پیشخوان یا نمایندگی انجام می‌دهد.',
      'شماره‌ای که خیلی ارزان‌تر از قیمت بازار است، مشکوک است؛ معمولاً یا بدهی دارد یا سند آن مشکل دارد.',
      'از فروشنده بخواهید وضعیت بدهی، فعال بودن خط و سابقه آن را شفاف بگوید و همه را مکتوب کنید.',
    ],
  },
  {
    id: 'b5', slug: 'best-midrange-phones-1404', title: 'بهترین گوشی‌های میان‌رده ۱۴۰۴', category: 'گوشی', date: '۱۴۰۴/۱۱/۱۰',
    excerpt: 'اگر دنبال گوشی خوش‌قیمت با عملکرد خوب هستید، این چهار مدل را ببینید.',
    body: [
      'گلکسی A55 سامسونگ با بدنه فلزی و دوربین خوب، انتخاب اول میان‌رده‌هاست؛ گلکسی A34 هم با قیمت کمتر، بیشتر نیازها را پوشش می‌دهد.',
      'ردمی نوت ۱۳ پرو شیائومی نمایشگر امولد و شارژ سریع دارد و پوکو X6 پرو برای بازی بهترین گزینه این بازه قیمتی است.',
      'همه این مدل‌ها را می‌توانید از فروشگاه گوشی سیم‌پارت با گارانتی و قیمت روز بخرید.',
    ],
  },
  {
    id: 'b6', slug: 'sim-transfer-guide', title: 'نقل و انتقال سیم‌کارت؛ مراحل و مدارک لازم', category: 'آموزش', date: '۱۴۰۴/۱۱/۰۵',
    excerpt: 'برای انتقال مالکیت سیم‌کارت چه مدارکی لازم است و مراحل آن چقدر طول می‌کشد؟',
    body: [
      'برای انتقال مالکیت، خریدار و فروشنده با کارت ملی به دفتر پیشخوان دولت یا نمایندگی اپراتور مراجعه می‌کنند.',
      'سیم‌کارت باید بدهی نداشته باشد و فعال باشد؛ هزینه انتقال معمولاً بر عهده خریدار است مگر توافق دیگری شده باشد.',
      'بعد از انتقال، پیامک تایید به هر دو طرف می‌رسد و مالکیت جدید در سامانه اپراتور ثبت می‌شود.',
    ],
  },
]

export const blogBySlug = (slug) => BLOG_POSTS.find((p) => p.slug === slug) || null

// Landline numbers (تلفن ثابت).
export const LANDLINES = reactive([
  { id: 'ln1', number: '021 44 444 400', city: 'تهران', price: 8500000, status: 'صفر' },
  { id: 'ln2', number: '021 88 777 666', city: 'تهران', price: 12000000, status: 'در حد صفر' },
  { id: 'ln3', number: '021 22 333 444', city: 'تهران', price: 6800000, status: 'کارکرده' },
  { id: 'ln4', number: '031 32 222 111', city: 'اصفهان', price: 5400000, status: 'صفر' },
  { id: 'ln5', number: '071 36 444 555', city: 'شیراز', price: 4900000, status: 'صفر' },
  { id: 'ln6', number: '051 38 777 888', city: 'مشهد', price: 6100000, status: 'در حد صفر' },
  { id: 'ln7', number: '021 66 999 000', city: 'تهران', price: 15000000, status: 'صفر' },
  { id: 'ln8', number: '026 34 555 777', city: 'کرج', price: 4200000, status: 'کارکرده' },
])

// Domains (دامنه).
export const DOMAINS = reactive([
  { id: 'dm1', name: 'simpart.ir', price: 850000, status: 'قابل ثبت' },
  { id: 'dm2', name: 'rond-sim.com', price: 1200000, status: 'قابل ثبت' },
  { id: 'dm3', name: 'sim-rand.ir', price: 640000, status: 'قابل ثبت' },
  { id: 'dm4', name: 'mobile-shop.ir', price: 980000, status: 'قابل ثبت' },
  { id: 'dm5', name: 'simkala.ir', price: 2400000, status: 'در حال فروش' },
  { id: 'dm6', name: 'phone-market.com', price: 1750000, status: 'قابل ثبت' },
  { id: 'dm7', name: 'simak.ir', price: 720000, status: 'قابل ثبت' },
  { id: 'dm8', name: 'hamrah-shop.ir', price: 1100000, status: 'در حال فروش' },
])

// Provinces → cities for the checkout address form (cascading dropdowns,
// never free-text search — standing rule).
export const PROVINCES = [
  { name: 'تهران', cities: ['تهران', 'ری', 'شمیرانات', 'ورامین', 'دماوند'] },
  { name: 'البرز', cities: ['کرج', 'فردیس', 'نظرآباد', 'هشتگرد'] },
  { name: 'اصفهان', cities: ['اصفهان', 'کاشان', 'نجف‌آباد', 'شاهین‌شهر', 'خمینی‌شهر'] },
  { name: 'فارس', cities: ['شیراز', 'مرودشت', 'کازرون', 'جهرم'] },
  { name: 'خراسان رضوی', cities: ['مشهد', 'نیشابور', 'سبزوار', 'تربت حیدریه'] },
  { name: 'آذربایجان شرقی', cities: ['تبریز', 'مراغه', 'مرند', 'میانه'] },
  { name: 'خوزستان', cities: ['اهواز', 'آبادان', 'خرمشهر', 'دزفول'] },
  { name: 'گیلان', cities: ['رشت', 'انزلی', 'لاهیجان', 'آستانه اشرفیه'] },
  { name: 'مازندران', cities: ['ساری', 'بابل', 'آمل', 'قائم‌شهر'] },
  { name: 'قم', cities: ['قم'] },
]

export const DELIVERY_SLOTS = [
  'فردا، ساعت ۹ تا ۱۲',
  'فردا، ساعت ۱۲ تا ۱۵',
  'فردا، ساعت ۱۵ تا ۱۸',
  'پس‌فردا، ساعت ۹ تا ۱۲',
  'پس‌فردا، ساعت ۱۵ تا ۱۸',
]

// Rand-type patterns for the detector page (تشخیص نوع رند).
export const RAND_TYPES = [
  { key: 'repeat', label: 'تکراری', desc: 'سه رقم یا بیشتر یکسان پشت سر هم، مثل 111 یا 7777', example: '0912 111 2233' },
  { key: 'sequence', label: 'ترتیبی', desc: 'ارقام به ترتیب صعودی یا نزولی، مثل 1234 یا 9876', example: '0912 123 4567' },
  { key: 'mirror', label: 'آینه‌ای', desc: 'ارقام از دو طرف یکسان خوانده می‌شوند، مثل 1221 یا 3443', example: '0912 122 1221' },
  { key: 'thousand', label: 'رُند هزارگان', desc: 'پایان شماره رُند است؛ 1000، 5000 یا 9000', example: '0912 100 5000' },
  { key: 'date', label: 'تاریخ تولد', desc: 'شامل یک تاریخ مثل سال تولد، مثل 1375 یا 1380', example: '0912 137 5000' },
  { key: 'special', label: 'خاص', desc: 'ترکیب خاص و به‌یادماندنی که در دسته‌های بالا نیست', example: '0912 100 4270' },
]

// Pricing-guide factors (قیمت‌گذاری سیم‌کارت).
export const PRICING_FACTORS = [
  { title: 'پیش‌شماره', text: '0912 به‌خاطر قدمت و اعتبار، معمولاً گران‌ترین پیش‌شماره است؛ بعد از آن 0910 و 0911 و سپس 0913 تا 0919 می‌آیند.' },
  { title: 'نوع رند', text: 'ارقام کاملاً تکراری از همه گران‌ترند؛ بعد ترتیبی، آینه‌ای و رُند هزارگان می‌آیند.' },
  { title: 'وضعیت سیم‌کارت', text: 'سیم‌کارت صفر (هرگز فعال نشده) گران‌تر از در حد صفر است و کارکرده ارزان‌ترین وضعیت است.' },
  { title: 'اپراتور', text: 'همراه اول به‌خاطر پوشش و قدمت، معمولاً قیمت بالاتری از ایرانسل و رایتل دارد.' },
  { title: 'دائمی یا اعتباری', text: 'سیم‌کارت دائمی به‌خاطر مالکیت رسمی و قبض ماهانه، معمولاً گران‌تر از اعتباری است.' },
  { title: 'شرایط فروش', text: 'فروش نقد معمولاً قیمت کمتری از فروش اقساطی دارد؛ چون فروشنده زودتر پولش را می‌گیرد.' },
]

// ---- API-backed catalog (VITE_USE_API=true) ---------------------------
// Loads the transactional catalog from /api/v1 and replaces the seed
// arrays above (reactive, so views re-render). A list is replaced only
// when the API returns a non-empty list — an empty/unseeded DB or a
// failed request leaves the seed data in place. Content that is not
// transactional (BLOG_POSTS, SELLERS, SERVICES, PRICING_FACTORS,
// RAND_TYPES, PROVINCES, DELIVERY_SLOTS) stays on the seed data in
// Step 5; their API wiring is a Step 6 follow-up. SLIDES stay on the
// frontend copy too (media served as files, video first).
export const catalogLoaded = ref(false)
export const catalogError = ref(null)

function apiList(res) {
  if (!res || !res.ok || !res.data) return null
  if (Array.isArray(res.data)) return res.data
  if (Array.isArray(res.data.data)) return res.data.data
  return null
}

function replaceAll(target, items) {
  if (items && items.length > 0) target.splice(0, target.length, ...items)
}

const mapSim = (s) => ({
  id: s.id,
  operator: s.operator,
  number: s.number,
  type: s.type,
  price: s.price,
  discountPct: s.discount_pct || 0,
  top: !!s.top,
  best: !!s.best,
  round: !!s.round,
  ...(s.status ? { status: s.status } : {}),
  ...(s.condition ? { condition: s.condition } : {}),
})

const mapPhone = (p) => ({
  id: p.id,
  brand: p.brand,
  model: p.model,
  ram: p.ram,
  storage: p.storage,
  price: p.price,
  discountPct: p.discount_pct || 0,
})

const mapAccessory = (a) => ({
  id: a.id,
  name: a.name,
  category: a.category,
  brand: a.brand,
  price: a.price,
  desc: a.description || '',
  discountPct: a.discount_pct || 0,
})

const mapPack = (p) => ({
  id: p.id,
  title: p.title,
  operator: p.operator,
  price: p.price,
  desc: p.description || '',
  numbers: p.numbers || [],
  discountPct: p.discount_pct || 0,
})

export async function loadCatalogFromApi() {
  if (!USE_API || catalogLoaded.value) return
  try {
    const [ops, sims, phones, accs, lns, doms, packs, home] = await Promise.all([
      apiFetch('/catalog/operators'),
      apiFetch('/catalog/sims?per_page=100'),
      apiFetch('/catalog/phones?per_page=100'),
      apiFetch('/catalog/accessories?per_page=100'),
      apiFetch('/catalog/landlines?per_page=100'),
      apiFetch('/catalog/domains?per_page=100'),
      apiFetch('/catalog/sim-packs?per_page=100'),
      apiFetch('/catalog/home'),
    ])
    replaceAll(OPERATORS, (apiList(ops) || []).map((o) => ({
      key: o.key, name: o.name, color: o.color, tagline: o.tagline, prefixes: o.prefixes || [],
    })))
    replaceAll(PRODUCTS, (apiList(sims) || []).map(mapSim))
    replaceAll(PHONES, (apiList(phones) || []).map(mapPhone))
    replaceAll(ACCESSORIES, (apiList(accs) || []).map(mapAccessory))
    replaceAll(LANDLINES, (apiList(lns) || []).map((l) => ({
      id: l.id, number: l.number, city: l.city, price: l.price, status: l.status,
    })))
    replaceAll(DOMAINS, (apiList(doms) || []).map((d) => ({
      id: d.id, name: d.name, price: d.price, status: d.status,
    })))
    replaceAll(SIM_PACKS, (apiList(packs) || []).map(mapPack))
    if (home && home.ok && home.data && home.data.stats) {
      Object.assign(SIM_STATS, home.data.stats)
    }
    catalogLoaded.value = true
  } catch (e) {
    catalogError.value = e
  }
}
