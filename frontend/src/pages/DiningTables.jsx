import CrudPage from '../components/CrudPage'
import { Badge } from '../components/ui'
import { useToast } from '../context/ToastContext'
import api from '../services/api'

export default function DiningTables() {
  const toast = useToast()

  // Manually free a table (e.g. guests left without an open order).
  const free = async (t, reload) => {
    try {
      await api.put(`/dining-tables/${t.id}`, { table_number: t.table_number, capacity: t.capacity, status: 'available' })
      toast.success(`Table ${t.table_number} is now available.`)
      reload()
    } catch (err) {
      toast.error(err.message)
    }
  }

  return (
    <CrudPage
      title="Dining Tables"
      singular="Table"
      subtitle="Tables for dine-in orders. Takeaway orders do not use a table."
      endpoint="/dining-tables"
      paginated={false}
      columns={[
        { key: 'table_number', label: 'Table', render: (t) => <span className="cell-strong">{t.table_number}</span> },
        { key: 'capacity', label: 'Seats', align: 'right' },
        { key: 'status', label: 'Status', render: (t) => <Badge value={t.status} /> },
        { key: 'is_active', label: 'In use', render: (t) => (t.is_active ? 'Yes' : 'No') },
      ]}
      filters={[{ name: 'status', label: 'Status', type: 'select', options: [{ value: 'available', label: 'Available' }, { value: 'occupied', label: 'Occupied' }] }]}
      rowActions={(t, reload) => t.status === 'occupied' && <button className="btn btn-light btn-sm" onClick={() => free(t, reload)}>Mark free</button>}
      emptyForm={{ table_number: '', capacity: 2, is_active: true }}
      toForm={(t) => ({ table_number: t.table_number, capacity: t.capacity, is_active: t.is_active })}
      fields={[
        { name: 'table_number', label: 'Table number', required: true },
        { name: 'capacity', label: 'Seating capacity', type: 'number', min: '1', required: true },
        { name: 'is_active', label: 'Table is in use', type: 'checkbox' },
      ]}
    />
  )
}
