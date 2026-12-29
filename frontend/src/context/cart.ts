import { createContext, useContext } from 'react'

/** "price" is what the buyer saw when adding it. It only serves to notice a change and is never sent. */
export type CartItem = { offerId: number; quantity: number; price: number }

// The server has the same limits, in CartPricer.php.
export const MAX_OFFERS = 10
export const MAX_QUANTITY = 5

export type AddResult = 'added' | 'cart-full' | 'max-quantity'

type Cart = {
  items: CartItem[]
  count: number
  add: (offerId: number, price: number) => AddResult
  setQuantity: (offerId: number, quantity: number) => void
  remove: (offerId: number) => void
  clear: () => void
}

export const CartContext = createContext<Cart | null>(null)

/** The cart. Works in every component inside <CartProvider>. */
export function useCart(): Cart {
  return useContext(CartContext)!
}

export const STORAGE_KEY = 'raktelis-cart'

/**
 * Reads the cart from the browser. Anyone can edit localStorage, so whatever is not a valid
 * item is left out. Broken data gives an empty cart, never an error.
 */
export function readCart(): CartItem[] {
  try {
    const saved: unknown = JSON.parse(localStorage.getItem(STORAGE_KEY) ?? '[]')
    if (!Array.isArray(saved)) return []

    const items = saved.filter(isValid)
    const withoutDoubles = items.filter((item, index) => items.findIndex((other) => other.offerId === item.offerId) === index)

    return withoutDoubles.slice(0, MAX_OFFERS)
  } catch {
    return []
  }
}

function isValid(item: CartItem | null): item is CartItem {
  return (
    Number.isSafeInteger(item?.offerId) &&
    Number.isSafeInteger(item?.quantity) &&
    Number.isSafeInteger(item?.price) &&
    item!.offerId > 0 &&
    item!.price > 0 &&
    item!.quantity >= 1 &&
    item!.quantity <= MAX_QUANTITY
  )
}
