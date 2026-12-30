import { useEffect, useState, type ReactNode } from 'react'
import { Link } from 'react-router'
import { postJson } from '../../api/client'
import type { OrderAnswer } from '../../api/types'
import { savedToken } from '../../checkoutToken'
import { useCart } from '../../context/cart'
import { useApi } from '../../hooks/useApi'
import Countdown from './Countdown'
import PageMessage from './PageMessage'

/**
 * "Place order" was already clicked for this cart, but this browser may never have seen the answer. So ask the
 * server first. Only when there is no open order for it does the normal cart (children) appear.
 */
export default function UnfinishedOrder({ token, children }: { token: string; children: ReactNode }) {
  const { data, failed, notFound, retry } = useApi<OrderAnswer>(`/orders/by-token/${token}`)
  const { items, orderEnded } = useCart()
  const [busy, setBusy] = useState(false)
  const [message, setMessage] = useState('')
  const order = data?.data

  useEffect(() => {
    if (order && order.status !== 'pending') orderEnded(order)
  }, [order, orderEnded])

  async function cancel() {
    setBusy(true)
    setMessage('')
    try {
      await postJson(`/orders/${order!.id}/cancel`)
      retry() // asks for the order again and finds it cancelled
    } catch {
      setMessage('The order could not be cancelled. Try again.')
    }
    setBusy(false)
  }

  const cartHasChanged = savedToken(items) !== token
  const endedUnpaid = order && ['failed', 'cancelled', 'expired'].includes(order.status)
  if (notFound || cartHasChanged || endedUnpaid) return children

  if (failed) {
    return (
      <PageMessage title="We could not check your order">
        <p>You may already have an order for this cart. We must ask the server before showing the cart.</p>
        <button type="button" onClick={retry} className="text-accent underline">
          Try again
        </button>
      </PageMessage>
    )
  }

  // While loading. Also for a moment after a paid order, until its products have left the cart.
  if (order?.status !== 'pending') return <div aria-hidden="true" className="h-[300px] animate-pulse bg-bar" />

  return (
    <PageMessage title="You have already placed this order">
      <p>
        It is waiting for payment. The keys are reserved for you for <Countdown seconds={order.seconds_left} onEnd={retry} />.
      </p>
      <Link to={`/orders/${order.id}/pay`} className="bg-accent px-8 py-3 font-semibold text-black hover:brightness-110">
        Continue to payment
      </Link>
      <button type="button" onClick={cancel} disabled={busy} className="text-sm text-accent hover:underline disabled:opacity-50">
        Cancel the order and change the cart
      </button>
      <p role="alert" className="text-sm text-error">
        {message}
      </p>
    </PageMessage>
  )
}
