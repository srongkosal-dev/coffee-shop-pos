import { useState } from 'react'
import { useNavigate } from 'react-router-dom'
import { useAuth } from '../context/AuthContext'
import { LanguageSwitch } from '../context/LanguageContext'
import { t } from '../i18n'
import '../styles/login.css'

const YEAR = new Date().getFullYear()

/* Small inline icons (no extra library needed). */
const Icon = {
  mail: <path d="M4 6h16v12H4z M4 7l8 6 8-6" />,
  lock: <><rect x="5" y="11" width="14" height="9" rx="2" /><path d="M8 11V8a4 4 0 0 1 8 0v3" /></>,
  eye: <><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z" /><circle cx="12" cy="12" r="3" /></>,
  eyeOff: <><path d="M3 3l18 18" /><path d="M10.6 5.1A10.6 10.6 0 0 1 12 5c6.4 0 10 7 10 7a17 17 0 0 1-3.2 4.2M6.6 6.6C3.8 8.4 2 12 2 12s3.6 7 10 7a9.8 9.8 0 0 0 4.4-1" /></>,
  alert: <><circle cx="12" cy="12" r="9" /><path d="M12 7v6M12 16.5v.5" /></>,
  bolt: <path d="M13 3L5 14h6l-1 7 8-11h-6z" />,
  box: <><path d="M3 7l9-4 9 4-9 4-9-4z" /><path d="M3 7v10l9 4 9-4V7M12 11v10" /></>,
  chart: <path d="M4 20V10M10 20V4M16 20v-7M22 20H2" />,
}
const Svg = ({ name, size = 18 }) => (
  <svg width={size} height={size} viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8"
    strokeLinecap="round" strokeLinejoin="round" aria-hidden="true">{Icon[name]}</svg>
)

/** The cup logo used on the login page. */
function Logo({ size = 44 }) {
  return (
    <svg width={size} height={size} viewBox="0 0 64 64" aria-hidden="true">
      <rect width="64" height="64" rx="16" fill="#f5ead9" />
      <path d="M16 26h28v10a12 12 0 0 1-12 12h-4a12 12 0 0 1-12-12z" fill="#3b2416" />
      <path d="M44 29h3a5 5 0 0 1 0 10h-3" fill="none" stroke="#3b2416" strokeWidth="3" />
      <path d="M24 14c-2 3 2 5 0 8M32 14c-2 3 2 5 0 8" fill="none" stroke="#8a5a3b" strokeWidth="2.5" strokeLinecap="round" />
    </svg>
  )
}

