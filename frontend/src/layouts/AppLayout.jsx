import { useState } from 'react'
import { NavLink, Outlet, useLocation } from 'react-router-dom'
import { useAuth } from '../context/AuthContext'
import { LanguageSwitch } from '../context/LanguageContext'
import { t } from '../i18n'

// Sidebar menu. "roles" = who can see the item.
const MANAGE = ['admin', 'manager']
const NAV = [
  { section: 'Operations' },
  { to: '/', label: 'Dashboard', icon: '▦', roles: MANAGE, end: true },
  { to: '/pos', label: 'POS', icon: '☕', roles: ['admin', 'manager', 'cashier'] },
  { to: '/sales', label: 'Sales History', icon: '🧾', roles: ['admin', 'manager', 'cashier'] },
  { section: 'Menu', roles: MANAGE },
  { to: '/products', label: 'Products', icon: '🥤', roles: MANAGE },
  { to: '/options', label: 'Product Options', icon: '🍬', roles: MANAGE },
  { to: '/categories', label: 'Categories', icon: '🗂', roles: MANAGE },
  { to: '/tables', label: 'Dining Tables', icon: '🪑', roles: MANAGE },
  { section: 'Stock', roles: MANAGE },
  { to: '/ingredients', label: 'Ingredients', icon: '🫘', roles: MANAGE },
  { to: '/recipes', label: 'Recipes', icon: '📋', roles: MANAGE },
  { to: '/inventory', label: 'Inventory', icon: '📦', roles: MANAGE },
  { to: '/suppliers', label: 'Suppliers', icon: '🚚', roles: MANAGE },
  { to: '/purchases', label: 'Purchases', icon: '🛒', roles: MANAGE },
  { section: 'Finance', roles: MANAGE },
  { to: '/expenses', label: 'Expenses', icon: '💸', roles: MANAGE },
  { to: '/reports', label: 'Reports', icon: '📈', roles: MANAGE },
  { section: 'People', roles: MANAGE },
  { to: '/employees', label: 'Employees', icon: '👥', roles: MANAGE },
  { to: '/users', label: 'User Management', icon: '🔐', roles: ['admin'] },
  { to: '/settings', label: 'Settings', icon: '⚙', roles: ['admin'] },
]

/** "Sok Dara" → "SD" for the round avatar in the top bar. */
const initials = (name = '') =>
  name.replace(/\(.*?\)/g, '').trim().split(/\s+/).slice(0, 2).map((w) => w[0]?.toUpperCase() || '').join('') || '?'

export default function AppLayout() {
  const { user, settings, logout, hasRole } = useAuth()
  const [open, setOpen] = useState(false)
  const location = useLocation()
  const items = NAV.filter((item) => !item.roles || hasRole(...item.roles))
  const page = NAV.find((n) => n.to && n.to === location.pathname)

  return (
    <div className={`layout ${open ? 'nav-open' : ''}`}>
      <aside className="sidebar">
        <div className="brand">
          <span className="brand-mark">☕</span>
          <div>
            <div className="brand-name">{settings.shop_name || 'Coffee Shop'}</div>
            <div className="brand-sub">{t('Point of Sale')}</div>
          </div>
        </div>
        <nav onClick={() => setOpen(false)}>
          {items.map((item, i) => item.section
            ? <div key={`s${i}`} className="nav-section">{t(item.section)}</div>
            : (
              <NavLink key={item.to} to={item.to} end={item.end} className={({ isActive }) => `nav-link ${isActive ? 'active' : ''}`}>
                <span className="nav-icon" aria-hidden="true">{item.icon}</span>{t(item.label)}
              </NavLink>
            ))}
        </nav>
      </aside>
      <div className="backdrop" onClick={() => setOpen(false)} />

      <div className="main">
        <header className="topbar">
          <button className="tb-btn menu-btn" onClick={() => setOpen(!open)} aria-label={t('Open menu')}>☰</button>
          {page && (
            <div className="topbar-title">
              <span className="tb-page-icon" aria-hidden="true">{page.icon}</span>
              <span>{t(page.label)}</span>
            </div>
          )}
          <span className="tb-spacer" />
          <div className="tb-date" title={t('Today')}>
            <span aria-hidden="true">📅</span>
            {new Date().toLocaleDateString(undefined, { weekday: 'short', day: 'numeric', month: 'short' })}
          </div>
          <div className="tb-lang"><LanguageSwitch /></div>
          <div className="tb-user">
            <span className="tb-avatar" aria-hidden="true">{initials(user.name)}</span>
            <div className="user-info">
              <div className="user-name">{user.name}</div>
              <div className="user-role">{t(user.role?.display_name)}</div>
            </div>
          </div>
          <button className="tb-btn tb-logout" onClick={logout} title={t('Log out')}>
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2"
              strokeLinecap="round" strokeLinejoin="round" aria-hidden="true">
              <path d="M15 17l5-5-5-5M20 12H9" /><path d="M10 3H5a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h5" />
            </svg>
            <span className="tb-logout-text">{t('Log out')}</span>
          </button>
        </header>
        <main className="content">
          <Outlet />
        </main>
      </div>
    </div>
  )
}
