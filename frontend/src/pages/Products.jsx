import CrudPage from "../components/CrudPage"
import { Badge } from "../components/ui"
import { useApi } from "../hooks/useApi"
import { money } from "../utils/format"

export default function Products() {
  const categories = useApi("/categories")
  const categoryOptions = (categories.data || []).map((c) => ({
    value: c.id,
    label: c.name,
  }))
  const groups = useApi("/modifier-groups")
  const groupOptions = (groups.data || [])
    .filter((g) => g.is_active)
    .map((g) => ({ value: g.id, label: g.name }))

  return (
    <CrudPage
      title="Products"
      singular="Product"
      subtitle="Menu items, prices, photos and availability"
      endpoint="/products"
      multipart
      columns={[
        {
          key: "image",
          label: "",
          render: (p) =>
            p.image_url ? (
              <img className="thumb" src={p.image_url} alt="" />
            ) : (
              <span className="thumb">☕</span>
            ),
        },
        {
          key: "name",
          label: "Name",
          render: (p) => <span className="cell-strong">{p.name}</span>,
        },
        { key: "category", label: "Category", render: (p) => p.category?.name },
        {
          key: "price",
          label: "Price",
          align: "right",
          render: (p) => money(p.price),
        },
        {
          key: "is_available",
          label: "Status",
          render: (p) => (
            <Badge
              value={p.is_available ? "available" : "inactive"}
              text={p.is_available ? "Available" : "Unavailable"}
            />
          ),
        },
      ]}
      filters={[
        {
          name: "search",
          label: "Search",
          type: "search",
          placeholder: "Product name",
        },
        {
          name: "category_id",
          label: "Category",
          type: "select",
          options: categoryOptions,
        },
      ]}
      emptyForm={{
        name: "",
        category_id: "",
        price: "",
        description: "",
        is_available: true,
        image: null,
        modifier_group_ids: [],
      }}
      toForm={(p) => ({
        name: p.name,
        category_id: p.category_id,
        price: p.price,
        description: p.description || "",
        is_available: p.is_available,
        image: null,
        remove_image: false,
        image_url: p.image_url,
        modifier_group_ids: p.modifier_group_ids || [],
      })}
      toPayload={(f) => ({
        name: f.name,
        category_id: f.category_id,
        price: f.price,
        description: f.description || "",
        is_available: f.is_available,
        modifier_group_ids: f.modifier_group_ids || [],
        ...(f.image ? { image: f.image } : {}),
        ...(f.remove_image ? { remove_image: true } : {}),
      })}
      fields={[
        { name: "name", label: "Name", required: true },
        {
          name: "category_id",
          label: "Category",
          type: "select",
          options: categoryOptions,
          required: true,
        },
        {
          name: "price",
          label: "Price",
          type: "number",
          step: "0.01",
          min: "0",
          required: true,
        },
        { name: "is_available", label: "Available on POS", type: "checkbox" },
        {
          name: "modifier_group_ids",
          label: "Ask at the counter",
          type: "checkboxes",
          options: groupOptions,
          full: true,
          hint: "Sugar, ice, size, add-ons. Edit them under Product Options.",
        },
        {
          name: "image",
          label: "Photo",
          type: "file",
          accept: "image/png,image/jpeg,image/webp",
          hint: "JPG, PNG or WEBP up to 2 MB",
          full: true,
        },
        {
          name: "remove_image",
          label: "Remove current photo",
          type: "checkbox",
          editOnly: true,
        },
        { name: "description", label: "Description", type: "textarea" },
      ]}
      deleteLabel="Delete"
    />
  )
}
