export type Sort = { value: string; label: string }

const others: Sort[] = [
  { value: 'price_asc', label: 'Price: Low to High' },
  { value: 'price_desc', label: 'Price: High to Low' },
  { value: 'newest', label: 'Date: Newest First' },
]

/**
 * The ways to sort the store. The value goes into the address, and '' is the default:
 * the best match for a search, and the most popular products without one.
 */
export function sortChoices(searching: boolean): Sort[] {
  return searching
    ? [{ value: '', label: 'Best match' }, { value: 'popular', label: 'Popularity: Most popular' }, ...others]
    : [{ value: '', label: 'Popularity: Most popular' }, ...others]
}
