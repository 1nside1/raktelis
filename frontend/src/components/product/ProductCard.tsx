import { Link } from 'react-router'
import type { ProductCardData } from '../../api/types'
import { formatPrice } from '../../format'
import { worksHere } from '../../regions'
import AddToCartButton from '../cart/AddToCartButton'
import { SoldOutIcon } from '../ui/icons'
import ProductCover from './ProductCover'

/**
 * One product. On phones the cover is on the left, on larger screens it is on top.
 * With a mouse, the two buttons wait below the edge of the card until you point at it: see .card in index.css.
 */
export default function ProductCard({ product }: { product: ProductCardData }) {
  const soldOut = product.price_cents === null
  const faded = soldOut ? 'opacity-50' : ''
  const regionColor = worksHere(product.region.slug) ? 'text-region' : 'text-region-limited'
  const page = `/products/${product.slug}`

  return (
    <article
      className={`card relative isolate flex min-h-[142px] border min-[410px]:min-h-[172px] bg-card p-[7px] md:h-full md:flex-col md:overflow-clip md:p-0 ${soldOut ? 'border-card' : 'border-mint'}`}
    >
      {/* On larger screens the picture is 95px taller than its place, which is the height of the buttons.
          -z-10 puts it behind the text, and the text covers what it does not need. */}
      <div className={`relative h-[98px] w-[70px] shrink-0 overflow-hidden min-[410px]:h-[133px] min-[410px]:w-[95px] md:-z-10 md:aspect-[225/207] md:h-auto md:w-full md:flex-1 md:overflow-visible ${faded}`}>
        <div className={`absolute inset-0 ${soldOut ? '' : 'md:-bottom-[95px]'}`}>
          {/* A new key resets the "image is broken" state when another product takes this place. */}
          <ProductCover key={product.cover_url} title={product.title} url={product.cover_url} />
        </div>
        <p className={`${soldOut ? '' : 'card-platform'} max-[409px]:hidden absolute inset-x-0 bottom-0 truncate bg-black/60 px-1 text-center text-[10px] leading-[22px] font-bold`}>
          {product.platform}
        </p>
      </div>

      <div className={`${soldOut ? '' : 'card-text'} flex min-w-0 flex-1 flex-col bg-card pl-2 md:flex-none md:px-[15px] md:pt-[13px] md:pb-[15px]`}>
        <h3 title={product.name} className={`line-clamp-2 text-xs leading-[18px] font-bold md:h-9 ${faded}`}>
          {/* "after" makes the whole card clickable. The buttons lie above it with z-10. */}
          <Link to={page} className="after:absolute after:inset-0 focus-visible:outline-none focus-visible:after:outline-2 focus-visible:after:-outline-offset-2 focus-visible:after:outline-accent">
            {product.name}
          </Link>
        </h3>
        <p className={`mt-[5px] text-xs leading-[18px] font-bold uppercase ${regionColor} ${faded}`}>
          {product.region.name}
          {/* On narrow phones the cover is too small for its platform bar. */}
          <span className="font-medium text-muted normal-case min-[410px]:hidden"> · {product.platform}</span>
        </p>

        <div className="mt-auto flex items-end justify-between md:mt-1 md:block">
          {product.price_cents === null ? (
            <p className="flex items-center gap-[10px] pb-2 text-[15px] md:pt-6">
              <SoldOutIcon className="size-[26px]" />
              Sold out
            </p>
          ) : (
            <>
              <div>
                <p className="text-xs leading-[18px] font-bold text-muted">
                  {/* The design drops "From" on phones when there is a crossed-out price. */}
                  <span className={product.list_price_cents !== null ? 'max-md:hidden' : ''}>From </span>
                  {product.list_price_cents !== null && (
                    <>
                      <s>{formatPrice(product.list_price_cents)}</s>{' '}
                      <span className="text-discount">-{product.discount_percent}%</span>
                    </>
                  )}
                </p>
                <p className="text-xl leading-6 font-bold md:text-[22px]">{formatPrice(product.price_cents)}</p>
              </div>
              <div className="relative z-10 md:hidden">
                <AddToCartButton icon offerId={product.offer_id!} price={product.price_cents} name={product.name} />
              </div>
              <div className="relative z-10 mt-[15px] grid gap-[10px] max-md:hidden">
                <AddToCartButton offerId={product.offer_id!} price={product.price_cents} name={product.name} />
                <Link to={`${page}#offers`} className="border border-white text-center text-[15px] leading-[33px] font-bold hover:bg-white hover:text-black">
                  View offers
                </Link>
              </div>
            </>
          )}
        </div>
      </div>
    </article>
  )
}
