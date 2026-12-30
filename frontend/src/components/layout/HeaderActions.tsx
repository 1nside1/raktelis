import { Link, useLocation } from 'react-router'
import { useAuth } from '../../context/auth'
import { useCart } from '../../context/cart'
import { CartIcon, UserIcon } from '../ui/icons'

/** The cart with its count, and the account, on the right side of the header. */
export default function HeaderActions() {
  const { user, loading } = useAuth()
  const { count } = useCart()
  const { pathname, search } = useLocation()
  const from = { from: pathname + search } // the page to return to after signing in

  return (
    <div className="flex items-center gap-1 lg:gap-3">
      <Link to="/cart" aria-label={`Cart, ${count} ${count === 1 ? 'item' : 'items'}`} className="relative p-2 hover:text-accent">
        <CartIcon className="size-6" />
        {count > 0 && (
          <span className="absolute top-0 right-0 flex h-4 min-w-4 items-center justify-center rounded-full bg-badge px-1 text-[11px] leading-none font-bold text-white">
            {count}
          </span>
        )}
      </Link>

      {user ? (
        <AccountMenu />
      ) : (
        // Invisible until the server has answered, so a signed-in user never sees "Log in" for a moment.
        <div className={`flex items-center text-sm font-medium whitespace-nowrap ${loading ? 'invisible' : ''}`}>
          <Link to="/login" state={from} aria-label="Log in" className="flex items-center gap-[10px] p-2 hover:text-accent max-lg:-mr-2 lg:pr-0">
            <UserIcon className="size-6" />
            <span className="max-lg:hidden">Log in</span>
          </Link>
          <span className="mx-[6px] max-lg:hidden">|</span>
          <Link to="/register" state={from} className="hover:text-accent max-lg:hidden">
            Register
          </Link>
        </div>
      )}
    </div>
  )
}

/** "popover" is a browser feature: a click outside or Escape closes the menu without any code of ours. */
function AccountMenu() {
  const { user, signOut } = useAuth()
  const { clear } = useCart()

  async function logOut() {
    await signOut()
    clear() // the next person on this computer should not see the cart
  }

  return (
    <>
      <button type="button" popoverTarget="account-menu" aria-label="Your account" className="flex items-center gap-[10px] p-2 text-sm font-medium hover:text-accent max-lg:-mr-2">
        <UserIcon className="size-6" />
        <span className="max-w-[110px] truncate max-lg:hidden">{user!.name}</span>
      </button>
      <div id="account-menu" popover="auto" className="account-menu w-[260px] bg-white p-5 text-black shadow-lg">
        <p className="truncate font-bold">{user!.name}</p>
        <p className="truncate text-sm">{user!.is_demo ? 'Shared by everyone who tries the demo' : user!.email}</p>
        <Link
          to="/orders"
          onClick={() => document.getElementById('account-menu')?.hidePopover()}
          className="mt-4 flex h-9 items-center justify-center border border-black text-[15px] font-bold hover:bg-black hover:text-white"
        >
          My orders
        </Link>
        <button type="button" onClick={logOut} className="mt-[10px] h-9 w-full bg-accent text-[15px] font-bold hover:brightness-110">
          Log out
        </button>
      </div>
    </>
  )
}
