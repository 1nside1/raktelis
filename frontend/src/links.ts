import type { Suggestions } from './api/types'

/** Store pages linked from the header, the menu and the footer. */
type NavLink = { label: string; to: string }

/** The results page for a search text. */
export function searchLink(text: string): string {
  return `/store?q=${encodeURIComponent(text)}`
}

/** Where each row under the search box leads, from top to bottom: titles, products, then all results. */
export function suggestionLinks({ titles, products, total }: Suggestions, text: string): string[] {
  if (total === 0) return []

  return [...titles.map(searchLink), ...products.map((product) => `/products/${product.slug}`), searchLink(text)]
}

export const allProducts: NavLink = { label: 'All products', to: '/store' }

export const productLinks: NavLink[] = [
  { label: 'Games', to: '/store?type=game' },
  { label: 'Gift cards', to: '/store?type=gift_card' },
  { label: 'Top-ups', to: '/store?type=top_up' },
]

export const dealLinks: NavLink[] = [
  { label: 'Games under €10', to: '/store?type=game&max_price=1000' },
  { label: 'New releases', to: '/store?type=game&sort=newest' },
]

export const platformLinks: NavLink[] = [
  { label: 'Steam', to: '/store?platform=steam' },
  { label: 'Xbox', to: '/store?platform=xbox-live' },
  { label: 'PlayStation', to: '/store?platform=psn' },
  { label: 'Nintendo', to: '/store?platform=nintendo' },
]
