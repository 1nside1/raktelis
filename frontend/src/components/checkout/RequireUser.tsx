import type { ReactNode } from 'react'
import { Navigate, useLocation } from 'react-router'
import { useAuth } from '../../context/auth'

/** Orders belong to an account. A guest goes to the sign-in page and then comes back here. */
export default function RequireUser({ children }: { children: ReactNode }) {
  const { user, loading } = useAuth()
  const { pathname, search } = useLocation()

  if (loading) return <div className="min-h-screen bg-brand" />
  if (!user) return <Navigate to="/login" state={{ from: pathname + search }} replace />

  return children
}
