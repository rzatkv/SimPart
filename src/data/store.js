// Demo data for the SimPart landing page (static demo — no backend).
// Prices are realistic Iranian-market demo values in تومان.

const FA_DIGITS = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹']

export function faDigits(value) {
  return String(value).replace(/[0-9]/g, (d) => FA_DIGITS[Number(d)])
}

export function faPrice(value) {
  return faDigits(value.toLocaleString('en-US'))
}

export const OPERATORS = [
  { key: 'mci', name: 'همراه اول', color: '#0ea5e9', tagline: 'سیم‌کارت‌های دائمی و اعتباری همراه اول' },
  { key: 'irancell', name: 'ایرانسل', color: '#eab308', tagline: 'سیم‌کارت‌های دائمی و اعتباری ایرانسل' },
  { key: 'rightel', name: 'رایتل', color: '#8b5cf6', tagline: 'سیم‌کارت‌های دائمی و اعتباری رایتل' },
  { key: 'shatel', name: 'شاتل موبایل', color: '#16a34a', tagline: 'سیم‌کارت‌های دائمی و اعتباری شاتل موبایل' },
]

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
]

export const categoryByKey = (key) => CATEGORIES.find((c) => c.key === key) || CATEGORIES[0]

export const PRODUCTS = [
  { id: 1, operator: 'mci', number: '0912 345 6789', type: 'permanent', price: 2450000, top: true, best: false, round: false },
  { id: 2, operator: 'irancell', number: '0935 123 4567', type: 'permanent', price: 890000, top: true, best: false, round: false },
  { id: 3, operator: 'mci', number: '0912 111 2233', type: 'permanent', price: 12000000, top: true, best: false, round: true },
  { id: 4, operator: 'rightel', number: '0920 987 6543', type: 'credit', price: 185000, top: true, best: false, round: false },
  { id: 5, operator: 'irancell', number: '0901 234 5678', type: 'credit', price: 210000, top: false, best: true, round: false },
  { id: 6, operator: 'shatel', number: '0998 123 4567', type: 'credit', price: 150000, top: false, best: true, round: false },
  { id: 7, operator: 'mci', number: '0919 456 7890', type: 'credit', price: 280000, top: false, best: true, round: false },
  { id: 8, operator: 'irancell', number: '0936 000 1234', type: 'permanent', price: 7500000, top: false, best: true, round: true },
  { id: 9, operator: 'rightel', number: '0921 345 6789', type: 'permanent', price: 420000, top: false, best: false, round: false },
  { id: 10, operator: 'shatel', number: '0998 987 1234', type: 'permanent', price: 360000, top: false, best: false, round: false },
  { id: 11, operator: 'mci', number: '0912 999 8877', type: 'permanent', price: 18000000, top: false, best: false, round: true },
  { id: 12, operator: 'irancell', number: '0937 777 6655', type: 'credit', price: 195000, top: false, best: false, round: false },
]

export function matchesCategory(product, categoryKey) {
  if (!categoryKey || categoryKey === 'all') return true
  if (categoryKey === 'round') return product.round
  if (categoryKey === 'credit') return product.type === 'credit'
  if (categoryKey === 'permanent') return product.type === 'permanent'
  return product.operator === categoryKey
}

// Demo mobile phones for sale (static demo — realistic Iranian-market values).
export const PHONES = [
  { id: 'a55', brand: 'سامسونگ', model: 'Galaxy A55 5G', ram: '۸ گیگابایت', storage: '۲۵۶ گیگابایت', price: 21500000 },
  { id: 'rn13pro', brand: 'شیائومی', model: 'Redmi Note 13 Pro', ram: '۸ گیگابایت', storage: '۲۵۶ گیگابایت', price: 14800000 },
  { id: 'ip13', brand: 'اپل', model: 'iPhone 13', ram: '۴ گیگابایت', storage: '۱۲۸ گیگابایت', price: 38500000 },
  { id: 'g42', brand: 'نوکیا', model: 'Nokia G42', ram: '۶ گیگابایت', storage: '۱۲۸ گیگابایت', price: 9200000 },
]

export function matchesPhoneCategory(categoryKey) {
  return !categoryKey || categoryKey === 'all' || categoryKey === 'phones'
}

export const TYPE_LABEL = { permanent: 'دائمی', credit: 'اعتباری' }

import { IMG_SIM, IMG_PHONES, IMG_POSTER, VIDEO_PROMO } from './media.js'

export const SLIDES = [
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
    badge: 'گوشی و سیم‌کارت',
    title: 'گوشی و سیم‌کارت، همه در یک\u00A0جا',
    text: 'گوشی‌های موبایل و سیم‌کارت‌های دائمی و اعتباری، با سفارش آنلاین',
    cta: 'مشاهده گوشی‌ها',
    category: 'phones',
    media: 'video',
    video: VIDEO_PROMO,
    poster: IMG_POSTER,
    alt: 'گوشی موبایل و سیم‌کارت',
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
