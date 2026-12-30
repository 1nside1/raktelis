import type { OfferData } from './api/types.ts'
import type { Sort } from './sorts.ts'

/** The ways to sort the offers of a product. '' is the default. */
export const OFFER_SORTS: Sort[] = [
  { value: '', label: 'Price: Low to High' },
  { value: 'rating', label: 'Rating: Highest first' },
  { value: 'sales', label: 'Sales: Most first' },
]

/** Cheapest first. Two equal prices are settled by the id, so the order is always the same. The server does it too. */
function byPrice(a: OfferData, b: OfferData): number {
  return a.price_cents - b.price_cents || a.id - b.id
}

/** A sorted copy. Sellers with the same rating or sales are sorted by price. */
export function sortOffers(offers: OfferData[], sort: string): OfferData[] {
  return offers.toSorted((a, b) => {
    if (sort === 'rating') return b.seller.rating - a.seller.rating || byPrice(a, b)
    if (sort === 'sales') return b.seller.sales_count - a.seller.sales_count || byPrice(a, b)
    return byPrice(a, b)
  })
}

/**
 * The offer that gets the "Best price" mark, whatever the list is sorted by. The server sends only offers
 * in stock. Null when there is nothing to compare.
 */
export function bestOfferId(offers: OfferData[]): number | null {
  return offers.length > 1 ? sortOffers(offers, '')[0].id : null
}

/** The link under the price. While the offers are loading, or if they failed, it has no number. */
export function offersLabel(count?: number): string {
  if (!count) return 'See all offers'
  return count === 1 ? 'See the offer' : `See all ${count} offers`
}
