import { useEffect, useState } from 'react'
import { getJson } from './api/client'

type DatabaseHealth = { database: string }

export default function App() {
  const [database, setDatabase] = useState('checking…')

  // The empty list at the end means: run this once, after the page first appears.
  useEffect(() => {
    getJson<DatabaseHealth>('/health/db')
      .then((health) => setDatabase(health.database))
      .catch(() => setDatabase('unavailable'))
  }, [])

  return (
    <div className="flex min-h-screen flex-col bg-brand text-white">
      <main className="flex flex-1 flex-col items-center justify-center gap-3 px-4 text-center">
        <h1 className="text-5xl font-bold">raktelis</h1>
        <p>A game key marketplace is being built here.</p>
        <p role="status">Database: {database}</p>
      </main>
      <footer className="bg-ink px-4 py-6 text-center text-sm">
        Student demo, not affiliated with Eneba
      </footer>
    </div>
  )
}
