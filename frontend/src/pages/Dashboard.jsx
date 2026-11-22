import { Link } from 'react-router-dom'
import { Bar, BarChart, CartesianGrid, ResponsiveContainer, Tooltip, XAxis, YAxis } from 'recharts'
import { Badge, EmptyState, ErrorBox, PageHeader, Spinner, StatCard } from '../components/ui'
import { useApi } from '../hooks/useApi'
import { dateTime, label, money, qty } from '../utils/format'

export default function Dashboard() {
  const { data, loading, error, reload } = useApi('/dashboard')

  if (loading && !data) return <Spinner />
  if (error) return <ErrorBox error={error} />

  const net = data.month.net_profit

  return (
    <div>
      <PageHeader title="Dashboard" subtitle="Today at a glance">
        <button className="btn btn-light" onClick={reload}>↻ Refresh</button>
        <Link className="btn btn-primary" to="/pos">☕ New order</Link>
      </PageHeader>

      <div className="grid grid-4 mb">
        <StatCard title="Today's sales" value={money(data.today.revenue)} hint={`Gross profit ${money(data.today.gross_profit)}`} accent="brown" />
        <StatCard title="Today's orders" value={data.today.orders} hint={`${data.open_orders} open order(s) in the queue`} accent="blue" />
        <StatCard title="Monthly revenue" value={money(data.month.revenue)} hint={`COGS ${money(data.month.cogs)} · Expenses ${money(data.month.expenses)}`} />
        <StatCard title="Monthly net profit" value={<span className={net >= 0 ? 'text-green' : 'text-red'}>{money(net)}</span>}
          hint={net >= 0 ? 'Profit this month' : 'Loss this month'} accent={net >= 0 ? 'green' : 'red'} />
      </div>

      <div className="grid grid-main mb">
        <div className="card">
          <div className="card-head"><h3>Revenue — last 7 days</h3></div>
          <div className="card-pad" style={{ height: 280 }}>
            <ResponsiveContainer width="100%" height="100%">
              <BarChart data={data.revenue_last_7_days}>
                <CartesianGrid strokeDasharray="3 3" stroke="#eee3d4" vertical={false} />
                <XAxis dataKey="label" tickLine={false} axisLine={false} />
                <YAxis tickLine={false} axisLine={false} tickFormatter={(v) => money(v)} width={70} />
                <Tooltip formatter={(v) => money(v)} labelFormatter={(l, p) => p?.[0]?.payload?.date || l} />
                <Bar dataKey="revenue" name="Revenue" fill="#8a5a3b" radius={[6, 6, 0, 0]} />
              </BarChart>
            </ResponsiveContainer>
          </div>
        </div>

        <div className="card">
          <div className="card-head">
            <h3>Low-stock alerts</h3>
            <Link to="/purchases" className="btn btn-light btn-sm">Order stock</Link>
          </div>
          <div className="card-pad">
            {data.low_stock.length === 0 ? <EmptyState text="All ingredients are above their minimum. 👍" /> : (
              <ul className="list-plain">
                {data.low_stock.map((i) => (
                  <li key={i.id}>
                    <span>{i.name}</span>
                    <span><Badge value="unpaid" text={`${qty(i.current_stock, i.unit)} left`} /> <span className="muted">min {qty(i.minimum_stock, i.unit)}</span></span>
                  </li>
                ))}
              </ul>
            )}
          </div>
        </div>
      </div>

      <div className="grid grid-main">
        <div className="card table-card">
          <div className="card-head"><h3>Recent sales</h3><Link to="/sales" className="btn btn-light btn-sm">View all</Link></div>
          {data.recent_sales.length === 0 ? <EmptyState text="No sales yet today." /> : (
            <div className="table-wrap">
              <table className="table">
                <thead><tr><th>Invoice</th><th>Type</th><th>Status</th><th>Time</th><th className="num">Total</th></tr></thead>
                <tbody>
                  {data.recent_sales.map((s) => (
                    <tr key={s.id}>
                      <td data-label="Invoice" className="cell-strong">{s.invoice_number}</td>
                      <td data-label="Type">{label(s.order_type)}{s.dining_table ? ` · ${s.dining_table.table_number}` : ''}</td>
                      <td data-label="Status"><Badge value={s.status} /></td>
                      <td data-label="Time">{dateTime(s.created_at)}</td>
                      <td data-label="Total" className="num">{money(s.total_amount)}</td>
                    </tr>
                  ))}
                </tbody>
              </table>
            </div>
          )}
        </div>

        <div className="card">
          <div className="card-head"><h3>Quick actions</h3></div>
          <div className="card-pad" style={{ display: 'grid', gap: 8 }}>
            <Link className="btn btn-primary" to="/pos">☕ Open POS</Link>
            <Link className="btn btn-light" to="/sales">🧾 Order queue &amp; history</Link>
            <Link className="btn btn-light" to="/purchases">🛒 New purchase</Link>
            <Link className="btn btn-light" to="/expenses">💸 Record expense</Link>
            <Link className="btn btn-light" to="/reports">📈 Reports</Link>
          </div>
          {data.best_sellers_this_month.length > 0 && (
            <div className="card-pad" style={{ borderTop: '1px solid var(--border)' }}>
              <h3 className="mb">Best sellers this month</h3>
              <ul className="list-plain">
                {data.best_sellers_this_month.map((p) => (
                  <li key={p.product_id}><span>{p.product_name}</span><strong>{p.quantity} sold</strong></li>
                ))}
              </ul>
            </div>
          )}
        </div>
      </div>
    </div>
  )
}
