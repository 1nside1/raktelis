import { useEffect, useState } from 'react'
import { ApiError, getJson } from '../api/client'
import { forget, recall, remember } from '../catalogMemory'

type Result<T> = { request: string; data: T | null; failed: boolean; notFound: boolean }

/** What useApi returns, for components that receive it as a prop. */
export type ApiResult<T> = ReturnType<typeof useApi<T>>

const RELOADED_KEY = 'raktelis-reloaded'

/**
 * For status 401: the session has ended, but the page still thinks that you are signed in. A reload asks the
 * server again, which leads to the sign-in page and back. At most once a minute, so it can never become a loop.
 */
function reloadOnce(): boolean {
  try {
    if (Date.now() - Number(sessionStorage.getItem(RELOADED_KEY)) < 60_000) return false
    sessionStorage.setItem(RELOADED_KEY, String(Date.now()))
  } catch {
    return false // the browser cannot remember the reload, so do not start one
  }

  window.location.reload()
  return true
}

/**
 * Loads data from our API, and loads again when the path changes or retry() is called.
 * While new data is loading, the previous data stays available, so the page does not flash.
 *
 * A catalog page that was open before, for example after Back, shows its remembered answer at once.
 * It is still loaded again every time, so an old price or stock is replaced a moment later.
 */
export function useApi<T>(path: string) {
  const [attempt, setAttempt] = useState(1)
  const [result, setResult] = useState<Result<T>>({ request: '', data: null, failed: false, notFound: false })
  const request = `${attempt} ${path}`

  useEffect(() => {
    const controller = new AbortController()

    getJson<T>(path, controller.signal)
      .then((data) => {
        remember(path, data)
        setResult({ request, data, failed: false, notFound: false })
      })
      .catch((error) => {
        // An aborted request is not an error: a newer one has replaced it.
        if (!controller.signal.aborted) {
          if (error instanceof ApiError && error.status === 401 && reloadOnce()) return

          forget(path)
          const notFound = error instanceof ApiError && error.status === 404
          setResult({ request, data: null, failed: true, notFound })
        }
      })

    // React calls this before the next request, and when the component disappears.
    return () => controller.abort()
  }, [path, request])

  const answered = result.request === request
  const remembered = answered ? null : recall<T>(path)

  return {
    data: remembered ?? result.data,
    loading: !answered && remembered === null,
    failed: result.failed && answered, // a new attempt hides the old error
    notFound: result.notFound && answered,
    retry: () => setAttempt((number) => number + 1),
  }
}
