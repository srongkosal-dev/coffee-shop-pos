import { useEffect, useState } from 'react'
import { EmptyState, ErrorBox, PageHeader, Spinner } from '../components/ui'
import { useToast } from '../context/ToastContext'
import { useApi } from '../hooks/useApi'
import { t } from '../i18n'
import api from '../services/api'
import { money, qty } from '../utils/format'

/** Choose a product on the left, edit its ingredients on the right. */
export default function Recipes() {
  const toast = useToast()
  const products = useApi('/products', { per_page: 'all' })
  const ingredients = useApi('/ingredients', { per_page: 'all' })
  const [productId, setProductId] = useState(null)
  const [lines, setLines] = useState([])
  const [loadingRecipe, setLoadingRecipe] = useState(false)
  const [saving, setSaving] = useState(false)
  const [error, setError] = useState(null)

  useEffect(() => {
    if (!productId) return
    setLoadingRecipe(true)
    api.get(`/products/${productId}/recipe`)
      .then((res) => setLines(res.data.recipe.map((r) => ({ ingredient_id: r.ingredient_id, quantity: r.quantity }))))
      .catch((err) => toast.error(t(err.message)))
      .finally(() => setLoadingRecipe(false))
  }, [productId]) // eslint-disable-line react-hooks/exhaustive-deps

  const ingredientById = Object.fromEntries((ingredients.data || []).map((i) => [String(i.id), i]))
  const product = (products.data || []).find((p) => p.id === productId)
  const cost = lines.reduce((sum, l) => sum + Number(l.quantity || 0) * Number(ingredientById[String(l.ingredient_id)]?.average_cost || 0), 0)

  const save = async () => {
    setSaving(true)
    setError(null)
    try {
      await api.put(`/products/${productId}/recipe`, {
        ingredients: lines.filter((l) => l.ingredient_id).map((l) => ({ ingredient_id: Number(l.ingredient_id), quantity: Number(l.quantity) })),
      })
      toast.success(t('Recipe saved.'))
    } catch (err) {
      setError(err)
      toast.error(t(err.message))
    } finally {
      setSaving(false)
    }
  }

  if (products.loading && !products.data) return <Spinner />

  return (
    <div>
      <PageHeader title="Recipes" subtitle="How much of each ingredient one product uses. Completed sales deduct these amounts from stock." />
      <div className="grid grid-side">
        <div className="card">
          <div className="card-head"><h3>{t('Products')}</h3></div>
          <ul className="list-plain" style={{ padding: '4px 0' }}>
            {(products.data || []).map((p) => (
              <li key={p.id} style={{ padding: 0 }}>
                <button className={`nav-link btn-block ${p.id === productId ? 'active' : ''}`}
                  style={{ color: 'var(--text)', background: p.id === productId ? 'var(--beige-soft)' : 'none', border: 'none', borderLeft: '3px solid', borderLeftColor: p.id === productId ? 'var(--mocha)' : 'transparent', cursor: 'pointer', font: 'inherit', textAlign: 'left' }}
                  onClick={() => setProductId(p.id)}>
                  {p.name} <span className="muted" style={{ marginLeft: 'auto' }}>{p.category?.name}</span>
                </button>
              </li>
            ))}
          </ul>
        </div>

        <div className="card">
          {!product ? <EmptyState text="Choose a product to see or edit its recipe." /> : loadingRecipe ? <Spinner /> : (
            <>
              <div className="card-head">
                <div><h3>{product.name}</h3><span className="muted">Selling price {money(product.price)}</span></div>
                <div style={{ textAlign: 'right' }}>
                  <div className="muted">{t('Ingredient cost now')}</div>
                  <strong>{money(cost)}</strong> <span className="muted">· margin {money(product.price - cost)}</span>
                </div>
              </div>
              <div className="card-pad">
                <ErrorBox error={error} />
                {lines.length === 0 && <p className="muted">{t('No ingredients yet. Products without a recipe do not use stock.')}</p>}
                {lines.map((line, i) => {
                  const ing = ingredientById[String(line.ingredient_id)]
                  return (
                    <div key={i} className="row mb">
                      <select style={{ flex: 2 }} value={line.ingredient_id} aria-label="Ingredient"
                        onChange={(e) => setLines(lines.map((l, j) => (j === i ? { ...l, ingredient_id: e.target.value } : l)))}>
                        <option value="">— Ingredient —</option>
                        {(ingredients.data || []).map((x) => <option key={x.id} value={x.id}>{x.name} ({x.unit})</option>)}
                      </select>
                      <input style={{ flex: 1 }} type="number" min="0" step="0.001" value={line.quantity} aria-label="Quantity"
                        onChange={(e) => setLines(lines.map((l, j) => (j === i ? { ...l, quantity: e.target.value } : l)))} />
                      <span className="muted" style={{ width: 120 }}>{ing ? `${ing.unit} · ${qty(ing.current_stock, ing.unit)} in stock` : ''}</span>
                      <button className="icon-btn" aria-label="Remove line" onClick={() => setLines(lines.filter((_, j) => j !== i))}>✕</button>
                    </div>
                  )
                })}
                <div className="row mt">
                  <button className="btn btn-light" onClick={() => setLines([...lines, { ingredient_id: '', quantity: '' }])}>+ {t('Add ingredient')}</button>
                  <span className="spacer" />
                  <button className="btn btn-primary" onClick={save} disabled={saving}>{saving ? 'Saving…' : 'Save recipe'}</button>
                </div>
              </div>
            </>
          )}
        </div>
      </div>
    </div>
  )
}
