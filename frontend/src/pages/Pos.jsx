import { useMemo, useState } from 'react'
import ReceiptModal from '../components/Receipt'
import { EmptyState, ErrorBox, Field, Modal, Spinner } from '../components/ui'
import { useToast } from '../context/ToastContext'
import { useApi } from '../hooks/useApi'
import api from '../services/api'
import { money } from '../utils/format'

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
  const [cart, setCart] = useState([]) // [{ product, quantity }]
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

  const subtotal = round2(cart.reduce((sum, line) => sum + line.product.price * line.quantity, 0))
  const discountValue = Number(discount.value || 0)
  const discountAmount = Math.min(subtotal, round2(discount.type === 'percent' ? subtotal * Math.min(discountValue, 100) / 100 : discountValue))
  const total = round2(subtotal - discountAmount)
  const freeTables = (tables.data || []).filter((t) => t.status === 'available')

  const add = (product) => setCart((c) => {
    const found = c.find((l) => l.product.id === product.id)
    return found ? c.map((l) => (l === found ? { ...l, quantity: l.quantity + 1 } : l)) : [...c, { product, quantity: 1 }]
  })
  const changeQty = (id, delta) => setCart((c) => c
    .map((l) => (l.product.id === id ? { ...l, quantity: l.quantity + delta } : l))
    .filter((l) => l.quantity > 0))
  const removeLine = (id) => setCart((c) => c.filter((l) => l.product.id !== id))
  const clear = () => { setCart([]); setDiscount({ type: 'amount', value: '' }); setNotes(''); setTableId('') }

  const canCheckout = cart.length > 0 && (orderType === 'takeaway' || tableId)

  const onSaved = (sale) => {
    setPaying(false)
    clear()
    tables.reload()
    setReceipt(sale)
    toast.success(`Order ${sale.invoice_number} saved.`)
  }

  if (products.loading && !products.data) return <Spinner />

  return (
    <div className="pos">
      <section>
        <div className="pos-toolbar">
          <input type="search" placeholder="Search products…" value={search} onChange={(e) => setSearch(e.target.value)} aria-label="Search products" />
        </div>
        <div className="chips">
          <button className={`chip ${!categoryId ? 'active' : ''}`} onClick={() => setCategoryId('')}>All</button>
          {(categories.data || []).map((c) => (
            <button key={c.id} className={`chip ${String(categoryId) === String(c.id) ? 'active' : ''}`} onClick={() => setCategoryId(c.id)}>{c.name}</button>
          ))}
        </div>
        <ErrorBox error={products.error} />
        {visible.length === 0 ? <EmptyState text="No products match." /> : (
          <div className="product-grid">
            {visible.map((p) => (
              <button key={p.id} className="product-card" onClick={() => add(p)} aria-label={`Add ${p.name}`}>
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
          <h3>Current order</h3>
          {cart.length > 0 && <button className="btn btn-danger-ghost btn-sm" onClick={clear}>Clear</button>}
        </div>

        <div className="card-pad" style={{ display: 'grid', gap: 10, borderBottom: '1px solid var(--border)' }}>
          <div className="segmented">
            <button className={orderType === 'takeaway' ? 'active' : ''} onClick={() => { setOrderType('takeaway'); setTableId('') }}>🥡 Takeaway</button>
            <button className={orderType === 'dine_in' ? 'active' : ''} onClick={() => setOrderType('dine_in')}>🪑 Dine-in</button>
          </div>
          {orderType === 'dine_in' && (
            <select value={tableId} onChange={(e) => setTableId(e.target.value)} aria-label="Dining table">
              <option value="">— Choose a free table —</option>
              {freeTables.map((t) => <option key={t.id} value={t.id}>Table {t.table_number} ({t.capacity} seats)</option>)}
            </select>
          )}
          {orderType === 'dine_in' && freeTables.length === 0 && <div className="alert alert-warn" style={{ margin: 0 }}>All tables are occupied.</div>}
        </div>

        <div className="cart-items">
          {cart.length === 0 ? <EmptyState text="Tap a product to add it." /> : cart.map((line) => (
            <div key={line.product.id} className="cart-item">
              <div>
                <div className="cart-item-name">{line.product.name}</div>
                <div className="muted" style={{ fontSize: '.8rem' }}>{money(line.product.price)} each</div>
              </div>
              <div className="qty-box">
                <button onClick={() => changeQty(line.product.id, -1)} aria-label="Less">−</button>
                <span>{line.quantity}</span>
                <button onClick={() => changeQty(line.product.id, 1)} aria-label="More">+</button>
              </div>
              <div style={{ textAlign: 'right' }}>
                <div className="cell-strong">{money(line.product.price * line.quantity)}</div>
                <button className="btn btn-danger-ghost btn-sm" style={{ border: 'none', padding: '2px 0' }} onClick={() => removeLine(line.product.id)}>Remove</button>
              </div>
            </div>
          ))}
        </div>

        <div className="cart-totals">
          <div className="row" style={{ marginBottom: 8 }}>
            <select style={{ width: 90 }} value={discount.type} onChange={(e) => setDiscount({ ...discount, type: e.target.value })} aria-label="Discount type">
              <option value="amount">$ off</option>
              <option value="percent">% off</option>
            </select>
            <input style={{ flex: 1, width: 'auto' }} type="number" min="0" step="0.01" placeholder="Discount" value={discount.value}
              onChange={(e) => setDiscount({ ...discount, value: e.target.value })} aria-label="Discount value" />
          </div>
          <input placeholder="Order note (e.g. less sugar)" value={notes} onChange={(e) => setNotes(e.target.value)} style={{ marginBottom: 8 }} />
          <div className="total-row"><span>Subtotal</span><span>{money(subtotal)}</span></div>
          <div className="total-row"><span>Discount</span><span>-{money(discountAmount)}</span></div>
          <div className="total-row grand-total"><span>Total</span><span>{money(total)}</span></div>
          <button className="btn btn-primary btn-lg btn-block mt" disabled={!canCheckout} onClick={() => setPaying(true)}>
            {orderType === 'dine_in' && !tableId && cart.length ? 'Choose a table first' : `Checkout ${money(total)}`}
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
            items: cart.map((l) => ({ product_id: l.product.id, quantity: l.quantity })),
            discount_type: discount.type,
            discount_value: discountValue,
            notes: notes || null,
          }}
          onClose={() => setPaying(false)}
          onSaved={onSaved}
        />
      )}
      {receipt && <ReceiptModal sale={receipt} onClose={() => setReceipt(null)} />}
    </div>
  )
}

