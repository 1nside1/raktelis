import { createBrowserRouter, Navigate } from 'react-router'
import { RouterProvider } from 'react-router/dom'
import Layout from './components/layout/Layout'
import NotFoundPage from './pages/NotFoundPage'
import StorePage from './pages/StorePage'

// Which page belongs to which address. Layout is the frame around all of them.
const router = createBrowserRouter([
  {
    element: <Layout />,
    children: [
      { path: '/', element: <Navigate to="/store" replace /> }, // until the homepage exists (phase 3)
      { path: '/store', element: <StorePage /> },
      { path: '*', element: <NotFoundPage /> },
    ],
  },
])

export default function App() {
  return <RouterProvider router={router} />
}
