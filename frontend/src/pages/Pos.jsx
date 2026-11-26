import { useMemo, useState } from 'react'
import ReceiptModal from '../components/Receipt'
import { EmptyState, ErrorBox, Field, Modal, Spinner } from '../components/ui'
import { useToast } from '../context/ToastContext'
import { useApi } from '../hooks/useApi'
import api from '../services/api'
import { t } from '../i18n'
import { changeMixed, getRate, money, optionsText, riel, toKhr } from '../utils/format'

const round2 = (n) => Math.round((Number(n) + Number.EPSILON) * 100) / 100

/**
 * Cashier screen: pick products → cart → order type/table → discount → pay.
 * Every price shown here comes from the API; the server recalculates
 * everything again when the order is saved.
 */
export default function Pos() {
  const toast = useToast()
  const categories = useApi('/categories', { active: 1 })
  const products = useApi('/products', { available: 1, per_page: 'all' })
  const tables = useApi('/dining-tables', { active: 1 })
  const methods = useApi('/payment-methods')

  const [categoryId, setCategoryId] = useState('')
  const [search, setSearch] = useState('')
  // [{ key, product, quantity, options: [{id, name, group, price}], unitPrice, summary }]
  const [cart, setCart] = useState([])
  const [choosing, setChoosing] = useState(null) // product whose options popup is open
  const [orderType, setOrderType] = useState('takeaway')
  const [tableId, setTableId] = useState('')
  const [discount, setDiscount] = useState({ type: 'amount', value: '' })
  const [notes, setNotes] = useState('')
  const [paying, setPaying] = useState(false)
  const [receipt, setReceipt] = useState(null)

  const visible = useMemo(() => (products.data || []).filter((p) =>
    (!categoryId || String(p.category_id) === String(categoryId)) &&
    (!search || p.name.toLowerCase().includes(search.toLowerCase()))
  ), [products.data, categoryId, search])

  const subtotal = round2(cart.reduce((sum, line) => sum + line.unitPrice * line.quantity, 0))
  const discountValue = Number(discount.value || 0)
  const discountAmount = Math.min(subtotal, round2(discount.type === 'percent' ? subtotal * Math.min(discountValue, 100) / 100 : discountValue))
  const total = round2(subtotal - discountAmount)
  const freeTables = (tables.data || []).filter((tb) => tb.status === 'available')

  // A drink with options opens the popup first; anything else goes straight in.
  const tapProduct = (product) => (product.modifier_groups?.length ? setChoosing(product) : addLine(product, [], 1))

  // Same product + same options = same line (quantity goes up); different sugar = new line.
  const addLine = (product, options, quantity) => setCart((c) => {
    const key = `${product.id}:${options.map((o) => o.id).sort((a, b) => a - b).join(',')}`
    const found = c.find((l) => l.key === key)
    if (found) return c.map((l) => (l === found ? { ...l, quantity: l.quantity + quantity } : l))
    const unitPrice = round2(product.price + options.reduce((s, o) => s + o.price, 0))
    const summary = options.map((o) => (/^\d/.test(o.name) ? `${o.group.split(' ')[0]} ${o.name}` : o.name)).join(', ')
    return [...c, { key, product, quantity, options, unitPrice, summary }]
  })
  const changeQty = (key, delta) => setCart((c) => c
    .map((l) => (l.key === key ? { ...l, quantity: l.quantity + delta } : l))
    .filter((l) => l.quantity > 0))
  const removeLine = (key) => setCart((c) => c.filter((l) => l.key !== key))
  const clear = () => { setCart([]); setDiscount({ type: 'amount', value: '' }); setNotes(''); setTableId('') }

  const canCheckout = cart.length > 0 && (orderType === 'takeaway' || tableId)

  const onSaved = (sale) => {
    setPaying(false)
    clear()
    tables.reload()
    setReceipt(sale)
    toast.success(t('Order {invoice} saved.', { invoice: sale.invoice_number }))
  }

  if (products.loading && !products.data) return <Spinner />

  return (
    <div className="pos">
      <section>
        <div className="pos-toolbar">
          <input type="search" placeholder={t('Search products…')} value={search} onChange={(e) => setSearch(e.target.value)} aria-label={t('Search products…')} />
        </div>
        <div className="chips">
          <button className={`chip ${!categoryId ? 'active' : ''}`} onClick={() => setCategoryId('')}>{t('All')}</button>
          {(categories.data || []).map((c) => (
            <button key={c.id} className={`chip ${String(categoryId) === String(c.id) ? 'active' : ''}`} onClick={() => setCategoryId(c.id)}>{t(c.name)}</button>
          ))}
        </div>
        <ErrorBox error={products.error} />
        {visible.length === 0 ? <EmptyState text="No products match." /> : (
          <div className="product-grid">
            {visible.map((p) => (
              <button key={p.id} className="product-card" onClick={() => tapProduct(p)} aria-label={t('Add {name}', { name: p.name })}>
                <div className="product-img">{p.image_url ? <img src={p.image_url} alt="" /> : '☕'}</div>
                <div className="product-info">
                  <div className="product-name">{p.name}</div>
                  <div className="product-price">{money(p.price)}</div>
                </div>
              </button>
            ))}
          </div>
        )}
      </section>

      <aside className="card cart">
        <div className="card-head">
          <h3>{t('Current order')}</h3>
          {cart.length > 0 && <button className="btn btn-danger-ghost btn-sm" onClick={clear}>{t('Clear')}</button>}
        </div>

        <div className="card-pad" style={{ display: 'grid', gap: 10, borderBottom: '1px solid var(--border)' }}>
          <div className="segmented">
            <button className={orderType === 'takeaway' ? 'active' : ''} onClick={() => { setOrderType('takeaway'); setTableId('') }}>🥡 {t('Takeaway')}</button>
            <button className={orderType === 'dine_in' ? 'active' : ''} onClick={() => setOrderType('dine_in')}>🪑 {t('Dine-in')}</button>
          </div>
          {orderType === 'dine_in' && (
            <select value={tableId} onChange={(e) => setTableId(e.target.value)} aria-label={t('Dining table')}>
              <option value="">— {t('Choose a free table')} —</option>
              {freeTables.map((tb) => <option key={tb.id} value={tb.id}>{t('Table {number} ({seats} seats)', { number: tb.table_number, seats: tb.capacity })}</option>)}
            </select>
          )}
          {orderType === 'dine_in' && freeTables.length === 0 && <div className="alert alert-warn" style={{ margin: 0 }}>{t('All tables are occupied.')}</div>}
        </div>

        <div className="cart-items">
          {cart.length === 0 ? <EmptyState text="Tap a product to add it." /> : cart.map((line) => (
            <div key={line.key} className="cart-item">
              <div>
                <div className="cart-item-name">{line.product.name}</div>
                {line.summary && <div className="cart-options">{optionsText(line.summary)}</div>}
                <div className="muted" style={{ fontSize: '.8rem' }}>{t('{price} each', { price: money(line.unitPrice) })}</div>
              </div>
              <div className="qty-box">
                <button onClick={() => changeQty(line.key, -1)} aria-label={t('Less')}>−</button>
                <span>{line.quantity}</span>
                <button onClick={() => changeQty(line.key, 1)} aria-label={t('More')}>+</button>
              </div>
              <div style={{ textAlign: 'right' }}>
                <div className="cell-strong">{money(line.unitPrice * line.quantity)}</div>
                <button className="btn btn-danger-ghost btn-sm" style={{ border: 'none', padding: '2px 0' }} onClick={() => removeLine(line.key)}>{t('Remove')}</button>
              </div>
            </div>
          ))}
        </div>

        <div className="cart-totals">
          <div className="row" style={{ marginBottom: 8 }}>
            <select style={{ width: 90 }} value={discount.type} onChange={(e) => setDiscount({ ...discount, type: e.target.value })} aria-label={t('Discount type')}>
              <option value="amount">{t('$ off')}</option>
              <option value="percent">{t('% off')}</option>
            </select>
            <input style={{ flex: 1, width: 'auto' }} type="number" min="0" step="0.01" placeholder={t('Discount')} value={discount.value}
              onChange={(e) => setDiscount({ ...discount, value: e.target.value })} aria-label={t('Discount')} />
          </div>
          <input placeholder={t('Order note (e.g. less sugar)')} value={notes} onChange={(e) => setNotes(e.target.value)} style={{ marginBottom: 8 }} />
          <div className="total-row"><span>{t('Subtotal')}</span><span>{money(subtotal)}</span></div>
          <div className="total-row"><span>{t('Discount')}</span><span>-{money(discountAmount)}</span></div>
          <div className="total-row grand-total"><span>{t('Total')}</span><span>{money(total)}</span></div>
          <div className="total-row khr-line"><span>{t('In riel')}</span><span>{riel(toKhr(total))}</span></div>
          <button className="btn btn-primary btn-lg btn-block mt" disabled={!canCheckout} onClick={() => setPaying(true)}>
            {orderType === 'dine_in' && !tableId && cart.length ? t('Choose a table first') : t('Checkout {amount}', { amount: money(total) })}
          </button>
        </div>
      </aside>

      {paying && (
        <PaymentModal
          total={total}
          methods={methods.data || []}
          order={{
            order_type: orderType,
            dining_table_id: orderType === 'dine_in' ? Number(tableId) : null,
            items: cart.map((l) => ({ product_id: l.product.id, quantity: l.quantity, option_ids: l.options.map((o) => o.id) })),
            discount_type: discount.type,
            discount_value: discountValue,
            notes: notes || null,
          }}
          onClose={() => setPaying(false)}
          onSaved={onSaved}
        />
      )}
      {receipt && <ReceiptModal sale={receipt} onClose={() => setReceipt(null)} />}
      {choosing && (
        <OptionsModal product={choosing} onClose={() => setChoosing(null)}
          onAdd={(options, quantity) => { addLine(choosing, options, quantity); setChoosing(null) }} />
      )}
    </div>
  )
}

