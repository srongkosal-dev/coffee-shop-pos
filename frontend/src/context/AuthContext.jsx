import { createContext, useCallback, useContext, useEffect, useState } from 'react'
import api, { tokenStore } from '../services/api'
import { setCurrencySymbol, setRielSettings } from '../utils/format'

// Holds the logged-in user and shop settings for the whole app.
const AuthContext = createContext(null)

export function AuthProvider({ children }) {
  const [user, setUser] = useState(null)
  const [settings, setSettings] = useState({})
  const [loading, setLoading] = useState(Boolean(tokenStore.get()))

  const loadSettings = useCallback(async () => {
    const res = await api.get('/settings')
    setSettings(res.data)
    setCurrencySymbol(res.data.currency_symbol)
    setRielSettings(res.data.exchange_rate, res.data.khr_rounding)
  }, [])

  // On page load: if a token is saved, ask the API who we are.
  useEffect(() => {
    if (!tokenStore.get()) return
    api.get('/auth/me')
      .then((res) => { setUser(res.data); return loadSettings() })
      .catch(() => tokenStore.clear())
      .finally(() => setLoading(false))
  }, [loadSettings])

  // The API client fires this event when the token is rejected (401).
  useEffect(() => {
    const onLogout = () => setUser(null)
    window.addEventListener('pos:logout', onLogout)
    return () => window.removeEventListener('pos:logout', onLogout)
  }, [])

  const login = async (email, password) => {
    const res = await api.post('/auth/login', { email, password, device_name: 'pos-web' })
    tokenStore.set(res.token)
    setUser(res.user)
    await loadSettings()
    return res.user
  }

  const logout = async () => {
    try { await api.post('/auth/logout') } catch { /* token may already be invalid */ }
    tokenStore.clear()
    setUser(null)
  }

  const hasRole = (...roles) => roles.includes(user?.role?.name)

  return (
    <AuthContext.Provider value={{ user, settings, loading, login, logout, hasRole, reloadSettings: loadSettings }}>
      {children}
    </AuthContext.Provider>
  )
}

// eslint-disable-next-line react-refresh/only-export-components
export const useAuth = () => useContext(AuthContext)
