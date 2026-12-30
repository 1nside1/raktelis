/** An answer from the server that is not a success. The status tells 404 apart from other problems. */
export class ApiError extends Error {
  status: number
  /** For status 422: what is wrong with each field, such as { email: ['...'] }. */
  fields: Record<string, string[]>
  /** For status 409: why the order could not be placed. */
  conflict: Conflict | null

  constructor(status: number, fields: Record<string, string[]> = {}, conflict: Conflict | null = null) {
    super(`Request failed with status ${status}`)
    this.status = status
    this.fields = fields
    this.conflict = conflict
  }
}

/** "order_id" is the buyer's own unpaid order that is in the way, if there is one. */
type Conflict = { reason: 'limit' | 'stock' | 'price' | 'token'; message: string; order_id: string | null }

/** Gets JSON from our API. Throws an error when the server does not answer with success. */
export function getJson<T>(path: string, signal?: AbortSignal): Promise<T> {
  return request(path, { headers: { Accept: 'application/json' }, signal })
}

/** Sends JSON to our API. The token proves that the request comes from our own page (CSRF protection). */
export function postJson<T>(path: string, body: unknown = {}, signal?: AbortSignal): Promise<T> {
  return request(path, {
    method: 'POST',
    headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-XSRF-TOKEN': csrfToken() },
    body: JSON.stringify(body),
    signal,
  })
}

async function request<T>(path: string, options: RequestInit): Promise<T> {
  const response = await fetch(`/api${path}`, options)

  if (!response.ok) {
    const answer = [409, 422].includes(response.status) ? await response.json() : null
    throw new ApiError(response.status, answer?.errors, response.status === 409 ? answer : null)
  }

  return response.json()
}

/** Laravel puts the token in a cookie that our page can read. Other websites cannot read it. */
function csrfToken(): string {
  const cookie = document.cookie.split('; ').find((part) => part.startsWith('XSRF-TOKEN='))
  return cookie ? decodeURIComponent(cookie.slice('XSRF-TOKEN='.length)) : ''
}
