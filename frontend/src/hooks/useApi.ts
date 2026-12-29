import { useEffect, useState } from 'react'
import { getJson } from '../api/client'

type Result<T> = { path: string; data: T | null; failed: boolean }

/**
 * Loads data from our API, and loads again when the path changes.
 * While new data is loading, the previous data stays available, so the page does not flash.
 */
export function useApi<T>(path: string) {
  const [result, setResult] = useState<Result<T>>({ path: '', data: null, failed: false })

  useEffect(() => {
    const controller = new AbortController()

    getJson<T>(path, controller.signal)
      .then((data) => setResult({ path, data, failed: false }))
      .catch(() => {
        // An aborted request is not an error: a newer one has replaced it.
        if (!controller.signal.aborted) {
          setResult({ path, data: null, failed: true })
        }
      })

    // React calls this before the next request, and when the component disappears.
    return () => controller.abort()
  }, [path])

  return { data: result.data, failed: result.failed, loading: result.path !== path }
}
