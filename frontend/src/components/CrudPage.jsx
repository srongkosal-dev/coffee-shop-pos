import { useState } from 'react'
import { t } from '../i18n'
import { useApi } from '../hooks/useApi'
import api from '../services/api'
import { useToast } from '../context/ToastContext'
import { EmptyState, ErrorBox, Field, Modal, PageHeader, Pagination, Spinner } from './ui'

/**
 * A complete list + create + edit + delete page, driven by a config.
 * Used for Products, Categories, Tables, Ingredients, Suppliers, Expenses,
 * Employees and Users so they all look and behave the same.
 *
 * props:
 *   title, subtitle, endpoint ('/categories')
 *   columns: [{ key, label, render(row) }]
 *   fields:  [{ name, label, type: text|number|select|checkbox|textarea|date|file|email|password,
 *               options: [{value,label}], required, createOnly, editOnly, hint, step, full }]
 *   filters: [{ name, label, type: search|select|month|date, options }]
 *   emptyForm: {...}           default values for "New"
 *   toForm(row)                 row → form values (for editing)
 *   toPayload(form, isEdit)     form → request body
 *   multipart                   send FormData (file uploads)
 *   paginated                   list endpoint is paginated (default true)
 *   canCreate / canEdit / canDelete
 *   rowActions(row, reload)     extra buttons per row
 *   summary(response)           extra content above the table
 */
