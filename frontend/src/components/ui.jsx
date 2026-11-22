// Small reusable UI pieces used by every page.
import { useEffect } from 'react'
import { label } from '../utils/format'

export function PageHeader({ title, subtitle, children }) {
  return (
    <div className="page-header">
      <div>
        <h1>{title}</h1>
        {subtitle && <p className="muted">{subtitle}</p>}
      </div>
      <div className="page-actions">{children}</div>
    </div>
  )
}

export function Spinner({ text = 'Loading…' }) {
  return <div className="spinner-wrap"><span className="spinner" aria-hidden="true" />{text}</div>
}

export function EmptyState({ text = 'Nothing here yet.' }) {
  return <div className="empty">{text}</div>
}

export function ErrorBox({ error }) {
  if (!error) return null
  return <div className="alert alert-error">{error.message}</div>
}

// Coloured pill for statuses like "paid", "occupied", "low stock".
const tone = {
  completed: 'green', paid: 'green', available: 'green', active: 'green', success: 'green', received: 'green',
  pending: 'amber', partial: 'amber', preparing: 'blue', ready: 'teal', ordered: 'blue', on_leave: 'amber',
  cancelled: 'red', unpaid: 'red', occupied: 'red', failed: 'red', void: 'gray', terminated: 'gray', inactive: 'gray',
}
export function Badge({ value, text, color }) {
  return <span className={`badge badge-${color || tone[value] || 'gray'}`}>{text ?? label(value)}</span>
}

export function StatCard({ title, value, hint, accent }) {
  return (
    <div className={`stat-card ${accent ? `stat-${accent}` : ''}`}>
      <div className="stat-title">{title}</div>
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
          <button className="icon-btn" onClick={onClose} aria-label="Close">✕</button>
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
      <span className="field-label">{text}</span>
      {children}
      {hint && !error && <span className="field-hint">{hint}</span>}
      {error && <span className="field-error">{error}</span>}
    </label>
  )
}

export function Pagination({ meta, onPage }) {
  if (!meta || meta.last_page <= 1) return null
  return (
    <div className="pagination">
      <button className="btn btn-light btn-sm" disabled={meta.current_page <= 1} onClick={() => onPage(meta.current_page - 1)}>‹ Prev</button>
      <span className="muted">Page {meta.current_page} of {meta.last_page} · {meta.total} records</span>
      <button className="btn btn-light btn-sm" disabled={meta.current_page >= meta.last_page} onClick={() => onPage(meta.current_page + 1)}>Next ›</button>
    </div>
  )
}

export function Tabs({ tabs, value, onChange }) {
  return (
    <div className="tabs" role="tablist">
      {tabs.map((t) => (
        <button key={t.value} role="tab" aria-selected={value === t.value}
          className={`tab ${value === t.value ? 'tab-active' : ''}`} onClick={() => onChange(t.value)}>
          {t.label}
        </button>
      ))}
    </div>
  )
}
