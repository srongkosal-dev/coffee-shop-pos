import { Link } from 'react-router-dom'
import { Bar, BarChart, CartesianGrid, ResponsiveContainer, Tooltip, XAxis, YAxis } from 'recharts'
import { Badge, EmptyState, ErrorBox, PageHeader, Spinner, StatCard } from '../components/ui'
import { useApi } from '../hooks/useApi'
import { t } from '../i18n'
import { dateTime, label, money, qty } from '../utils/format'

const DAY_KEYS = { Mon: 'Mon', Tue: 'Tue', Wed: 'Wed', Thu: 'Thu', Fri: 'Fri', Sat: 'Sat', Sun: 'Sun' }

export default function Dashboard() {
  const { data, loading, error, reload } = useApi('/dashboard')

  if (loading && !data) return <Spinner />
  if (error) return <ErrorBox error={error} />

  const net = data.month.net_profit
  const chart = data.revenue_last_7_days.map((d) => ({ ...d, label: t(DAY_KEYS[d.label] || d.label) }))

  return (
    <div>
      <PageHeader title="Dashboard" subtitle="Today at a glance">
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
              <ul className="list-plain">
                {data.low_stock.map((i) => (
                  <li key={i.id}>
                    <span>{i.name}</span>
                    <span><Badge value="unpaid" text={t('{amount} left', { amount: qty(i.current_stock, i.unit) })} /> <span className="muted">{t('min')} {qty(i.minimum_stock, i.unit)}</span></span>
                  </li>
                ))}
              </ul>
            )}
          </div>
        </div>
      </div>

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
