// Shared helpers: Egyptian phone normalization, WhatsApp links, Arabic search normalization, goal-aware weight deltas.
import { payMethods } from './data.js'

const ARABIC_DIGITS = { '٠': '0', '١': '1', '٢': '2', '٣': '3', '٤': '4', '٥': '5', '٦': '6', '٧': '7', '٨': '8', '٩': '9', '۰': '0', '۱': '1', '۲': '2', '۳': '3', '۴': '4', '۵': '5', '۶': '6', '۷': '7', '۸': '8', '۹': '9' }

export function toAsciiDigits(raw) {
  return String(raw ?? '').replace(/[٠-٩۰-۹]/g, (d) => ARABIC_DIGITS[d] || d)
}

export function normalizePhone(raw) {
  let s = toAsciiDigits(raw).replace(/[\s\-().+]/g, '')
  if (s.startsWith('0020')) s = s.slice(4)
  else if (s.startsWith('20') && s.length >= 12) s = s.slice(2)
  if (/^1[0125]\d{8}$/.test(s)) s = '0' + s
  return s
}

export const isValidEgPhone = (raw) => /^01[0125]\d{8}$/.test(normalizePhone(raw))

export function waUrl(phone, text = '') {
  const n = normalizePhone(phone)
  if (!n) return ''
  const intl = n.startsWith('0') ? `2${n}` : n
  return `https://wa.me/${intl}${text ? `?text=${encodeURIComponent(text)}` : ''}`
}

export function supportPhone() {
  const vf = payMethods.find((m) => m.id === 'vodafone_cash' && m.account)
  const raw = vf?.account || ''
  return isValidEgPhone(raw) ? normalizePhone(raw) : ''
}

export function supportWaUrl(text = 'أهلاً كوتش، محتاج مساعدة في موقع فورمة') {
  const p = supportPhone()
  return p ? waUrl(p, text) : `https://wa.me/?text=${encodeURIComponent(text)}`
}

export function normalizeArabic(s) {
  return toAsciiDigits(s)
    .toLowerCase()
    .replace(/[\u064B-\u065F\u0670]/g, '')
    .replace(/[أإآ]/g, 'ا')
    .replace(/ة/g, 'ه')
    .replace(/ى/g, 'ي')
    .replace(/\s+/g, ' ')
    .trim()
}

export function isGoalPositive(diff, goal) {
  if (!diff || Number(diff) === 0) return null
  const isGain = goal === 'muscle' || goal === 'bulk' || goal === 'gain'
  return isGain ? diff > 0 : diff < 0
}
