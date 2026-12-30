import { useState } from 'react'
import { Navigate, useNavigate, useParams } from 'react-router'
import { ApiError, postJson } from '../api/client'
import type { OrderAnswer } from '../api/types'
import CheckoutFrame from '../components/checkout/CheckoutFrame'
import Countdown from '../components/checkout/Countdown'
import OrderItemRow from '../components/checkout/OrderItemRow'
import OrderNotFound from '../components/checkout/OrderNotFound'
import PageMessage from '../components/checkout/PageMessage'
import PaymentMethods from '../components/checkout/PaymentMethods'
import { ChevronIcon } from '../components/ui/icons'
import { formatPrice } from '../format'
import { useApi } from '../hooks/useApi'

/** Step 2: choose how to pay. An order that has ended is shown by OrderPage instead. */
export default function PayPage() {
  const { id } = useParams()
  const navigate = useNavigate()
  const { data, failed, notFound, retry } = useApi<OrderAnswer>(`/orders/${id}`)
  const [method, setMethod] = useState('')
  const [busy, setBusy] = useState(false)
  const [message, setMessage] = useState('')
  const [open, setOpen] = useState(false) // the list of products, on a phone

  if (notFound) return <OrderNotFound />

  if (failed) {
    return (
      <CheckoutFrame title="Payment" step={2}>
        <PageMessage title="The order could not be loaded">
          <p>If you have just pressed Pay, trying again shows whether it worked.</p>
          <button type="button" onClick={retry} className="text-accent underline">
            Try again
          </button>
        </PageMessage>
      </CheckoutFrame>
    )
  }

  if (!data) {
    return (
      <CheckoutFrame title="Payment" step={2}>
        <div aria-hidden="true" className="h-[300px] animate-pulse bg-bar" />
      </CheckoutFrame>
    )
  }

  const order = data.data
  if (order.status !== 'pending') return <Navigate to={`/orders/${id}`} replace />

  async function send(action: 'pay' | 'cancel') {
    setBusy(true)
    setMessage('')

    try {
      // The answer is the order as it is now: paid, declined, cancelled, or expired in the meantime.
      await postJson(`/orders/${id}/${action}`, action === 'pay' ? { method } : {})
      navigate(`/orders/${id}`, { replace: true })
    } catch (error) {
      const status = error instanceof ApiError ? error.status : 0
      setBusy(false)
      if (status === 429) return setMessage('Too many attempts. Wait a minute and try again.')
      if (status === 401 || status === 419) return setMessage('Your session has ended. Reload the page and sign in again.')
      // It may have worked although we got no answer. Load the real state: if it is paid, this page moves on.
      setMessage('Something went wrong. This page shows the order as it is now. You can try again: an order is never charged twice.')
      retry()
    }
  }

  const sellers = [...new Set(order.items.map((item) => item.seller))].join(', ')
  const count = order.items.reduce((sum, item) => sum + item.quantity, 0)

  return (
    <CheckoutFrame title="Payment" step={2}>
      <h1 className="sr-only">Payment</h1>
      <div className="flex flex-1 flex-col lg:mx-[5px] lg:grid lg:flex-none lg:grid-cols-[minmax(0,1fr)_445px] lg:items-start lg:gap-[30px]">
        <PaymentMethods chosen={method} onChoose={setMethod} disabled={busy} />

        {/* On a phone this stays at the bottom of the screen, with the products folded away. */}
        <section aria-label="Your order" className="bg-brand max-lg:sticky max-lg:bottom-0 max-lg:mt-auto lg:bg-bar">
          <button type="button" onClick={() => setOpen(!open)} aria-expanded={open} className="flex h-[45px] w-full items-center justify-between px-5 text-sm font-bold lg:hidden">
            Order information
            <ChevronIcon className={`size-4 ${open ? '' : 'rotate-180'}`} />
          </button>

          <ul className={`grid gap-5 px-5 lg:px-[30px] lg:pt-[30px] lg:pb-5 max-lg:max-h-[40vh] max-lg:overflow-y-auto ${open ? 'max-lg:pb-3' : 'max-lg:hidden'}`}>
            {order.items.map((item) => (
              <li key={item.offer_id}>
                <OrderItemRow item={item} />
              </li>
            ))}
          </ul>

          <div className="px-5 pb-5 lg:border-t lg:border-brand lg:px-[30px] lg:pt-5 lg:pb-[30px]">
            <p className="flex justify-between text-[13px] leading-[21px]">
              {count} {count === 1 ? 'item' : 'items'}
              <strong className="text-sm">{formatPrice(order.total_cents)}</strong>
            </p>
            <p className="flex justify-between text-[13px] leading-[21px]">
              Reserved for you for
              <Countdown seconds={order.seconds_left} onEnd={retry} />
            </p>
            <p className="mt-[10px] flex items-center justify-between lg:mt-[30px]">
              <strong className="text-base">Total:</strong>
              <strong className="text-2xl leading-6">{formatPrice(order.total_cents)}</strong>
            </p>

            <p className="mt-[15px] mb-[10px] text-xs font-semibold lg:mt-[30px]">{method ? `Payment collected on behalf of ${sellers}` : 'Choose how to pay'}</p>
            <button
              type="button"
              onClick={() => send('pay')}
              disabled={busy || !method}
              className="h-[35px] w-full bg-accent text-[15px] font-bold text-black hover:brightness-110 disabled:opacity-50"
            >
              {busy ? 'One moment…' : `Pay ${formatPrice(order.total_cents)}`}
            </button>
            <p role="alert" className="text-[13px] leading-[18px] font-medium text-error not-empty:mt-3">
              {message}
            </p>
            <p className="mt-[15px] text-xs leading-[17px] text-white/70">
              This is a demo. No money moves, and we never ask for card details.{' '}
              <button type="button" onClick={() => send('cancel')} disabled={busy} className="text-accent hover:underline disabled:opacity-50">
                Cancel order
              </button>
            </p>
          </div>
        </section>
      </div>
    </CheckoutFrame>
  )
}
