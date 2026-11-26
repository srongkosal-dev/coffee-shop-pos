import { useState } from 'react'
import { Bar, BarChart, CartesianGrid, Legend, Line, LineChart, ResponsiveContainer, Tooltip, XAxis, YAxis } from 'recharts'
import { EmptyState, ErrorBox, PageHeader, Spinner, StatCard, Tabs } from '../components/ui'
import { useApi } from '../hooks/useApi'
import { money, riel, thisMonth, today } from '../utils/format'

const COLORS = { revenue: '#8a5a3b', cogs: '#d9b98c', net: '#2f7a4a', expenses: '#b23a2e' }

export default function Reports() {
  const [type, setType] = useState('daily')
  const [date, setDate] = useState(today())
  const [month, setMonth] = useState(thisMonth())
  const [year, setYear] = useState(() => new Date().getFullYear())
  const params = type === 'daily' ? { date } : type === 'monthly' ? { month } : { year }
  const { data: r, loading, error } = useApi(`/reports/${type}`, params)

  return (
    <div>
      <PageHeader title="Financial reports" subtitle="Revenue and cost of goods come from completed sales only. Net profit = gross profit − expenses.">
        <Tabs value={type} onChange={setType} tabs={[{ value: 'daily', label: 'Daily' }, { value: 'monthly', label: 'Monthly' }, { value: 'yearly', label: 'Yearly' }]} />
        {type === 'daily' && <input type="date" value={date} onChange={(e) => setDate(e.target.value)} style={{ width: 170 }} aria-label="Report date" />}
        {type === 'monthly' && <input type="month" value={month} onChange={(e) => setMonth(e.target.value)} style={{ width: 170 }} aria-label="Report month" />}
        {type === 'yearly' && <input type="number" min="2000" max="2100" value={year} onChange={(e) => setYear(e.target.value)} style={{ width: 110 }} aria-label="Report year" />}
        <button className="btn btn-light" onClick={() => window.print()} title="Print this page">Print</button>
      </PageHeader>

      <ErrorBox error={error} />
      {loading && !r ? <Spinner /> : r && (
        <>
          <div className="grid grid-4 mb">
            <StatCard title="Revenue" value={money(r.revenue)} hint={`${r.orders} orders · avg ${money(r.average_order_value)}`} accent="brown" />
            <StatCard title="Cost of goods sold" value={money(r.cogs)} hint={`Discounts given ${money(r.discounts)}`} />
            <StatCard title="Gross profit" value={money(r.gross_profit)} hint={`Expenses ${money(r.expenses)}`} accent="blue" />
            <StatCard title={`Net ${r.result}`} value={<span className={r.net_profit >= 0 ? 'text-green' : 'text-red'}>{money(r.net_profit)}</span>}
              hint="Gross profit − recorded expenses" accent={r.net_profit >= 0 ? 'green' : 'red'} />
          </div>

          <div className="grid grid-3 mb">
            <div className="card card-pad">
              <h3 className="mb">Payments received</h3>
              <ul className="list-plain">
                <li><span>💵 Cash</span><strong>{money(r.payments.cash)}</strong></li>
                <li><span>📱 QR Payment</span><strong>{money(r.payments.qr)}</strong></li>
                <li><span>💳 Card</span><strong>{money(r.payments.card)}</strong></li>
              </ul>
              {r.cash_drawer && (
                <>
                  <h3 className="mb mt">Cash in the drawer</h3>
                  <ul className="list-plain">
                    <li><span>Dollars</span><strong>{money(r.cash_drawer.usd)}</strong></li>
                    <li><span>Riel</span><strong>{riel(r.cash_drawer.khr)} <span className="muted">≈ {money(r.cash_drawer.khr_in_usd)}</span></strong></li>
                  </ul>
                </>
              )}
            </div>
            <div className="card card-pad">
              <h3 className="mb">Dine-in vs takeaway</h3>
              <ul className="list-plain">
                <li><span>🪑 Dine-in ({r.order_types.dine_in.orders} orders)</span><strong>{money(r.order_types.dine_in.revenue)}</strong></li>
                <li><span>🥡 Takeaway ({r.order_types.takeaway.orders} orders)</span><strong>{money(r.order_types.takeaway.revenue)}</strong></li>
                <li><span>Products sold</span><strong>{r.products_sold}</strong></li>
                <li><span>Cancelled orders (excluded)</span><strong>{r.cancelled_orders}</strong></li>
              </ul>
            </div>
            <div className="card card-pad">
              <h3 className="mb">Expense breakdown</h3>
              {r.expense_breakdown.length === 0 ? <p className="muted">No expenses recorded in this period.</p> : (
                <ul className="list-plain">
                  {r.expense_breakdown.map((e) => <li key={e.category}><span>{e.category}</span><strong>{money(e.total)}</strong></li>)}
                  <li><span><strong>Total</strong></span><strong>{money(r.expenses)}</strong></li>
                </ul>
              )}
            </div>
          </div>

          {type === 'daily' && r.prorated_allocation && (
            <div className="alert alert-info mb">
              <strong>Optional management view:</strong> this month's recorded expenses ({money(r.prorated_allocation.month_expenses)}) spread over {r.prorated_allocation.days_in_month} days
              = {money(r.prorated_allocation.daily_allocation)} per day. Gross profit after this allocation would be {money(r.prorated_allocation.net_after_allocation)}.
              This is <em>not</em> a recorded expense and is not included in the net profit above.
            </div>
          )}

          {type === 'monthly' && (
            <div className="card mb">
              <div className="card-head"><h3>Revenue per day</h3></div>
              <div className="card-pad" style={{ height: 280 }}>
                <ResponsiveContainer>
                  <BarChart data={r.daily_revenue.map((d) => ({ ...d, day: d.date.slice(8) }))}>
                    <CartesianGrid strokeDasharray="3 3" stroke="#eee3d4" vertical={false} />
                    <XAxis dataKey="day" tickLine={false} axisLine={false} />
                    <YAxis tickFormatter={(v) => money(v)} tickLine={false} axisLine={false} width={70} />
                    <Tooltip formatter={(v) => money(v)} labelFormatter={(l, p) => p?.[0]?.payload?.date || l} />
                    <Bar dataKey="revenue" name="Revenue" fill={COLORS.revenue} radius={[4, 4, 0, 0]} />
                  </BarChart>
                </ResponsiveContainer>
              </div>
            </div>
          )}

          {type === 'yearly' && (
            <div className="grid grid-2 mb">
              <div className="card">
                <div className="card-head"><h3>Monthly revenue comparison</h3></div>
                <div className="card-pad" style={{ height: 300 }}>
                  <ResponsiveContainer>
                    <BarChart data={r.monthly_comparison}>
                      <CartesianGrid strokeDasharray="3 3" stroke="#eee3d4" vertical={false} />
                      <XAxis dataKey="label" tickLine={false} axisLine={false} />
                      <YAxis tickFormatter={(v) => money(v)} tickLine={false} axisLine={false} width={70} />
                      <Tooltip formatter={(v) => money(v)} />
                      <Legend />
                      <Bar dataKey="revenue" name="Revenue" fill={COLORS.revenue} radius={[4, 4, 0, 0]} />
                      <Bar dataKey="cogs" name="COGS" fill={COLORS.cogs} radius={[4, 4, 0, 0]} />
                    </BarChart>
                  </ResponsiveContainer>
                </div>
              </div>
              <div className="card">
                <div className="card-head"><h3>Monthly profit comparison</h3></div>
                <div className="card-pad" style={{ height: 300 }}>
                  <ResponsiveContainer>
                    <LineChart data={r.monthly_comparison}>
                      <CartesianGrid strokeDasharray="3 3" stroke="#eee3d4" vertical={false} />
                      <XAxis dataKey="label" tickLine={false} axisLine={false} />
                      <YAxis tickFormatter={(v) => money(v)} tickLine={false} axisLine={false} width={70} />
                      <Tooltip formatter={(v) => money(v)} />
                      <Legend />
                      <Line type="monotone" dataKey="gross_profit" name="Gross profit" stroke={COLORS.revenue} strokeWidth={2} dot={false} />
                      <Line type="monotone" dataKey="net_profit" name="Net profit" stroke={COLORS.net} strokeWidth={2} dot={false} />
                      <Line type="monotone" dataKey="expenses" name="Expenses" stroke={COLORS.expenses} strokeWidth={2} dot={false} strokeDasharray="4 3" />
                    </LineChart>
                  </ResponsiveContainer>
                </div>
              </div>
            </div>
          )}

          <div className="card table-card">
            <div className="card-head"><h3>{type === 'daily' ? 'Products sold' : 'Best-selling products'}</h3></div>
            {r.products.length === 0 ? <EmptyState text="No completed sales in this period." /> : (
              <div className="table-wrap">
                <table className="table">
                  <thead><tr><th>#</th><th>Product</th><th className="num">Qty sold</th><th className="num">Revenue</th><th className="num">Cost</th><th className="num">Gross profit</th></tr></thead>
                  <tbody>
                    {(type === 'daily' ? r.products : r.products.slice(0, 10)).map((p, i) => (
                      <tr key={p.product_id}>
                        <td data-label="#">{i + 1}</td>
                        <td data-label="Product" className="cell-strong">{p.product_name}</td>
                        <td data-label="Qty sold" className="num">{p.quantity}</td>
                        <td data-label="Revenue" className="num">{money(p.revenue)}</td>
                        <td data-label="Cost" className="num">{money(p.cost)}</td>
                        <td data-label="Gross profit" className="num">{money(p.revenue - p.cost)}</td>
                      </tr>
                    ))}
                  </tbody>
                </table>
              </div>
            )}
          </div>

          {type === 'yearly' && (
            <div className="card table-card mt">
              <div className="card-head"><h3>Month by month</h3></div>
              <div className="table-wrap">
                <table className="table">
                  <thead><tr><th>Month</th><th className="num">Orders</th><th className="num">Revenue</th><th className="num">COGS</th><th className="num">Gross</th><th className="num">Expenses</th><th className="num">Net</th></tr></thead>
                  <tbody>
                    {r.monthly_comparison.map((m) => (
                      <tr key={m.month}>
                        <td data-label="Month">{m.label}</td><td data-label="Orders" className="num">{m.orders}</td>
                        <td data-label="Revenue" className="num">{money(m.revenue)}</td><td data-label="COGS" className="num">{money(m.cogs)}</td>
                        <td data-label="Gross" className="num">{money(m.gross_profit)}</td><td data-label="Expenses" className="num">{money(m.expenses)}</td>
                        <td data-label="Net" className={`num ${m.net_profit >= 0 ? 'text-green' : 'text-red'}`}>{money(m.net_profit)}</td>
                      </tr>
                    ))}
                  </tbody>
                </table>
              </div>
            </div>
          )}
        </>
      )}
    </div>
  )
}
