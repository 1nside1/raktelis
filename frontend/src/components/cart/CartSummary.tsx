import { Link } from 'react-router'
import type { CartQuote } from '../../api/types'
import { useAuth } from '../../context/auth'
import { formatPrice } from '../../format'
import PlaceOrderButton from './PlaceOrderButton'

type Props = { quote: CartQuote; loading: boolean; onOutdated: () => void }

/** The right side of the cart: whose order it is, and what it costs. */
export default function CartSummary({ quote, loading: quoteLoading, onOutdated }: Props) {
  const { user, loading } = useAuth()

  return (
    <div className="grid content-start lg:gap-5">
      <section className="border-brand bg-chip p-5 max-lg:border-b lg:bg-bar">
        <h2 className="text-base leading-[22px] font-bold">Your account</h2>
        {/* Not "guest" while the server has not answered yet, or the text would jump. */}
        <div className="mt-3 min-h-10 text-sm leading-5 text-soft">
          {user && (
            <p>
              Signed in as <strong className="text-white">{user.is_demo ? 'Demo user' : user.email}</strong>.
              {user.is_demo && ' Everyone who uses the demo button shares this account.'}
            </p>
          )}
          {!user && !loading && (
            <p>
              You need an account to buy.{' '}
              <Link to="/register" state={{ from: '/cart' }} className="text-accent hover:underline">
                Create one
              </Link>{' '}
              or{' '}
              <Link to="/login" state={{ from: '/cart' }} className="text-accent hover:underline">
                use the demo account
              </Link>
              .
            </p>
          )}
        </div>
      </section>

      <section className="flex flex-col bg-chip p-5 lg:bg-bar lg:p-[30px]">
        <h2 className="text-lg leading-[22px] font-bold">Summary</h2>
        {!user && !loading && (
          <Link to="/login" state={{ from: '/cart' }} className="bg-accent py-2 max-lg:order-last max-lg:mt-5 lg:mt-4 text-center text-[15px] leading-[19px] font-bold text-black hover:brightness-110">
            Sign in to check out
          </Link>
        )}
        {user && <PlaceOrderButton quote={quote} loading={quoteLoading} onOutdated={onOutdated} />}
        <p className="mt-4 flex justify-between text-[13px] leading-[18px]">
          {quote.item_count} {quote.item_count === 1 ? 'item' : 'items'}
          <strong className="text-sm">{formatPrice(quote.total_cents)}</strong>
        </p>
        <p className="-mx-5 mt-5 flex items-center justify-between border-t border-brand px-5 pt-5 lg:-mx-[30px] lg:px-[30px]">
          <strong className="text-base">Total:</strong>
          <strong className="text-[19px] leading-6 lg:text-[30px] lg:leading-9">{formatPrice(quote.total_cents)}</strong>
        </p>
      </section>
    </div>
  )
}
