import { useState } from "react"
import { useNavigate } from "react-router-dom"
import { useAuth } from "../context/AuthContext"
import { LanguageSwitch } from "../context/LanguageContext"
import { t } from "../i18n"
import "../styles/login.css"

/* Small inline icons (no extra library needed). */
const Icon = {
  user: (
    <>
      <circle cx="12" cy="8" r="4" />
      <path d="M4 21c0-4 3.6-7 8-7s8 3 8 7" />
    </>
  ),
  lock: (
    <>
      <rect x="5" y="11" width="14" height="10" rx="2" />
      <path d="M8 11V8a4 4 0 0 1 8 0v3M12 15v2" />
    </>
  ),
  eye: (
    <>
      <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z" />
      <circle cx="12" cy="12" r="3" />
    </>
  ),
  eyeOff: (
    <>
      <path d="M3 3l18 18" />
      <path d="M10.6 5.1A10.6 10.6 0 0 1 12 5c6.4 0 10 7 10 7a17 17 0 0 1-3.2 4.2M6.6 6.6C3.8 8.4 2 12 2 12s3.6 7 10 7a9.8 9.8 0 0 0 4.4-1" />
    </>
  ),
  login: (
    <>
      <path d="M10 17l5-5-5-5M15 12H3" />
      <path d="M14 3h5a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-5" />
    </>
  ),
  alert: (
    <>
      <circle cx="12" cy="12" r="9" />
      <path d="M12 7v6M12 16.5v.5" />
    </>
  ),
}
const Svg = ({ name, size = 20 }) => (
  <svg
    width={size}
    height={size}
    viewBox="0 0 24 24"
    fill="none"
    stroke="currentColor"
    strokeWidth="1.8"
    strokeLinecap="round"
    strokeLinejoin="round"
    aria-hidden="true">
    {Icon[name]}
  </svg>
)

/** Cup with steam, drawn above the "Coffee Shop" title. */
const CupLogo = () => (
  <svg className="lv-cup" viewBox="0 0 96 80" aria-hidden="true">
    <path
      d="M40 6c-5 6 5 10 0 18M52 2c-5 7 5 11 0 20"
      fill="none"
      stroke="#fff"
      strokeWidth="3.5"
      strokeLinecap="round"
    />
    <path
      d="M16 34h58v8c0 15-12 26-27 26h-4C28 68 16 57 16 42z"
      fill="#4a2717"
      stroke="#fff"
      strokeWidth="3.5"
    />
    <path
      d="M74 40h4a9 9 0 0 1 0 18h-6"
      fill="none"
      stroke="#fff"
      strokeWidth="3.5"
    />
    <path d="M8 74h78" stroke="#fff" strokeWidth="3.5" strokeLinecap="round" />
  </svg>
)

/** Coffee bean shape for the card decorations. */
const Bean = ({ className }) => (
  <svg className={className} viewBox="0 0 40 52" aria-hidden="true">
    <ellipse cx="20" cy="26" rx="17" ry="24" fill="currentColor" />
    <path
      d="M20 4c-8 10 8 20 0 44"
      fill="none"
      stroke="rgba(255,255,255,.55)"
      strokeWidth="3"
      strokeLinecap="round"
    />
  </svg>
)

