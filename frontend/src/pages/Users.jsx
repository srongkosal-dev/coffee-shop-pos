import CrudPage from '../components/CrudPage'
import { Badge } from '../components/ui'
import { useApi } from '../hooks/useApi'
import { dateTime } from '../utils/format'

export default function Users() {
  const roles = useApi('/roles')
  const employees = useApi('/employees', { per_page: 100 })
  const roleOptions = (roles.data || []).map((r) => ({ value: r.id, label: r.display_name }))
  const employeeOptions = (employees.data || []).map((e) => ({ value: e.id, label: `${e.full_name} (${e.employee_code})` }))

  return (
    <CrudPage
      title="User Management"
      singular="User account"
      subtitle="Login accounts and roles. Deactivated users are logged out immediately."
      endpoint="/users"
      deleteLabel="Deactivate"
      columns={[
        { key: 'name', label: 'Name', render: (u) => <span className="cell-strong">{u.name}</span> },
        { key: 'email', label: 'Email' },
        { key: 'role', label: 'Role', render: (u) => <Badge value="ordered" text={u.role?.display_name} /> },
        { key: 'employee', label: 'Employee', render: (u) => u.employee?.full_name || '—' },
        { key: 'last_login_at', label: 'Last login', render: (u) => dateTime(u.last_login_at) },
        { key: 'is_active', label: 'Status', render: (u) => <Badge value={u.is_active ? 'active' : 'inactive'} text={u.is_active ? 'Active' : 'Inactive'} /> },
      ]}
      filters={[
        { name: 'search', label: 'Search', type: 'search' },
        { name: 'role', label: 'Role', type: 'select', options: (roles.data || []).map((r) => ({ value: r.name, label: r.display_name })) },
      ]}
      emptyForm={{ name: '', email: '', password: '', role_id: '', employee_id: '', is_active: true }}
      toForm={(u) => ({ name: u.name, email: u.email, password: '', role_id: u.role?.id, employee_id: u.employee?.id || '', is_active: u.is_active })}
      toPayload={(f) => ({ name: f.name, email: f.email, password: f.password || null, role_id: f.role_id, employee_id: f.employee_id || null, is_active: f.is_active })}
      fields={[
        { name: 'name', label: 'Display name', required: true },
        { name: 'email', label: 'Email (login)', type: 'email', required: true },
        { name: 'password', label: 'Password', type: 'password', required: true, hint: 'At least 8 characters' },
        { name: 'role_id', label: 'Role', type: 'select', options: roleOptions, required: true },
        { name: 'employee_id', label: 'Linked employee', type: 'select', options: employeeOptions },
        { name: 'is_active', label: 'Account active', type: 'checkbox' },
      ]}
    />
  )
}
