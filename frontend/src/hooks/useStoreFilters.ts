import { useSearchParams } from 'react-router'
import type { FilterGroup } from '../api/types'

/**
 * What the address says right now. "params" below is from the last time the page was drawn, so after
 * two quick clicks it could still miss the first one.
 */
function currentParams() {
  return new URLSearchParams(window.location.search)
}

/** The store keeps its filters in the address, so links, reload and the Back button work. */
export function useStoreFilters() {
  const [params, setParams] = useSearchParams()

  /** Changes some filters and returns to page 1. An empty value removes the filter. */
  function setFilters(changes: Record<string, string>) {
    const next = currentParams()
    next.delete('page')

    for (const [name, value] of Object.entries(changes)) {
      if (value) next.set(name, value)
      else next.delete(name)
    }

    setParams(next, { preventScrollReset: true })
  }

  /** The chosen values of one group: "steam,gog" becomes ['steam', 'gog']. */
  function selected(group: FilterGroup): string[] {
    return params.get(group)?.split(',') ?? []
  }

  function toggle(group: FilterGroup, slug: string) {
    const current = currentParams().get(group)?.split(',') ?? []
    const next = current.includes(slug) ? current.filter((item) => item !== slug) : [...current, slug]
    setFilters({ [group]: next.join(',') })
  }

  return { params, setFilters, selected, toggle }
}
