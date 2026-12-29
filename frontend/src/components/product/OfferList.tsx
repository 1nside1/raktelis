import type { OfferData } from '../../api/types'
import { formatPrice } from '../../format'
import type { ApiResult } from '../../hooks/useApi'
import AddToCartButton from '../cart/AddToCartButton'
import { StarIcon, VerifiedIcon } from '../ui/icons'
import Price from './Price'

/** Every seller who has this product in stock, cheapest first. The server sorts them. */
export default function OfferList({ offers }: { offers: ApiResult<{ data: OfferData[] }> }) {
  const list = offers.data?.data

  return (
    <section aria-label="Offers">
      <h2 className="mb-[15px] text-lg leading-[23px] font-bold max-lg:px-5">
        {list && list.length > 0 && <span className="text-region">{list.length} </span>}
        {list?.length === 1 ? 'offer' : list?.length ? 'offers' : 'Offers'}
      </h2>

      {offers.failed && (
        <p role="alert" className="bg-row px-5 py-10 text-center text-soft">
          The offers could not be loaded.{' '}
          <button type="button" onClick={offers.retry} className="text-accent underline">
            Try again
          </button>
        </p>
      )}
      {!list && !offers.failed && <div aria-hidden="true" className="h-[226px] animate-pulse bg-row" />}
      {list?.length === 0 && <p className="bg-row px-5 py-10 text-center text-soft">No offers right now.</p>}

      <ul className="grid gap-2">
        {list?.map((offer) => (
          <Offer key={offer.id} offer={offer} />
        ))}
      </ul>
    </section>
  )
}

function Offer({ offer }: { offer: OfferData }) {
  const { seller } = offer

  return (
    <li className="flex min-h-[109px] items-center gap-[10px] bg-row p-5 max-lg:flex-wrap">
      <span
        aria-hidden="true"
        className="flex size-10 shrink-0 items-center justify-center rounded-full bg-linear-to-br from-region to-panel font-bold"
      >
        {seller.name[0]}
      </span>
      <div className="min-w-0 flex-1">
        <h3 className="flex items-center gap-[6px] text-sm leading-5">
          {seller.name}
          {seller.is_verified && (
            <>
              <VerifiedIcon className="size-4 text-region" />
              <span className="sr-only">Verified seller</span>
            </>
          )}
        </h3>
        <p className="mt-1 flex items-start gap-1 text-[11px] leading-4 text-link">
          <StarIcon className="size-4 text-accent" />
          <span>
            <strong>
              {seller.rating.toFixed(2)} {ratingWord(seller.rating)}
            </strong>{' '}
            rating <span className="whitespace-nowrap text-muted">({seller.sales_count.toLocaleString('en')} sales)</span>
          </span>
        </p>
      </div>
      <div className="shrink-0 text-right">
        <Price price={offer.price_cents} listPrice={offer.list_price_cents} discount={offer.discount_percent} />
        <p className={`text-xs leading-[18px] font-medium ${offer.stock === 1 ? 'text-region-limited' : 'text-muted'}`}>
          {offer.stock === 1 ? 'Only 1 key left' : `${offer.stock} keys in stock`}
        </p>
      </div>
      <AddToCartButton icon offerId={offer.id} price={offer.price_cents} name={`${seller.name}, ${formatPrice(offer.price_cents)}`} className="lg:ml-5" />
    </li>
  )
}

/** Sellers are rated from 0 to 10. */
function ratingWord(rating: number): string {
  if (rating >= 9.8) return 'Superb'
  if (rating >= 9.5) return 'Excellent'
  if (rating >= 9) return 'Great'
  return 'Good'
}
