import { lazy, Suspense } from 'react'
import { Navigate, Route, Routes } from 'react-router-dom'
import { Spinner } from './components/ui'
import { useAuth } from './context/AuthContext'
import AppLayout from './layouts/AppLayout'
import Login from './pages/Login'

// Pages are loaded only when first opened (smaller first download).
const Dashboard = lazy(() => import('./pages/Dashboard'))
const Pos = lazy(() => import('./pages/Pos'))
const Sales = lazy(() => import('./pages/Sales'))
const Products = lazy(() => import('./pages/Products'))
const Categories = lazy(() => import('./pages/Categories'))
const ProductOptions = lazy(() => import('./pages/ProductOptions'))
const DiningTables = lazy(() => import('./pages/DiningTables'))
const Ingredients = lazy(() => import('./pages/Ingredients'))
const Recipes = lazy(() => import('./pages/Recipes'))
const Inventory = lazy(() => import('./pages/Inventory'))
const Suppliers = lazy(() => import('./pages/Suppliers'))
const Purchases = lazy(() => import('./pages/Purchases'))
const Expenses = lazy(() => import('./pages/Expenses'))
const Reports = lazy(() => import('./pages/Reports'))
const Employees = lazy(() => import('./pages/Employees'))
const Users = lazy(() => import('./pages/Users'))
const Settings = lazy(() => import('./pages/Settings'))
const NotFound = lazy(() => import('./pages/NotFound'))

const MANAGE = ['admin', 'manager']

/** Shows the page only to the given roles; others are sent to the POS. */
function RequireRole({ roles, children }) {
  const { hasRole } = useAuth()
  return hasRole(...roles) ? children : <Navigate to="/pos" replace />
}

export default function App() {
  const { user, loading, hasRole } = useAuth()

  if (loading) return <div className="center-screen"><Spinner text="Starting…" /></div>
  if (!user) {
    return (
      <Routes>
        <Route path="*" element={<Login />} />
      </Routes>
    )
  }

  const page = (el, roles) => (
    <Suspense fallback={<Spinner />}>
      {roles ? <RequireRole roles={roles}>{el}</RequireRole> : el}
    </Suspense>
  )

  return (
    <Routes>
      <Route element={<AppLayout />}>
        <Route index element={hasRole(...MANAGE) ? page(<Dashboard />) : <Navigate to="/pos" replace />} />
        <Route path="pos" element={page(<Pos />)} />
        <Route path="sales" element={page(<Sales />)} />
        <Route path="products" element={page(<Products />, MANAGE)} />
        <Route path="options" element={page(<ProductOptions />, MANAGE)} />
        <Route path="categories" element={page(<Categories />, MANAGE)} />
        <Route path="tables" element={page(<DiningTables />, MANAGE)} />
        <Route path="ingredients" element={page(<Ingredients />, MANAGE)} />
        <Route path="recipes" element={page(<Recipes />, MANAGE)} />
        <Route path="inventory" element={page(<Inventory />, MANAGE)} />
        <Route path="suppliers" element={page(<Suppliers />, MANAGE)} />
        <Route path="purchases" element={page(<Purchases />, MANAGE)} />
        <Route path="expenses" element={page(<Expenses />, MANAGE)} />
        <Route path="reports" element={page(<Reports />, MANAGE)} />
        <Route path="employees" element={page(<Employees />, MANAGE)} />
        <Route path="users" element={page(<Users />, ['admin'])} />
        <Route path="settings" element={page(<Settings />, ['admin'])} />
        <Route path="login" element={<Navigate to="/" replace />} />
        <Route path="*" element={page(<NotFound />)} />
      </Route>
    </Routes>
  )
}
