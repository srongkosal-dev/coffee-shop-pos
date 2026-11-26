import { useState } from 'react'
import { Badge, EmptyState, ErrorBox, Field, Modal, PageHeader, Pagination, Spinner } from '../components/ui'
import { useToast } from '../context/ToastContext'
import { useApi } from '../hooks/useApi'
import { t } from '../i18n'
import api from '../services/api'
import { dateOnly, dateTime, label, money, qty, today } from '../utils/format'

/** Purchase orders. Stock goes up only when an order is marked received. */
export default function Purchases() {
  const toast = useToast()
  const [filters, setFilters] = useState({ page: 1 })
  const { data, meta, loading, error, reload } = useApi('/purchases', filters)
  const suppliers = useApi('/suppliers', { per_page: 'all', active: 1 })
  const ingredients = useApi('/ingredients', { per_page: 'all' })
  const [form, setForm] = useState(null) // { id?, supplier_id, purchase_date, notes, items: [] }
  const [viewing, setViewing] = useState(null)
  const [formError, setFormError] = useState(null)
  const [busy, setBusy] = useState(false)

  const total = (form?.items || []).reduce((s, i) => s + Number(i.quantity || 0) * Number(i.unit_cost || 0), 0)
  const ingredientById = Object.fromEntries((ingredients.data || []).map((i) => [String(i.id), i]))

  const openNew = () => { setFormError(null); setForm({ supplier_id: '', purchase_date: today(), notes: '', items: [{ ingredient_id: '', quantity: '', unit_cost: '' }] }) }
  const openEdit = (p) => {
    setFormError(null)
    setViewing(null)
    setForm({ id: p.id, supplier_id: p.supplier.id, purchase_date: p.purchase_date, notes: p.notes || '',
      items: p.items.map((i) => ({ ingredient_id: i.ingredient_id, quantity: i.quantity, unit_cost: i.unit_cost })) })
  }
  const setItem = (idx, key, value) => setForm({ ...form, items: form.items.map((it, j) => (j === idx ? { ...it, [key]: value } : it)) })

  const save = async (e) => {
    e.preventDefault()
    setBusy(true)
    setFormError(null)
    const body = { supplier_id: form.supplier_id, purchase_date: form.purchase_date, notes: form.notes || null,
      items: form.items.filter((i) => i.ingredient_id).map((i) => ({ ingredient_id: Number(i.ingredient_id), quantity: Number(i.quantity), unit_cost: Number(i.unit_cost) })) }
    try {
      await (form.id ? api.put(`/purchases/${form.id}`, body) : api.post('/purchases', body))
      toast.success(t('Purchase saved. Mark it received when the goods arrive.'))
      setForm(null)
      reload()
    } catch (err) {
      setFormError(err)
    } finally {
      setBusy(false)
    }
  }

  const act = async (p, action) => {
    const msg = action === 'receive' ? 'Mark as received? Stock will be increased and average costs updated.' : 'Cancel this purchase order?'
    if (!window.confirm(msg)) return
    try {
      const res = await api.post(`/purchases/${p.id}/${action}`)
      toast.success(action === 'receive' ? 'Goods received and added to stock.' : 'Purchase cancelled.')
      setViewing(res.data)
      reload()
      ingredients.reload()
    } catch (err) {
      toast.error(t(err.message))
    }
  }

  const view = async (p) => {
    try { setViewing((await api.get(`/purchases/${p.id}`)).data) } catch (err) { toast.error(t(err.message)) }
  }

  return (
    <div>
      <PageHeader title="Purchases" subtitle="Order ingredients from suppliers and receive them into stock">
        <button className="btn btn-primary" onClick={openNew}>+ {t('New purchase')}</button>
      </PageHeader>

      <div className="filters card">
        <label className="filter"><span className="field-label">{t('Status')}</span>
          <select value={filters.status || ''} onChange={(e) => setFilters({ ...filters, status: e.target.value, page: 1 })}>
            <option value="">{t('All')}</option><option value="ordered">{t('Ordered')}</option><option value="received">{t('Received')}</option><option value="cancelled">{t('Cancelled')}</option>
          </select></label>
        <label className="filter"><span className="field-label">{t('Supplier')}</span>
          <select value={filters.supplier_id || ''} onChange={(e) => setFilters({ ...filters, supplier_id: e.target.value, page: 1 })}>
            <option value="">{t('All')}</option>{(suppliers.data || []).map((s) => <option key={s.id} value={s.id}>{s.name}</option>)}
          </select></label>
        <label className="filter"><span className="field-label">{t('From')}</span><input type="date" value={filters.date_from || ''} onChange={(e) => setFilters({ ...filters, date_from: e.target.value, page: 1 })} /></label>
        <label className="filter"><span className="field-label">{t('To')}</span><input type="date" value={filters.date_to || ''} onChange={(e) => setFilters({ ...filters, date_to: e.target.value, page: 1 })} /></label>
      </div>

      <ErrorBox error={error} />
      <div className="card table-card">
        {loading && !data ? <Spinner /> : !data?.length ? <EmptyState text="No purchases yet." /> : (
          <div className="table-wrap">
            <table className="table">
              <thead><tr><th>{t('Number')}</th><th>{t('Supplier')}</th><th>{t('Date')}</th><th>{t('Status')}</th><th className="num">{t('Total')}</th><th className="num">{t('Actions')}</th></tr></thead>
              <tbody>
                {data.map((p) => (
                  <tr key={p.id}>
                    <td data-label="Number" className="cell-strong">{p.purchase_number}</td>
                    <td data-label="Supplier">{p.supplier?.name}</td>
                    <td data-label="Date">{dateOnly(p.purchase_date)}</td>
                    <td data-label="Status"><Badge value={p.status} /></td>
                    <td data-label="Total" className="num">{money(p.total_amount)}</td>
                    <td data-label="Actions" className="num actions">
                      <button className="btn btn-light btn-sm" onClick={() => view(p)}>{t('View')}</button>
                      {p.status === 'ordered' && <button className="btn btn-success btn-sm" onClick={() => act(p, 'receive')}>{t('Receive')}</button>}
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        )}
        <Pagination meta={meta} onPage={(page) => setFilters({ ...filters, page })} />
      </div>

      {form && (
        <Modal title={form.id ? 'Edit purchase' : 'New purchase'} onClose={() => setForm(null)} wide
          footer={<><span className="spacer" /><strong style={{ marginRight: 12 }}>Total {money(total)}</strong>
            <button className="btn btn-light" onClick={() => setForm(null)}>{t('Cancel')}</button>
            <button className="btn btn-primary" type="submit" form="purchase-form" disabled={busy}>{busy ? 'Saving…' : 'Save purchase'}</button></>}>
          <form id="purchase-form" onSubmit={save}>
            {formError && <div className="alert alert-error">{formError.message}</div>}
            <div className="form-grid mb">
              <Field label="Supplier *" error={formError?.errors?.supplier_id?.[0]}>
                <select required value={form.supplier_id} onChange={(e) => setForm({ ...form, supplier_id: e.target.value })}>
                  <option value="">— Select —</option>{(suppliers.data || []).map((s) => <option key={s.id} value={s.id}>{s.name}</option>)}
                </select>
              </Field>
              <Field label="Purchase date *"><input type="date" required value={form.purchase_date} onChange={(e) => setForm({ ...form, purchase_date: e.target.value })} /></Field>
              <Field label="Notes" full><input value={form.notes} onChange={(e) => setForm({ ...form, notes: e.target.value })} /></Field>
            </div>
            <h3 className="mb">{t('Items')}</h3>
            {form.items.map((item, idx) => {
              const ing = ingredientById[String(item.ingredient_id)]
              return (
                <div key={idx} className="row mb">
                  <select style={{ flex: 2 }} value={item.ingredient_id} onChange={(e) => setItem(idx, 'ingredient_id', e.target.value)} aria-label="Ingredient">
                    <option value="">— Ingredient —</option>{(ingredients.data || []).map((i) => <option key={i.id} value={i.id}>{i.name} ({i.unit})</option>)}
                  </select>
                  <input style={{ flex: 1 }} type="number" min="0.001" step="0.001" placeholder={`Qty ${ing ? `(${ing.unit})` : ''}`} value={item.quantity} onChange={(e) => setItem(idx, 'quantity', e.target.value)} aria-label="Quantity" />
                  <input style={{ flex: 1 }} type="number" min="0" step="0.0001" placeholder="Cost / unit" value={item.unit_cost} onChange={(e) => setItem(idx, 'unit_cost', e.target.value)} aria-label="Unit cost" />
                  <span style={{ width: 90, textAlign: 'right' }}>{money(Number(item.quantity || 0) * Number(item.unit_cost || 0))}</span>
                  <button type="button" className="icon-btn" aria-label="Remove item" onClick={() => setForm({ ...form, items: form.items.filter((_, j) => j !== idx) })}>✕</button>
                </div>
              )
            })}
            {Object.entries(formError?.errors || {}).filter(([k]) => k.startsWith('items')).map(([k, v]) => <div key={k} className="field-error">{v[0]}</div>)}
            <button type="button" className="btn btn-light" onClick={() => setForm({ ...form, items: [...form.items, { ingredient_id: '', quantity: '', unit_cost: '' }] })}>+ {t('Add item')}</button>
            <p className="muted mt">Tip: cost per unit is in the ingredient's unit, e.g. 1 kg of beans for $20 entered in grams = 1000 g at $0.02.</p>
          </form>
        </Modal>
      )}

      {viewing && (
        <Modal title={`Purchase ${viewing.purchase_number}`} onClose={() => setViewing(null)} wide
          footer={<>
            {viewing.status === 'ordered' && <button className="btn btn-danger-ghost" onClick={() => act(viewing, 'cancel')}>{t('Cancel order')}</button>}
            <span className="spacer" />
            {viewing.status === 'ordered' && <button className="btn btn-light" onClick={() => openEdit(viewing)}>{t('Edit')}</button>}
            {viewing.status === 'ordered' && <button className="btn btn-success" onClick={() => act(viewing, 'receive')}>{t('Mark received')}</button>}
          </>}>
          <div className="detail-grid">
            <div><span>{t('Supplier')}</span>{viewing.supplier?.name}</div>
            <div><span>{t('Date')}</span>{dateOnly(viewing.purchase_date)}</div>
            <div><span>{t('Status')}</span><Badge value={viewing.status} /></div>
            <div><span>{t('Created by')}</span>{viewing.created_by}</div>
            <div><span>{t('Received')}</span>{viewing.received_at ? `${dateTime(viewing.received_at)} by ${viewing.received_by}` : '—'}</div>
            <div><span>{t('Notes')}</span>{viewing.notes || '—'}</div>
          </div>
          <table className="table">
            <thead><tr><th>{t('Ingredient')}</th><th className="num">{t('Quantity')}</th><th className="num">{t('Cost / unit')}</th><th className="num">{t('Line total')}</th></tr></thead>
            <tbody>
              {viewing.items.map((i) => (
                <tr key={i.id}><td data-label="Ingredient">{i.ingredient_name}</td><td data-label="Quantity" className="num">{qty(i.quantity, i.unit)}</td>
                  <td data-label="Cost / unit" className="num">${Number(i.unit_cost).toFixed(4)}</td><td data-label="Line total" className="num">{money(i.line_total)}</td></tr>
              ))}
            </tbody>
          </table>
          <div className="total-row grand-total"><span>{t('Total')}</span><span>{money(viewing.total_amount)}</span></div>
          <p className="muted">{label(viewing.status) === 'Received' ? 'This purchase has been added to stock.' : ''}</p>
        </Modal>
      )}
    </div>
  )
}
