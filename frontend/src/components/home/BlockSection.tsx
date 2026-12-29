import type { ReactNode } from 'react'
import { Link } from 'react-router'

type Props = { title: string; link?: string | null; children: ReactNode }

/** The frame of a homepage block: title, content, and "Show all" when the server sent a link. */
export default function BlockSection({ title, link, children }: Props) {
  return (
    <section aria-label={title} className="even:bg-row">
      <div className="mx-auto max-w-[1240px] px-5 py-10 lg:pt-[50px]">
        <h2 className="mb-5 text-xl leading-[25px] font-bold lg:mb-[30px] lg:text-[30px] lg:leading-[38px]">{title}</h2>
        {children}
        {link && (
          <Link
            to={link}
            aria-label={`Show all: ${title}`}
            className="mx-auto mt-10 flex h-9 w-[194px] items-center justify-center border border-white text-[15px] font-bold hover:border-accent hover:text-accent lg:mt-[50px]"
          >
            Show all
          </Link>
        )}
      </div>
    </section>
  )
}
