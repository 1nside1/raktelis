import { useState } from 'react'
import { coverStyle, type CoverStyle } from '../../coverStyle'

type Props = { title: string; url: string | null; size?: keyof typeof TEXT }

/** How big the text on a drawn cover is. "Amount" is the value of a gift card. */
const TEXT = {
  large: { name: 'px-1 text-[11px] leading-[14px] min-[410px]:pb-6 md:px-5 md:pb-16 md:text-xl md:leading-7', amount: 'text-sm leading-[17px] md:text-[28px] md:leading-8' },
  small: { name: 'text-[8px] leading-[10px] lg:px-1 lg:text-xs', amount: 'text-[11px] leading-3 lg:text-base lg:leading-5' },
  tiny: { name: 'px-[2px] text-[8px] leading-[10px]', amount: 'text-[11px] leading-3' },
}

/** The cover image. If there is none, or it does not load, a cover is drawn with the title. */
export default function ProductCover({ title, url, size = 'large' }: Props) {
  const [broken, setBroken] = useState(false)

  if (!url || broken) return <DrawnCover title={title} size={size} />

  // The name is written next to the image, so the image needs no text of its own.
  return <img src={url} alt="" loading="lazy" onError={() => setBroken(true)} className="size-full object-cover" />
}

function DrawnCover({ title, size }: { title: string; size: keyof typeof TEXT }) {
  const { color, shape, name, amount } = coverStyle(title)

  return (
    <div className={`relative flex size-full flex-col items-center justify-center gap-1 overflow-hidden bg-linear-to-br text-center font-bold ${color} ${TEXT[size].name}`}>
      <Shape shape={shape} />
      <span className="relative line-clamp-5">{name}</span>
      {amount && (
        <span className={`relative ${TEXT[size].amount}`}>
          {/* A line may end between "2800" and "V-Bucks", but not at the hyphen. */}
          <span className="whitespace-nowrap">{amount.split(' ')[0]}</span> <span className="whitespace-nowrap">{amount.split(' ')[1]}</span>
        </span>
      )}
    </div>
  )
}

/** Our own simple drawings, no logos. They are so faint that the text stays easy to read. */
function Shape({ shape }: { shape: CoverStyle['shape'] }) {
  return (
    <svg viewBox="0 0 100 150" preserveAspectRatio="xMidYMid slice" fill="none" stroke="white" strokeWidth="7" aria-hidden="true" className="absolute inset-0 size-full opacity-10">
      {shape === 'rings' && [18, 38, 58, 78].map((radius) => <circle key={radius} cx="95" cy="15" r={radius} />)}
      {shape === 'stripes' && [10, 40, 70, 100, 130, 160].map((y) => <path key={y} d={`M-10 ${y + 30} 110 ${y - 40}`} />)}
      {shape === 'squares' && [14, 40, 66].map((half) => <path key={half} d={`M10 ${130 - half}l${half} ${half}-${half} ${half}-${half}-${half}z`} />)}
    </svg>
  )
}
