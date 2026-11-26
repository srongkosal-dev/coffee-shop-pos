// Tiny translation helper. English text is the key:
//   t('Dashboard')              → 'ផ្ទាំងគ្រប់គ្រង' when Khmer is selected
//   t('Page {page} of {last}', { page: 1, last: 3 })
// Text without a Khmer translation simply stays in English.
import km from './km'

const STORAGE_KEY = 'pos_lang'
const dictionaries = { km }

let current = 'en'
try { current = localStorage.getItem(STORAGE_KEY) === 'km' ? 'km' : 'en' } catch { /* private mode */ }
document.documentElement.lang = current

export const getLang = () => current

export function setLang(lang) {
  current = lang === 'km' ? 'km' : 'en'
  try { localStorage.setItem(STORAGE_KEY, current) } catch { /* ignore */ }
  document.documentElement.lang = current
}

export function t(text, vars) {
  if (text === null || text === undefined) return text
  let out = (current !== 'en' && dictionaries[current]?.[text]) || text
  if (vars) Object.entries(vars).forEach(([k, v]) => { out = out.replaceAll(`{${k}}`, v) })
  return out
}
