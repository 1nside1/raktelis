/**
 * Where to go after signing in. The page you came from travels inside the router's own state, not in the
 * address, so a link cannot set it. This check is a second lock: only a path on our own site is allowed.
 */
export function returnPath(state: unknown): string {
  const from = (state as { from?: unknown } | null)?.from

  // The browser itself decides what the text means, so "//evil.com" and "/\evil.com" are caught too.
  if (typeof from !== 'string' || !URL.canParse(from, window.location.origin)) return '/'

  const url = new URL(from, window.location.origin)
  const isSignInPage = url.pathname === '/login' || url.pathname === '/register'

  return url.origin === window.location.origin && !isSignInPage ? url.pathname + url.search + url.hash : '/'
}
