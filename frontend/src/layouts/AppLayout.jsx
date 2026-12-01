import { useState } from 'react'
import { NavLink, Outlet, useLocation } from 'react-router-dom'
import { useAuth } from '../context/AuthContext'
import { LanguageSwitch } from '../context/LanguageContext'
import { t } from '../i18n'
import { CupLogo } from '../components/ui'

/* Line icons for the sidebar (24×24, drawn with the text colour). */
const ICONS = {
  home: <><path d="M3 11l9-7 9 7" /><path d="M5 10v10h14V10" /><path d="M10 20v-6h4v6" /></>,
  cup: <><path d="M4 9h13v4a6 6 0 0 1-6 6h-1a6 6 0 0 1-6-6z" /><path d="M17 10h1.5a2.5 2.5 0 0 1 0 5H17" /><path d="M8 3c-1 1.2 1 2 0 3.5M12 3c-1 1.2 1 2 0 3.5" /></>,
  receipt: <><path d="M6 3h12v18l-3-2-3 2-3-2-3 2z" /><path d="M9 8h6M9 12h6M9 16h3" /></>,
  menu: <><path d="M7 3v8M5 3v5a2 2 0 0 0 4 0V3M7 11v10" /><path d="M17 3c-2 0-3 2.5-3 6h3v12" /></>,
  sliders: <><path d="M4 6h10M18 6h2M4 12h4M12 12h8M4 18h12M20 18h0" /><circle cx="16" cy="6" r="2" /><circle cx="10" cy="12" r="2" /><circle cx="18" cy="18" r="2" /></>,
  tag: <><path d="M3 12V4h8l10 10-8 8z" /><circle cx="7.5" cy="8.5" r="1.5" /></>,
  table: <><path d="M3 9h18M5 9v11M19 9v11M8 5h8" /></>,
  bean: <><ellipse cx="12" cy="12" rx="6" ry="9" transform="rotate(30 12 12)" /><path d="M9 6c4 3-1 9 3 12" /></>,
  clipboard: <><rect x="5" y="4" width="14" height="17" rx="2" /><path d="M9 4V3h6v1M9 10h6M9 14h6M9 18h3" /></>,
  box: <><path d="M12 3l8 4.5v9L12 21l-8-4.5v-9z" /><path d="M4 7.5l8 4.5 8-4.5M12 12v9" /></>,
  truck: <><path d="M3 6h11v10H3zM14 9h4l3 3v4h-7" /><circle cx="7" cy="18" r="2" /><circle cx="17" cy="18" r="2" /></>,
  cart: <><path d="M3 4h2l2.5 11h11L21 7H6" /><circle cx="9" cy="19" r="1.5" /><circle cx="17" cy="19" r="1.5" /></>,
  wallet: <><rect x="3" y="6" width="18" height="14" rx="2" /><path d="M3 10h18M16 15h2" /><path d="M6 6l9-3 1 3" /></>,
  chart: <><path d="M5 20V12M10 20V6M15 20v-9M20 20V4" /></>,
  users: <><circle cx="9" cy="8" r="3.5" /><path d="M2.5 20c0-3.6 2.9-6 6.5-6s6.5 2.4 6.5 6" /><path d="M16 4.5a3.5 3.5 0 0 1 0 7M18 14c2 .6 3.5 2.6 3.5 6" /></>,
  lock: <><rect x="5" y="11" width="14" height="10" rx="2" /><path d="M8 11V8a4 4 0 0 1 8 0v3" /></>,
  gear: <><circle cx="12" cy="12" r="3" /><path d="M12 2v3M12 19v3M4.2 4.2l2.1 2.1M17.7 17.7l2.1 2.1M2 12h3M19 12h3M4.2 19.8l2.1-2.1M17.7 6.3l2.1-2.1" /></>,
}
const NavIcon = ({ name }) => (
  <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8"
    strokeLinecap="round" strokeLinejoin="round" aria-hidden="true">{ICONS[name]}</svg>
)

// Sidebar menu. "roles" = who can see the item.
const MANAGE = ['admin', 'manager']
const NAV = [
  { section: 'Operations' },
  { to: '/', label: 'Dashboard', icon: 'home', roles: MANAGE, end: true },
  { to: '/pos', label: 'POS', icon: 'cup', roles: ['admin', 'manager', 'cashier'] },
  { to: '/sales', label: 'Sales History', icon: 'receipt', roles: ['admin', 'manager', 'cashier'] },
  { section: 'Menu', roles: MANAGE },
  { to: '/products', label: 'Products', icon: 'menu', roles: MANAGE },
  { to: '/options', label: 'Product Options', icon: 'sliders', roles: MANAGE },
  { to: '/categories', label: 'Categories', icon: 'tag', roles: MANAGE },
  { to: '/tables', label: 'Dining Tables', icon: 'table', roles: MANAGE },
  { section: 'Stock', roles: MANAGE },
  { to: '/ingredients', label: 'Ingredients', icon: 'bean', roles: MANAGE },
  { to: '/recipes', label: 'Recipes', icon: 'clipboard', roles: MANAGE },
  { to: '/inventory', label: 'Inventory', icon: 'box', roles: MANAGE },
  { to: '/suppliers', label: 'Suppliers', icon: 'truck', roles: MANAGE },
  { to: '/purchases', label: 'Purchases', icon: 'cart', roles: MANAGE },
  { section: 'Finance', roles: MANAGE },
  { to: '/expenses', label: 'Expenses', icon: 'wallet', roles: MANAGE },
  { to: '/reports', label: 'Reports', icon: 'chart', roles: MANAGE },
  { section: 'People', roles: MANAGE },
  { to: '/employees', label: 'Employees', icon: 'users', roles: MANAGE },
  { to: '/users', label: 'User Management', icon: 'lock', roles: ['admin'] },
  { to: '/settings', label: 'Settings', icon: 'gear', roles: ['admin'] },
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
          <span className="brand-mark"><CupLogo size={34} /></span>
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
                <span className="nav-icon" aria-hidden="true"><NavIcon name={item.icon} /></span>{t(item.label)}
              </NavLink>
            ))}
        </nav>
        <div className="sidebar-art" aria-hidden="true" />
      </aside>
      <div className="backdrop" onClick={() => setOpen(false)} />

      <div className="main">
        <header className="topbar">
          <button className="tb-btn menu-btn" onClick={() => setOpen(!open)} aria-label={t('Open menu')}>☰</button>
          {page && (
            <div className="topbar-title">
              <span className="tb-page-icon" aria-hidden="true"><NavIcon name={page.icon} /></span>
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
