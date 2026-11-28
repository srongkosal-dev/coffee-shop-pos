// Small wrapper around fetch() for the Laravel API (/api/v1).
// - adds the Sanctum token to every request
// - sends JSON (or FormData for file uploads)
// - turns error responses into an ApiError with Laravel's message and field errors

const BASE_URL = import.meta.env.VITE_API_URL || "/api/v1"
const TOKEN_KEY = "pos_token"

export class ApiError extends Error {
  constructor(message, status, errors = {}) {
    super(message)
    this.status = status
    this.errors = errors // { field: ["message", ...] }
  }
}

export const tokenStore = {
  get: () => localStorage.getItem(TOKEN_KEY),
  set: (token) => localStorage.setItem(TOKEN_KEY, token),
  clear: () => localStorage.removeItem(TOKEN_KEY),
}

async function request(method, path, body, params) {
  const url = new URL(BASE_URL + path, window.location.origin)
  Object.entries(params || {}).forEach(([key, value]) => {
    if (value !== undefined && value !== null && value !== "")
      url.searchParams.set(key, value)
  })

  const headers = { Accept: "application/json" }
  const token = tokenStore.get()
  if (token) headers.Authorization = `Bearer ${token}`

  let payload
  if (body instanceof FormData) {
    payload = body // the browser sets the multipart Content-Type itself
  } else if (body !== undefined) {
    headers["Content-Type"] = "application/json"
    payload = JSON.stringify(body)
  }

  let response
  try {
    response = await fetch(url, { method, headers, body: payload })
  } catch {
    throw new ApiError(
      "Cannot reach the server. Is the Laravel backend running?",
      0,
    )
  }

  if (response.status === 204) return null
  const data = await response.json().catch(() => ({}))

  if (!response.ok) {
    if (response.status === 401 && token) {
      tokenStore.clear()
      window.dispatchEvent(new Event("pos:logout"))
    }
    throw new ApiError(
      data.message || `Request failed (${response.status})`,
      response.status,
      data.errors || {},
    )
  }
  return data
}

const api = {
  get: (path, params) => request("GET", path, undefined, params),
  post: (path, body) => request("POST", path, body),
  put: (path, body) => request("PUT", path, body),
  patch: (path, body) => request("PATCH", path, body),
  delete: (path) => request("DELETE", path),
}

export default api
