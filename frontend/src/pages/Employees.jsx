import CrudPage from "../components/CrudPage"
import { Badge } from "../components/ui"
import { dateOnly, money } from "../utils/format"

const statusOptions = [
  { value: "active", label: "Active" },
  { value: "on_leave", label: "On leave" },
  { value: "terminated", label: "Terminated" },
]

export default function Employees() {
  return (
    <CrudPage
      title="Employees"
      singular="Employee"
      subtitle="Staff details, salary and employment status. Link a login account in User Management."
      endpoint="/employees"
      columns={[
        { key: "employee_code", label: "Code" },
        {
          key: "full_name",
          label: "Name",
          render: (e) => <span className="cell-strong">{e.full_name}</span>,
        },
        { key: "position", label: "Position" },
        { key: "phone", label: "Phone" },
        {
          key: "salary",
          label: "Salary / month",
          align: "right",
          render: (e) => money(e.salary),
        },
        {
          key: "hire_date",
          label: "Hired",
          render: (e) => dateOnly(e.hire_date),
        },
        {
          key: "status",
          label: "Status",
          render: (e) => <Badge value={e.status} />,
        },
        {
          key: "user",
          label: "Login",
          render: (e) => (e.user ? e.user.email : "—"),
        },
      ]}
      filters={[
        {
          name: "search",
          label: "Search",
          type: "search",
          placeholder: "Name, code or phone",
        },
        {
          name: "status",
          label: "Status",
          type: "select",
          options: statusOptions,
        },
      ]}
      emptyForm={{
        employee_code: "",
        first_name: "",
        last_name: "",
        gender: "",
        phone: "",
        email: "",
        address: "",
        position: "",
        salary: "",
        hire_date: "",
        status: "active",
      }}
      toForm={(e) => ({
        ...e,
        gender: e.gender || "",
        phone: e.phone || "",
        email: e.email || "",
        address: e.address || "",
      })}
      toPayload={(f) => ({
        employee_code: f.employee_code,
        first_name: f.first_name,
        last_name: f.last_name,
        gender: f.gender || null,
        phone: f.phone,
        email: f.email,
        address: f.address,
        position: f.position,
        salary: f.salary,
        hire_date: f.hire_date,
        status: f.status,
      })}
      fields={[
        { name: "employee_code", label: "Employee code", required: true },
        { name: "position", label: "Position", required: true },
        { name: "first_name", label: "First name", required: true },
        { name: "last_name", label: "Last name", required: true },
        {
          name: "gender",
          label: "Gender",
          type: "select",
          options: [
            { value: "male", label: "Male" },
            { value: "female", label: "Female" },
            { value: "other", label: "Other" },
          ],
        },
        { name: "phone", label: "Phone" },
        { name: "email", label: "Email", type: "email" },
        {
          name: "salary",
          label: "Monthly salary",
          type: "number",
          step: "0.01",
          min: "0",
          required: true,
        },
        { name: "hire_date", label: "Hire date", type: "date", required: true },
        {
          name: "status",
          label: "Status",
          type: "select",
          options: statusOptions,
          required: true,
        },
        { name: "address", label: "Address", type: "textarea" },
      ]}
    />
  )
}