/**
 * The question the seller asks at the counter: "How much sugar? Ice? Size?"
 * Single-choice groups start on their default (Sugar 100%, Normal ice, Medium).
 */
function OptionsModal({ product, onClose, onAdd }) {
  const groups = product.modifier_groups
  const [picked, setPicked] = useState(() => Object.fromEntries(groups.map((g) => [
    g.id, g.selection_type === 'single' ? g.options.filter((o) => o.is_default).map((o) => o.id).slice(0, 1) : [],
  ])))
  const [quantity, setQuantity] = useState(1)

  const toggle = (group, optionId) => setPicked((p) => {
    const current = p[group.id] || []
    if (group.selection_type === 'single') return { ...p, [group.id]: [optionId] }
    return { ...p, [group.id]: current.includes(optionId) ? current.filter((id) => id !== optionId) : [...current, optionId] }
  })

  const chosen = groups.flatMap((g) => g.options.filter((o) => (picked[g.id] || []).includes(o.id))
    .map((o) => ({ id: o.id, name: o.name, group: g.name, price: o.price_adjustment })))
  const missing = groups.filter((g) => g.is_required && !(picked[g.id] || []).length)
  const unitPrice = round2(product.price + chosen.reduce((s, o) => s + o.price, 0))

  return (
    <Modal title={product.name} onClose={onClose}
      footer={<>
        <div className="qty-box" style={{ marginRight: 'auto' }}>
          <button onClick={() => setQuantity(Math.max(1, quantity - 1))} aria-label={t('Less')}>−</button>
          <span>{quantity}</span>
          <button onClick={() => setQuantity(quantity + 1)} aria-label={t('More')}>+</button>
        </div>
        <button className="btn btn-light" onClick={onClose}>{t('Cancel')}</button>
        <button className="btn btn-primary" disabled={missing.length > 0} onClick={() => onAdd(chosen, quantity)}>
          {t('Add {count} · {amount}', { count: quantity, amount: money(unitPrice * quantity) })}
        </button>
      </>}>
      {groups.map((g) => (
        <div key={g.id} className="option-group">
          <div className="option-group-head">
            <strong>{t(g.name)}</strong>
            <span className="muted">{t(g.selection_type === 'multiple' ? 'Choose any' : g.is_required ? 'Required' : 'Choose one')}</span>
          </div>
          <div className="option-chips">
            {g.options.map((o) => {
              const on = (picked[g.id] || []).includes(o.id)
              return (
                <button key={o.id} className={`chip ${on ? 'active' : ''}`} aria-pressed={on} onClick={() => toggle(g, o.id)}>
                  {t(o.name)}{o.price_adjustment ? ` ${o.price_adjustment > 0 ? '+' : '−'}${money(Math.abs(o.price_adjustment))}` : ''}
                </button>
              )
            })}
          </div>
        </div>
      ))}
    </Modal>
  )
}


