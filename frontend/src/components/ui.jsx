// Small reusable UI pieces used by every page.
import { useEffect } from 'react'
import { t } from '../i18n'
import { label } from '../utils/format'

/** Coffee cup with steam (line style), used as the shop logo. */
export function CupLogo({ size = 52, className = '' }) {
  return (
    <svg className={className} width={size} height={size} viewBox="0 0 48 48" fill="none" stroke="currentColor"
      strokeWidth="2.6" strokeLinecap="round" strokeLinejoin="round" aria-hidden="true">
      <path d="M17 4c-2.5 3 2.5 5 0 9M24 3c-2.5 3.5 2.5 5.5 0 10M31 4c-2.5 3 2.5 5 0 9" />
      <path d="M7 19h30v6c0 8.3-6.7 15-15 15S7 33.3 7 25z" />
      <path d="M37 22h2.5a5 5 0 0 1 0 10H36" />
      <path d="M5 44h34" />
    </svg>
  )
}

export function PageHeader({ title, subtitle, icon, children }) {
  return (
    <div className="page-header">
      <div className="page-title">
        {icon && <span className="page-logo">{icon}</span>}
        <div>
          <h1>{t(title)}</h1>
          {subtitle && <p className="muted">{t(subtitle)}</p>}
        </div>
      </div>
      <div className="page-actions">{children}</div>
    </div>
  )
}

export function Spinner({ text = 'Loading…' }) {
  return <div className="spinner-wrap"><span className="spinner" aria-hidden="true" />{t(text)}</div>
}

export function EmptyState({ text = 'Nothing here yet.' }) {
  return <div className="empty">{t(text)}</div>
}

export function ErrorBox({ error }) {
  if (!error) return null
  return <div className="alert alert-error">{t(error.message)}</div>
}

// Coloured pill for statuses like "paid", "occupied", "low stock".
const tone = {
  completed: 'green', paid: 'green', available: 'green', active: 'green', success: 'green', received: 'green',
  pending: 'amber', partial: 'amber', preparing: 'blue', ready: 'teal', ordered: 'blue', on_leave: 'amber',
  cancelled: 'red', unpaid: 'red', occupied: 'red', failed: 'red', void: 'gray', terminated: 'gray', inactive: 'gray',
}
export function Badge({ value, text, color }) {
  return <span className={`badge badge-${color || tone[value] || 'gray'}`}>{text !== undefined ? t(text) : label(value)}</span>
}

export function StatCard({ title, value, hint, accent }) {
  return (
    <div className={`stat-card ${accent ? `stat-${accent}` : ''}`}>
      <div className="stat-title">{t(title)}</div>
      <div className="stat-value">{value}</div>
      {hint && <div className="stat-hint">{hint}</div>}
    </div>
  )
}

export function Modal({ title, onClose, children, footer, wide }) {
  // Close with the Escape key.
  useEffect(() => {
    const onKey = (e) => e.key === 'Escape' && onClose()
    window.addEventListener('keydown', onKey)
    return () => window.removeEventListener('keydown', onKey)
  }, [onClose])

  return (
    <div className="modal-backdrop" onMouseDown={(e) => e.target === e.currentTarget && onClose()}>
      <div className={`modal ${wide ? 'modal-wide' : ''}`} role="dialog" aria-modal="true" aria-label={title}>
        <div className="modal-head">
          <h2>{title}</h2>
          <button className="icon-btn" onClick={onClose} aria-label={t('Close')}>✕</button>
        </div>
        <div className="modal-body">{children}</div>
        {footer && <div className="modal-foot">{footer}</div>}
      </div>
    </div>
  )
}

/** Label + input + validation message. */
export function Field({ label: text, error, children, hint, full }) {
  return (
    <label className={`field ${full ? 'field-full' : ''}`}>
      <span className="field-label">{t(text)}</span>
      {children}
      {hint && !error && <span className="field-hint">{t(hint)}</span>}
      {error && <span className="field-error">{error}</span>}
    </label>
  )
}

export function Pagination({ meta, onPage }) {
  if (!meta || meta.last_page <= 1) return null
  return (
    <div className="pagination">
      <button className="btn btn-light btn-sm" disabled={meta.current_page <= 1} onClick={() => onPage(meta.current_page - 1)}>‹ {t('Prev')}</button>
      <span className="muted">{t('Page {page} of {last} · {total} records', { page: meta.current_page, last: meta.last_page, total: meta.total })}</span>
      <button className="btn btn-light btn-sm" disabled={meta.current_page >= meta.last_page} onClick={() => onPage(meta.current_page + 1)}>{t('Next')} ›</button>
    </div>
  )
}

export function Tabs({ tabs, value, onChange }) {
  return (
    <div className="tabs" role="tablist">
      {tabs.map((tab) => (
        <button key={tab.value} role="tab" aria-selected={value === tab.value}
          className={`tab ${value === tab.value ? 'tab-active' : ''}`} onClick={() => onChange(tab.value)}>
          {t(tab.label)}
        </button>
      ))}
    </div>
  )
}
