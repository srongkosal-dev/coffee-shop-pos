import { useState } from 'react'
import { Badge, EmptyState, ErrorBox, Field, Modal, PageHeader, Spinner } from '../components/ui'
import { useToast } from '../context/ToastContext'
import { useApi } from '../hooks/useApi'
import { t } from '../i18n'
import api from '../services/api'
import { money } from '../utils/format'

const blankOption = { name: '', price_adjustment: '', ingredient_multiplier: '', recipe_multiplier: '', extra_ingredient_id: '', extra_quantity: '', is_default: false, is_active: true }

/**
 * Questions asked at the counter: Sugar level, Ice level, Size, Add-ons.
 * Each answer can change the price and how much stock the drink uses.
 */
export default function ProductOptions() {
  const toast = useToast()
  const { data, loading, error, reload } = useApi('/modifier-groups')
  const products = useApi('/products', { per_page: 'all' })
  const ingredients = useApi('/ingredients', { per_page: 'all' })
  const [form, setForm] = useState(null)
  const [formError, setFormError] = useState(null)
  const [saving, setSaving] = useState(false)

  const ingredientName = (id) => (ingredients.data || []).find((i) => i.id === id)?.name

  const openNew = () => { setFormError(null); setForm({ name: '', selection_type: 'single', is_required: false, scale_ingredient_id: '', sort_order: 0, is_active: true, product_ids: [], options: [{ ...blankOption, is_default: true }] }) }
  const openEdit = (g) => {
    setFormError(null)
    setForm({ ...g, scale_ingredient_id: g.scale_ingredient_id || '', options: g.options.map((o) => ({ ...blankOption, ...o, extra_ingredient_id: o.extra_ingredient_id || '' })) })
  }
  const setOpt = (i, key, value) => setForm((f) => ({
    ...f,
    options: f.options.map((o, j) => {
      if (j === i) return { ...o, [key]: value }
      // Only one default in a single-choice group.
      if (key === 'is_default' && value && f.selection_type === 'single') return { ...o, is_default: false }
      return o
    }),
  }))
  const num = (v) => (v === '' || v === null || v === undefined ? null : Number(v))

  const save = async (e) => {
    e.preventDefault()
    setSaving(true)
    setFormError(null)
    const body = {
      name: form.name, selection_type: form.selection_type, is_required: form.is_required,
      scale_ingredient_id: num(form.scale_ingredient_id), sort_order: Number(form.sort_order || 0), is_active: form.is_active,
      product_ids: form.product_ids,
      options: form.options.filter((o) => o.name).map((o) => ({
        id: o.id || null, name: o.name, price_adjustment: num(o.price_adjustment) ?? 0,
        ingredient_multiplier: num(o.ingredient_multiplier), recipe_multiplier: num(o.recipe_multiplier),
        extra_ingredient_id: num(o.extra_ingredient_id), extra_quantity: num(o.extra_quantity),
        is_default: o.is_default, is_active: o.is_active,
      })),
    }
    try {
      await (form.id ? api.put(`/modifier-groups/${form.id}`, body) : api.post('/modifier-groups', body))
      toast.success(t('Options saved.'))
      setForm(null)
      reload()
    } catch (err) {
      setFormError(err)
    } finally {
      setSaving(false)
    }
  }

  const remove = async (g) => {
    if (!window.confirm(`Delete "${g.name}"? If it was used on sales it will be deactivated instead.`)) return
    try {
      const res = await api.delete(`/modifier-groups/${g.id}`)
      toast.success(res?.message || 'Deleted.')
      reload()
    } catch (err) { toast.error(t(err.message)) }
  }

  return (
    <div>
      <PageHeader title="Product Options" subtitle="Sugar level, ice level, size and add-ons asked at the counter. Options can change the price and the stock used.">
        <button className="btn btn-primary" onClick={openNew}>+ {t('New option group')}</button>
      </PageHeader>
      <ErrorBox error={error} />

      {loading && !data ? <Spinner /> : !data?.length ? <EmptyState text="No option groups yet." /> : (
        <div className="grid grid-2">
          {data.map((g) => (
            <div key={g.id} className="card">
              <div className="card-head">
                <div>
                  <h3>{g.name} {!g.is_active && <Badge value="inactive" text="Inactive" />}</h3>
                  <span className="muted">
                    {g.selection_type === 'single' ? 'Choose one' : 'Choose any'}{g.is_required ? ' · required' : ''}
                    {g.scale_ingredient ? ` · scales ${g.scale_ingredient}` : ''} · {g.product_ids.length} product(s)
                  </span>
                </div>
                <div className="row">
                  <button className="btn btn-light btn-sm" onClick={() => openEdit(g)}>{t('Edit')}</button>
                  <button className="btn btn-danger-ghost btn-sm" onClick={() => remove(g)}>{t('Delete')}</button>
                </div>
              </div>
              <div className="card-pad option-chips">
                {g.options.map((o) => (
                  <span key={o.id} className={`chip ${o.is_default ? 'active' : ''}`} style={{ cursor: 'default', opacity: o.is_active ? 1 : 0.45 }}
                    title={[o.ingredient_multiplier != null && `×${o.ingredient_multiplier} ${g.scale_ingredient || ''}`, o.recipe_multiplier != null && `recipe ×${o.recipe_multiplier}`, o.extra_ingredient_id && `+${o.extra_quantity} ${ingredientName(o.extra_ingredient_id) || ''}`].filter(Boolean).join(' · ')}>
                    {o.name}{o.price_adjustment ? ` ${o.price_adjustment > 0 ? '+' : '−'}${money(Math.abs(o.price_adjustment))}` : ''}
                  </span>
                ))}
              </div>
            </div>
          ))}
        </div>
      )}

      {form && (
        <Modal title={form.id ? `Edit ${form.name}` : 'New option group'} onClose={() => setForm(null)} wide
          footer={<><button className="btn btn-light" onClick={() => setForm(null)}>{t('Cancel')}</button>
            <button className="btn btn-primary" type="submit" form="options-form" disabled={saving}>{saving ? 'Saving…' : 'Save'}</button></>}>
          <form id="options-form" onSubmit={save}>
            {formError && <div className="alert alert-error">{formError.message}</div>}
            <div className="form-grid mb">
              <Field label="Group name *" error={formError?.errors?.name?.[0]}><input required value={form.name} onChange={(e) => setForm({ ...form, name: e.target.value })} placeholder="e.g. Sugar level" /></Field>
              <Field label="Choice type">
                <select value={form.selection_type} onChange={(e) => setForm({ ...form, selection_type: e.target.value })}>
                  <option value="single">{t('Choose one (sugar, ice, size)')}</option>
                  <option value="multiple">{t('Choose any (add-ons)')}</option>
                </select>
              </Field>
              <Field label="Scales this ingredient" hint="e.g. Sugar level → Sugar, Ice level → Ice. Leave empty for size and add-ons.">
                <select value={form.scale_ingredient_id} onChange={(e) => setForm({ ...form, scale_ingredient_id: e.target.value })}>
                  <option value="">— None —</option>
                  {(ingredients.data || []).map((i) => <option key={i.id} value={i.id}>{i.name} ({i.unit})</option>)}
                </select>
              </Field>
              <Field label="Display order"><input type="number" min="0" value={form.sort_order} onChange={(e) => setForm({ ...form, sort_order: e.target.value })} /></Field>
              <span className="check"><input type="checkbox" checked={form.is_required} onChange={(e) => setForm({ ...form, is_required: e.target.checked })} /> Cashier must choose</span>
              <span className="check"><input type="checkbox" checked={form.is_active} onChange={(e) => setForm({ ...form, is_active: e.target.checked })} /> Active</span>
            </div>

            <h3 className="mb">{t('Options')}</h3>
            <div className="table-wrap mb">
              <table className="table">
                <thead><tr><th>{t('Name')}</th><th>Price +/−</th><th title="Multiplies the scaled ingredient: 0.5 = half">Ingredient ×</th><th title="Multiplies the whole recipe: 1.3 = 30% more">Recipe ×</th><th>{t('Extra ingredient')}</th><th>{t('Extra qty')}</th><th>{t('Default')}</th><th></th></tr></thead>
                <tbody>
                  {form.options.map((o, i) => (
                    <tr key={o.id || `new-${i}`}>
                      <td data-label="Name"><input required value={o.name} onChange={(e) => setOpt(i, 'name', e.target.value)} placeholder="50%" /></td>
                      <td data-label="Price"><input type="number" step="0.01" value={o.price_adjustment ?? ''} onChange={(e) => setOpt(i, 'price_adjustment', e.target.value)} placeholder="0" style={{ width: 80 }} /></td>
                      <td data-label="Ingredient ×"><input type="number" step="0.01" min="0" value={o.ingredient_multiplier ?? ''} onChange={(e) => setOpt(i, 'ingredient_multiplier', e.target.value)} disabled={!form.scale_ingredient_id} style={{ width: 80 }} /></td>
                      <td data-label="Recipe ×"><input type="number" step="0.01" min="0.01" value={o.recipe_multiplier ?? ''} onChange={(e) => setOpt(i, 'recipe_multiplier', e.target.value)} style={{ width: 80 }} /></td>
                      <td data-label="Extra ingredient">
                        <select value={o.extra_ingredient_id} onChange={(e) => setOpt(i, 'extra_ingredient_id', e.target.value)}>
                          <option value="">—</option>
                          {(ingredients.data || []).map((x) => <option key={x.id} value={x.id}>{x.name}</option>)}
                        </select>
                      </td>
                      <td data-label="Extra qty"><input type="number" step="0.001" min="0" value={o.extra_quantity ?? ''} onChange={(e) => setOpt(i, 'extra_quantity', e.target.value)} disabled={!o.extra_ingredient_id} style={{ width: 80 }} /></td>
                      <td data-label="Default"><input type="checkbox" checked={Boolean(o.is_default)} onChange={(e) => setOpt(i, 'is_default', e.target.checked)} /></td>
                      <td className="actions"><button type="button" className="icon-btn" aria-label="Remove option" onClick={() => setForm({ ...form, options: form.options.filter((_, j) => j !== i) })}>✕</button></td>
                    </tr>
                  ))}
                </tbody>
              </table>
            </div>
            {formError?.errors?.options && <div className="field-error mb">{formError.errors.options[0]}</div>}
            <button type="button" className="btn btn-light mb" onClick={() => setForm({ ...form, options: [...form.options, { ...blankOption }] })}>+ {t('Add option')}</button>

            <h3 className="mb mt">{t('Ask this for these products')}</h3>
            <div className="option-chips">
              {(products.data || []).map((p) => {
                const on = form.product_ids.includes(p.id)
                return (
                  <button type="button" key={p.id} className={`chip ${on ? 'active' : ''}`} aria-pressed={on}
                    onClick={() => setForm({ ...form, product_ids: on ? form.product_ids.filter((id) => id !== p.id) : [...form.product_ids, p.id] })}>
                    {p.name}
                  </button>
                )
              })}
            </div>
            <p className="muted mt">Example: Sugar 50% → Ingredient × 0.5. Large → Price +0.50 and Recipe × 1.3. Extra shot → Price +0.50, Extra ingredient Coffee Beans, Extra qty 18.</p>
          </form>
        </Modal>
      )}
    </div>
  )
}
