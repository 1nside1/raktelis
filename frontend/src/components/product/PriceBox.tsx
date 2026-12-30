import { Link } from 'react-router'
import type { ProductDetails } from '../../api/types'
import AddToCartButton from '../cart/AddToCartButton'
import { offersLabel } from '../../offers'
import { SoldOutIcon } from '../ui/icons'
import Price from './Price'

/** The current price, or what to do when the product is sold out. The offers arrive later than the product. */
export default function PriceBox({ product, offerCount }: { product: ProductDetails; offerCount?: number }) {
  const link = 'block border-t border-brand py-3 text-center text-[15px] text-accent hover:underline'

  if (product.price_cents === null) {
    // Similar products: the same genre, or the same type for gift cards and top-ups.
    const similar = product.genre
      ? { label: `Browse ${product.genre.name} games`, to: `/store?type=game&genre=${product.genre.slug}` }
      : { label: `Browse ${product.type.name.toLowerCase()}`, to: `/store?type=${product.type.slug}` }

    return (
      <section aria-label="Price" className="bg-panel shadow-lg">
        <div className="p-5">
          <p className="flex items-center gap-3 text-xl font-bold">
            <SoldOutIcon className="size-[30px]" />
            Sold out
          </p>
          <p className="mt-2 text-sm text-soft">No seller has a key right now.</p>
        </div>
        <Link to={similar.to} className={link}>
          {similar.label}
        </Link>
      </section>
    )
  }

  return (
    <section aria-label="Price" className="bg-panel shadow-lg">
      <div className="p-5">
        <h2 className="mb-5 text-[10px] leading-3 font-bold text-accent uppercase">Best price</h2>
        <Price price={product.price_cents} listPrice={product.list_price_cents} discount={product.discount_percent} large />
        <AddToCartButton offerId={product.offer_id!} price={product.price_cents} name={product.name} className="mt-5" />
      </div>
      <Link to="#offers" className={link}>
        {offersLabel(offerCount)}
      </Link>
    </section>
  )
}
