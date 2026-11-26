import { useState } from 'react'
import { useNavigate } from 'react-router-dom'
import { Field } from '../components/ui'
import { useAuth } from '../context/AuthContext'
import { LanguageSwitch } from '../context/LanguageContext'
import { t } from '../i18n'

export default function Login() {
  const { login } = useAuth()
  const navigate = useNavigate()
  const [form, setForm] = useState({ email: '', password: '' })
  const [error, setError] = useState(null)
  const [busy, setBusy] = useState(false)
  const [showPassword, setShowPassword] = useState(false)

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

  return (
    <div className="login-page">
      <section className="login-hero">
        <div className="login-cup" aria-hidden="true">☕</div>
        <div>
          <h1>{t('Coffee Shop Point of Sale')}</h1>
          <p>{t('Take dine-in and takeaway orders, track every bean and drop of milk, and see your daily profit at a glance.')}</p>
        </div>
        <p className="muted" style={{ color: 'var(--beige)' }}>{t('Walk-in customers · Dine-in & Takeaway')}</p>
      </section>

      <section className="login-form-wrap">
        <form className="login-card" onSubmit={submit}>
          <div className="row">
            <div className="spacer">
              <h2 style={{ fontSize: '1.5rem' }}>{t('Welcome back')}</h2>
              <p className="muted">{t('Sign in with your staff account.')}</p>
            </div>
            <LanguageSwitch />
          </div>
          {error && <div className="alert alert-error">{t(error.message)}</div>}
          <Field label="Email" error={error?.errors?.email?.[0]}>
            <input type="email" autoComplete="username" required autoFocus value={form.email}
              onChange={(e) => setForm({ ...form, email: e.target.value })} />
          </Field>
          <Field label="Password" error={error?.errors?.password?.[0]}>
            <span className="row" style={{ flexWrap: 'nowrap' }}>
              <input type={showPassword ? 'text' : 'password'} autoComplete="current-password" required value={form.password}
                onChange={(e) => setForm({ ...form, password: e.target.value })} />
              <button type="button" className="btn btn-light btn-sm" onClick={() => setShowPassword(!showPassword)}
                aria-label={showPassword ? t('Hide password') : t('Show password')}>{showPassword ? t('Hide') : t('Show')}</button>
            </span>
          </Field>
          <button className="btn btn-primary btn-lg" disabled={busy}>{busy ? t('Signing in…') : t('Sign in')}</button>

          {import.meta.env.DEV && (
            <div className="demo-box">
              <strong>{t('Development accounts')}</strong> ({t('passwords are in HOSTING_LOGINS.txt, not "password"')}):<br />
              admin@coffeepos.test · manager@coffeepos.test · cashier@coffeepos.test<br />
              {t('Forgot a password? Run')} <code>php artisan pos:reset-password admin@coffeepos.test</code> {t('in the backend folder.')}
            </div>
          )}
        </form>
      </section>
    </div>
  )
}
