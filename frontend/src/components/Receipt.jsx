import { useAuth } from '../context/AuthContext'
import { t } from '../i18n'
import { dateTime, label, money, optionsText, riel } from '../utils/format'
import { Modal } from './ui'

/**
 * Printable customer receipt, in the language chosen on screen.
 * The print stylesheet (styles/app.css, @media print) hides everything
 * except the .receipt element, sized for 80 mm receipt paper.
 */
export default function ReceiptModal({ sale, onClose }) {
  const { settings } = useAuth()
  const payments = (sale.payments || []).filter((p) => p.status === 'success')

  return (
    <Modal title={t('Receipt {invoice}', { invoice: sale.invoice_number })} onClose={onClose}
      footer={<>
        <button className="btn btn-light" onClick={onClose}>{t('Close')}</button>
        <button className="btn btn-primary" onClick={() => window.print()}>🖨 {t('Print receipt')}</button>
      </>}>
      <div className="receipt">
        <div className="receipt-center">
          <strong className="receipt-shop">{settings.shop_name || 'Coffee Shop'}</strong>
          {settings.shop_address && <div>{settings.shop_address}</div>}
          {settings.shop_phone && <div>{t('Tel')}: {settings.shop_phone}</div>}
        </div>
        <div className="receipt-line" />
        <div>{t('Invoice')}: {sale.invoice_number}</div>
        <div>{t('Date')}: {dateTime(sale.created_at)}</div>
        <div>{t('Order')}: {label(sale.order_type)}{sale.dining_table ? ` · ${t('Table')} ${sale.dining_table.table_number}` : ''}</div>
        <div>{t('Cashier')}: {sale.cashier?.name}</div>
        <div className="receipt-line" />
        <table className="receipt-items">
          <tbody>
            {sale.items.map((item) => (
              <tr key={item.id}>
                <td>{item.quantity} × {item.product_name}
                  {item.options_summary && <div className="receipt-sub">{optionsText(item.options_summary)}</div>}
                  <div className="receipt-sub">@ {money(item.unit_price)}</div></td>
                <td className="num">{money(item.line_total)}</td>
              </tr>
            ))}
          </tbody>
        </table>
        <div className="receipt-line" />
        <div className="receipt-row"><span>{t('Subtotal')}</span><span>{money(sale.subtotal)}</span></div>
        {sale.discount_amount > 0 && <div className="receipt-row"><span>{t('Discount')}</span><span>-{money(sale.discount_amount)}</span></div>}
        <div className="receipt-row receipt-total"><span>{t('TOTAL')}</span><span>{money(sale.total_amount)}</span></div>
        <div className="receipt-row receipt-total"><span>{t('TOTAL (KHR)')}</span><span>{riel(sale.total_khr)}</span></div>
        <div className="receipt-sub">{t('Rate')}: {Number(sale.exchange_rate).toLocaleString('en-US')} ៛ = $1</div>
        <div className="receipt-line" />
        {payments.map((p) => (
          <div key={p.id}>
            {p.currency === 'KHR' ? (
              <>
                <div className="receipt-row"><span>{t(p.method?.name)} (៛){p.reference ? ` (${p.reference})` : ''}</span><span>{riel(p.amount_khr)}</span></div>
                {p.received_khr > p.amount_khr && (
                  <div className="receipt-row receipt-sub"><span>{t('Received')} {riel(p.received_khr)}</span><span>{t('Change')} {riel(p.change_khr)}</span></div>
                )}
              </>
            ) : (
              <>
                <div className="receipt-row"><span>{t(p.method?.name)}{p.reference ? ` (${p.reference})` : ''}</span><span>{money(p.amount)}</span></div>
                {p.amount_received != null && p.amount_received > p.amount && (
                  <div className="receipt-row receipt-sub"><span>{t('Received')} {money(p.amount_received)}</span><span>{t('Change')} {money(p.change_amount)}</span></div>
                )}
              </>
            )}
          </div>
        ))}
        {sale.balance_due > 0 && <div className="receipt-row"><span>{t('Balance due')}</span><span>{money(sale.balance_due)} / {riel(sale.balance_due_khr)}</span></div>}
        {sale.status === 'cancelled' && <div className="receipt-center"><strong>*** {t('CANCELLED')} ***</strong></div>}
        <div className="receipt-line" />
        <div className="receipt-center">{t(settings.receipt_footer || 'Thank you!')}</div>
      </div>
    </Modal>
  )
}
