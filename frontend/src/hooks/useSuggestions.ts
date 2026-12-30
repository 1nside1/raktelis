import { useEffect, useState } from 'react'
import { getJson } from '../api/client'
import type { Suggestions } from '../api/types'

const WAIT_MS = 250
const MIN_LETTERS = 2

/** The answer for one text. Without data, the request failed. */
type Answer = { text: string; data: Suggestions | null }

/**
 * Suggestions for the text in the search box, or null while there is nothing to show.
 * It waits until you stop typing for a moment, so "minecraft" makes one request instead of eight.
 */
export function useSuggestions(text: string) {
  const [answer, setAnswer] = useState<Answer>({ text: '', data: null })
  const longEnough = text.length >= MIN_LETTERS

  useEffect(() => {
    if (!longEnough) return

    const controller = new AbortController()
    const timer = setTimeout(() => {
      getJson<Suggestions>(`/search/suggest?q=${encodeURIComponent(text)}`, controller.signal)
        .then((data) => setAnswer({ text, data }))
        .catch(() => {
          // Suggestions are only a help. If they fail, the list closes and Enter still searches.
          if (!controller.signal.aborted) setAnswer({ text, data: null })
        })
    }, WAIT_MS)

    // React calls this when the text changes. It stops the timer and the request, whichever is running,
    // so a slow old answer can never replace a newer one.
    return () => {
      clearTimeout(timer)
      controller.abort()
    }
  }, [text, longEnough])

  // While you keep typing, the previous answer stays, so the list does not flash. After a different text it goes.
  const related = text.startsWith(answer.text) || answer.text.startsWith(text)

  if (!longEnough || !answer.data || !related) return null

  return { ...answer.data, text: answer.text, upToDate: answer.text === text }
}
