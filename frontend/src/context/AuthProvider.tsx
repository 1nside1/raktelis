import { useEffect, useState, type ReactNode } from 'react'
import { getJson, postJson } from '../api/client'
import type { User } from '../api/types'
import { AuthContext } from './auth'

type Answer = { data: User | null }

/** Asks the server once who is signed in and shares the answer with all components. */
export default function AuthProvider({ children }: { children: ReactNode }) {
  const [user, setUser] = useState<User | null>(null)
  const [loading, setLoading] = useState(true)

  useEffect(() => {
    getJson<Answer>('/auth/me')
      .then((answer) => setUser(answer.data))
      .catch(() => {}) // the shop also works for guests
      .finally(() => setLoading(false))
  }, [])

  async function signIn(path: string, form = {}) {
    const answer = await postJson<Answer>(`/auth/${path}`, form)
    setUser(answer.data)
  }

  async function signOut() {
    await postJson('/auth/logout')
    setUser(null)
  }

  return <AuthContext value={{ user, loading, signIn, signOut }}>{children}</AuthContext>
}
