/** An answer from the server that is not a success. The status tells 404 apart from other problems. */
export class ApiError extends Error {
  status: number

  constructor(status: number) {
    super(`Request failed with status ${status}`)
    this.status = status
  }
}

/** Gets JSON from our API. Throws an error when the server does not answer with success. */
export async function getJson<T>(path: string, signal?: AbortSignal): Promise<T> {
  const response = await fetch(`/api${path}`, { headers: { Accept: 'application/json' }, signal })

  if (!response.ok) {
    throw new ApiError(response.status)
  }

  return response.json()
}
