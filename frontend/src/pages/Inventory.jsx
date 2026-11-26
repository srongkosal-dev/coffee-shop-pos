import { useState } from 'react'
import { Badge, EmptyState, ErrorBox, Field, Modal, PageHeader, Pagination, Spinner, StatCard } from '../components/ui'
import { useToast } from '../context/ToastContext'
import { useApi } from '../hooks/useApi'
import { t } from '../i18n'
import api from '../services/api'
import { dateTime, label, money, qty } from '../utils/format'

/** Current stock levels, adjustments and the full stock movement history. */
export default function Inventory() {
  const toast = useToast()
  const ingredients = useApi('/ingredients', { per_page: 'all' })
  const [filters, setFilters] = useState({ page: 1 })
  const movements = useApi('/stock-movements', filters)
  const [adjusting, setAdjusting] = useState(null) // { ingredient, direction, quantity, unit_cost, note }
  const [error, setError] = useState(null)

  const list = ingredients.data || []
  const low = list.filter((i) => i.is_low_stock)
  const value = list.reduce((s, i) => s + i.stock_value, 0)

  const submit = async (e) => {
    e.preventDefault()
    setError(null)
    const sign = adjusting.direction === 'remove' ? -1 : 1
    try {
      await api.post(`/ingredients/${adjusting.ingredient.id}/adjust`, {
        quantity: sign * Number(adjusting.quantity),
        unit_cost: adjusting.direction === 'add' && adjusting.unit_cost !== '' ? Number(adjusting.unit_cost) : null,
        note: adjusting.note,
      })
      toast.success(t('Stock adjusted.'))
      setAdjusting(null)
      ingredients.reload()
      movements.reload()
    } catch (err) {
      setError(err)
    }
  }

  return (
    <div>
      <PageHeader title="Inventory" subtitle="Stock levels, adjustments and movement history" />

      <div className="grid grid-3 mb">
        <StatCard title="Ingredients" value={list.length} />
        <StatCard title="Low-stock items" value={<span className={low.length ? 'text-red' : 'text-green'}>{low.length}</span>} accent={low.length ? 'red' : 'green'} />
        <StatCard title="Stock value (avg cost)" value={money(value)} accent="brown" />
      </div>

      <div className="card table-card mb">
        <div className="card-head"><h3>{t('Stock levels')}</h3></div>
        {ingredients.loading && !ingredients.data ? <Spinner /> : (
          <div className="table-wrap">
            <table className="table">
              <thead><tr><th>{t('Ingredient')}</th><th className="num">{t('In stock')}</th><th className="num">{t('Minimum')}</th><th>{t('Status')}</th><th className="num">{t('Actions')}</th></tr></thead>
              <tbody>
                {list.map((i) => (
                  <tr key={i.id}>
                    <td data-label="Ingredient" className="cell-strong">{i.name}</td>
                    <td data-label="In stock" className="num">{qty(i.current_stock, i.unit)}</td>
                    <td data-label="Minimum" className="num">{qty(i.minimum_stock, i.unit)}</td>
                    <td data-label="Status">{i.is_low_stock ? <Badge value="unpaid" text="Low stock" /> : <Badge value="paid" text="OK" />}</td>
                    <td data-label="Actions" className="num actions">
                      <button className="btn btn-light btn-sm" onClick={() => setAdjusting({ ingredient: i, direction: 'add', quantity: '', unit_cost: '', note: '' })}>+ {t('Add')}</button>
                      <button className="btn btn-light btn-sm" onClick={() => setAdjusting({ ingredient: i, direction: 'remove', quantity: '', unit_cost: '', note: '' })}>− {t('Remove')}</button>
                      <button className="btn btn-light btn-sm" onClick={() => setFilters({ page: 1, ingredient_id: i.id })}>{t('History')}</button>
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        )}
      </div>

      <div className="card table-card">
        <div className="card-head">
          <h3>{t('Stock movements')}</h3>
          <div className="row">
            <select value={filters.ingredient_id || ''} onChange={(e) => setFilters({ ...filters, ingredient_id: e.target.value, page: 1 })} aria-label="Ingredient filter">
              <option value="">{t('All ingredients')}</option>
              {list.map((i) => <option key={i.id} value={i.id}>{i.name}</option>)}
            </select>
            <select value={filters.type || ''} onChange={(e) => setFilters({ ...filters, type: e.target.value, page: 1 })} aria-label="Type filter">
              <option value="">{t('All types')}</option>
              {['purchase', 'sale', 'sale_reversal', 'adjustment', 'opening'].map((type) => <option key={type} value={type}>{label(type)}</option>)}
            </select>
          </div>
        </div>
        <ErrorBox error={movements.error} />
        {movements.loading && !movements.data ? <Spinner /> : !movements.data?.length ? <EmptyState text="No stock movements." /> : (
          <div className="table-wrap">
            <table className="table">
              <thead><tr><th>{t('Date')}</th><th>{t('Ingredient')}</th><th>{t('Type')}</th><th className="num">{t('Change')}</th><th className="num">{t('Unit cost')}</th><th className="num">{t('Balance')}</th><th>{t('Note')}</th><th>{t('By')}</th></tr></thead>
              <tbody>
                {movements.data.map((m) => (
                  <tr key={m.id}>
                    <td data-label="Date">{dateTime(m.created_at)}</td>
                    <td data-label="Ingredient">{m.ingredient?.name}</td>
                    <td data-label="Type"><Badge value={m.quantity >= 0 ? 'paid' : 'unpaid'} text={label(m.type)} /></td>
                    <td data-label="Change" className={`num ${m.quantity >= 0 ? 'text-green' : 'text-red'}`}>{m.quantity > 0 ? '+' : ''}{qty(m.quantity, m.ingredient?.unit)}</td>
                    <td data-label="Unit cost" className="num">${Number(m.unit_cost).toFixed(4)}</td>
                    <td data-label="Balance" className="num">{qty(m.balance_after, m.ingredient?.unit)}</td>
                    <td data-label="Note">{m.note || '—'}</td>
                    <td data-label="By">{m.user || 'System'}</td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        )}
        <Pagination meta={movements.meta} onPage={(page) => setFilters({ ...filters, page })} />
      </div>

      {adjusting && (
        <Modal title={`${adjusting.direction === 'add' ? 'Add' : 'Remove'} stock — ${adjusting.ingredient.name}`} onClose={() => setAdjusting(null)}
          footer={<><button className="btn btn-light" onClick={() => setAdjusting(null)}>{t('Cancel')}</button>
            <button className="btn btn-primary" type="submit" form="adjust-form">{t('Save adjustment')}</button></>}>
          <form id="adjust-form" className="form-grid" onSubmit={submit}>
            {error && !Object.keys(error.errors || {}).length && <div className="alert alert-error field-full">{error.message}</div>}
            <Field label={`Quantity (${adjusting.ingredient.unit})`} error={error?.errors?.quantity?.[0]}
              hint={`Currently ${qty(adjusting.ingredient.current_stock, adjusting.ingredient.unit)}`}>
              <input type="number" min="0.001" step="0.001" required value={adjusting.quantity} onChange={(e) => setAdjusting({ ...adjusting, quantity: e.target.value })} />
            </Field>
            {adjusting.direction === 'add' && (
              <Field label="Cost per unit (optional)" hint="Leave empty to keep the current average cost">
                <input type="number" min="0" step="0.0001" value={adjusting.unit_cost} onChange={(e) => setAdjusting({ ...adjusting, unit_cost: e.target.value })} />
              </Field>
            )}
            <Field label="Reason *" full error={error?.errors?.note?.[0]}>
              <input required placeholder={adjusting.direction === 'add' ? 'e.g. Stock count correction' : 'e.g. Spilled / expired'} value={adjusting.note}
                onChange={(e) => setAdjusting({ ...adjusting, note: e.target.value })} />
            </Field>
            <p className="muted field-full">{t('For goods bought from a supplier, use Purchases instead so the cost is recorded.')}</p>
          </form>
        </Modal>
      )}
    </div>
  )
}
