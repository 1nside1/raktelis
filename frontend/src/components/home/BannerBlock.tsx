import { useState } from 'react'
import { Link } from 'react-router'
import type { BannerData, HomeBlockInfo } from '../../api/types'
import { useApi } from '../../hooks/useApi'
import BlockError from './BlockError'

/** Banners side by side. On larger screens one is wide, and pointing at another one opens that instead. */
export default function BannerBlock({ block }: { block: HomeBlockInfo }) {
  const { data, failed, retry } = useApi<{ data: BannerData[] }>(`/home/blocks/${block.type}`)
  const [open, setOpen] = useState(0)

  if (failed) return <BlockError title={block.title} onRetry={retry} />
  if (!data) return <div aria-hidden="true" className="h-[195px] animate-pulse bg-panel md:h-[285px]" />

  return (
    <ul aria-label={block.title} className="flex overflow-x-auto [scrollbar-width:none] md:overflow-hidden">
      {data.data.map((banner, index) => (
        <li
          key={banner.id}
          onMouseEnter={() => setOpen(index)}
          onFocus={() => setOpen(index)}
          className={`h-[195px] min-w-1/4 flex-1 transition-[flex-grow] duration-300 md:h-[285px] md:min-w-0 ${index === open ? 'md:grow-[7]' : ''}`}
        >
          <Banner banner={banner} open={index === open} artwork={ARTWORK[index % ARTWORK.length]} />
        </li>
      ))}
    </ul>
  )
}

// Backgrounds for banners without an image. Neighbours get different ones.
const ARTWORK = [
  'from-[#7c3aed] to-[#1f0a4d]',
  'from-[#0f8f7c] to-[#150733]',
  'from-[#5825cc] to-[#150733]',
  'from-[#b8246e] to-[#2c0e6c]',
]

type BannerProps = { banner: BannerData; open: boolean; artwork: string }

function Banner({ banner, open, artwork }: BannerProps) {
  const [broken, setBroken] = useState(false)

  return (
    <Link
      to={banner.link}
      className={`relative flex h-full flex-col justify-end overflow-hidden bg-linear-to-br p-3 focus-visible:-outline-offset-4 md:p-5 ${artwork} ${open ? 'md:justify-center md:pl-10 lg:pl-[120px]' : ''}`}
    >
      {banner.image_url && !broken ? (
        <img src={banner.image_url} alt="" onError={() => setBroken(true)} className="absolute inset-0 size-full object-cover" />
      ) : (
        <KeyArtwork />
      )}
      {/* Darkens the picture behind the text, so the text can always be read. */}
      <span className={`absolute inset-0 bg-linear-to-t from-black/80 to-transparent to-70% ${open ? 'md:bg-linear-to-r' : ''}`} />

      <span className={`relative text-sm leading-[18px] font-bold md:text-lg md:leading-6 ${open ? 'md:text-[42px] md:leading-[50px]' : ''}`}>
        {banner.title}
      </span>
      {open && (
        <span className="relative hidden md:block">
          <span className="mt-2 block text-lg font-medium">{banner.subtitle}</span>
          <span className="mt-5 inline-block bg-accent px-8 py-[9px] text-[15px] font-bold text-black">Shop now</span>
        </span>
      )}
    </Link>
  )
}

/** Our own drawing for banners without an image: the key from the logo. */
function KeyArtwork() {
  return (
    <svg
      viewBox="0 0 32 24"
      fill="none"
      strokeWidth="4"
      strokeLinecap="round"
      aria-hidden="true"
      className="absolute top-2 right-0 h-[90px] w-[120px] translate-x-1/6 -rotate-30 md:top-1/2 md:right-[8%] md:h-[210px] md:w-[280px] md:-translate-y-1/2"
    >
      <path d="M22 13v6" stroke="var(--color-mint)" />
      <circle cx="9" cy="12" r="6" stroke="var(--color-accent)" />
      <path d="M15 12h14" stroke="var(--color-accent)" />
    </svg>
  )
}
