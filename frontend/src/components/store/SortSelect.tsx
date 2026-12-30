import { useStoreFilters } from '../../hooks/useStoreFilters'
import { sortChoices } from '../../sorts'
import { ChevronIcon, SortIcon } from '../ui/icons'

/** Sorting on large screens. index.css styles the open list. On phones, sorting is in the filter panel. */
export default function SortSelect() {
  const { params, setFilters } = useStoreFilters()

  return (
    <div className="group relative flex items-center gap-2 font-bold hover:text-accent has-open:text-accent">
      <SortIcon className="size-5" />
      <select
        aria-label="Sort by"
        value={params.get('sort') ?? ''}
        onChange={(event) => setFilters({ sort: event.target.value })}
        className="sort-select field-sizing-content cursor-pointer appearance-none border-0 p-0 pr-5 *:bg-chip"
      >
        {sortChoices(params.has('q')).map((sort) => (
          <option key={sort.value} value={sort.value}>
            {sort.label}
          </option>
        ))}
      </select>
      <ChevronIcon className="pointer-events-none absolute right-0 size-[14px] group-has-open:rotate-180" />
    </div>
  )
}
