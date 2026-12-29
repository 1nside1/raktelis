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

/** One entry of the homepage's block list. The content comes from /home/blocks/{type}. */
export type HomeBlockInfo = { type: string; title: string; link: string | null }

export type BannerData = {
  id: number
  title: string
  subtitle: string | null
  image_url: string | null
  link: string
}

export type CategoryData = { slug: string; name: string; count: number; link: string }

export type ProductDetails = ProductCardData & {
  platform_slug: string
  type: { slug: string; name: string }
  genre: { slug: string; name: string } | null // gift cards and top-ups have none
  description: string
  developer: string | null
  publisher: string | null
  release_date: string | null // "2015-04-14"
}

export type OfferData = {
  id: number
  price_cents: number
  list_price_cents: number | null
  discount_percent: number | null
  stock: number
  seller: { name: string; rating: number; sales_count: number; is_verified: boolean }
}
