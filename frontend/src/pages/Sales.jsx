import { useState } from 'react'
import ReceiptModal from '../components/Receipt'
import { Badge, EmptyState, ErrorBox, Field, Modal, PageHeader, Pagination, Spinner, Tabs } from '../components/ui'
import { useAuth } from '../context/AuthContext'
import { useToast } from '../context/ToastContext'
import { useApi } from '../hooks/useApi'
import api from '../services/api'
import { dateTime, label, money, riel } from '../utils/format'

/** Order queue (open orders) + full sales history with filters. */
export default function Sales() {
  const [tab, setTab] = useState('queue')
  const [filters, setFilters] = useState({ page: 1 })
  const params = tab === 'queue' ? { open: 1, per_page: 50 } : filters
  const { data, meta, loading, error, reload } = useApi('/sales', params)
  const [selectedId, setSelectedId] = useState(null)

  const set = (k, v) => setFilters({ ...filters, [k]: v, page: 1 })

  return (
    <div>
      <PageHeader title="Sales" subtitle="Order queue, payments and sales history">
        <Tabs value={tab} onChange={setTab} tabs={[{ value: 'queue', label: 'Order queue' }, { value: 'history', label: 'History' }]} />
        <button className="btn btn-light" onClick={reload}>↻ Refresh</button>
      </PageHeader>

      {tab === 'history' && (
        <div className="filters card">
          <label className="filter"><span className="field-label">Invoice</span>
            <input type="search" value={filters.search || ''} onChange={(e) => set('search', e.target.value)} placeholder="INV-…" /></label>
          <label className="filter"><span className="field-label">Status</span>
            <select value={filters.status || ''} onChange={(e) => set('status', e.target.value)}>
              <option value="">All</option>
              {['pending', 'preparing', 'ready', 'completed', 'cancelled'].map((s) => <option key={s} value={s}>{label(s)}</option>)}
            </select></label>
          <label className="filter"><span className="field-label">Order type</span>
            <select value={filters.order_type || ''} onChange={(e) => set('order_type', e.target.value)}>
              <option value="">All</option><option value="dine_in">Dine-in</option><option value="takeaway">Takeaway</option>
            </select></label>
          <label className="filter"><span className="field-label">Payment</span>
            <select value={filters.payment_status || ''} onChange={(e) => set('payment_status', e.target.value)}>
              <option value="">All</option><option value="paid">Paid</option><option value="partial">Partly paid</option><option value="unpaid">Unpaid</option>
            </select></label>
          <label className="filter"><span className="field-label">From</span>
            <input type="date" value={filters.date_from || ''} onChange={(e) => set('date_from', e.target.value)} /></label>
          <label className="filter"><span className="field-label">To</span>
            <input type="date" value={filters.date_to || ''} onChange={(e) => set('date_to', e.target.value)} /></label>
        </div>
      )}

      <ErrorBox error={error} />
      <div className="card table-card">
        {loading && !data ? <Spinner /> : !data?.length ? <EmptyState text={tab === 'queue' ? 'No open orders. ☕' : 'No sales found.'} /> : (
          <div className="table-wrap">
            <table className="table">
              <thead><tr><th>Invoice</th><th>Order</th><th>Items</th><th>Status</th><th>Payment</th><th>Cashier</th><th>Time</th><th className="num">Total</th><th className="num">Actions</th></tr></thead>
              <tbody>
                {data.map((s) => (
                  <tr key={s.id}>
                    <td data-label="Invoice" className="cell-strong">{s.invoice_number}</td>
                    <td data-label="Order">{label(s.order_type)}{s.dining_table ? ` · Table ${s.dining_table.table_number}` : ''}</td>
                    <td data-label="Items">{s.items?.map((i) => (
                      <div key={i.id}>{i.quantity}× {i.product_name}{i.options_summary && <span className="item-options">{i.options_summary}</span>}</div>
                    ))}</td>
                    <td data-label="Status"><Badge value={s.status} /></td>
                    <td data-label="Payment"><Badge value={s.payment_status} /></td>
                    <td data-label="Cashier">{s.cashier?.name}</td>
                    <td data-label="Time">{dateTime(s.created_at)}</td>
                    <td data-label="Total" className="num">{money(s.total_amount)}</td>
                    <td data-label="Actions" className="num actions"><button className="btn btn-light btn-sm" onClick={() => setSelectedId(s.id)}>Open</button></td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        )}
        {tab === 'history' && <Pagination meta={meta} onPage={(page) => setFilters({ ...filters, page })} />}
      </div>

      {selectedId && <SaleDetail id={selectedId} onClose={() => setSelectedId(null)} onChanged={reload} />}
    </div>
  )
}

const NEXT_STEP = { pending: 'preparing', preparing: 'ready', ready: 'completed' }

function SaleDetail({ id, onClose, onChanged }) {
  const toast = useToast()
  const { hasRole } = useAuth()
  const { data: sale, loading, error, reload } = useApi(`/sales/${id}`)
  const methods = useApi('/payment-methods')
  const [busy, setBusy] = useState(false)
  const [showReceipt, setShowReceipt] = useState(false)
  const [pay, setPay] = useState(null) // { payment_method_id, amount, amount_received, reference }

  const refresh = () => { reload(); onChanged() }

  const run = async (fn, okMessage) => {
    setBusy(true)
    try {
      await fn()
      toast.success(okMessage)
      refresh()
    } catch (err) {
      toast.error(err.errors?.stock ? `${err.message} ${err.errors.stock.join('; ')}` : err.message)
    } finally {
      setBusy(false)
    }
  }

  const setStatus = (status) => run(() => api.patch(`/sales/${id}/status`, { status }), `Order marked ${label(status).toLowerCase()}.`)
  const cancel = () => {
    const reason = window.prompt('Reason for cancelling this sale? (stock and payments will be reversed)')
    if (reason === null) return
    run(() => api.post(`/sales/${id}/cancel`, { reason }), 'Sale cancelled.')
  }
  const addPayment = (e) => {
    e.preventDefault()
    run(async () => { await api.post(`/sales/${id}/payments`, pay); setPay(null) }, 'Payment recorded.')
  }

  if (loading && !sale) return <Modal title="Sale" onClose={onClose}><Spinner /></Modal>
  if (error) return <Modal title="Sale" onClose={onClose}><ErrorBox error={error} /></Modal>

  const next = NEXT_STEP[sale.status]
  const open = !['completed', 'cancelled'].includes(sale.status)
  const selectedMethod = (methods.data || []).find((m) => String(m.id) === String(pay?.payment_method_id))

  return (
    <>
      <Modal title={`Sale ${sale.invoice_number}`} onClose={onClose} wide
        footer={<>
          {hasRole('admin', 'manager') && sale.status !== 'cancelled' && <button className="btn btn-danger-ghost" disabled={busy} onClick={cancel}>Cancel sale</button>}
          <span className="spacer" />
          <button className="btn btn-light" onClick={() => setShowReceipt(true)}>🖨 Receipt</button>
          {open && sale.balance_due > 0 && !pay && (
            <button className="btn btn-accent" onClick={() => setPay({ payment_method_id: methods.data?.[0]?.id, amount: sale.balance_due, amount_received: '', reference: '' })}>+ Add payment</button>
          )}
          {next && <button className={`btn ${next === 'completed' ? 'btn-success' : 'btn-primary'}`} disabled={busy || (next === 'completed' && sale.balance_due > 0)}
            title={next === 'completed' && sale.balance_due > 0 ? 'The sale must be fully paid first' : ''}
            onClick={() => setStatus(next)}>Mark {label(next).toLowerCase()}</button>}
        </>}>
        <div className="detail-grid">
          <div><span>Status</span><Badge value={sale.status} /></div>
          <div><span>Payment</span><Badge value={sale.payment_status} /></div>
          <div><span>Order</span>{label(sale.order_type)}{sale.dining_table ? ` · Table ${sale.dining_table.table_number}` : ''}</div>
          <div><span>Cashier</span>{sale.cashier?.name}</div>
          <div><span>Created</span>{dateTime(sale.created_at)}</div>
          <div><span>Completed</span>{dateTime(sale.completed_at)}</div>
          {sale.notes && <div style={{ gridColumn: '1 / -1' }}><span>Note</span>{sale.notes}</div>}
          {sale.status === 'cancelled' && <div style={{ gridColumn: '1 / -1' }}><span>Cancelled</span>{dateTime(sale.cancelled_at)} by {sale.cancelled_by} — {sale.cancel_reason || 'no reason'}</div>}
        </div>

        <table className="table mb">
          <thead><tr><th>Item</th><th className="num">Qty</th><th className="num">Price</th><th className="num">Total</th></tr></thead>
          <tbody>
            {sale.items.map((i) => (
              <tr key={i.id}><td data-label="Item">{i.product_name}{i.options_summary && <span className="item-options">{i.options_summary}</span>}</td><td data-label="Qty" className="num">{i.quantity}</td>
                <td data-label="Price" className="num">{money(i.unit_price)}</td><td data-label="Total" className="num">{money(i.line_total)}</td></tr>
            ))}
          </tbody>
        </table>

        <div className="grid grid-2">
          <div>
            <h3 className="mb">Payments</h3>
            {sale.payments.length === 0 ? <p className="muted">No payments yet.</p> : (
              <ul className="list-plain">
                {sale.payments.map((p) => (
                  <li key={p.id}>
                    <span>{p.method?.name}{p.currency === 'KHR' ? ' (៛)' : ''} {p.reference && <span className="muted">· {p.reference}</span>}<br />
                      <span className="muted">{dateTime(p.paid_at)}{p.change_khr ? ` · change ${riel(p.change_khr)}` : p.change_amount > 0 ? ` · change ${money(p.change_amount)}` : ''}</span></span>
                    <span style={{ textAlign: 'right' }}>{p.currency === 'KHR' ? <>{riel(p.amount_khr)}<span className="muted"> = {money(p.amount)}</span></> : money(p.amount)}<br /><Badge value={p.status} /></span>
                  </li>
                ))}
              </ul>
            )}
            {pay && (
              <form className="card card-pad mt" onSubmit={addPayment} style={{ display: 'grid', gap: 10 }}>
                <Field label="Method">
                  <select value={pay.payment_method_id || ''} onChange={(e) => setPay({ ...pay, payment_method_id: e.target.value })}>
                    {(methods.data || []).map((m) => <option key={m.id} value={m.id}>{m.name}</option>)}
                  </select>
                </Field>
                <div className="segmented">
                  <button type="button" className={pay.currency !== 'KHR' ? 'active' : ''} onClick={() => setPay({ ...pay, currency: 'USD', amount: sale.balance_due, amount_received: '' })}>$ Dollar</button>
                  <button type="button" className={pay.currency === 'KHR' ? 'active' : ''} onClick={() => setPay({ ...pay, currency: 'KHR', amount: sale.balance_due_khr, amount_received: '' })}>៛ Riel</button>
                </div>
                <Field label={pay.currency === 'KHR' ? `Amount in riel (max ${riel(sale.balance_due_khr)})` : `Amount (max ${money(sale.balance_due)})`}>
                  <input type="number" step={pay.currency === 'KHR' ? '100' : '0.01'} min="0.01" required value={pay.amount} onChange={(e) => setPay({ ...pay, amount: e.target.value })} />
                </Field>
                {selectedMethod?.code === 'cash' ? (
                  <Field label={`Cash received (${pay.currency === 'KHR' ? 'riel' : 'dollars'})`}><input type="number" step={pay.currency === 'KHR' ? '100' : '0.01'} value={pay.amount_received} onChange={(e) => setPay({ ...pay, amount_received: e.target.value })} /></Field>
                ) : (
                  <Field label="Reference"><input value={pay.reference} onChange={(e) => setPay({ ...pay, reference: e.target.value })} /></Field>
                )}
                <div className="row"><button className="btn btn-primary" disabled={busy}>Save payment</button><button type="button" className="btn btn-light" onClick={() => setPay(null)}>Cancel</button></div>
              </form>
            )}
          </div>
          <div>
            <div className="total-row"><span>Subtotal</span><span>{money(sale.subtotal)}</span></div>
            <div className="total-row"><span>Discount</span><span>-{money(sale.discount_amount)}</span></div>
            <div className="total-row grand-total"><span>Total</span><span>{money(sale.total_amount)}</span></div>
            <div className="total-row khr-line"><span>In riel (rate {Number(sale.exchange_rate).toLocaleString('en-US')})</span><span>{riel(sale.total_khr)}</span></div>
            <div className="total-row"><span>Paid</span><span>{money(sale.paid_amount)}</span></div>
            <div className="total-row"><span>Balance due</span><strong className={sale.balance_due > 0 ? 'text-red' : ''}>{money(sale.balance_due)}{sale.balance_due > 0 && ` · ${riel(sale.balance_due_khr)}`}</strong></div>
            {sale.total_cost !== undefined && sale.status === 'completed' && (
              <div className="total-row muted"><span>Cost of goods</span><span>{money(sale.total_cost)}</span></div>
            )}
          </div>
        </div>
      </Modal>
      {showReceipt && <ReceiptModal sale={sale} onClose={() => setShowReceipt(false)} />}
    </>
  )
}
