import CrudPage from "../components/CrudPage"
import { Badge } from "../components/ui"
import { useToast } from "../context/ToastContext"
import { t } from "../i18n"
import api from "../services/api"

export default function DiningTables() {
  const toast = useToast()

  // Manually free a table (e.g. guests left without an open order).
  const free = async (tb, reload) => {
    try {
      await api.put(`/dining-tables/${tb.id}`, {
        table_number: tb.table_number,
        capacity: tb.capacity,
        status: "available",
      })
      toast.success(
        t("Table {number} is now available.", { number: tb.table_number }),
      )
      reload()
    } catch (err) {
      toast.error(t(err.message))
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
        {
          key: "table_number",
          label: "Table",
          render: (tb) => (
            <span className="cell-strong">{tb.table_number}</span>
          ),
        },
        { key: "capacity", label: "Seats", align: "right" },
        {
          key: "status",
          label: "Status",
          render: (tb) => <Badge value={tb.status} />,
        },
        {
          key: "is_active",
          label: "In use",
          render: (tb) => t(tb.is_active ? "Yes" : "No"),
        },
      ]}
      filters={[
        {
          name: "status",
          label: "Status",
          type: "select",
          options: [
            { value: "available", label: "Available" },
            { value: "occupied", label: "Occupied" },
          ],
        },
      ]}
      rowActions={(tb, reload) =>
        tb.status === "occupied" && (
          <button
            className="btn btn-light btn-sm"
            onClick={() => free(tb, reload)}>
            {t("Mark free")}
          </button>
        )
      }
      emptyForm={{ table_number: "", capacity: 2, is_active: true }}
      toForm={(tb) => ({
        table_number: tb.table_number,
        capacity: tb.capacity,
        is_active: tb.is_active,
      })}
      fields={[
        { name: "table_number", label: "Table number", required: true },
        {
          name: "capacity",
          label: "Seating capacity",
          type: "number",
          min: "1",
          required: true,
        },
        { name: "is_active", label: "Table is in use", type: "checkbox" },
      ]}
    />
  )
}
