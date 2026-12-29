import { useEffect, useState } from 'react'
import { ApiError, getJson } from '../api/client'

type Result<T> = { request: string; data: T | null; failed: boolean; notFound: boolean }

/** What useApi returns, for components that receive it as a prop. */
export type ApiResult<T> = ReturnType<typeof useApi<T>>

/**
 * Loads data from our API, and loads again when the path changes or retry() is called.
 * While new data is loading, the previous data stays available, so the page does not flash.
 */
export function useApi<T>(path: string) {
  const [attempt, setAttempt] = useState(1)
  const [result, setResult] = useState<Result<T>>({ request: '', data: null, failed: false, notFound: false })
  const request = `${attempt} ${path}`

  useEffect(() => {
    const controller = new AbortController()

    getJson<T>(path, controller.signal)
      .then((data) => setResult({ request, data, failed: false, notFound: false }))
      .catch((error) => {
        // An aborted request is not an error: a newer one has replaced it.
        if (!controller.signal.aborted) {
          const notFound = error instanceof ApiError && error.status === 404
          setResult({ request, data: null, failed: true, notFound })
        }
      })

    // React calls this before the next request, and when the component disappears.
    return () => controller.abort()
  }, [path, request])

  const loading = result.request !== request

  return {
    data: result.data,
    loading,
    failed: result.failed && !loading, // a new attempt hides the old error
    notFound: result.notFound && !loading,
    retry: () => setAttempt((number) => number + 1),
  }
}
