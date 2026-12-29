/** The shapes of the JSON our API returns. Money is always in euro cents. */

export type ProductCardData = {
  slug: string
  title: string
  name: string
  cover_url: string | null
  platform: string
  region: { slug: string; name: string }
  price_cents: number | null // null means sold out
  list_price_cents: number | null // null means no discount
  discount_percent: number | null
}

export type ProductPage = {
  data: ProductCardData[]
  meta: { current_page: number; last_page: number; total: number }
}

export type FilterOption = { slug: string; name: string; count: number }

export type FilterGroup = 'type' | 'platform' | 'genre' | 'region'

export type FilterOptions = Record<FilterGroup, FilterOption[]>
