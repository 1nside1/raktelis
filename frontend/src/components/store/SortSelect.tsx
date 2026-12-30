import { useStoreFilters } from '../../hooks/useStoreFilters'
import { sortChoices } from '../../sorts'
import SortMenu from '../ui/SortMenu'

/** Sorting the store on large screens. On phones, sorting is in the filter panel. */
export default function SortSelect() {
  const { params, setFilters } = useStoreFilters()

  return (
    <SortMenu
      label="Sort by"
      choices={sortChoices(params.has('q'))}
      value={params.get('sort') ?? ''}
      onChange={(sort) => setFilters({ sort })}
    />
  )
}
