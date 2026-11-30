import CrudPage from "../components/CrudPage"
import { Badge } from "../components/ui"
import { money, qty, unitNames } from "../utils/format"

const unitOptions = Object.entries(unitNames).map(([value, label]) => ({
  value,
  label,
}))

export default function Ingredients() {
  return (
    <CrudPage
      title="Ingredients"
      singular="Ingredient"
      subtitle="Stock items used by recipes. Stock changes through purchases, sales and adjustments (see Inventory)."
      endpoint="/ingredients"
      columns={[
        {
          key: "name",
          label: "Name",
          render: (i) => <span className="cell-strong">{i.name}</span>,
        },
        {
          key: "current_stock",
          label: "In stock",
          align: "right",
          render: (i) => qty(i.current_stock, i.unit),
        },
        {
          key: "minimum_stock",
          label: "Minimum",
          align: "right",
          render: (i) => qty(i.minimum_stock, i.unit),
        },
        {
          key: "average_cost",
          label: "Avg cost / unit",
          align: "right",
          render: (i) => `$${Number(i.average_cost).toFixed(4)}`,
        },
        {
          key: "stock_value",
          label: "Stock value",
          align: "right",
          render: (i) => money(i.stock_value),
        },
        {
          key: "status",
          label: "Status",
          render: (i) =>
            i.is_low_stock ? (
              <Badge value="unpaid" text="Low stock" />
            ) : (
              <Badge value="paid" text="OK" />
            ),
        },
      ]}
      filters={[
        { name: "search", label: "Search", type: "search" },
        {
          name: "low_stock",
          label: "Show",
          type: "select",
          options: [{ value: "1", label: "Low stock only" }],
        },
      ]}
      emptyForm={{
        name: "",
        unit: "g",
        minimum_stock: 0,
        opening_stock: "",
        opening_cost: "",
        is_active: true,
      }}
      toForm={(i) => ({
        name: i.name,
        unit: i.unit,
        minimum_stock: i.minimum_stock,
        is_active: i.is_active,
      })}
      toPayload={(f, isEdit) => {
        const body = {
          name: f.name,
          unit: f.unit,
          minimum_stock: f.minimum_stock || 0,
          is_active: f.is_active,
        }
        if (!isEdit)
          Object.assign(body, {
            opening_stock: f.opening_stock || 0,
            opening_cost: f.opening_cost || 0,
          })
        return body
      }}
      fields={[
        { name: "name", label: "Name", required: true },
        {
          name: "unit",
          label: "Unit",
          type: "select",
          options: unitOptions,
          required: true,
          hint: "Recipes and purchases use this unit.",
        },
        {
          name: "minimum_stock",
          label: "Minimum stock (low-stock alert)",
          type: "number",
          step: "0.001",
          min: "0",
          required: true,
        },
        { name: "is_active", label: "Active", type: "checkbox" },
        {
          name: "opening_stock",
          label: "Opening stock",
          type: "number",
          step: "0.001",
          min: "0",
          createOnly: true,
        },
        {
          name: "opening_cost",
          label: "Cost per unit ($)",
          type: "number",
          step: "0.0001",
          min: "0",
          createOnly: true,
          hint: "e.g. beans at $20/kg = 0.02 per g",
        },
      ]}
    />
  )
}