export default function Login() {
  const { login } = useAuth()
  const navigate = useNavigate()
  const [form, setForm] = useState({ email: "", password: "" })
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
      navigate(user.role?.name === "cashier" ? "/pos" : "/", { replace: true })
    } catch (err) {
      setError(err)
    } finally {
      setBusy(false)
    }
  }

  // Warn when Caps Lock is on while typing the password.
  const checkCaps = (e) =>
    setCapsLock(Boolean(e.getModifierState?.("CapsLock")))

  return (
    <div className="lv-page">
      {/* Café background: photo (if added) + warm light glows */}
      <div className="lv-bg" aria-hidden="true">
        <span className="lv-glow g1" />
        <span className="lv-glow g2" />
        <span className="lv-glow g3" />
        <span className="lv-glow g4" />
        <span className="lv-glow g5" />
      </div>

      <div className="lv-lang">
        <LanguageSwitch />
      </div>

      <main className="lv-center">
        {/* Brand */}
        <header className="lv-brand">
          <CupLogo />
          <div className="lv-title">
            <span className="lv-coffee">Coffee</span>{" "}
            <span className="lv-shop">Shop</span>
          </div>
          <div className="lv-subtitle">
            <span />
            {t("Management System")}
            <span />
          </div>
        </header>

        {/* Card */}
        <form className="lv-card" onSubmit={submit} noValidate>
          <Bean className="lv-bean b1" />
          <Bean className="lv-bean b2" />
          <Bean className="lv-bean b3" />

          <h1>{t("Log In to Your Account")}</h1>
          <p className="lv-sub">
            {t("Access the Coffee Shop Management System")}
          </p>

          {error && (
            <div className="lv-alert" role="alert">
              <Svg name="alert" size={18} />
              <span>{t(error.message)}</span>
            </div>
          )}

          <label
            className={`lv-input ${error?.errors?.email ? "lv-input-error" : ""}`}>
            <Svg name="user" />
            <input
              type="email"
              autoComplete="username"
              required
              autoFocus
              aria-label={t("Email")}
              placeholder={t("Email")}
              value={form.email}
              onChange={(e) => setForm({ ...form, email: e.target.value })}
            />
          </label>
          {error?.errors?.email && (
            <span className="lv-error">{error.errors.email[0]}</span>
          )}

          <label
            className={`lv-input ${error?.errors?.password ? "lv-input-error" : ""}`}>
            <Svg name="lock" />
            <input
              type={showPassword ? "text" : "password"}
              autoComplete="current-password"
              required
              aria-label={t("Password")}
              placeholder={t("Password")}
              value={form.password}
              onChange={(e) => setForm({ ...form, password: e.target.value })}
              onKeyUp={checkCaps}
              onKeyDown={checkCaps}
            />
            <button
              type="button"
              className="lv-eye"
              onClick={() => setShowPassword(!showPassword)}
              aria-label={
                showPassword ? t("Hide password") : t("Show password")
              }
              title={showPassword ? t("Hide password") : t("Show password")}>
              <Svg name={showPassword ? "eye" : "eyeOff"} />
            </button>
          </label>
          {capsLock && <span className="lv-warn">{t("Caps Lock is on")}</span>}
          {error?.errors?.password && (
            <span className="lv-error">{error.errors.password[0]}</span>
          )}

          <button
            className="lv-submit"
            disabled={busy || !form.email || !form.password}>
            {busy ? (
              <span className="lv-spinner" aria-hidden="true" />
            ) : (
              <Svg name="login" />
            )}
            {busy ? t("Signing in…") : t("Log In")}
          </button>

          <div className="lv-divider" aria-hidden="true">
            <span />
            <Bean className="lv-mini" />
            <Bean className="lv-mini r" />
            <span />
          </div>

          <p className="lv-help">
            {t("Forgot your password? Ask your manager or administrator.")}
          </p>

          {import.meta.env.DEV && (
            <details className="lv-dev">
              <summary>{t("Developer info")}</summary>
              <p>
                admin@coffeepos.test · manager@coffeepos.test ·
                cashier@coffeepos.test
              </p>
              <p>{t('passwords are in HOSTING_LOGINS.txt, not "password"')}</p>
            </details>
          )}

          <svg
            className="lv-wave"
            viewBox="0 0 400 80"
            preserveAspectRatio="none"
            aria-hidden="true">
            <path
              d="M0 50 C80 20 140 70 220 45 S340 10 400 30 V80 H0z"
              fill="#e7cfb1"
            />
            <path
              d="M0 62 C90 40 160 80 250 58 S350 35 400 48 V80 H0z"
              fill="#d9b994"
            />
          </svg>
        </form>
      </main>
    </div>
  )
}
