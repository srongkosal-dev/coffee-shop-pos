import { Link } from 'react-router-dom'
import { Bar, BarChart, CartesianGrid, Cell, Pie, PieChart, ResponsiveContainer, Tooltip, XAxis, YAxis } from 'recharts'
import { Badge, CupLogo, EmptyState, ErrorBox, PageHeader, Spinner, StatCard } from '../components/ui'
import { useApi } from '../hooks/useApi'
import { t } from '../i18n'
import { dateTime, label, money, qty } from '../utils/format'

const DAY_KEYS = { Mon: 'Mon', Tue: 'Tue', Wed: 'Wed', Thu: 'Thu', Fri: 'Fri', Sat: 'Sat', Sun: 'Sun' }

// Donut colours: teal shades from dark (best seller) to light, grey for "Others".
const DONUT_COLORS = ['#2f7a6d', '#3f9484', '#5fae9c', '#8cc9b6', '#b9e0d2']
const OTHERS_COLOR = '#d6cfc6'

/** Donut chart of the best-selling products (last 30 days) with a legend. */
function TopProducts({ data }) {
  const slices = [
    ...data.items.map((p, i) => ({ name: p.product_name, quantity: p.quantity, revenue: p.revenue, color: DONUT_COLORS[i] })),
    ...(data.others_quantity > 0
      ? [{ name: t('Others'), quantity: data.others_quantity, revenue: data.others_revenue, color: OTHERS_COLOR }]
      : []),
  ]
  const total = data.total_quantity || 1

  return (
    <div className="card mb">
      <div className="card-head">
        <h3>{t('Top-selling products')}</h3>
        <span className="muted" style={{ margin: 0 }}>{t('Last 30 days')}</span>
      </div>
      {slices.length === 0 ? <EmptyState text="No sales in the last 30 days." /> : (
        <div className="card-pad donut-wrap">
          <div className="donut-chart">
            <ResponsiveContainer width="100%" height="100%">
              <PieChart>
                <Pie data={slices} dataKey="quantity" nameKey="name" innerRadius="68%" outerRadius="100%"
                  startAngle={90} endAngle={-270} paddingAngle={1} stroke="none" isAnimationActive>
                  {slices.map((s) => <Cell key={s.name} fill={s.color} />)}
                </Pie>
                <Tooltip formatter={(v, n, p) => [t('{count} sold', { count: v }) + ` · ${money(p.payload.revenue)}`, n]} />
              </PieChart>
            </ResponsiveContainer>
            <div className="donut-center">
              <div className="donut-total">{data.total_quantity}</div>
              <div className="donut-label">{t('cups & items sold')}</div>
            </div>
          </div>
          <ul className="donut-legend">
            {slices.map((s, i) => (
              <li key={s.name}>
                <span className="donut-dot" style={{ background: s.color }} />
                <span className="donut-name">{i === 0 && data.items.length > 0 ? '🏆 ' : ''}{s.name}</span>
                <span className="donut-qty">{t('{count} sold', { count: s.quantity })}</span>
                <span className="donut-pct">{Math.round((s.quantity / total) * 100)}%</span>
              </li>
            ))}
          </ul>
        </div>
      )}
    </div>
  )
}

