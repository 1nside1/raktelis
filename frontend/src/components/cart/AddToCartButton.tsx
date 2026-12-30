import { useEffect, useState } from 'react'
import { Link } from 'react-router'
import { MAX_OFFERS, MAX_QUANTITY, useCart, type AddResult } from '../../context/cart'
import { AddToCartIcon, CheckIcon } from '../ui/icons'

type Props = {
  offerId: number
  price: number
  /** What a screen reader says after "Add to cart: ". */
  name: string
  /** A small button with only an icon, instead of the yellow one with text. */
  icon?: boolean
  className?: string
}

const PROBLEMS: Record<Exclude<AddResult, 'added'>, string> = {
  'max-quantity': `At most ${MAX_QUANTITY} of one offer`,
  'cart-full': `At most ${MAX_OFFERS} different offers`,
}

export default function AddToCartButton({ offerId, price, name, icon = false, className = '' }: Props) {
  const cart = useCart()
  const [result, setResult] = useState<AddResult | null>(null)

  // The message disappears after 5 seconds. Every click starts the time again.
  const [clicks, setClicks] = useState(0)
  useEffect(() => {
    if (clicks === 0) return
    const timer = setTimeout(() => setResult(null), 5000)
    return () => clearTimeout(timer)
  }, [clicks])

  function click() {
    setResult(cart.add(offerId, price))
    setClicks(clicks + 1)
  }

  const look = icon
    ? 'flex w-[52px] items-center justify-center border border-white hover:bg-white hover:text-black'
    : 'w-full bg-accent font-bold text-black hover:brightness-110'

  return (
    <div className={`relative ${className}`}>
      <button type="button" onClick={click} aria-label={`Add to cart: ${name}`} className={`h-[35px] text-[15px] ${look}`}>
        {icon ? result === 'added' ? <CheckIcon className="size-5" /> : <AddToCartIcon /> : result === 'added' ? 'Added' : 'Add to cart'}
      </button>
      {/* Always on the page, so a screen reader notices when the text changes. */}
      <span role="status" className={result ? 'cart-message absolute right-0 bottom-full z-10 mb-1 w-max bg-white px-2 py-1 text-xs font-bold text-black' : 'sr-only'}>
        {result === 'added' && (
          <>
            <span className="sr-only">Added to cart. </span>
            <Link to="/cart" className="underline hover:no-underline">
              View cart
            </Link>
          </>
        )}
        {result && result !== 'added' && PROBLEMS[result]}
      </span>
    </div>
  )
}
