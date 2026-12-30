import { useEffect, useState, type ReactNode } from 'react'
import type { OrderData, OrderItemData } from '../api/types'
import { forgetToken } from '../checkoutToken'
import { CartContext, MAX_OFFERS, MAX_QUANTITY, readCart, STORAGE_KEY, type AddResult, type CartItem } from './cart'

/** Keeps the cart in localStorage, so it survives a reload and is the same in every tab. */
export default function CartProvider({ children }: { children: ReactNode }) {
  const [items, setItems] = useState(readCart)

  // The browser sends "storage" when another tab changes the cart. It does not send it to the tab that did.
  useEffect(() => {
    const update = () => setItems(readCart())
    window.addEventListener('storage', update)
    return () => window.removeEventListener('storage', update)
  }, [])

  function save(next: CartItem[]) {
    try {
      localStorage.setItem(STORAGE_KEY, JSON.stringify(next))
    } catch {
      // Storage is full or switched off. The cart then works until the page is closed.
    }
    setItems(next)
  }

  // Each change starts from readCart(), not from "items": another tab may have just changed the cart.
  function add(offerId: number, price: number): AddResult {
    const current = readCart()
    const existing = current.find((item) => item.offerId === offerId)

    if (existing) {
      if (existing.quantity >= MAX_QUANTITY) return 'max-quantity'
      save(current.map((item) => (item === existing ? { offerId, price, quantity: item.quantity + 1 } : item)))
      return 'added'
    }

    if (current.length >= MAX_OFFERS) return 'cart-full'
    save([...current, { offerId, price, quantity: 1 }])
    return 'added'
  }

  function setQuantity(offerId: number, quantity: number) {
    save(readCart().map((item) => (item.offerId === offerId ? { ...item, quantity } : item)))
  }

  function remove(offerId: number) {
    save(readCart().filter((item) => item.offerId !== offerId))
  }

  function orderEnded(order: OrderData) {
    const isFromThisCart = forgetToken(order.checkout_token)
    if (!isFromThisCart || order.status !== 'paid') return

    // Take out what was bought, and keep what was added in the meantime.
    const bought = (offerId: number) => order.items.find((item) => item.offer_id === offerId)?.quantity ?? 0
    save(
      readCart()
        .map((item) => ({ ...item, quantity: item.quantity - bought(item.offerId) }))
        .filter((item) => item.quantity > 0),
    )
  }

  function putBack(ordered: OrderItemData[]) {
    const current = readCart()
    const missing = ordered
      .filter((item) => !current.some((other) => other.offerId === item.offer_id))
      .map((item) => ({ offerId: item.offer_id, quantity: item.quantity, price: item.unit_price_cents }))
    if (missing.length > 0) save([...current, ...missing].slice(0, MAX_OFFERS))
  }

  const count = items.reduce((sum, item) => sum + item.quantity, 0)

  return (
    <CartContext value={{ items, count, add, setQuantity, remove, clear: () => save([]), orderEnded, putBack }}>{children}</CartContext>
  )
}
