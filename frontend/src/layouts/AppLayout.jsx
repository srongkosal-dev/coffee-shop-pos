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

export default function AppLayout() {
  const { user, settings, logout, hasRole } = useAuth()
  const [open, setOpen] = useState(false)
  const location = useLocation()
  const items = NAV.filter((item) => !item.roles || hasRole(...item.roles))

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
          <button className="icon-btn menu-btn" onClick={() => setOpen(!open)} aria-label={t('Open menu')}>☰</button>
          <div className="topbar-title">{t(NAV.find((n) => n.to === location.pathname)?.label || '')}</div>
          <div className="user-box">
            <LanguageSwitch />
            <div className="user-info">
              <div className="user-name">{user.name}</div>
              <div className="user-role">{t(user.role?.display_name)}</div>
            </div>
            <button className="btn btn-light btn-sm" onClick={logout}>{t('Log out')}</button>
          </div>
        </header>
        <main className="content">
          <Outlet />
        </main>
      </div>
    </div>
  )
}
