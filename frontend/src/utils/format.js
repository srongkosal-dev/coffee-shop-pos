// Formatting helpers used across the app.
import { getLang, t } from '../i18n'

let currency = '$'
export const setCurrencySymbol = (symbol) => { currency = symbol || '$' }

export const money = (value) => {
  const n = Number(value || 0)
  const sign = n < 0 ? '-' : ''
  return `${sign}${currency}${Math.abs(n).toFixed(2)}`
}

// ---- Riel (KHR) ----
let khrRate = 4100   // riel per 1 USD (from Settings)
let khrStep = 100    // round riel to the nearest 100
export const setRielSettings = (rate, step) => {
  khrRate = Number(rate) > 0 ? Number(rate) : 4100
  khrStep = Number(step) > 0 ? Number(step) : 100
}
export const getRate = () => khrRate
/** USD → riel rounded to the nearest note, e.g. 5.50 → 22,600 */
export const toKhr = (usd, rate = khrRate) => Math.round((Number(usd || 0) * rate) / khrStep) * khrStep
/** 22600 → "22,600 ៛" */
export const riel = (value) => `${Math.round(Number(value || 0)).toLocaleString('en-US')} ៛`
/** Dollar change split the Cambodian way: whole dollars + the cents in riel ($4.50 → "$4 + 2,100 ៛"). */
export const changeMixed = (usd, rate = khrRate) => {
  const dollars = Math.floor(Number(usd || 0) + 1e-9)
  const rest = toKhr(Number(usd) - dollars, rate)
  if (!rest) return `$${dollars}`
  return dollars ? `$${dollars} + ${riel(rest)}` : riel(rest)
}

export const qty = (value, unit = '') => {
  const n = Number(value || 0)
  const text = Number.isInteger(n) ? n.toLocaleString() : n.toLocaleString(undefined, { maximumFractionDigits: 3 })
  return unit ? `${text} ${unit}` : text
}

// Dates follow the chosen language (Khmer month names when Khmer is selected).
const locale = () => (getLang() === 'km' ? 'km-KH' : undefined)
export const dateTime = (iso) => (iso ? new Date(iso).toLocaleString(locale(), { dateStyle: 'medium', timeStyle: 'short' }) : '—')
export const dateOnly = (iso) => (iso ? new Date(iso).toLocaleDateString(locale(), { dateStyle: 'medium' }) : '—')

// Today / this month in the browser's local time, for date inputs.
const pad = (n) => String(n).padStart(2, '0')
export const today = () => { const d = new Date(); return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}` }
export const thisMonth = () => today().slice(0, 7)

export const labels = {
  dine_in: 'Dine-in',
  takeaway: 'Takeaway',
  pending: 'Pending',
  preparing: 'Preparing',
  ready: 'Ready',
  completed: 'Completed',
  cancelled: 'Cancelled',
  unpaid: 'Unpaid',
  partial: 'Partly paid',
  paid: 'Paid',
  success: 'Success',
  failed: 'Failed',
  void: 'Voided',
  ordered: 'Ordered',
  received: 'Received',
  available: 'Available',
  occupied: 'Occupied',
  active: 'Active',
  on_leave: 'On leave',
  terminated: 'Terminated',
  purchase: 'Purchase',
  sale: 'Sale',
  sale_reversal: 'Sale reversal',
  adjustment: 'Adjustment',
  opening: 'Opening stock',
}
export const label = (key) => t(labels[key] || key)

/** Translate an options text like "Sugar 50%, Less ice, Large" part by part. */
export const optionsText = (summary) => (summary || '').split(', ').filter(Boolean).map((part) => {
  const m = part.match(/^(\S+) (\d.*)$/)          // "Sugar 50%" → "ស្ករ 50%"
  return m ? `${t(m[1])} ${m[2]}` : t(part)
}).join(', ')

export const unitNames = { g: 'Gram (g)', kg: 'Kilogram (kg)', ml: 'Milliliter (ml)', l: 'Liter (l)', pcs: 'Piece (pcs)' }
export const unitName = (u) => t(unitNames[u] || u)

// First validation message of a field from an ApiError.
export const fieldError = (error, field) => error?.errors?.[field]?.[0]
