import { Link } from 'react-router'
import type { CategoryData, HomeBlockInfo } from '../../api/types'
import { useApi } from '../../hooks/useApi'
import GenreIcon from '../ui/GenreIcon'
import BlockError from './BlockError'
import BlockSection from './BlockSection'

/** Tiles that open the store with one genre chosen. */
export default function CategoriesBlock({ block }: { block: HomeBlockInfo }) {
  const { data, failed, retry } = useApi<{ data: CategoryData[] }>(`/home/blocks/${block.type}`)

  if (failed) return <BlockError title={block.title} onRetry={retry} />
  if (data?.data.length === 0) return null

  return (
    <BlockSection title={block.title} link={block.link}>
      {/* The seventh tile would stand alone on phones, so it is left out there. */}
      <ul className="grid grid-cols-3 gap-5 lg:grid-cols-7 max-lg:[&>:nth-child(7)]:hidden">
        {data
          ? data.data.map((category) => (
              <li key={category.slug}>
                <Link
                  to={category.link}
                  className="flex h-[140px] flex-col items-center justify-between bg-panel py-[14px] text-[13px] font-bold shadow-lg hover:text-accent"
                >
                  <span>
                    {category.count}
                    <span className="sr-only"> products in</span>
                  </span>
                  <GenreIcon slug={category.slug} />
                  <span>{category.name}</span>
                </Link>
              </li>
            ))
          : Array.from({ length: 7 }, (_, index) => <li key={index} aria-hidden="true" className="h-[140px] animate-pulse bg-panel" />)}
      </ul>
    </BlockSection>
  )
}