export default function Login() {
  const { login } = useAuth()
  const navigate = useNavigate()
  const [form, setForm] = useState({ email: '', password: '' })
  const [error, setError] = useState(null)
  const [busy, setBusy] = useState(false)
  const [showPassword, setShowPassword] = useState(false)
  const [capsLock, setCapsLock] = useState(false)

  const submit = async (e) => {
    e.preventDefault()
    setBusy(true)
    setError(null)
    try {
      // Spaces copied by accident around the email or password are removed.
      const user = await login(form.email.trim(), form.password.trim())
      navigate(user.role?.name === 'cashier' ? '/pos' : '/', { replace: true })
    } catch (err) {
      setError(err)
    } finally {
      setBusy(false)
    }
  }

  // Warn when Caps Lock is on while typing the password.
  const checkCaps = (e) => setCapsLock(Boolean(e.getModifierState?.('CapsLock')))

  const features = [
    ['bolt', 'Fast checkout in dollars and riel'],
    ['box', 'Stock deducted automatically from recipes'],
    ['chart', 'Daily, monthly and yearly profit reports'],
  ]

  return (
    <div className="lg-page">
      {/* ---------- Left: brand panel (hidden on small screens) ---------- */}
      <aside className="lg-hero">
        <div className="lg-brand">
          <Logo />
          <span>Coffee Shop POS</span>
        </div>

        <div className="lg-hero-body">
          <h1>{t('Coffee Shop Point of Sale')}</h1>
          <p className="lg-lead">{t('Take dine-in and takeaway orders, track every bean and drop of milk, and see your daily profit at a glance.')}</p>
          <ul className="lg-features">
            {features.map(([icon, text]) => (
              <li key={text}><span className="lg-feature-icon"><Svg name={icon} /></span>{t(text)}</li>
            ))}
          </ul>
        </div>

        <div className="lg-cup" aria-hidden="true">
          <span className="lg-steam" /><span className="lg-steam" /><span className="lg-steam" />
          <Logo size={120} />
        </div>

        <p className="lg-hero-foot">© {YEAR} · {t('Walk-in customers · Dine-in & Takeaway')}</p>
      </aside>

      {/* ---------- Right: sign-in form ---------- */}
      <main className="lg-main">
        <div className="lg-top"><LanguageSwitch /></div>

        <form className="lg-card" onSubmit={submit} noValidate>
          <div className="lg-mobile-brand"><Logo size={40} /><span>Coffee Shop POS</span></div>
          <h2>{t('Welcome back')}</h2>
          <p className="lg-sub">{t('Sign in with your staff account.')}</p>

          {error && (
            <div className="lg-alert" role="alert"><Svg name="alert" /><span>{t(error.message)}</span></div>
          )}

          <label className="lg-field">
            <span className="lg-label">{t('Email')}</span>
            <span className={`lg-input ${error?.errors?.email ? 'lg-input-error' : ''}`}>
              <Svg name="mail" />
              <input type="email" autoComplete="username" required autoFocus placeholder="name@coffeeshop.com"
                value={form.email} onChange={(e) => setForm({ ...form, email: e.target.value })} />
            </span>
            {error?.errors?.email && <span className="lg-error">{error.errors.email[0]}</span>}
          </label>

          <label className="lg-field">
            <span className="lg-label">{t('Password')}</span>
            <span className={`lg-input ${error?.errors?.password ? 'lg-input-error' : ''}`}>
              <Svg name="lock" />
              <input type={showPassword ? 'text' : 'password'} autoComplete="current-password" required
                placeholder={t('Enter your password')} value={form.password}
                onChange={(e) => setForm({ ...form, password: e.target.value })} onKeyUp={checkCaps} onKeyDown={checkCaps} />
              <button type="button" className="lg-eye" onClick={() => setShowPassword(!showPassword)}
                aria-label={showPassword ? t('Hide password') : t('Show password')} title={showPassword ? t('Hide password') : t('Show password')}>
                <Svg name={showPassword ? 'eyeOff' : 'eye'} />
              </button>
            </span>
            {capsLock && <span className="lg-hint-warn">{t('Caps Lock is on')}</span>}
            {error?.errors?.password && <span className="lg-error">{error.errors.password[0]}</span>}
          </label>

          <button className="lg-submit" disabled={busy || !form.email || !form.password}>
            {busy && <span className="lg-spinner" aria-hidden="true" />}
            {busy ? t('Signing in…') : t('Sign in')}
          </button>

          <p className="lg-help">{t('Forgot your password? Ask your manager or administrator.')}</p>

          {import.meta.env.DEV && (
            <details className="lg-dev">
              <summary>{t('Developer info')}</summary>
              <p>admin@coffeepos.test · manager@coffeepos.test · cashier@coffeepos.test</p>
              <p>{t('passwords are in HOSTING_LOGINS.txt, not "password"')}</p>
              <p>{t('Forgot a password? Run')} <code>php artisan pos:reset-password admin@coffeepos.test</code> {t('in the backend folder.')}</p>
            </details>
          )}
        </form>

        <p className="lg-secure"><Svg name="lock" size={14} /> {t('Secure sign-in · your session stays on this device')}</p>
      </main>
    </div>
  )
}