/** Split payments: add as many cash / QR / card lines as needed. */
function PaymentModal({ total, methods, order, onClose, onSaved }) {
  const toast = useToast()
  const [lines, setLines] = useState([])
  const paid = round2(lines.reduce((s, l) => s + l.amount, 0))
  const remaining = round2(total - paid)
  const [methodId, setMethodId] = useState(methods[0]?.id || '')
  const [amount, setAmount] = useState(String(total.toFixed(2)))
  const [received, setReceived] = useState('')
  const [reference, setReference] = useState('')
  const [saving, setSaving] = useState(false)
  const [error, setError] = useState(null)

  const method = methods.find((m) => String(m.id) === String(methodId))
  const isCash = method?.code === 'cash'
  const amountNum = round2(amount)
  const change = isCash && received ? round2(Number(received) - amountNum) : 0

  const addLine = () => {
    if (!amountNum || amountNum <= 0) return toast.error('Enter an amount.')
    if (amountNum > remaining + 0.001) return toast.error(`The amount is more than the remaining ${money(remaining)}.`)
    if (isCash && received && Number(received) < amountNum) return toast.error('Cash received is less than the amount.')
    const next = [...lines, {
      payment_method_id: method.id, name: method.name, amount: amountNum,
      amount_received: isCash ? round2(received || amountNum) : null,
      reference: !isCash ? reference || null : null,
    }]
    setLines(next)
    const left = round2(total - next.reduce((s, l) => s + l.amount, 0))
    setAmount(left > 0 ? left.toFixed(2) : '')
    setReceived('')
    setReference('')
  }

  const submit = async (complete) => {
    setSaving(true)
    setError(null)
    try {
      const res = await api.post('/sales', { ...order, complete, payments: lines.map(({ name: _label, ...p }) => p) })
      onSaved(res.data)
    } catch (err) {
      setError(err)
      toast.error(err.message)
    } finally {
      setSaving(false)
    }
  }

  const quickCash = [...new Set([Math.ceil(amountNum), 5, 10, 20, 50].filter((v) => v >= amountNum))].slice(0, 4)

  return (
    <Modal title="Payment" onClose={onClose} wide
      footer={<>
        <button className="btn btn-light" onClick={onClose}>Back</button>
        <button className="btn btn-light" disabled={saving} onClick={() => submit(false)}
          title="Save the order to the queue; payments added so far are recorded">
          {remaining > 0 ? 'Save order, pay later' : 'Pay & send to queue'}
        </button>
        <button className="btn btn-success" disabled={saving || remaining > 0} onClick={() => submit(true)}>
          {saving ? 'Saving…' : 'Pay & complete'}
        </button>
      </>}>
      {error && <div className="alert alert-error">{error.message}{error.errors?.stock && <ul>{error.errors.stock.map((s) => <li key={s}>{s}</li>)}</ul>}</div>}
      <div className="grid grid-2">
        <div>
          <div className="muted">Total to pay</div>
          <div className="big-number">{money(total)}</div>
          <div className="row mt"><span className="muted">Paid</span><strong>{money(paid)}</strong><span className="spacer" />
            <span className="muted">Remaining</span><strong className={remaining > 0 ? 'text-red' : 'text-green'}>{money(remaining)}</strong></div>
          <div className="mt">
            {lines.length === 0 ? <p className="muted">No payments added yet. You can split the bill across several methods.</p> : lines.map((l, i) => (
              <div key={i} className="pay-line">
                <span>{l.name}{l.reference ? ` · ${l.reference}` : ''}{l.amount_received > l.amount ? ` · change ${money(l.amount_received - l.amount)}` : ''}</span>
                <span className="row"><strong>{money(l.amount)}</strong>
                  <button className="icon-btn" aria-label="Remove payment" onClick={() => setLines(lines.filter((_, j) => j !== i))}>✕</button></span>
              </div>
            ))}
          </div>
        </div>

        <div style={{ display: 'grid', gap: 12, alignContent: 'start' }}>
          <div className="pay-methods">
            {methods.map((m) => (
              <button key={m.id} className={`chip ${String(methodId) === String(m.id) ? 'active' : ''}`} onClick={() => setMethodId(m.id)}>
                {m.code === 'cash' ? '💵' : m.code === 'qr' ? '📱' : '💳'} {m.name}
              </button>
            ))}
          </div>
          <Field label="Amount for this payment">
            <input type="number" min="0" step="0.01" value={amount} onChange={(e) => setAmount(e.target.value)} disabled={remaining <= 0} />
          </Field>
          {isCash ? (
            <>
              <Field label="Cash received from customer" hint={change > 0 ? `Change to give: ${money(change)}` : 'Leave empty if exact'}>
                <input type="number" min="0" step="0.01" value={received} onChange={(e) => setReceived(e.target.value)} disabled={remaining <= 0} />
              </Field>
              <div className="quick-cash">{quickCash.map((v) => <button key={v} className="btn btn-light btn-sm" onClick={() => setReceived(String(v))}>{money(v)}</button>)}</div>
            </>
          ) : (
            <Field label="Transaction reference" hint="Optional. No real bank gateway is connected; confirm the payment on your QR / card terminal.">
              <input value={reference} onChange={(e) => setReference(e.target.value)} disabled={remaining <= 0} />
            </Field>
          )}
          <button className="btn btn-accent" onClick={addLine} disabled={remaining <= 0}>+ Add payment</button>
        </div>
      </div>
    </Modal>
  )
}
