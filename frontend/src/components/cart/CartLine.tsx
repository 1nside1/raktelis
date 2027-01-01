import { Link } from 'react-router'
import type { CartLineData } from '../../api/types'
import { MAX_QUANTITY, useCart, type CartItem } from '../../context/cart'
import { formatPrice } from '../../format'
import ProductCover from '../product/ProductCover'
import { TrashIcon } from '../ui/icons'

/** One offer in the cart: "item" is what the browser remembers, "line" is what the server says now. */
export default function CartLine({ item, line }: { item: CartItem; line: CartLineData }) {
  const { setQuantity, remove } = useCart()
  const { product } = line
  const name = product?.name ?? 'This offer no longer exists'
  const soldOut = line.max_quantity === 0
  // From the browser's own cart, so it follows every click at once. "line" only changes when the server answers.
  const quantity = Math.min(item.quantity, line.max_quantity)
  const faded = soldOut ? 'opacity-50' : ''

  const step = 'flex size-9 items-center justify-center text-xl font-bold hover:text-accent disabled:text-white/40'

  return (
    <li className="flex gap-[10px] bg-cart-row max-lg:p-5 lg:min-h-[127px] lg:gap-5">
      <div className={`relative shrink-0 overflow-hidden max-lg:h-[70px] max-lg:w-[50px] lg:w-[90px] ${faded}`}>
        <div className="absolute inset-0">
          <ProductCover size="small" title={product?.title ?? '?'} url={product?.cover_url ?? null} />
        </div>
      </div>

      <div className="flex min-w-0 flex-1 flex-col lg:py-[10px] lg:pr-5">
        <div className="flex items-start justify-between gap-3">
          <div className={`min-w-0 pt-[1px] ${faded}`}>
            {line.seller && (
              <p className="text-[13px] leading-[18px] font-medium">
                Sold by <strong>{line.seller}</strong>
              </p>
            )}
            <h2 className="mt-[5px] text-sm leading-[19px] font-bold">
              {product ? (
                <Link to={`/products/${product.slug}`} className="hover:text-accent">
                  {name}
                </Link>
              ) : (
                name
              )}
            </h2>
          </div>
          <button type="button" onClick={() => remove(item.offerId)} aria-label={`Remove from cart: ${name}`} className="-mr-1 p-1 hover:text-accent">
            <TrashIcon className="size-5" />
          </button>
        </div>

        <Notice item={item} line={line} />

        {line.price_cents !== null && (
          <div className="mt-auto flex items-center justify-between pt-1 max-lg:flex-wrap">
            <p className="text-[13px] text-soft max-lg:w-full">Digital product</p>
            <div className="flex items-center max-lg:-ml-3 lg:ml-auto">
              <button
                type="button"
                onClick={() => setQuantity(item.offerId, quantity - 1)}
                disabled={quantity <= 1}
                aria-label={`One less: ${name}`}
                className={step}
              >
                -
              </button>
              <span className="w-6 text-center" aria-label={`Quantity: ${quantity}`}>
                {quantity}
              </span>
              <button
                type="button"
                onClick={() => setQuantity(item.offerId, quantity + 1)}
                disabled={quantity >= line.max_quantity}
                aria-label={`One more: ${name}`}
                className={step}
              >
                +
              </button>
            </div>
            <p className="min-w-[80px] text-right font-bold">{formatPrice(line.total_cents)}</p>
          </div>
        )}
      </div>
    </li>
  )
}

/** What the buyer should know about this line. */
function Notice({ item, line }: { item: CartItem; line: CartLineData }) {
  if (line.price_cents === null) {
    return <p className="mt-2 text-sm font-bold text-error">{line.product ? 'Sold out. It' : 'It'} is not in the total.</p>
  }

  return (
    <div className="mt-1 text-xs leading-[18px] font-medium text-accent">
      {item.price !== line.price_cents && (
        <p>
          Price changed from {formatPrice(item.price)} to {formatPrice(line.price_cents)}
        </p>
      )}
      {line.quantity === line.max_quantity && line.max_quantity < MAX_QUANTITY && <p>Only {line.max_quantity} left</p>}
      {line.quantity === MAX_QUANTITY && <p>At most {MAX_QUANTITY} of one offer</p>}
    </div>
  )
}
