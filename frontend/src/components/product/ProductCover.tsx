import { useState } from 'react'

/** The cover image. If there is none, or it does not load, a cover is drawn with the title. */
export default function ProductCover({ title, url }: { title: string; url: string | null }) {
  const [broken, setBroken] = useState(false)

  if (!url || broken) {
    return (
      <div className="flex size-full items-center justify-center bg-linear-to-br from-panel to-ink px-2 pb-6 text-center text-[11px] font-bold md:px-5 md:text-xl">
        <span className="line-clamp-5">{title}</span>
      </div>
    )
  }

  // The name is written next to the image, so the image needs no text of its own.
  return <img src={url} alt="" loading="lazy" onError={() => setBroken(true)} className="size-full object-cover" />
}
