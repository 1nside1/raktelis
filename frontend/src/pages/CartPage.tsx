import { useEffect, useState } from 'react'
import { Link } from 'react-router'
import CartLine from '../components/cart/CartLine'
import CartSummary from '../components/cart/CartSummary'
import CheckoutFrame from '../components/checkout/CheckoutFrame'
import UnfinishedOrder from '../components/checkout/UnfinishedOrder'
import { savedToken } from '../checkoutToken'
import { useAuth } from '../context/auth'
import { useCart } from '../context/cart'
import { useCartQuote } from '../hooks/useCartQuote'

export default function CartPage() {
  const { items } = useCart()
  const { user, loading } = useAuth()

  // Was "Place order" already clicked for this cart? Read once, when the page opens: a click on this page
  // saves a token too, but then the page knows what is going on.
  const [token] = useState(() => savedToken(items))

  let content = <CartContent />
  if (token && loading) content = <div aria-hidden="true" className="h-[300px] animate-pulse bg-bar" />
  else if (token && user) content = <UnfinishedOrder token={token}>{content}</UnfinishedOrder>

  return (
    <CheckoutFrame title="My cart" step={1}>
      {content}
    </CheckoutFrame>
  )
}

function CartContent() {
  const { items, setQuantity } = useCart()
  const { quote, loading, error, retry } = useCartQuote(items)

  // Fewer keys than wanted: remember the lower number, so the count in the header is right too.
  useEffect(() => {
    if (loading) return
    for (const line of quote?.lines ?? []) {
      const saved = items.find((item) => item.offerId === line.offer_id)
      if (saved && line.quantity > 0 && line.quantity < saved.quantity) setQuantity(line.offer_id, line.quantity)
    }
  }, [items, quote, loading, setQuantity])

  if (items.length === 0) {
    return (
      <div className="px-5 py-16 text-center">
        <h1 className="text-2xl font-bold">Your cart is empty</h1>
        <Link to="/store" className="mt-8 inline-block bg-accent px-8 py-3 font-semibold text-black">
          Go to the store
        </Link>
      </div>
    )
  }

  if (error) {
    return (
      <div role="alert" className="px-5 py-16 text-center">
        <h1 className="mb-3 text-2xl font-bold">{error}</h1>
        <button type="button" onClick={retry} className="text-accent underline">
          Try again
        </button>
      </div>
    )
  }

  if (!quote) return <div aria-hidden="true" className="h-[300px] animate-pulse bg-bar" />

  return (
    <div className="grid lg:gap-5 lg:grid-cols-[minmax(0,1fr)_355px] lg:items-start">
      <section className="border-brand bg-bar p-5 max-lg:border-b">
        <h1 className="mb-5 text-lg leading-[22px] font-bold max-lg:sr-only">My cart</h1>
        <ul className="grid gap-[10px]" aria-busy={loading}>
          {items.map((item) => {
            // A new item has no line until the server has answered.
            const line = quote.lines.find((line) => line.offer_id === item.offerId)
            return line && <CartLine key={item.offerId} item={item} line={line} />
          })}
        </ul>
      </section>
      <CartSummary quote={quote} loading={loading} onOutdated={retry} />
    </div>
  )
}
