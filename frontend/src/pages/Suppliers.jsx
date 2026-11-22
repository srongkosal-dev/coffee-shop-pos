import CrudPage from '../components/CrudPage'
import { Badge } from '../components/ui'

export default function Suppliers() {
  return (
    <CrudPage
      title="Suppliers"
      singular="Supplier"
      subtitle="Where we buy ingredients"
      endpoint="/suppliers"
      columns={[
        { key: 'name', label: 'Name', render: (s) => <span className="cell-strong">{s.name}</span> },
        { key: 'contact_person', label: 'Contact' },
        { key: 'phone', label: 'Phone' },
        { key: 'email', label: 'Email' },
        { key: 'purchases_count', label: 'Purchases', align: 'right' },
        { key: 'is_active', label: 'Status', render: (s) => <Badge value={s.is_active ? 'active' : 'inactive'} text={s.is_active ? 'Active' : 'Inactive'} /> },
      ]}
      filters={[{ name: 'search', label: 'Search', type: 'search', placeholder: 'Name, contact or phone' }]}
      emptyForm={{ name: '', contact_person: '', phone: '', email: '', address: '', is_active: true }}
      toForm={(s) => ({ name: s.name, contact_person: s.contact_person || '', phone: s.phone || '', email: s.email || '', address: s.address || '', is_active: s.is_active })}
      fields={[
        { name: 'name', label: 'Company name', required: true },
        { name: 'contact_person', label: 'Contact person' },
        { name: 'phone', label: 'Phone' },
        { name: 'email', label: 'Email', type: 'email' },
        { name: 'is_active', label: 'Active', type: 'checkbox' },
        { name: 'address', label: 'Address', type: 'textarea' },
      ]}
    />
  )
}
