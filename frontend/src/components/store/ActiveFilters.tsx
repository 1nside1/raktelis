import { Link } from 'react-router'
import type { FilterGroup, FilterOptions } from '../../api/types'
import { formatPrice } from '../../format'
import { useStoreFilters } from '../../hooks/useStoreFilters'
import { CloseIcon } from '../ui/icons'

const GROUPS: { group: FilterGroup; label: string }[] = [
  { group: 'type', label: 'Type' },
  { group: 'platform', label: 'Platform' },
  { group: 'genre', label: 'Genre' },
  { group: 'region', label: 'Region' },
]

/** The chosen filters as removable chips. */
export default function ActiveFilters({ options }: { options: FilterOptions | null }) {
  const { params, setFilters, selected, toggle } = useStoreFilters()
  const text = params.get('q')
  const min = params.get('min_price')
  const max = params.get('max_price')

  const chips = GROUPS.flatMap(({ group, label }) =>
    selected(group).map((slug) => ({
      label,
      value: options?.[group].find((option) => option.slug === slug)?.name ?? slug,
      remove: () => toggle(group, slug),
    })),
  )

  if (text) {
    // Without a search, "Most popular" is the default again, so it leaves the address too.
    const sort = params.get('sort') ?? ''
    chips.unshift({ label: 'Text', value: text, remove: () => setFilters({ q: '', sort: sort === 'popular' ? '' : sort }) })
  }
  if (min) {
    chips.push({ label: 'From', value: formatPrice(Number(min)), remove: () => setFilters({ min_price: '' }) })
  }
  if (max) {
    chips.push({ label: 'Up to', value: formatPrice(Number(max)), remove: () => setFilters({ max_price: '' }) })
  }

  if (chips.length === 0) return null

  return (
    <div className="mb-5 flex flex-wrap items-center gap-2">
      {chips.map((chip) => (
        <span key={`${chip.label} ${chip.value}`} className="flex h-[30px] items-center gap-1 rounded-full bg-chip pr-2 pl-4 text-sm">
          <span className="font-medium">{chip.label}:</span>
          <span className="max-w-48 truncate text-soft">{chip.value}</span>
          <button type="button" onClick={chip.remove} aria-label={`Remove ${chip.label}: ${chip.value}`} className="p-1">
            <CloseIcon className="size-[14px]" />
          </button>
        </span>
      ))}
      <Link to="/store" className="ml-2 text-[15px] text-accent hover:underline">
        Clear all
      </Link>
    </div>
  )
}
