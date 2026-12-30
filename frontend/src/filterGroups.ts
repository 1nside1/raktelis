import type { FilterGroup } from './api/types'

/** The filters with checkboxes, in order. "label" is for one choice, "title" is the heading in the filter panel. */
export const FILTER_GROUPS: { group: FilterGroup; label: string; title: string }[] = [
  { group: 'type', label: 'Type', title: 'Product type' },
  { group: 'platform', label: 'Platform', title: 'Platforms' },
  { group: 'genre', label: 'Genre', title: 'Genre' },
  { group: 'region', label: 'Region', title: 'Regions' },
]
