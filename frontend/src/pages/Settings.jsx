import { useState } from 'react'
import { EmptyState, Field, PageHeader, Pagination, Spinner } from '../components/ui'
import { useAuth } from '../context/AuthContext'
import { useToast } from '../context/ToastContext'
import { useApi } from '../hooks/useApi'
import { t } from '../i18n'
import api from '../services/api'
import { dateTime } from '../utils/format'

/** Shop details printed on receipts + the audit log (admin only). */
export default function Settings() {
  const toast = useToast()
  const { settings, reloadSettings } = useAuth()
  // null = not edited yet → show the saved settings (they may still be loading).
  const [edited, setForm] = useState(null)
  const form = edited ?? settings
  const [error, setError] = useState(null)
  const [saving, setSaving] = useState(false)
  const [logPage, setLogPage] = useState(1)
  const logs = useApi('/audit-logs', { page: logPage })

  const save = async (e) => {
    e.preventDefault()
    setSaving(true)
    setError(null)
    try {
      await api.put('/settings', form)
      await reloadSettings()
      toast.success(t('Settings saved.'))
      logs.reload()
    } catch (err) {
      setError(err)
    } finally {
      setSaving(false)
    }
  }

  const f = (key) => ({ value: form[key] || '', onChange: (e) => setForm({ ...form, [key]: e.target.value }) })

  return (
    <div>
      <PageHeader title="Settings" subtitle="Shop details for receipts, and the audit log of important changes" />

      <form className="card card-pad mb form-grid" onSubmit={save}>
        <Field label="Shop name *" error={error?.errors?.shop_name?.[0]}><input required {...f('shop_name')} /></Field>
        <Field label="Currency symbol *" error={error?.errors?.currency_symbol?.[0]}><input required maxLength={5} {...f('currency_symbol')} /></Field>
        <Field label="Address"><input {...f('shop_address')} /></Field>
        <Field label="Phone"><input {...f('shop_phone')} /></Field>
        <Field label="Exchange rate (riel per $1) *" error={error?.errors?.exchange_rate?.[0]} hint="Used for new sales; old sales keep their own rate.">
          <input type="number" min="1" step="1" required {...f('exchange_rate')} />
        </Field>
        <Field label="Round riel to the nearest" error={error?.errors?.khr_rounding?.[0]}>
          <select {...f('khr_rounding')}>
            {[100, 500, 1000, 50, 1].map((v) => <option key={v} value={v}>{v.toLocaleString('en-US')} ៛</option>)}
          </select>
        </Field>
        <Field label="Receipt footer" full><input {...f('receipt_footer')} /></Field>
        <div className="field-full row"><span className="spacer" /><button className="btn btn-primary" disabled={saving}>{saving ? 'Saving…' : 'Save settings'}</button></div>
      </form>

      <div className="card table-card">
        <div className="card-head"><h3>{t('Audit log')}</h3><button className="btn btn-light btn-sm" onClick={logs.reload}>↻ {t('Refresh')}</button></div>
        {logs.loading && !logs.data ? <Spinner /> : !logs.data?.length ? <EmptyState text="No changes logged yet." /> : (
          <div className="table-wrap">
            <table className="table">
              <thead><tr><th>{t('When')}</th><th>{t('User')}</th><th>{t('Action')}</th><th>{t('Record')}</th><th>{t('Changes')}</th></tr></thead>
              <tbody>
                {logs.data.map((l) => (
                  <tr key={l.id}>
                    <td data-label="When">{dateTime(l.created_at)}</td>
                    <td data-label="User">{l.user || 'System'}</td>
                    <td data-label="Action">{l.action}</td>
                    <td data-label="Record">{l.type}{l.record_id ? ` #${l.record_id}` : ''}</td>
                    <td data-label="Changes" style={{ fontSize: '.8rem', maxWidth: 420 }}>
                      {l.new_values ? Object.entries(l.new_values).slice(0, 4).map(([k, v]) => (
                        <div key={k}><span className="muted">{k}:</span> {l.old_values?.[k] !== undefined ? `${fmt(l.old_values[k])} → ` : ''}{fmt(v)}</div>
                      )) : '—'}
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        )}
        <Pagination meta={logs.extra} onPage={setLogPage} />
      </div>
    </div>
  )
}

const fmt = (v) => (v === null || v === undefined ? '—' : typeof v === 'object' ? JSON.stringify(v) : String(v))
