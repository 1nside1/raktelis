import type { ReactNode } from 'react'

/** Keeps the content of a page in the middle, with space around it. */
export default function Container({ children }: { children: ReactNode }) {
  return <div className="mx-auto w-full max-w-[1240px] px-5 pt-[30px] pb-10">{children}</div>
}
