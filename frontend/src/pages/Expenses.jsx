import { useState } from 'react'
import CrudPage from '../components/CrudPage'
import { Modal } from '../components/ui'
import { useToast } from '../context/ToastContext'
import { useApi } from '../hooks/useApi'
import { t } from '../i18n'
import api from '../services/api'
import { dateOnly, money, today } from '../utils/format'

export default function Expenses() {
  const categories = useApi('/expense-categories')
  const [managing, setManaging] = useState(false)
  const options = (categories.data || []).filter((c) => c.is_active).map((c) => ({ value: c.id, label: c.name }))

  return (
    <>
      <CrudPage
        title="Expenses"
        singular="Expense"
        subtitle="Record each bill once, on the date it belongs to. Monthly bills are not repeated daily."
        endpoint="/expenses"
        columns={[
          { key: 'expense_date', label: 'Date', render: (e) => dateOnly(e.expense_date) },
          { key: 'category', label: 'Category', render: (e) => <span className="cell-strong">{e.category?.name}</span> },
          { key: 'description', label: 'Description' },
          { key: 'reference', label: 'Reference' },
          { key: 'recorded_by', label: 'Recorded by' },
          { key: 'amount', label: 'Amount', align: 'right', render: (e) => money(e.amount) },
        ]}
        filters={[
          { name: 'month', label: 'Month', type: 'month' },
          { name: 'category_id', label: 'Category', type: 'select', options },
          { name: 'date_from', label: 'From', type: 'date' },
          { name: 'date_to', label: 'To', type: 'date' },
        ]}
        summary={(res) => (
          <div className="row mb">
            <div className="card card-pad"><span className="muted">{t('Total of filtered expenses')}</span><div className="big-number">{money(res.summary?.total_amount)}</div></div>
            <span className="spacer" />
            <button className="btn btn-light" onClick={() => setManaging(true)}>{t('Manage categories')}</button>
          </div>
        )}
        emptyForm={{ expense_category_id: '', amount: '', expense_date: today(), description: '', reference: '' }}
        toForm={(e) => ({ expense_category_id: e.expense_category_id, amount: e.amount, expense_date: e.expense_date, description: e.description || '', reference: e.reference || '' })}
        fields={[
          { name: 'expense_category_id', label: 'Category', type: 'select', options, required: true },
          { name: 'amount', label: 'Amount', type: 'number', step: '0.01', min: '0.01', required: true },
          { name: 'expense_date', label: 'Expense date', type: 'date', required: true, hint: 'For a monthly bill, use one date in that month (e.g. the 1st).' },
          { name: 'reference', label: 'Bill / receipt number' },
          { name: 'description', label: 'Description', type: 'textarea' },
        ]}
      />
      {managing && <ExpenseCategories categories={categories} onClose={() => setManaging(false)} />}
    </>
  )
}

function ExpenseCategories({ categories, onClose }) {
  const toast = useToast()
  const [name, setName] = useState('')

  const run = async (fn, ok) => {
    try { await fn(); toast.success(ok); categories.reload() } catch (err) { toast.error(t(err.message)) }
  }

  return (
    <Modal title="Expense categories" onClose={onClose}>
      <form className="row mb" onSubmit={(e) => { e.preventDefault(); run(() => api.post('/expense-categories', { name }), 'Category added.'); setName('') }}>
        <input style={{ flex: 1, width: 'auto' }} required placeholder="New category name" value={name} onChange={(e) => setName(e.target.value)} />
        <button className="btn btn-primary">{t('Add')}</button>
      </form>
      <ul className="list-plain">
        {(categories.data || []).map((c) => (
          <li key={c.id}>
            <span>{c.name} <span className="muted">· {c.expenses_count} expense(s){c.is_active ? '' : ' · inactive'}</span></span>
            <span className="row">
              <button className="btn btn-light btn-sm" onClick={() => run(() => api.put(`/expense-categories/${c.id}`, { name: c.name, is_active: !c.is_active }), 'Updated.')}>
                {c.is_active ? 'Deactivate' : 'Activate'}</button>
              {c.expenses_count === 0 && <button className="btn btn-danger-ghost btn-sm" onClick={() => run(() => api.delete(`/expense-categories/${c.id}`), 'Deleted.')}>{t('Delete')}</button>}
            </span>
          </li>
        ))}
      </ul>
    </Modal>
  )
}
