/**
 * The last answers of the public catalog, so that Back can show a page at once. Without them the page is
 * empty for a moment, and an empty page is too short to scroll to where you were.
 *
 * They live only in this variable: a reload empties it, and nothing is written to the browser's storage.
 */
const answers = new Map<string, unknown>()

/** Everybody gets the same answer from these addresses. Orders, sign-in and the cart are not in the list. */
const PUBLIC = /^\/(home|products|filters)(\/|\?|$)/

export function remember(path: string, answer: unknown): void {
  if (PUBLIC.test(path)) answers.set(path, answer)
}

export function recall<T>(path: string): T | null {
  return (answers.get(path) as T | undefined) ?? null
}

/** After a failed request, so that an old price is not shown again. */
export function forget(path: string): void {
  answers.delete(path)
}
