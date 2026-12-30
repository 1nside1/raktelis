import { useEffect } from 'react'
import { Link, Navigate, useNavigate, useParams } from 'react-router'
import { activationSteps } from '../activation'
import type { OrderAnswer, OrderData, OrderItemData } from '../api/types'
import CheckoutFrame from '../components/checkout/CheckoutFrame'
import KeyRow from '../components/checkout/KeyRow'
import OrderItemRow from '../components/checkout/OrderItemRow'
import OrderNotFound from '../components/checkout/OrderNotFound'
import PageMessage from '../components/checkout/PageMessage'
import ProductCover from '../components/product/ProductCover'
import { useAuth } from '../context/auth'
import { useCart } from '../context/cart'
import { formatDateTime, formatPrice } from '../format'
import { useApi } from '../hooks/useApi'
import { STATUS_LABELS } from '../orderStatus'

const EXPLANATIONS = {
  failed: 'The payment was declined, so nothing was charged. The keys are free for other buyers again.',
  cancelled: 'You were not charged. The keys are free for other buyers again.',
  expired: 'The 15 minutes to pay are over, so the keys are free for other buyers again. You were not charged.',
}

/** Step 3: the keys of a paid order, or why an order was not paid. */
export default function OrderPage() {
  const { id } = useParams()
  const { data, failed, notFound, retry } = useApi<OrderAnswer>(`/orders/${id}`)
  const { orderEnded } = useCart()
  const order = data?.data

  // The next "Place order" needs a new token, and bought products leave the cart.
  useEffect(() => {
    if (order && order.status !== 'pending') orderEnded(order)
  }, [order, orderEnded])

  if (notFound) return <OrderNotFound />

  if (failed || !order) {
    return (
      <CheckoutFrame title="Order" step={3}>
        {failed ? (
          <PageMessage title="The order could not be loaded">
            <button type="button" onClick={retry} className="text-accent underline">
              Try again
            </button>
          </PageMessage>
        ) : (
          <div aria-hidden="true" className="h-[300px] animate-pulse bg-bar" />
        )}
      </CheckoutFrame>
    )
  }

  if (order.status === 'pending') return <Navigate to={`/orders/${id}/pay`} replace />

  const paid = order.status === 'paid'

  return (
    <CheckoutFrame title={paid ? 'Get your product' : STATUS_LABELS[order.status]} step={paid ? 3 : 2}>
      <div className="grid lg:grid-cols-[minmax(0,1fr)_355px] lg:items-start lg:gap-5">
        <section className="bg-bar p-5">{paid ? <Keys items={order.items} /> : <NotPaid order={order} />}</section>
        <Summary order={order} />
      </div>
    </CheckoutFrame>
  )
}

function Keys({ items }: { items: OrderItemData[] }) {
  return (
    <>
      <h1 className="text-lg leading-[22px] font-bold">Thank you! Here are your keys</h1>
      <p className="mt-2 mb-5 text-[13px] leading-[18px] text-soft">You can always find them again under My orders.</p>
      <ul className="grid gap-[10px]">
        {items.map((item) => (
          <li key={item.offer_id} className="bg-cart-row p-5">
            <div className="flex gap-[15px]">
              <div className="h-[70px] w-[50px] shrink-0 overflow-hidden">
                <ProductCover size="tiny" title={item.product.title} url={item.product.cover_url} />
              </div>
              <div className="min-w-0">
                <p className="text-[13px] leading-[18px] font-medium">
                  Sold by <strong>{item.seller}</strong>
                </p>
                <h2 className="mt-[5px] text-sm leading-[19px] font-bold">
                  <Link to={`/products/${item.product.slug}`} className="hover:text-accent">
                    {item.name}
                  </Link>
                </h2>
              </div>
            </div>
            <ul className="mt-[15px] grid gap-[5px]">
              {item.keys?.map((code) => (
                <KeyRow key={code} code={code} name={item.name} />
              ))}
            </ul>
            <details className="mt-[15px] text-[13px] leading-5 text-soft">
              <summary className="cursor-pointer font-bold text-accent">How to activate on {item.product.platform}</summary>
              <ol className="mt-2 list-decimal space-y-1 pl-5">
                {activationSteps(item.product.platform_slug).map((step) => (
                  <li key={step}>{step}</li>
                ))}
              </ol>
            </details>
          </li>
        ))}
      </ul>
    </>
  )
}

function NotPaid({ order }: { order: OrderData }) {
  const { putBack } = useCart()
  const navigate = useNavigate()

  function tryAgain() {
    putBack(order.items) // they are usually still in the cart, but not when this is an old order
    navigate('/cart')
  }

  return (
    <>
      <h1 className="text-lg leading-[22px] font-bold">{STATUS_LABELS[order.status]}</h1>
      <p className="mt-2 text-sm leading-5 text-soft">{EXPLANATIONS[order.status as keyof typeof EXPLANATIONS]}</p>
      <button type="button" onClick={tryAgain} className="mt-5 h-[35px] bg-accent px-8 text-[15px] font-bold text-black hover:brightness-110">
        Try again
      </button>
      <ul className="mt-[30px] grid gap-5 border-t border-brand pt-5">
        {order.items.map((item) => (
          <li key={item.offer_id}>
            <OrderItemRow item={item} />
          </li>
        ))}
      </ul>
    </>
  )
}

function Summary({ order }: { order: OrderData }) {
  const { user } = useAuth()
  const row = 'flex justify-between gap-5 text-[13px] leading-[22px]'

  return (
    <section className="border-brand bg-chip p-5 max-lg:border-t lg:bg-bar lg:p-[30px]">
      <h2 className="mb-4 text-lg leading-[22px] font-bold">Summary</h2>
      <p className={row}>
        Status <strong>{STATUS_LABELS[order.status]}</strong>
      </p>
      <p className={row}>
        Ordered <strong>{formatDateTime(order.created_at)}</strong>
      </p>
      <p className="-mx-5 mt-5 flex items-center justify-between border-t border-brand px-5 pt-5 lg:-mx-[30px] lg:px-[30px]">
        <strong className="text-base">Total:</strong>
        <strong className="text-2xl">{formatPrice(order.total_cents)}</strong>
      </p>
      <Link to="/orders" className="mt-5 flex h-[35px] items-center justify-center border border-white text-[15px] font-bold hover:bg-white hover:text-black">
        My orders
      </Link>
      <Link to="/store" className="mt-[10px] flex h-[35px] items-center justify-center text-[15px] font-bold text-accent hover:underline">
        Go to the store
      </Link>
      {user?.is_demo && <p className="mt-4 text-xs leading-[18px] text-soft">This is the shared demo account. Everyone who uses it sees this order.</p>}
    </section>
  )
}
