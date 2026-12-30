import type { FilterGroup, FilterOption } from './api/types.ts'

/** The filters with checkboxes, in order. "label" is for one choice, "title" is the heading in the filter panel. */
export const FILTER_GROUPS: { group: FilterGroup; label: string; title: string }[] = [
  { group: 'type', label: 'Type', title: 'Product type' },
  { group: 'platform', label: 'Platform', title: 'Platforms' },
  { group: 'genre', label: 'Genre', title: 'Genre' },
  { group: 'region', label: 'Region', title: 'Regions' },
]

/** The choices worth showing. One without products is hidden, unless it is ticked: then you must be able to untick it. */
export function usefulOptions(options: FilterOption[], chosen: string[]): FilterOption[] {
  return options.filter((option) => option.count > 0 || chosen.includes(option.slug))
}
