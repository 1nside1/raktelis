import { useState } from 'react'

type Props = { title: string; url: string | null; size?: keyof typeof TEXT }

/** How big the title on a drawn cover is. */
const TEXT = {
  large: 'px-2 pb-6 text-[11px] md:px-5 md:text-xl',
  small: 'px-1 text-[9px] leading-3 lg:text-xs',
  tiny: 'px-[2px] text-[8px] leading-[10px]',
}

/** The cover image. If there is none, or it does not load, a cover is drawn with the title. */
export default function ProductCover({ title, url, size = 'large' }: Props) {
  const [broken, setBroken] = useState(false)

  if (!url || broken) {
    return (
      <div className={`flex size-full items-center justify-center bg-linear-to-br from-panel to-ink text-center font-bold ${TEXT[size]}`}>
        <span className="line-clamp-5">{title}</span>
      </div>
    )
  }

  // The name is written next to the image, so the image needs no text of its own.
  return <img src={url} alt="" loading="lazy" onError={() => setBroken(true)} className="size-full object-cover" />
}
