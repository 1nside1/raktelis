import type { ProductCardData } from '../../api/types'
import { formatPrice } from '../../format'
import { SoldOutIcon } from '../ui/icons'
import ProductCover from './ProductCover'

// Keys for these regions work in Lithuania. The design shows all other regions in pink.
const REGIONS_THAT_WORK_HERE = ['global', 'europe']

/** One product. On phones the cover is on the left, on larger screens it is on top. */
export default function ProductCard({ product }: { product: ProductCardData }) {
  const soldOut = product.price_cents === null
  const faded = soldOut ? 'opacity-50' : ''
  const regionColor = REGIONS_THAT_WORK_HERE.includes(product.region.slug) ? 'text-region' : 'text-region-limited'

  return (
    <article
      className={`flex min-h-[142px] border min-[410px]:min-h-[172px] bg-card p-[7px] md:h-[458px] md:flex-col md:p-0 ${soldOut ? 'border-card' : 'border-mint'}`}
    >
      <div className={`relative h-[98px] w-[70px] shrink-0 overflow-hidden min-[410px]:h-[133px] min-[410px]:w-[95px] md:h-[304px] md:w-full ${faded}`}>
        {/* A new key resets the "image is broken" state when another product takes this place. */}
        <ProductCover key={product.cover_url} title={product.title} url={product.cover_url} />
        <p className="max-[409px]:hidden absolute inset-x-0 bottom-0 truncate bg-black/60 px-1 text-center text-[10px] leading-[22px] font-bold">
          {product.platform}
        </p>
      </div>

      <div className="flex min-w-0 flex-1 flex-col pl-2 md:px-[15px] md:pt-[13px] md:pb-3">
        <h2
          title={product.name}
          className={`line-clamp-2 text-xs leading-[18px] font-bold ${faded}`}
        >
          {product.name}
        </h2>
        <p className={`mt-[5px] text-xs leading-[18px] font-bold uppercase ${regionColor} ${faded}`}>
          {product.region.name}
        </p>

        <div className="mt-auto">
          {product.price_cents === null ? (
            <p className="flex items-center gap-[10px] pb-2 text-[15px]">
              <SoldOutIcon className="size-[26px]" />
              Sold out
            </p>
          ) : (
            <>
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
            </>
          )}
        </div>
      </div>
    </article>
  )
}
