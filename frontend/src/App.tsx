import { createBrowserRouter } from 'react-router'
import { RouterProvider } from 'react-router/dom'
import Layout from './components/layout/Layout'
import RequireUser from './components/checkout/RequireUser'
import AuthProvider from './context/AuthProvider'
import CartProvider from './context/CartProvider'
import CartPage from './pages/CartPage'
import HomePage from './pages/HomePage'
import LoginPage from './pages/LoginPage'
import NotFoundPage from './pages/NotFoundPage'
import OrderPage from './pages/OrderPage'
import OrdersPage from './pages/OrdersPage'
import PayPage from './pages/PayPage'
import ProductPage from './pages/ProductPage'
import RegisterPage from './pages/RegisterPage'
import StorePage from './pages/StorePage'

// Which page belongs to which address. Layout is the frame around the shop. The others have their own.
const router = createBrowserRouter([
  {
    element: <Layout />,
    children: [
      { path: '/', element: <HomePage /> },
      { path: '/store', element: <StorePage /> },
      { path: '/products/:slug', element: <ProductPage /> },
      { path: '/orders', element: <RequireUser><OrdersPage /></RequireUser> },
      { path: '*', element: <NotFoundPage /> },
    ],
  },
  { path: '/login', element: <LoginPage /> },
  { path: '/register', element: <RegisterPage /> },
  { path: '/cart', element: <CartPage /> },
  { path: '/orders/:id', element: <RequireUser><OrderPage /></RequireUser> },
  { path: '/orders/:id/pay', element: <RequireUser><PayPage /></RequireUser> },
])

export default function App() {
  return (
    <AuthProvider>
      <CartProvider>
        <RouterProvider router={router} />
      </CartProvider>
    </AuthProvider>
  )
}
