import type { ReactNode } from 'react'
import { Link, useSearchParams } from 'react-router'
import { ChevronIcon } from '../ui/icons'

export default function Pagination({ current, last }: { current: number; last: number }) {
  const [params] = useSearchParams()

  if (last <= 1) return null

  function address(page: number) {
    const next = new URLSearchParams(params)
    next.set('page', String(page))
    return `?${next}`
  }

  // Five pages around the current one, plus the first and the last.
  const start = Math.max(1, Math.min(current - 2, last - 4))
  const pages = Array.from({ length: last }, (_, index) => index + 1).filter(
    (page) => page === 1 || page === last || (page >= start && page < start + 5),
  )

  return (
    <nav aria-label="Pages" className="mt-8 flex items-center flex-wrap justify-center gap-[10px] font-bold">
      <Arrow label="Previous page" to={current > 1 ? address(current - 1) : null}>
        <ChevronIcon className="size-5 rotate-90" />
      </Arrow>
      {pages.map((page, index) => (
        <span key={page} className="flex items-center gap-[10px]">
          {index > 0 && page - pages[index - 1] > 1 && <span>…</span>}
          <Link
            to={address(page)}
            aria-label={`Page ${page}`}
            aria-current={page === current ? 'page' : undefined}
            className={`px-[5px] py-1 hover:text-accent ${page === current ? 'text-accent' : ''}`}
          >
            {page}
          </Link>
        </span>
      ))}
      <Arrow label="Next page" to={current < last ? address(current + 1) : null}>
        <ChevronIcon className="size-5 -rotate-90" />
      </Arrow>
    </nav>
  )
}

/** On the first or last page there is nowhere to go, so the arrow is faded and not a link. */
function Arrow({ label, to, children }: { label: string; to: string | null; children: ReactNode }) {
  const style = 'flex size-[35px] items-center justify-center border border-white'

  return to ? (
    <Link to={to} aria-label={label} className={`${style} hover:border-accent hover:bg-chip`}>
      {children}
    </Link>
  ) : (
    <span aria-hidden="true" className={`${style} opacity-40`}>
      {children}
    </span>
  )
}
