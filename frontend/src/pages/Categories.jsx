import CrudPage from '../components/CrudPage'
import { Badge } from '../components/ui'

export default function Categories() {
  return (
    <CrudPage
      title="Categories"
      singular="Category"
      subtitle="Groups shown on the POS screen"
      endpoint="/categories"
      paginated={false}
      columns={[
        { key: 'name', label: 'Name', render: (c) => <span className="cell-strong">{c.name}</span> },
        { key: 'description', label: 'Description' },
        { key: 'sort_order', label: 'Order', align: 'right' },
        { key: 'products_count', label: 'Products', align: 'right' },
        { key: 'is_active', label: 'Status', render: (c) => <Badge value={c.is_active ? 'active' : 'inactive'} text={c.is_active ? 'Active' : 'Hidden'} /> },
      ]}
      emptyForm={{ name: '', description: '', sort_order: 0, is_active: true }}
      toForm={(c) => ({ name: c.name, description: c.description || '', sort_order: c.sort_order, is_active: c.is_active })}
      fields={[
        { name: 'name', label: 'Name', required: true },
        { name: 'sort_order', label: 'Display order', type: 'number', min: '0' },
        { name: 'is_active', label: 'Show on POS', type: 'checkbox' },
        { name: 'description', label: 'Description', type: 'textarea' },
      ]}
    />
  )
}
