/** The shapes of the JSON our API returns. Money is always in euro cents. */

export type ProductCardData = {
  slug: string
  title: string
  name: string
  cover_url: string | null
  platform: string
  region: { slug: string; name: string }
  price_cents: number | null // null means sold out
  offer_id: number | null // the offer with this price
  list_price_cents: number | null // null means no discount
  discount_percent: number | null
}

export type ProductPage = {
  data: ProductCardData[]
  meta: { current_page: number; last_page: number; total: number; match: SearchMatch | null } // null: not a search
}

/** How a search text was found: "similar" is only after forgiving typos. The filters do not change it. */
export type SearchMatch = 'direct' | 'similar' | 'none'

/** The list under the search box. */
export type Suggestions = { match: SearchMatch; titles: string[]; products: ProductCardData[]; total: number }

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
  versions_count: number // how many other versions there are
}

export type OfferData = {
  id: number
  price_cents: number
  list_price_cents: number | null
  discount_percent: number | null
  stock: number
  seller: { name: string; rating: number; sales_count: number; is_verified: boolean }
}

export type User = { name: string; email: string; is_demo: boolean }

/** The cart with current prices, from /cart/quote. */
export type CartQuote = { lines: CartLineData[]; item_count: number; total_cents: number }

export type CartLineData = {
  offer_id: number
  product: { slug: string; title: string; name: string; cover_url: string | null } | null // null: the offer is gone
  seller: string | null
  price_cents: number | null // null means sold out
  quantity: number
  max_quantity: number // 0 means sold out
  total_cents: number
}

/** "expired" is a pending order whose 15 minutes are over. */
export type OrderStatus = 'pending' | 'paid' | 'failed' | 'cancelled' | 'expired'

export type OrderItemData = {
  offer_id: number
  name: string // name, seller and price are from the moment the order was placed
  seller: string
  unit_price_cents: number
  quantity: number
  total_cents: number
  product: { slug: string; title: string; cover_url: string | null; platform: string; platform_slug: string }
  keys?: string[] // only from /orders/{id}, and empty until the order is paid
}

export type OrderData = {
  id: string
  checkout_token: string
  status: OrderStatus
  total_cents: number
  created_at: string // "2026-12-30T10:00:00Z"
  seconds_left: number // time to pay
  items: OrderItemData[]
}

export type OrderAnswer = { data: OrderData }

export type OrdersAnswer = { data: OrderData[]; meta: { current_page: number; last_page: number } }