export default function CrudPage({
  title, singular, subtitle, endpoint, columns, fields, filters = [], emptyForm = {},
  toForm = (row) => row, toPayload = (form) => form, multipart = false, paginated = true,
  canCreate = true, canEdit = true, canDelete = true, rowActions, summary, deleteLabel = 'Delete', extraParams = {},
}) {
  const toast = useToast()
  const [query, setQuery] = useState({ page: 1 })
  const { data, meta, extra, loading, error, reload } = useApi(endpoint, { ...extraParams, ...query })
  const [editing, setEditing] = useState(null) // null | { row, form }
  const [saving, setSaving] = useState(false)
  const [formError, setFormError] = useState(null)

  const rows = data || []
  const isEdit = Boolean(editing?.row)

  const openNew = () => { setFormError(null); setEditing({ row: null, form: { ...emptyForm } }) }
  const openEdit = (row) => { setFormError(null); setEditing({ row, form: toForm(row) }) }
  const setField = (name, value) => setEditing((e) => ({ ...e, form: { ...e.form, [name]: value } }))

  const save = async (e) => {
    e.preventDefault()
    setSaving(true)
    setFormError(null)
    try {
      let body = toPayload(editing.form, isEdit)
      if (multipart) {
        const fd = new FormData()
        Object.entries(body).forEach(([k, v]) => {
          if (v === undefined || v === null) return
          // Arrays go as key[] entries; an empty array is sent as "" (= clear the list).
          if (Array.isArray(v)) {
            if (v.length === 0) fd.append(k, '')
            v.forEach((item) => fd.append(`${k}[]`, item))
            return
          }
          fd.append(k, typeof v === 'boolean' ? (v ? '1' : '0') : v)
        })
        body = fd
      }
      if (isEdit) {
        // Laravel reads multipart bodies only on POST, so file uploads use POST for updates.
        await (multipart ? api.post(`${endpoint}/${editing.row.id}`, body) : api.put(`${endpoint}/${editing.row.id}`, body))
      } else {
        await api.post(endpoint, body)
      }
      toast.success(t(isEdit ? 'Updated successfully.' : 'Created successfully.'))
      setEditing(null)
      reload()
    } catch (err) {
      setFormError(err)
      if (!Object.keys(err.errors || {}).length) toast.error(t(err.message))
    } finally {
      setSaving(false)
    }
  }

  const remove = async (row) => {
    if (!window.confirm(t('{action} this record? This cannot be undone.', { action: t(deleteLabel) }))) return
    try {
      const res = await api.delete(`${endpoint}/${row.id}`)
      toast.success(t(res?.message || 'Done.'))
      reload()
    } catch (err) {
      toast.error(t(err.message))
    }
  }

  const visibleFields = fields.filter((f) => !(isEdit && f.createOnly) && !(!isEdit && f.editOnly))

  return (
    <div>
      <PageHeader title={title} subtitle={subtitle}>
        {canCreate && <button className="btn btn-primary" onClick={openNew}>+ {t('New')}</button>}
      </PageHeader>

      {filters.length > 0 && (
        <div className="filters card">
          {filters.map((f) => (
            <label key={f.name} className="filter">
              <span className="field-label">{t(f.label)}</span>
              {f.type === 'select' ? (
                <select value={query[f.name] || ''} onChange={(e) => setQuery({ ...query, [f.name]: e.target.value, page: 1 })}>
                  <option value="">{t('All')}</option>
                  {f.options.map((o) => <option key={o.value} value={o.value}>{t(o.label)}</option>)}
                </select>
              ) : (
                <input type={f.type === 'search' ? 'search' : f.type} placeholder={t(f.placeholder || '')}
                  value={query[f.name] || ''} onChange={(e) => setQuery({ ...query, [f.name]: e.target.value, page: 1 })} />
              )}
            </label>
          ))}
        </div>
      )}

      {summary && extra && summary(extra)}
      <ErrorBox error={error} />

      <div className="card table-card">
        {loading && !data ? <Spinner /> : rows.length === 0 ? <EmptyState /> : (
          <div className="table-wrap">
            <table className="table">
              <thead>
                <tr>
                  {columns.map((c) => <th key={c.key} className={c.align === 'right' ? 'num' : ''}>{t(c.label)}</th>)}
                  <th className="num">{t('Actions')}</th>
                </tr>
              </thead>
              <tbody>
                {rows.map((row) => (
                  <tr key={row.id}>
                    {columns.map((c) => (
                      <td key={c.key} data-label={t(c.label)} className={c.align === 'right' ? 'num' : ''}>
                        {c.render ? c.render(row) : row[c.key] ?? '—'}
                      </td>
                    ))}
                    <td className="num actions" data-label={t('Actions')}>
                      {rowActions && rowActions(row, reload)}
                      {canEdit && <button className="btn btn-light btn-sm" onClick={() => openEdit(row)}>{t('Edit')}</button>}
                      {canDelete && <button className="btn btn-danger-ghost btn-sm" onClick={() => remove(row)}>{t(deleteLabel)}</button>}
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        )}
        {paginated && <Pagination meta={meta} onPage={(page) => setQuery({ ...query, page })} />}
      </div>

      {editing && (
        <Modal title={t(isEdit ? 'Edit {name}' : 'New {name}', { name: t(singular || title) })} onClose={() => setEditing(null)}
          footer={<>
            <button className="btn btn-light" type="button" onClick={() => setEditing(null)}>{t('Cancel')}</button>
            <button className="btn btn-primary" type="submit" form="crud-form" disabled={saving}>{saving ? t('Saving…') : t('Save')}</button>
          </>}>
          <form id="crud-form" className="form-grid" onSubmit={save}>
            {formError && !Object.keys(formError.errors || {}).length && <div className="alert alert-error field-full">{t(formError.message)}</div>}
            {visibleFields.map((f) => (
              <Field key={f.name} label={t(f.label) + (f.required ? ' *' : '')} hint={f.hint} full={f.full || f.type === 'textarea'}
                error={formError?.errors?.[f.name]?.[0]}>
                {renderInput(f, editing.form[f.name], (v) => setField(f.name, v), isEdit)}
              </Field>
            ))}
          </form>
        </Modal>
      )}
    </div>
  )
}

function renderInput(f, value, onChange, isEdit) {
  switch (f.type) {
    case 'select':
      return (
        <select value={value ?? ''} onChange={(e) => onChange(e.target.value)} required={f.required}>
          <option value="">— {t('Select')} —</option>
          {(f.options || []).map((o) => <option key={o.value} value={o.value}>{t(o.label)}</option>)}
        </select>
      )
    case 'checkboxes': {
      const list = value || []
      return (
        <span className="option-chips">
          {(f.options || []).map((o) => {
            const on = list.includes(o.value)
            return (
              <button type="button" key={o.value} className={`chip ${on ? 'active' : ''}`} aria-pressed={on}
                onClick={() => onChange(on ? list.filter((v) => v !== o.value) : [...list, o.value])}>{t(o.label)}</button>
            )
          })}
        </span>
      )
    }
    case 'checkbox':
      return <span className="check"><input type="checkbox" checked={Boolean(value)} onChange={(e) => onChange(e.target.checked)} /> {t(f.checkboxLabel || 'Yes')}</span>
    case 'textarea':
      return <textarea rows={3} value={value ?? ''} onChange={(e) => onChange(e.target.value)} />
    case 'file':
      return <input type="file" accept={f.accept} onChange={(e) => onChange(e.target.files[0] || null)} />
    case 'password':
      return <input type="password" autoComplete="new-password" value={value ?? ''} onChange={(e) => onChange(e.target.value)}
        required={f.required && !isEdit} placeholder={isEdit ? t('Leave blank to keep current password') : ''} />
    default:
      return <input type={f.type || 'text'} step={f.step} min={f.min} value={value ?? ''} required={f.required}
        onChange={(e) => onChange(e.target.value)} />
  }
}
