/**
 * "Place order" sends a random token. The server makes only one order for a token, so sending the same
 * request again, after a double click or a lost connection, gives the order that already exists.
 *
 * The token is saved together with the cart it was made for. If the cart changes, it no longer fits and the
 * next click makes a new one. It is saved in localStorage, so it survives a reload and all tabs share it.
 */
type Saved = { cart: string; token: string }

type Item = { offerId: number; quantity: number }

const STORAGE_KEY = 'raktelis-checkout'

/** The token of this cart, if "Place order" has already been clicked for it. */
export function savedToken(items: Item[]): string | null {
  const saved = read()
  return saved?.cart === describe(items) ? saved.token : null
}

/** The token to send with "Place order": the saved one, or a new one. */
export function tokenFor(items: Item[]): string {
  const token = savedToken(items) ?? crypto.randomUUID()
  write({ cart: describe(items), token })
  return token
}

/** An order has ended, so the next attempt needs a new token. Returns false if it was not our token. */
export function forgetToken(token: string): boolean {
  if (read()?.token !== token) return false
  write(null)
  return true
}

/** "12x1,40x2": which offers and how many. The order of the lines does not matter. */
function describe(items: Item[]): string {
  return items.map((item) => `${item.offerId}x${item.quantity}`).sort().join()
}

let withoutStorage: Saved | null = null // used only when the browser blocks localStorage

function read(): Saved | null {
  try {
    const saved: Saved | null = JSON.parse(localStorage.getItem(STORAGE_KEY) ?? 'null')
    return typeof saved?.cart === 'string' && typeof saved.token === 'string' ? saved : withoutStorage
  } catch {
    return withoutStorage
  }
}

function write(saved: Saved | null) {
  withoutStorage = null
  try {
    localStorage.setItem(STORAGE_KEY, JSON.stringify(saved))
  } catch {
    withoutStorage = saved
  }
}