/**
 * Split payments in dollars or riel: add as many cash / QR / card lines as needed.
 * Riel amounts are rounded to the nearest 100; paying the whole riel balance
 * settles the bill exactly (the server applies the same rule).
 */
function PaymentModal({ total, methods, order, onClose, onSaved }) {
  const toast = useToast()
  const rate = getRate()
  const [lines, setLines] = useState([]) // each line keeps its USD value in `usd`
  const paid = round2(lines.reduce((s, l) => s + l.usd, 0))
  const remaining = round2(total - paid)
  const remainingKhr = toKhr(remaining, rate)
  const [methodId, setMethodId] = useState(methods[0]?.id || '')
  const [currency, setCurrency] = useState('USD')
  const [amount, setAmount] = useState(String(total.toFixed(2)))
  const [received, setReceived] = useState('')
  const [reference, setReference] = useState('')
  const [saving, setSaving] = useState(false)
  const [error, setError] = useState(null)

  const method = methods.find((m) => String(m.id) === String(methodId))
  const isCash = method?.code === 'cash'
  const isKhr = currency === 'KHR'
  const amountNum = isKhr ? Math.round(Number(amount || 0)) : round2(amount)
  const change = isCash && received ? (isKhr ? Math.round(Number(received) - amountNum) : round2(Number(received) - amountNum)) : 0
  const fmt = (v) => (isKhr ? riel(v) : money(v))

  // Switching currency refills the amount with what is still owed in that currency.
  const switchCurrency = (c) => {
    setCurrency(c)
    setReceived('')
    setAmount(remaining > 0 ? (c === 'KHR' ? String(remainingKhr) : remaining.toFixed(2)) : '')
  }

  const addLine = () => {
    const max = isKhr ? remainingKhr : remaining
    if (!amountNum || amountNum <= 0) return toast.error(t('Enter an amount.'))
    if (amountNum > max + 0.001) return toast.error(t('The amount is more than the remaining {amount}.', { amount: fmt(max) }))
    if (isCash && received && Number(received) < amountNum) return toast.error(t('Cash received is less than the amount.'))
    const usd = isKhr ? (amountNum >= remainingKhr ? remaining : Math.min(remaining, round2(amountNum / rate))) : amountNum
    const next = [...lines, {
      payment_method_id: method.id, name: method.name, currency, amount: amountNum, usd,
      amount_received: isCash ? (isKhr ? Math.round(Number(received || amountNum)) : round2(received || amountNum)) : null,
      reference: !isCash ? reference || null : null,
    }]
    setLines(next)
    const left = round2(total - next.reduce((s, l) => s + l.usd, 0))
    setAmount(left > 0 ? (isKhr ? String(toKhr(left, rate)) : left.toFixed(2)) : '')
    setReceived('')
    setReference('')
  }

  const submit = async (complete) => {
    setSaving(true)
    setError(null)
    try {
      const payments = lines.map((l) => ({
        payment_method_id: l.payment_method_id, currency: l.currency, amount: l.amount,
        amount_received: l.amount_received, reference: l.reference,
      }))
      const res = await api.post('/sales', { ...order, complete, payments })
      onSaved(res.data)
    } catch (err) {
      setError(err)
      toast.error(t(err.message))
    } finally {
      setSaving(false)
    }
  }

  const quickCash = isKhr
    ? [...new Set([amountNum, 10000, 20000, 50000, 100000].filter((v) => v >= amountNum))].slice(0, 5)
    : [...new Set([Math.ceil(amountNum), 5, 10, 20, 50].filter((v) => v >= amountNum))].slice(0, 4)

  return (
    <Modal title={t('Payment')} onClose={onClose} wide
      footer={<>
        <button className="btn btn-light" onClick={onClose}>{t('Back')}</button>
        <button className="btn btn-light" disabled={saving} onClick={() => submit(false)}
          title={t('Save the order to the queue; payments added so far are recorded')}>
          {remaining > 0 ? t('Save order, pay later') : t('Pay & send to queue')}
        </button>
        <button className="btn btn-success" disabled={saving || remaining > 0} onClick={() => submit(true)}>
          {saving ? t('Saving…') : t('Pay & complete')}
        </button>
      </>}>
      {error && <div className="alert alert-error">{t(error.message)}{error.errors?.stock && <ul>{error.errors.stock.map((s) => <li key={s}>{s}</li>)}</ul>}</div>}
      <div className="grid grid-2">
        <div>
          <div className="muted">{t('Total to pay')}</div>
          <div className="big-number">{money(total)}</div>
          <div className="khr-line">{riel(toKhr(total, rate))} <span className="muted">· {t('rate')} {rate.toLocaleString('en-US')} ៛ = $1</span></div>
          <div className="row mt"><span className="muted">{t('Paid')}</span><strong>{money(paid)}</strong><span className="spacer" />
            <span className="muted">{t('Remaining')}</span>
            <strong className={remaining > 0 ? 'text-red' : 'text-green'}>{money(remaining)}{remaining > 0 && ` · ${riel(remainingKhr)}`}</strong></div>
          <div className="mt">
            {lines.length === 0 ? <p className="muted">{t('No payments added yet. Split the bill across dollars, riel, QR and card as needed.')}</p> : lines.map((l, i) => (
              <div key={i} className="pay-line">
                <span>{t(l.name)} ({l.currency === 'KHR' ? '៛' : '$'}){l.reference ? ` · ${l.reference}` : ''}
                  {l.amount_received > l.amount ? ` · ${t('change')} ${l.currency === 'KHR' ? riel(l.amount_received - l.amount) : money(l.amount_received - l.amount)}` : ''}</span>
                <span className="row"><strong>{l.currency === 'KHR' ? riel(l.amount) : money(l.amount)}</strong>
                  <button className="icon-btn" aria-label={t('Remove payment')} onClick={() => setLines(lines.filter((_, j) => j !== i))}>✕</button></span>
              </div>
            ))}
          </div>
        </div>

        <div style={{ display: 'grid', gap: 12, alignContent: 'start' }}>
          <div className="pay-methods">
            {methods.map((m) => (
              <button key={m.id} className={`chip ${String(methodId) === String(m.id) ? 'active' : ''}`} onClick={() => setMethodId(m.id)}>
                {m.code === 'cash' ? '💵' : m.code === 'qr' ? '📱' : '💳'} {t(m.name)}
              </button>
            ))}
          </div>
          <div className="segmented">
            <button className={!isKhr ? 'active' : ''} onClick={() => switchCurrency('USD')}>$ {t('Dollar')}</button>
            <button className={isKhr ? 'active' : ''} onClick={() => switchCurrency('KHR')}>៛ {t('Riel')}</button>
          </div>
          <Field label={`${t('Amount for this payment')} (${t(isKhr ? 'riel' : 'dollars')})`}>
            <input type="number" min="0" step={isKhr ? '100' : '0.01'} value={amount} onChange={(e) => setAmount(e.target.value)} disabled={remaining <= 0} />
          </Field>
          {isCash ? (
            <>
              <Field label={`${t('Cash received')} (${t(isKhr ? 'riel' : 'dollars')})`}
                hint={change > 0 ? `${t('Change to give')}: ${fmt(change)}${!isKhr ? ` (${t('or')} ${changeMixed(change, rate)})` : ''}` : t('Leave empty if exact')}>
                <input type="number" min="0" step={isKhr ? '100' : '0.01'} value={received} onChange={(e) => setReceived(e.target.value)} disabled={remaining <= 0} />
              </Field>
              <div className="quick-cash">{quickCash.map((v) => <button key={v} className="btn btn-light btn-sm" onClick={() => setReceived(String(v))}>{fmt(v)}</button>)}</div>
            </>
          ) : (
            <Field label="Transaction reference" hint="Optional. No real bank gateway is connected; confirm the payment on your QR / card terminal.">
              <input value={reference} onChange={(e) => setReference(e.target.value)} disabled={remaining <= 0} />
            </Field>
          )}
          <button className="btn btn-accent" onClick={addLine} disabled={remaining <= 0}>+ {t('Add payment')}</button>
        </div>
      </div>
    </Modal>
  )
}
