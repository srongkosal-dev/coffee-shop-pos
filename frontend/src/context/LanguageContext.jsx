import { createContext, useContext, useState } from 'react'
import { getLang, setLang } from '../i18n'

// Holds the chosen language (English or Khmer) for the whole app.
const LanguageContext = createContext(null)

export function LanguageProvider({ children }) {
  const [lang, setState] = useState(getLang)

  const change = (next) => { setLang(next); setState(next) }

  // key={lang}: switching language redraws every screen in the new language.
  return (
    <LanguageContext.Provider value={{ lang, setLang: change }}>
      <div key={lang} className={lang === 'km' ? 'lang-km' : 'lang-en'}>{children}</div>
    </LanguageContext.Provider>
  )
}

// eslint-disable-next-line react-refresh/only-export-components
export const useLanguage = () => useContext(LanguageContext)

/** The EN | ខ្មែរ switch shown in the top bar and on the login page. */
export function LanguageSwitch() {
  const { lang, setLang: change } = useLanguage()
  return (
    <div className="lang-switch" role="group" aria-label="Language">
      <button className={lang === 'en' ? 'active' : ''} onClick={() => change('en')} aria-pressed={lang === 'en'}>EN</button>
      <button className={lang === 'km' ? 'active' : ''} onClick={() => change('km')} aria-pressed={lang === 'km'}>ខ្មែរ</button>
    </div>
  )
}
