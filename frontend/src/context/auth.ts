import { createContext, useContext } from 'react'
import type { User } from '../api/types'

type Auth = {
  user: User | null // null means guest
  loading: boolean // true until the server has said who is signed in
  /** "path" is login, register or demo. Throws an ApiError when the server refuses. */
  signIn: (path: 'login' | 'register' | 'demo', form?: Record<string, string>) => Promise<void>
  signOut: () => Promise<void>
}

export const AuthContext = createContext<Auth | null>(null)

/** Who is signed in. Works in every component inside <AuthProvider>. */
export function useAuth(): Auth {
  return useContext(AuthContext)!
}
