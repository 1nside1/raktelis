import { useEffect, useState } from 'react'
import { ApiError, postJson } from '../api/client'
import type { CartQuote } from '../api/types'
import type { CartItem } from '../context/cart'

type Result = { request: string; quote: CartQuote | null; error: string }

/** Asks the server for current prices and stock, and asks again whenever the cart changes. */
export function useCartQuote(items: CartItem[]) {
  const [attempt, setAttempt] = useState(1)
  const [result, setResult] = useState<Result>({ request: '', quote: null, error: '' })

  // The saved price is not sent. The server decides what things cost.
  const body = JSON.stringify({ items: items.map((item) => ({ offer_id: item.offerId, quantity: item.quantity })) })
  const request = `${attempt} ${body}`

  useEffect(() => {
    const controller = new AbortController()

    postJson<CartQuote>('/cart/quote', JSON.parse(body), controller.signal)
      .then((quote) => setResult({ request, quote, error: '' }))
      .catch((error) => {
        if (controller.signal.aborted) return
        const tooMany = error instanceof ApiError && error.status === 429
        setResult({ request, quote: null, error: tooMany ? 'Too many changes at once. Wait a minute.' : 'The cart could not be loaded.' })
      })

    return () => controller.abort()
  }, [body, request])

  const loading = result.request !== request

  return {
    quote: result.quote, // while loading, the previous one
    loading,
    error: loading ? '' : result.error,
    retry: () => setAttempt((number) => number + 1),
  }
}
