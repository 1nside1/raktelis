import { useEffect, useRef, useState, type ReactNode } from 'react'
import { ChevronIcon } from '../ui/icons'

/** A list on phones. On larger screens a row that scrolls sideways, with arrows where there is more to see. */
export default function Carousel({ children }: { children: ReactNode }) {
  const row = useRef<HTMLDivElement>(null)
  const [canGo, setCanGo] = useState({ back: false, forward: false })

  function checkEnds() {
    // The observer can report once more just after you leave the page, when the row is already gone.
    if (!row.current) return

    const { scrollLeft, clientWidth, scrollWidth } = row.current
    setCanGo({ back: scrollLeft > 5, forward: scrollLeft + clientWidth < scrollWidth - 5 })
  }

  // The browser reports the row's size at the start and whenever it changes.
  useEffect(() => {
    const observer = new ResizeObserver(checkEnds)
    observer.observe(row.current!)
    return () => observer.disconnect()
  }, [])

  function scroll(direction: 1 | -1) {
    row.current!.scrollBy({ left: direction * row.current!.clientWidth * 0.8, behavior: 'smooth' })
  }

  const arrow = 'absolute top-1/2 z-10 hidden size-11 -translate-y-1/2 items-center justify-center rounded-full bg-white text-brand shadow-lg hover:bg-accent hover:text-black md:flex'

  return (
    <div className="relative">
      <div
        ref={row}
        onScroll={checkEnds}
        className="grid gap-[15px] [scrollbar-width:none] md:auto-cols-[200px] md:grid-flow-col md:justify-start md:gap-5 md:overflow-x-auto"
      >
        {children}
      </div>
      {canGo.back && (
        <button type="button" onClick={() => scroll(-1)} aria-label="Previous products" className={`left-0 lg:-left-[22px] ${arrow}`}>
          <ChevronIcon className="size-5 rotate-90" />
        </button>
      )}
      {canGo.forward && (
        <button type="button" onClick={() => scroll(1)} aria-label="More products" className={`right-0 lg:-right-[22px] ${arrow}`}>
          <ChevronIcon className="size-5 -rotate-90" />
        </button>
      )}
    </div>
  )
}
