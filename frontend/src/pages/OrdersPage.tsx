import { Link, useSearchParams } from 'react-router'
import type { OrderData, OrdersAnswer, OrderStatus } from '../api/types'
import Container from '../components/layout/Container'
import ProductCover from '../components/product/ProductCover'
import Pagination from '../components/store/Pagination'
import { useAuth } from '../context/auth'
import { formatDateTime, formatPrice } from '../format'
import { useApi } from '../hooks/useApi'
import { STATUS_LABELS } from '../orderStatus'

const STATUS_COLORS: Record<OrderStatus, string> = {
  pending: 'text-accent',
  paid: 'text-region',
  failed: 'text-error',
  cancelled: 'text-soft',
  expired: 'text-soft',
}

/** The order history, newest first. Keys are only on the page of each order. */
export default function OrdersPage() {
  const { user } = useAuth()
  const [params] = useSearchParams()
  const { data, failed, loading, retry } = useApi<OrdersAnswer>(`/orders?page=${encodeURIComponent(params.get('page') ?? '1')}`)

  return (
    <Container>
      <title>My orders | Raktelis</title>
      <h1 className="mb-5 text-2xl leading-[30px] font-bold lg:text-[30px] lg:leading-[38px]">My orders</h1>
      {user!.is_demo && (
        <p className="mb-5 bg-bar p-5 text-sm leading-5 text-soft">
          Everyone who uses the demo button shares this account. You also see the orders and demo keys of other visitors, and they see yours.
        </p>
      )}

      {failed && (
        <p role="alert" className="py-10 text-center">
          Your orders could not be loaded.{' '}
          <button type="button" onClick={retry} className="text-accent underline">
            Try again
          </button>
        </p>
      )}
      {!data && !failed && <div aria-hidden="true" className="h-[300px] animate-pulse bg-bar" />}

      {data?.data.length === 0 && (
        <div className="py-10 text-center">
          <p className="text-soft">There are no orders here.</p>
          <Link to="/store" className="mt-6 inline-block bg-accent px-8 py-3 font-semibold text-black hover:brightness-110">
            Go to the store
          </Link>
        </div>
      )}

      <ul className="grid gap-[10px]" aria-busy={loading}>
        {data?.data.map((order) => (
          <li key={order.id}>
            <OrderRow order={order} />
          </li>
        ))}
      </ul>
      {data && <Pagination current={data.meta.current_page} last={data.meta.last_page} />}
    </Container>
  )
}

function OrderRow({ order }: { order: OrderData }) {
  const [first, ...others] = order.items

  return (
    <Link to={`/orders/${order.id}`} className="group flex items-center gap-[15px] bg-bar p-[15px] hover:bg-chip lg:gap-5 lg:pr-[30px]">
      <div className="h-[70px] w-[50px] shrink-0 overflow-hidden">
        <ProductCover size="tiny" title={first.product.title} url={first.product.cover_url} />
      </div>
      <div className="min-w-0 flex-1">
        <p className="line-clamp-2 text-sm leading-[19px] font-bold group-hover:text-accent">{first.name}</p>
        <p className="mt-1 text-[13px] leading-[18px] text-soft">
          {others.length > 0 && `and ${others.length} more · `}
          {formatDateTime(order.created_at)}
        </p>
        <p className={`mt-1 text-[13px] leading-[18px] font-bold lg:hidden ${STATUS_COLORS[order.status]}`}>{STATUS_LABELS[order.status]}</p>
      </div>
      <p className={`w-[170px] text-sm font-bold max-lg:hidden ${STATUS_COLORS[order.status]}`}>{STATUS_LABELS[order.status]}</p>
      <strong className="lg:w-[90px] lg:text-right">{formatPrice(order.total_cents)}</strong>
    </Link>
  )
}
