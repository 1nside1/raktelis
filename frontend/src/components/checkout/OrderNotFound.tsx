import { Link } from 'react-router'
import CheckoutFrame from './CheckoutFrame'
import PageMessage from './PageMessage'

/** The same page for an order that does not exist and for the order of someone else. */
export default function OrderNotFound() {
  return (
    <CheckoutFrame title="Order not found" step={3}>
      <PageMessage title="Order not found">
        <p>This order does not exist, or it belongs to another account.</p>
        <Link to="/orders" className="bg-accent px-8 py-3 font-semibold text-black hover:brightness-110">
          My orders
        </Link>
      </PageMessage>
    </CheckoutFrame>
  )
}
