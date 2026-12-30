import { useState } from 'react'
import { Link, useNavigate } from 'react-router'
import { ApiError, postJson } from '../../api/client'
import type { CartQuote, OrderAnswer } from '../../api/types'
import { forgetToken, tokenFor } from '../../checkoutToken'
import { useCart } from '../../context/cart'

type Props = {
  quote: CartQuote
  loading: boolean
  /** The server says that price or stock has changed, so the cart should load again. */
  onOutdated: () => void
}

/** Turns the cart into an order. The server reserves the keys and decides the price. */
export default function PlaceOrderButton({ quote, loading, onOutdated }: Props) {
  const { items } = useCart()
  const navigate = useNavigate()
  const [busy, setBusy] = useState(false)
  const [problem, setProblem] = useState<{ message: string; orderId?: string | null } | null>(null)

  async function placeOrder() {
    setBusy(true)
    setProblem(null)
    const token = tokenFor(items)

    try {
      const answer = await postJson<OrderAnswer>('/orders', {
        checkout_token: token,
        shown_total_cents: quote.total_cents, // only so the server can notice a changed price
        items: quote.lines
          .filter((line) => line.quantity > 0) // sold-out lines stay behind in the cart
          .map((line) => ({ offer_id: line.offer_id, quantity: line.quantity })),
      })
      navigate(`/orders/${answer.data.id}/pay`)
    } catch (error) {
      const conflict = error instanceof ApiError ? error.conflict : null
      if (conflict?.reason === 'token') forgetToken(token)
      if (conflict) onOutdated()
      setProblem(conflict ? { message: conflict.message, orderId: conflict.order_id } : { message: explain(error) })
      setBusy(false)
    }
  }

  return (
    <div className="max-lg:order-last max-lg:mt-5 lg:mt-4">
      <button
        type="button"
        onClick={placeOrder}
        disabled={busy || loading || quote.item_count === 0}
        className="h-[35px] w-full bg-accent text-[15px] font-bold text-black hover:brightness-110 disabled:opacity-50"
      >
        {busy ? 'Placing order…' : 'Place order'}
      </button>
      <div role="alert" className="text-[13px] leading-[18px] font-medium text-error">
        {problem && (
          <p className="mt-3">
            {problem.message}{' '}
            {problem.orderId && (
              <Link to={`/orders/${problem.orderId}`} className="text-accent underline">
                Open that order
              </Link>
            )}
          </p>
        )}
      </div>
      <p className="mt-3 text-xs leading-[18px] text-soft">Your keys are then reserved for 15 minutes. You pay in the next step.</p>
    </div>
  )
}

function explain(error: unknown): string {
  const status = error instanceof ApiError ? error.status : 0

  if (status === 429) return 'Too many orders in a short time. Wait a few minutes and try again.'
  if (status === 401 || status === 419) return 'Your session has ended. Reload the page and sign in again.'
  // The order may exist by now. The next click sends the same token, so it finds that order.
  return 'We got no answer from the server. Press the button again. You will not get a second order.'
}
