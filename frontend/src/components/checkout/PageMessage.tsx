import type { ReactNode } from 'react'

/** A page that has only a title, a sentence and what to do next. */
export default function PageMessage({ title, children }: { title: string; children: ReactNode }) {
  return (
    <div className="px-5 py-16 text-center">
      <h1 className="text-2xl font-bold">{title}</h1>
      <div className="mt-3 grid justify-items-center gap-6 text-soft">{children}</div>
    </div>
  )
}