export default function Dashboard() {
  const { data, loading, error, reload } = useApi('/dashboard')

  if (loading && !data) return <Spinner />
  if (error) return <ErrorBox error={error} />

  const net = data.month.net_profit
  const chart = data.revenue_last_7_days.map((d) => ({ ...d, label: t(DAY_KEYS[d.label] || d.label) }))

  return (
    <div>
      <PageHeader title="Dashboard" subtitle="Today at a glance" icon={<CupLogo />}>
        <button className="btn btn-light" onClick={reload}>↻ {t('Refresh')}</button>
        <Link className="btn btn-primary" to="/pos">☕ {t('New order')}</Link>
      </PageHeader>

      <div className="grid grid-4 mb">
        <StatCard title="Today's sales" value={money(data.today.revenue)} hint={`${t('Gross profit')} ${money(data.today.gross_profit)}`} accent="brown" />
        <StatCard title="Today's orders" value={data.today.orders} hint={t('{count} open order(s) in the queue', { count: data.open_orders })} accent="blue" />
        <StatCard title="Monthly revenue" value={money(data.month.revenue)} hint={`${t('COGS')} ${money(data.month.cogs)} · ${t('Expenses')} ${money(data.month.expenses)}`} />
        <StatCard title="Monthly net profit" value={<span className={net >= 0 ? 'text-green' : 'text-red'}>{money(net)}</span>}
          hint={net >= 0 ? t('Profit this month') : t('Loss this month')} accent={net >= 0 ? 'green' : 'red'} />
      </div>

      <div className="grid grid-main mb">
        <div className="card">
          <div className="card-head"><h3>{t('Revenue — last 7 days')}</h3></div>
          <div className="card-pad" style={{ height: 280 }}>
            <ResponsiveContainer width="100%" height="100%">
              <BarChart data={chart}>
                <CartesianGrid strokeDasharray="3 3" stroke="#eee3d4" vertical={false} />
                <XAxis dataKey="label" tickLine={false} axisLine={false} />
                <YAxis tickLine={false} axisLine={false} tickFormatter={(v) => money(v)} width={70} />
                <Tooltip formatter={(v) => money(v)} labelFormatter={(l, p) => p?.[0]?.payload?.date || l} />
                <Bar dataKey="revenue" name={t('Revenue')} fill="#8a5a3b" radius={[6, 6, 0, 0]} />
              </BarChart>
            </ResponsiveContainer>
          </div>
        </div>

        <div className="card">
          <div className="card-head">
            <h3>{t('Low-stock alerts')}</h3>
            <Link to="/purchases" className="btn btn-light btn-sm">{t('Order stock')}</Link>
          </div>
          <div className="card-pad">
            {data.low_stock.length === 0 ? <EmptyState text="All ingredients are above their minimum. 👍" /> : (
              <ul className="list-plain low-stock-list">
                {data.low_stock.map((i) => (
                  <li key={i.id}>
                    <span className="low-stock-name">
                      {i.image_url ? <img className="thumb" src={i.image_url} alt="" /> : <span className="thumb">🫘</span>}
                      <span className="cell-strong">{i.name}</span>
                    </span>
                    <span><Badge value="unpaid" text={t('{amount} left', { amount: qty(i.current_stock, i.unit) })} /> <span className="muted">{t('min')} {qty(i.minimum_stock, i.unit)}</span></span>
                  </li>
                ))}
              </ul>
            )}
          </div>
        </div>
      </div>

      {data.top_products_30_days && <TopProducts data={data.top_products_30_days} />}

      <div className="grid grid-main">
        <div className="card table-card">
          <div className="card-head"><h3>{t('Recent sales')}</h3><Link to="/sales" className="btn btn-light btn-sm">{t('View all')}</Link></div>
          {data.recent_sales.length === 0 ? <EmptyState text="No sales yet today." /> : (
            <div className="table-wrap">
              <table className="table">
                <thead><tr><th>{t('Invoice')}</th><th>{t('Type')}</th><th>{t('Status')}</th><th>{t('Time')}</th><th className="num">{t('Total')}</th></tr></thead>
                <tbody>
                  {data.recent_sales.map((s) => (
                    <tr key={s.id}>
                      <td data-label={t('Invoice')} className="cell-strong">{s.invoice_number}</td>
                      <td data-label={t('Type')}>{label(s.order_type)}{s.dining_table ? ` · ${s.dining_table.table_number}` : ''}</td>
                      <td data-label={t('Status')}><Badge value={s.status} /></td>
                      <td data-label={t('Time')}>{dateTime(s.created_at)}</td>
                      <td data-label={t('Total')} className="num">{money(s.total_amount)}</td>
                    </tr>
                  ))}
                </tbody>
              </table>
            </div>
          )}
        </div>

        <div className="card">
          <div className="card-head"><h3>{t('Quick actions')}</h3></div>
          <div className="card-pad" style={{ display: 'grid', gap: 8 }}>
            <Link className="btn btn-primary" to="/pos">☕ {t('Open POS')}</Link>
            <Link className="btn btn-light" to="/sales">🧾 {t('Order queue & history')}</Link>
            <Link className="btn btn-light" to="/purchases">🛒 {t('New purchase')}</Link>
            <Link className="btn btn-light" to="/expenses">💸 {t('Record expense')}</Link>
            <Link className="btn btn-light" to="/reports">📈 {t('Reports')}</Link>
          </div>
          {data.best_sellers_this_month.length > 0 && (
            <div className="card-pad" style={{ borderTop: '1px solid var(--border)' }}>
              <h3 className="mb">{t('Best sellers this month')}</h3>
              <ul className="list-plain">
                {data.best_sellers_this_month.map((p) => (
                  <li key={p.product_id}><span>{p.product_name}</span><strong>{t('{count} sold', { count: p.quantity })}</strong></li>
                ))}
              </ul>
            </div>
          )}
        </div>
      </div>
    </div>
  )
}
